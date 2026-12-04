<?php

namespace app\controllers;

use app\models\Equipo;
use app\models\EquipoSearch;
use app\models\Diagnostico;
use Dompdf\Dompdf;
use Dompdf\Options;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\UploadedFile;
use yii\helpers\FileHelper;
use Yii;

/**
 * EquipoController implements the CRUD actions for Equipo model.
 */
class EquipoController extends Controller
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
     * Lists all Equipo models.
     *
     * @return string
     */


    public function actionIndex()
    {
        $searchModel = new EquipoSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionPdf()
    {
        $searchModel = new EquipoSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);
        $dataProvider->pagination = false;
        $equipos = $dataProvider->getModels();

        $idsEquipos = array_map(static fn (Equipo $equipo) => $equipo->id, $equipos);
        $idsConDiagnosticoInicial = $idsEquipos
            ? Diagnostico::find()
                ->select('equipo_id')
                ->where(['tipo' => 'Diagnóstico inicial'])
                ->andWhere(['equipo_id' => $idsEquipos])
                ->column()
            : [];

        $filtros = [];
        foreach ([
            'codigo',
            'tipo',
            'fabricante',
            'modelo',
            'numero_serie',
            'ubicacion',
            'sistema_operativo_actual',
            'estado_general',
        ] as $atributo) {
            $valor = trim((string) $searchModel->$atributo);
            if ($valor !== '') {
                $filtros[] = $searchModel->getAttributeLabel($atributo) . ': ' . $valor;
            }
        }

        $html = $this->renderPartial('pdf', [
            'equipos' => $equipos,
            'idsConDiagnosticoInicial' => $idsConDiagnosticoInicial,
            'filtros' => $filtros,
            'fechaEntrega' => Yii::$app->formatter->asDate('now', 'php:d/m/Y'),
        ]);

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('chroot', Yii::getAlias('@webroot'));

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        $lienzo = $pdf->getCanvas();
        $fuente = $pdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $lienzo->page_text(
            $lienzo->get_width() - 95,
            $lienzo->get_height() - 16,
            'Página {PAGE_NUM} de {PAGE_COUNT}',
            $fuente,
            7.5,
            [0.4, 0.47, 0.53]
        );

        $nombreArchivo = 'lista-equipos-'
            . Yii::$app->formatter->asDate('now', 'php:Y-m-d')
            . '.pdf';

        return Yii::$app->response->sendContentAsFile(
            $pdf->output(),
            $nombreArchivo,
            ['mimeType' => 'application/pdf']
        );
    }

    public function actionBajas()
    {
        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => \app\models\Equipo::find()
                ->where(['estado_registro' => 'Dado de baja'])
                ->orderBy(['fecha_baja' => SORT_DESC]),
            'pagination' => [
                'pageSize' => 10,
            ],
        ]);

        return $this->render('bajas', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Equipo model.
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
     * Creates a new Equipo model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Equipo();

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                $model->foto_perfil = null;
                $model->fotoArchivo = UploadedFile::getInstance($model, 'fotoArchivo');

                // El estado general solo se mostrará después del diagnóstico.
                $model->estado_general = 'En revisión';
                $model->estado_registro = 'Activo';

                if ($model->validate()) {
                    if ($model->fotoArchivo === null) {
                        $model->addError('fotoArchivo', 'Selecciona una foto del equipo.');
                    } else {
                        $model->foto_perfil = $this->rutaFoto($model->fotoArchivo);
                        $rutaFisica = Yii::getAlias('@webroot/' . $model->foto_perfil);
                        FileHelper::createDirectory(dirname($rutaFisica));

                        if ($model->fotoArchivo->saveAs($rutaFisica)) {
                            $model->fotoArchivo = null;

                            if ($model->save(false)) {
                                return $this->redirect(['view', 'id' => $model->id]);
                            }

                            $this->eliminarFoto($model->foto_perfil);
                            $model->foto_perfil = null;
                            $model->addError('fotoArchivo', 'No se pudo guardar el registro del equipo.');
                        } else {
                            $model->foto_perfil = null;
                            $model->addError('fotoArchivo', 'No se pudo guardar la foto en el servidor.');
                        }
                    }
                }
            }
        } else {
            $model->loadDefaultValues();
            $model->estado_general = 'En revisión';
            $model->estado_registro = 'Activo';
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Equipo model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $situacionAdministrativaOriginal = $model->estado_registro;

        if ($this->request->isPost && $model->load($this->request->post())) {
            // La situación administrativa se cambia desde el flujo de diagnóstico.
            $model->estado_registro = $situacionAdministrativaOriginal;
            $fotoAnterior = $model->getOldAttribute('foto_perfil');
            $model->foto_perfil = $fotoAnterior;
            $model->fotoArchivo = UploadedFile::getInstance($model, 'fotoArchivo');

            if ($model->validate()) {
                $rutaNueva = null;
                if ($model->fotoArchivo !== null) {
                    $model->foto_perfil = $this->rutaFoto($model->fotoArchivo);
                    $rutaFisica = Yii::getAlias('@webroot/' . $model->foto_perfil);
                    FileHelper::createDirectory(dirname($rutaFisica));

                    if (!$model->fotoArchivo->saveAs($rutaFisica)) {
                        $model->foto_perfil = $fotoAnterior;
                        $model->addError('fotoArchivo', 'No se pudo guardar la foto en el servidor.');
                        return $this->render('update', ['model' => $model]);
                    }
                    $rutaNueva = $model->foto_perfil;
                    $model->fotoArchivo = null;
                }

                if ($model->save(false)) {
                    if ($rutaNueva !== null && $fotoAnterior !== $rutaNueva) {
                        $this->eliminarFoto($fotoAnterior);
                    }

                    return $this->redirect(['view', 'id' => $model->id]);
                }

                if ($rutaNueva !== null) {
                    $this->eliminarFoto($rutaNueva);
                    $model->foto_perfil = $fotoAnterior;
                }
                $model->addError('fotoArchivo', 'No se pudieron guardar los cambios del equipo.');
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Equipo model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        return $this->redirect([
            'update',
            'id' => $id,
    ]);
    }

    /**
     * Finds the Equipo model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Equipo the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Equipo::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    private function rutaFoto(UploadedFile $foto): string
    {
        return 'uploads/equipos/'
            . Yii::$app->security->generateRandomString(24)
            . '.' . strtolower($foto->extension);
    }

    private function eliminarFoto(?string $rutaRelativa): void
    {
        if ($rutaRelativa === null || !str_starts_with($rutaRelativa, 'uploads/equipos/')) {
            return;
        }

        $directorio = realpath(Yii::getAlias('@webroot/uploads/equipos'));
        $rutaFisica = realpath(Yii::getAlias('@webroot/' . $rutaRelativa));

        if (
            $directorio !== false
            && $rutaFisica !== false
            && is_file($rutaFisica)
            && str_starts_with($rutaFisica, $directorio . DIRECTORY_SEPARATOR)
        ) {
            unlink($rutaFisica);
        }
    }
}
