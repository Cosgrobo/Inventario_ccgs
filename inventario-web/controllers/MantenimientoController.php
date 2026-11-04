<?php

namespace app\controllers;

use Yii;
use app\models\Equipo;
use app\models\Mantenimiento;
use app\models\MantenimientoComponente;
use app\models\Componente;
use app\models\MantenimientoSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\ForbiddenHttpException;

class MantenimientoController extends Controller
{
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

    public function actionIndex()
    {
        $searchModel = new MantenimientoSearch();
        $dataProvider = $searchModel->search(
            $this->request->queryParams
        );

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    public function actionCreate($equipo_id = null)
    {
        $model = new Mantenimiento();
        $cambios = [new MantenimientoComponente()];

        if ($equipo_id !== null) {
            $equipo = Equipo::findOne($equipo_id);

            if ($equipo === null) {
                throw new NotFoundHttpException(
                    'El equipo seleccionado no existe.'
                );
            }

            if ($equipo->estado_registro !== 'Activo') {
                throw new ForbiddenHttpException(
                    'No se pueden registrar mantenimientos para equipos dados de baja.'
                );
            }

            $model->equipo_id = $equipo->id;
        }

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                // Si se abrió desde un equipo, no permitir cambiarlo
                // manipulando el formulario enviado.
                if ($equipo_id !== null) {
                    $model->equipo_id = $equipo_id;
                }

                $cambios = $this->cargarCambios(
                    $this->request->post('MantenimientoComponente', [])
                );

                if ($model->validate()) {
                    $transaction = Yii::$app->db->beginTransaction();

                    try {
                        if (!$model->save(false)) {
                            throw new \RuntimeException(
                                'No se pudo guardar el mantenimiento.'
                            );
                        }

                        $preparados = [];
                        $componentesAnteriores = [];
                        $validos = true;

                        foreach ($cambios as $cambio) {
                            $cambio->mantenimiento_id = $model->id;
                            $idAnteriorEnviado = $cambio->componente_anterior_id;
                            $cambio->componente_nuevo_id = null;
                            $cambio->tipo_anterior = null;
                            $cambio->marca_anterior = null;
                            $cambio->modelo_anterior = null;
                            $cambio->numero_serie_anterior = null;
                            $cambio->capacidad_anterior = null;
                            $cambio->estado_anterior = null;
                            $cambio->observaciones_anterior = null;
                            $cambio->tipo_nuevo = $cambio->accion === 'Retirar'
                                ? null
                                : $cambio->tipo_nuevo;
                            $cambio->marca_nueva = $cambio->accion === 'Retirar'
                                ? null
                                : $cambio->marca_nueva;
                            $cambio->modelo_nuevo = $cambio->accion === 'Retirar'
                                ? null
                                : $cambio->modelo_nuevo;
                            $cambio->numero_serie_nuevo = $cambio->accion === 'Retirar'
                                ? null
                                : $cambio->numero_serie_nuevo;
                            $cambio->capacidad_nueva = $cambio->accion === 'Retirar'
                                ? null
                                : $cambio->capacidad_nueva;
                            $cambio->estado_nuevo = $cambio->accion === 'Retirar'
                                ? null
                                : $cambio->estado_nuevo;
                            $cambio->observaciones_nuevas = $cambio->accion === 'Retirar'
                                ? null
                                : $cambio->observaciones_nuevas;

                            if ($cambio->accion === 'Agregar') {
                                $cambio->componente_anterior_id = null;
                            } else {
                                $cambio->componente_anterior_id = $idAnteriorEnviado;
                            }

                            if (!$cambio->validate()) {
                                $validos = false;
                            }

                            $componenteAnterior = null;
                            if ($cambio->componente_anterior_id !== null) {
                                $idAnterior = (int) $cambio->componente_anterior_id;

                                if (isset($componentesAnteriores[$idAnterior])) {
                                    $cambio->addError(
                                        'componente_anterior_id',
                                        'Selecciona cada componente actual una sola vez.'
                                    );
                                    $validos = false;
                                }
                                $componentesAnteriores[$idAnterior] = true;

                                $componenteAnterior = Componente::findOne([
                                    'id' => $idAnterior,
                                    'equipo_id' => $model->equipo_id,
                                ]);

                                if ($componenteAnterior === null) {
                                    $cambio->addError(
                                        'componente_anterior_id',
                                        'El componente seleccionado no pertenece al equipo.'
                                    );
                                    $validos = false;
                                } else {
                                    $this->copiarComponenteAnterior(
                                        $cambio,
                                        $componenteAnterior
                                    );
                                }
                            }

                            $componenteNuevo = null;
                            if (in_array($cambio->accion, ['Agregar', 'Reemplazar'], true)) {
                                $componenteNuevo = new Componente([
                                    'equipo_id' => $model->equipo_id,
                                    'tipo' => $cambio->tipo_nuevo,
                                    'marca' => $cambio->marca_nueva,
                                    'modelo' => $cambio->modelo_nuevo,
                                    'numero_serie' => $cambio->numero_serie_nuevo,
                                    'capacidad' => $cambio->capacidad_nueva,
                                    'estado' => $cambio->estado_nuevo,
                                    'observaciones' => $cambio->observaciones_nuevas,
                                ]);

                                if (!$componenteNuevo->validate()) {
                                    foreach ($componenteNuevo->errors as $atributo => $errores) {
                                        $atributoCambio = [
                                            'tipo' => 'tipo_nuevo',
                                            'marca' => 'marca_nueva',
                                            'modelo' => 'modelo_nuevo',
                                            'numero_serie' => 'numero_serie_nuevo',
                                            'capacidad' => 'capacidad_nueva',
                                            'estado' => 'estado_nuevo',
                                            'observaciones' => 'observaciones_nuevas',
                                        ][$atributo] ?? 'tipo_nuevo';
                                        foreach ($errores as $error) {
                                            $cambio->addError($atributoCambio, $error);
                                        }
                                    }
                                    $validos = false;
                                }
                            }

                            $preparados[] = [
                                'cambio' => $cambio,
                                'anterior' => $componenteAnterior,
                                'nuevo' => $componenteNuevo,
                            ];
                        }

                        if (!$validos) {
                            $transaction->rollBack();
                            $model->setPrimaryKey(null);
                            $model->setIsNewRecord(true);

                            return $this->renderCreate($model, $cambios);
                        }

                        foreach ($preparados as $preparado) {
                            /** @var MantenimientoComponente $cambio */
                            $cambio = $preparado['cambio'];
                            /** @var Componente|null $anterior */
                            $anterior = $preparado['anterior'];
                            /** @var Componente|null $nuevo */
                            $nuevo = $preparado['nuevo'];

                            if ($nuevo !== null) {
                                if (!$nuevo->save(false)) {
                                    throw new \RuntimeException(
                                        'No se pudo actualizar el inventario de componentes.'
                                    );
                                }
                                $cambio->componente_nuevo_id = $nuevo->id;
                                $this->copiarComponenteNuevo($cambio, $nuevo);
                            }

                            if ($anterior !== null) {
                                $cambio->componente_anterior_id = $anterior->id;
                            }

                            if (!$cambio->save(false)) {
                                throw new \RuntimeException(
                                    'No se pudo guardar el historial del cambio de componente.'
                                );
                            }

                            // Primero se guarda la copia histórica; la FK se vuelve NULL
                            // al retirar el componente, pero sus datos copiados permanecen.
                            if ($anterior !== null && $anterior->delete() === false) {
                                throw new \RuntimeException(
                                    'No se pudo retirar el componente anterior del inventario.'
                                );
                            }
                        }

                        $transaction->commit();

                        return $this->redirect([
                            '/diagnostico/create',
                            'equipo_id' => $model->equipo_id,
                            'mantenimiento_id' => $model->id,
                        ]);
                    } catch (\Throwable $e) {
                        if ($transaction->isActive) {
                            $transaction->rollBack();
                        }
                        if (!$model->getIsNewRecord()) {
                            $model->setPrimaryKey(null);
                            $model->setIsNewRecord(true);
                        }
                        throw $e;
                    }
                }
            }
        } else {
            $model->loadDefaultValues();
            $model->fecha = date('Y-m-d');

            if ($equipo_id !== null) {
                $model->equipo_id = $equipo_id;
            }
        }

