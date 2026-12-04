<?php

namespace app\controllers;

use app\models\Diagnostico;
use app\models\DiagnosticoSearch;
use app\models\Equipo;
use app\models\Mantenimiento;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use Yii;

/**
 * DiagnosticoController implements the CRUD actions for Diagnostico model.
 */
class DiagnosticoController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'verbs' => [
                    'class' => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Lists all Diagnostico models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $soloPendientes = $this->request->get('pendientes') === '1';
        $searchModel = new DiagnosticoSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        if ($soloPendientes) {
            $dataProvider->query->andWhere(['resultado' => 'Pendiente']);
        }

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'soloPendientes' => $soloPendientes,
        ]);
    }

    /**
     * Displays a single Diagnostico model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new Diagnostico model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */



    public function actionCreate($equipo_id = null, $tipo = null, $mantenimiento_id = null, $mantenimiento_borrador = null)
    {
        $model = new Diagnostico();
        $tipoForzado = null;
        $mostrarPanelBaja = false;
        $motivoBaja = '';
        $errorBaja = null;
        $errorMantenimiento = null;
        $mantenimientoDraftController = new MantenimientoController('mantenimiento', Yii::$app);
        $datosMantenimientoBorrador = $mantenimiento_borrador !== null
            ? $mantenimientoDraftController->obtenerBorrador((string) $mantenimiento_borrador)
            : null;

        if ($datosMantenimientoBorrador !== null) {
            $equipo_id = (int) $datosMantenimientoBorrador['mantenimiento']['equipo_id'];
            $tipoForzado = $datosMantenimientoBorrador['mantenimiento']['tipo'];
        }

        if ($mantenimiento_id !== null) {
            $mantenimiento = Mantenimiento::findOne((int) $mantenimiento_id);

            if ($mantenimiento === null) {
                throw new \yii\web\NotFoundHttpException(
                    'El mantenimiento relacionado no existe.'
                );
            }

            if (
                $equipo_id !== null
                && (int) $equipo_id !== (int) $mantenimiento->equipo_id
            ) {
                throw new \yii\web\BadRequestHttpException(
                    'El mantenimiento no pertenece al equipo seleccionado.'
                );
            }

            $equipo_id = $mantenimiento->equipo_id;
            $tipoForzado = $mantenimiento->tipo;
            $model->mantenimiento_id = $mantenimiento->id;
        } elseif ($tipo === 'Diagnóstico inicial') {
            $tipoForzado = 'Diagnóstico inicial';
        }

        if ($equipo_id !== null) {
            $equipo = \app\models\Equipo::findOne($equipo_id);

            if ($equipo === null || $equipo->estado_registro !== 'Activo') {
                throw new \yii\web\ForbiddenHttpException(
                    'Solo se pueden registrar diagnósticos para equipos activos.'
                );
            }

            $model->equipo_id = $equipo->id;
        }

        if ($tipoForzado !== null) {
            $model->tipo = $tipoForzado;
        }

        if ($this->request->isPost) {
            $motivoBaja = trim((string) $this->request->post('motivo_baja_diagnostico', ''));
            $darDeBaja = $this->request->post('dar_de_baja') === '1';
            $mostrarPanelBaja = $darDeBaja;

            if ($model->load($this->request->post())) {
                $mantenimiento_borrador = $this->request->post('mantenimiento_borrador', $mantenimiento_borrador);
                if ($equipo_id !== null) {
                    $model->equipo_id = (int) $equipo_id;
                }
                if ($tipoForzado !== null) {
                    $model->tipo = $tipoForzado;
                }
                if ($mantenimiento_id !== null) {
                    $model->mantenimiento_id = (int) $mantenimiento_id;
                } else {
                    $model->mantenimiento_id = null;
                }

                if ($darDeBaja && $model->resultado !== 'No funcional') {
                    $errorBaja = 'La baja administrativa solo está disponible para un resultado no funcional.';
                } elseif ($darDeBaja && $motivoBaja === '') {
                    $errorBaja = 'Indica el motivo para dar de baja el equipo.';
                } else {
                    $transaction = Yii::$app->db->beginTransaction();

                    try {
                        if ($mantenimiento_borrador !== null) {
                            $mantenimientoPendiente = $mantenimientoDraftController->guardarBorradorEnTransaccion(
                                (string) $mantenimiento_borrador,
                                $transaction
                            );
                            $model->mantenimiento_id = $mantenimientoPendiente->id;
                        }
                        if (!$model->save()) {
                            $transaction->rollBack();
                            if ($mantenimiento_borrador !== null) {
                                $mantenimientoDraftController->limpiarArchivosPersistidosBorrador((string) $mantenimiento_borrador);
                            }
                        } else {
                            $this->sincronizarEstadoEquipo($model);
                            if ($darDeBaja) {
                                $this->darDeBajaEquipo($model->equipo_id, $motivoBaja);
                            }

                            $componentes = \app\models\Componente::find()
                                ->where(['equipo_id' => $model->equipo_id])
                                ->all();

                            foreach ($componentes as $componente) {
                                $historico = new \app\models\DiagnosticoComponente();

                                $historico->diagnostico_id = $model->id;
                                $historico->componente_id = $componente->id;
                                $historico->tipo = $componente->tipo;
                                $historico->marca = $componente->marca;
                                $historico->modelo = $componente->modelo;
                                $historico->numero_serie = $componente->numero_serie;
                                $historico->capacidad = $componente->capacidad;
                                $historico->cantidad_modulos = $componente->cantidad_modulos;
                                $historico->estado = $componente->estado;
                                $historico->observaciones = $componente->observaciones;

                                if (!$historico->save()) {
                                    throw new \RuntimeException(
                                        'No se pudo guardar el historial de componentes: ' .
                                        json_encode($historico->errors, JSON_UNESCAPED_UNICODE)
                                    );
                                }
                            }

                            $transaction->commit();

                            if ($mantenimiento_borrador !== null) {
                                $mantenimientoDraftController->limpiarBorrador((string) $mantenimiento_borrador);
                            }

                            return $this->redirect(['/equipo/view', 'id' => $model->equipo_id]);
                        }
                    } catch (\Throwable $e) {
                        if ($transaction->isActive) {
                            $transaction->rollBack();
                        }

                        if ($mantenimiento_borrador !== null) {
                            $mantenimientoDraftController->limpiarArchivosPersistidosBorrador((string) $mantenimiento_borrador);
                            $errorMantenimiento = $e->getMessage();
                            Yii::$app->session->setFlash('error', $errorMantenimiento . ' El mantenimiento sigue pendiente y puedes corregirlo antes de volver al diagnóstico.');
                            return $this->redirect([
                                '/mantenimiento/create',
                                'equipo_id' => $equipo_id,
                                'borrador' => $mantenimiento_borrador,
                            ]);
                        }

                        throw $e;
                    }
                }
            }
        } else {
            $model->loadDefaultValues();

            if ($equipo_id !== null) {
                $model->equipo_id = $equipo_id;
            }

            $model->fecha = date('Y-m-d');
            if ($tipoForzado !== null) {
                $model->tipo = $tipoForzado;
            }
        }

        return $this->render('create', [
            'model' => $model,
            'tipoForzado' => $tipoForzado !== null,
            'mostrarPanelBaja' => $mostrarPanelBaja,
            'motivoBaja' => $motivoBaja,
            'errorBaja' => $errorBaja,
            'mantenimientoBorrador' => $mantenimiento_borrador,
            'errorMantenimiento' => $errorMantenimiento,
        ]);
    }



    /**
     * Updates an existing Diagnostico model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
        
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $equipoId = $model->equipo_id;
        $mantenimientoId = $model->mantenimiento_id;
        $tipoMantenimiento = $mantenimientoId !== null
            ? $model->mantenimiento->tipo
            : null;
        $mostrarPanelBaja = false;
        $motivoBaja = '';
        $errorBaja = null;

        if (
            $this->request->isPost
            && $model->load($this->request->post())
        ) {
            $motivoBaja = trim((string) $this->request->post('motivo_baja_diagnostico', ''));
            $darDeBaja = $this->request->post('dar_de_baja') === '1';
            $mostrarPanelBaja = $darDeBaja;
            $model->equipo_id = $equipoId;
            $model->mantenimiento_id = $mantenimientoId;
            if ($tipoMantenimiento !== null) {
                $model->tipo = $tipoMantenimiento;
            }

            if ($darDeBaja && $model->resultado !== 'No funcional') {
                $errorBaja = 'La baja administrativa solo está disponible para un resultado no funcional.';
            } elseif ($darDeBaja && $motivoBaja === '') {
                $errorBaja = 'Indica el motivo para dar de baja el equipo.';
            } else {
                $transaction = Yii::$app->db->beginTransaction();

                try {
                    if ($model->save()) {
                        $this->sincronizarEstadoEquipo($model);
                        if ($darDeBaja) {
                            $this->darDeBajaEquipo($equipoId, $motivoBaja);
                        }
                        $transaction->commit();

                        if ($darDeBaja) {
                            return $this->redirect(['/equipo/view', 'id' => $equipoId]);
                        }

                        return $this->redirect($mantenimientoId !== null
                            ? ['/mantenimiento/view', 'id' => $mantenimientoId]
                            : ['/equipo/view', 'id' => $equipoId]);
                    }

                    $transaction->rollBack();
                } catch (\Throwable $e) {
                    if ($transaction->isActive) {
                        $transaction->rollBack();
                    }

                    throw $e;
                }
            }
        }

        return $this->render('update', [
            'model' => $model,
            'tipoForzado' => $tipoMantenimiento !== null,
            'mostrarPanelBaja' => $mostrarPanelBaja,
            'motivoBaja' => $motivoBaja,
            'errorBaja' => $errorBaja,
        ]);
    }

    private function darDeBajaEquipo(int $equipoId, string $motivo): void
    {
        $equipo = Equipo::findOne($equipoId);
        if ($equipo === null) {
            throw new \RuntimeException('No se encontró el equipo para darlo de baja.');
        }

        $equipo->estado_registro = 'Dado de baja';
        $equipo->fecha_baja = date('Y-m-d');
        $equipo->motivo_baja = $motivo;

        if (!$equipo->save(false)) {
            throw new \RuntimeException('No se pudo registrar la baja administrativa del equipo.');
        }
    }

    /** Actualiza el estado general del equipo según el resultado del diagnóstico. */
    private function sincronizarEstadoEquipo(Diagnostico $diagnostico): void
    {
        $estados = [
            'Funcional' => 'Funcionando',
            'Funcional con fallas' => 'En revisión',
            'No funcional' => 'Fuera de servicio',
            'Pendiente' => 'En revisión',
        ];

        if (!isset($estados[$diagnostico->resultado])) {
            return;
        }

        $equipo = Equipo::findOne($diagnostico->equipo_id);
        if ($equipo === null) {
            throw new \RuntimeException('No se encontró el equipo del diagnóstico.');
        }

        $equipo->estado_general = $estados[$diagnostico->resultado];
        if (!$equipo->save(false)) {
            throw new \RuntimeException('No se pudo actualizar el estado general del equipo.');
        }
    }


    /**
     * Deletes an existing Diagnostico model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $equipoId = $model->equipo_id;

        $model->delete();

        return $this->redirect([
            '/equipo/view',
            'id' => $equipoId,
        ]);
    }


    /**
     * Finds the Diagnostico model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Diagnostico the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Diagnostico::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