        return $this->renderCreate($model, $cambios);
    }

    public function actionComponentesPorEquipo($equipo_id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        return array_map(
            static fn (Componente $componente) => [
                'id' => $componente->id,
                'label' => $componente->tipo . ' — '
                    . trim(($componente->marca ?? '') . ' ' . ($componente->modelo ?? ''))
                    . ' (#' . $componente->id . ')',
            ],
            Componente::find()
                ->where(['equipo_id' => (int) $equipo_id])
                ->orderBy(['tipo' => SORT_ASC, 'id' => SORT_ASC])
                ->all()
        );
    }

    private function renderCreate(Mantenimiento $model, array $cambios)
    {
        return $this->render('create', [
            'model' => $model,
            'cambios' => $cambios ?: [new MantenimientoComponente()],
            'componentesDisponibles' => $this->componentesDisponibles($model->equipo_id),
            'capturarCambios' => true,
        ]);
    }

    private function cargarCambios($filas): array
    {
        $cambios = [];
        if (!is_array($filas)) {
            return $cambios;
        }

        foreach ($filas as $fila) {
            if (!is_array($fila) || !array_filter($fila, static fn ($valor) => $valor !== '' && $valor !== null)) {
                continue;
            }

            $cambio = new MantenimientoComponente();
            $cambio->setAttributes($fila);
            $cambios[] = $cambio;
        }

        return $cambios;
    }

    private function componentesDisponibles($equipoId): array
    {
        if ($equipoId === null || $equipoId === '') {
            return [];
        }

        $opciones = [];
        $componentes = Componente::find()
            ->where(['equipo_id' => (int) $equipoId])
            ->orderBy(['tipo' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        foreach ($componentes as $componente) {
            $detalle = trim(($componente->marca ?? '') . ' ' . ($componente->modelo ?? ''));
            $opciones[$componente->id] = $componente->tipo
                . ($detalle !== '' ? ' — ' . $detalle : '')
                . ' (#' . $componente->id . ')';
        }

        return $opciones;
    }

    private function copiarComponenteAnterior(
        MantenimientoComponente $cambio,
        Componente $componente
    ): void {
        $cambio->componente_anterior_id = $componente->id;
        $cambio->tipo_anterior = $componente->tipo;
        $cambio->marca_anterior = $componente->marca;
        $cambio->modelo_anterior = $componente->modelo;
        $cambio->numero_serie_anterior = $componente->numero_serie;
        $cambio->capacidad_anterior = $componente->capacidad;
        $cambio->estado_anterior = $componente->estado;
        $cambio->observaciones_anterior = $componente->observaciones;
    }

    private function copiarComponenteNuevo(
        MantenimientoComponente $cambio,
        Componente $componente
    ): void {
        $cambio->tipo_nuevo = $componente->tipo;
        $cambio->marca_nueva = $componente->marca;
        $cambio->modelo_nuevo = $componente->modelo;
        $cambio->numero_serie_nuevo = $componente->numero_serie;
        $cambio->capacidad_nueva = $componente->capacidad;
        $cambio->estado_nuevo = $componente->estado;
        $cambio->observaciones_nuevas = $componente->observaciones;
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $equipoId = $model->equipo_id;
        $tipoOriginal = $model->tipo;
        $incluyoMejoraOriginal = $model->incluyo_mejora;
        $verificoFuncionamientoOriginal = $model->verifico_funcionamiento;
        $datosClasificacionBloqueados = $model->getDiagnosticos()->exists();

        if ($this->request->isPost && $model->load($this->request->post())) {
            // El mantenimiento y su historial de cambios no deben cambiar de equipo.
            $model->equipo_id = $equipoId;
            if ($datosClasificacionBloqueados) {
                $model->tipo = $tipoOriginal;
                $model->incluyo_mejora = $incluyoMejoraOriginal;
                $model->verifico_funcionamiento = $verificoFuncionamientoOriginal;
            }

            if ($model->save()) {
                return $this->redirect([
                    '/equipo/view',
                    'id' => $equipoId,
                ]);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'datosClasificacionBloqueados' => $datosClasificacionBloqueados,
        ]);
    }

    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $equipoId = $model->equipo_id;

        if (
            $model->getCambiosComponentes()->exists()
            || $model->getDiagnosticos()->exists()
        ) {
            Yii::$app->session->setFlash(
                'error',
                'No se puede eliminar un mantenimiento que tiene historial de componentes o diagnósticos relacionados.'
            );

            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->delete();

        return $this->redirect([
            '/equipo/view',
            'id' => $equipoId,
        ]);
    }

    protected function findModel($id)
    {
        if (($model = Mantenimiento::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(
            'El mantenimiento solicitado no existe.'
        );
    }
}
