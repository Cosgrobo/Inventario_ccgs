<?php

namespace app\controllers;

use Yii;
use app\models\Equipo;
use app\models\Mantenimiento;
use app\models\MantenimientoComponente;
use app\models\Componente;
use app\models\Evidencia;
use app\models\MantenimientoSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;
use yii\helpers\FileHelper;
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

    public function actionCreate($equipo_id = null, $borrador = null)
    {
        $model = new Mantenimiento();
        $cambios = [new MantenimientoComponente()];
        $hayCambiosComponentes = false;
        $datosBorrador = $borrador !== null ? $this->obtenerBorrador((string) $borrador) : null;

        if ($datosBorrador !== null) {
            $model->setAttributes($datosBorrador['mantenimiento'], false);
            $cambios = $this->cargarCambios($datosBorrador['cambios']);
            $hayCambiosComponentes = !empty($datosBorrador['hay_cambios_componentes']);
            $equipo_id = (int) $model->equipo_id;
        }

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
            $hayCambiosComponentes = $this->request->post('hay_cambios_componentes') === '1';

            if ($model->load($this->request->post())) {
                $model->evidenciasArchivos = UploadedFile::getInstances(
                    $model,
                    'evidenciasArchivos'
                );

                // Si se abrió desde un equipo, no permitir cambiarlo
                // manipulando el formulario enviado.
                if ($equipo_id !== null) {
                    $model->equipo_id = $equipo_id;
                }

                $cambios = $this->cargarCambios(
                    $this->request->post('MantenimientoComponente', [])
                );

                if ($model->validate()) {
                    $token = $borrador !== null
                        ? (string) $borrador
                        : Yii::$app->security->generateRandomString(32);
                    $evidencias = $datosBorrador['evidencias'] ?? [];
                    $directorioBorrador = $this->directorioBorrador($token);
                    FileHelper::createDirectory($directorioBorrador);

                    foreach ($model->evidenciasArchivos as $archivo) {
                        $nombreTemporal = Yii::$app->security->generateRandomString(24)
                            . '.' . strtolower($archivo->extension);
                        $rutaTemporal = $directorioBorrador . DIRECTORY_SEPARATOR . $nombreTemporal;
                        if (!$archivo->saveAs($rutaTemporal)) {
                            throw new \RuntimeException('No fue posible conservar una foto de evidencia para continuar.');
                        }
                        $evidencias[] = [
                            'ruta' => $rutaTemporal,
                            'nombre' => $archivo->name,
                            'extension' => strtolower($archivo->extension),
                        ];
                    }

                    $datosBorrador = [
                        'usuario_id' => Yii::$app->user->id,
                        'mantenimiento' => $model->getAttributes(null, ['id', 'created_at', 'updated_at']),
                        'cambios' => array_map(static fn (MantenimientoComponente $cambio) => $cambio->getAttributes(), $cambios),
                        'evidencias' => $evidencias,
                        'hay_cambios_componentes' => $hayCambiosComponentes,
                    ];
                    Yii::$app->session->set('mantenimiento-borrador-' . $token, $datosBorrador);

                    return $this->redirect([
                        '/diagnostico/create',
                        'equipo_id' => $model->equipo_id,
                        'mantenimiento_borrador' => $token,
                    ]);

                    /* La persistencia se realiza al guardar el diagnóstico. */
                    $transaction = Yii::$app->db->beginTransaction();
                    $archivosEvidenciaGuardados = [];

                    try {
                        if (!$model->save(false)) {
                            throw new \RuntimeException(
                                'No se pudo guardar el mantenimiento.'
                            );
                        }

                        $this->actualizarSistemaOperativoEquipo($model);

                        foreach ($model->evidenciasArchivos as $archivo) {
                            $rutaRelativa = 'uploads/evidencias/'
                                . Yii::$app->security->generateRandomString(24)
                                . '.' . strtolower($archivo->extension);
                            $directorio = Yii::getAlias('@webroot/uploads/evidencias');
                            FileHelper::createDirectory($directorio);
                            $rutaFisica = Yii::getAlias('@webroot/' . $rutaRelativa);

                            if (!$archivo->saveAs($rutaFisica)) {
                                throw new \RuntimeException(
                                    'No fue posible guardar una foto de evidencia.'
                                );
                            }
                            $archivosEvidenciaGuardados[] = $rutaFisica;

                            $evidencia = new Evidencia([
                                'equipo_id' => $model->equipo_id,
                                'mantenimiento_id' => $model->id,
                                'nombre_archivo' => $archivo->name,
                                'ruta_relativa' => $rutaRelativa,
                                'fecha_captura' => date('Y-m-d'),
                            ]);

                            if (!$evidencia->save()) {
                                throw new \RuntimeException(
                                    'No se pudo guardar el registro de una foto de evidencia: '
                                    . json_encode($evidencia->errors, JSON_UNESCAPED_UNICODE)
                                );
                            }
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
                            $cambio->cantidad_modulos_anterior = null;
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
                            $cambio->cantidad_modulos_nuevo = $cambio->accion === 'Retirar'
                                || $cambio->tipo_nuevo !== 'RAM'
                                ? null
                                : $cambio->cantidad_modulos_nuevo;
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
                                    'cantidad_modulos' => $cambio->cantidad_modulos_nuevo,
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
                                            'cantidad_modulos' => 'cantidad_modulos_nuevo',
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
                            foreach ($archivosEvidenciaGuardados as $rutaFisica) {
                                if (is_file($rutaFisica)) {
                                    unlink($rutaFisica);
                                }
                            }
                            $model->setPrimaryKey(null);
                            $model->setIsNewRecord(true);

                            return $this->renderCreate($model, $cambios, $hayCambiosComponentes);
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
                        foreach ($archivosEvidenciaGuardados as $rutaFisica) {
                            if (is_file($rutaFisica)) {
                                unlink($rutaFisica);
                            }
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
            if ($datosBorrador === null) {
                $model->loadDefaultValues();
            }
            if ($datosBorrador === null) {
                $model->fecha = date('Y-m-d');
            }

            if ($equipo_id !== null) {
                $model->equipo_id = $equipo_id;
            }
        }

        return $this->renderCreate($model, $cambios, $hayCambiosComponentes, $borrador);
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

    private function renderCreate(
        Mantenimiento $model,
        array $cambios,
        bool $hayCambiosComponentes = false,
        ?string $borrador = null
    )
    {
        return $this->render('create', [
            'model' => $model,
            'cambios' => $cambios ?: [new MantenimientoComponente()],
            'componentesDisponibles' => $this->componentesDisponibles($model->equipo_id),
            'capturarCambios' => true,
            'hayCambiosComponentes' => $hayCambiosComponentes,
            'borrador' => $borrador,
        ]);
    }

    public function obtenerBorrador(string $token): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{32}$/', $token)) {
            throw new NotFoundHttpException('El borrador del mantenimiento no existe.');
        }
        $datos = Yii::$app->session->get('mantenimiento-borrador-' . $token);
        if (!is_array($datos) || (string) ($datos['usuario_id'] ?? '') !== (string) Yii::$app->user->id) {
            throw new NotFoundHttpException('El borrador del mantenimiento ya no está disponible.');
        }
        return $datos;
    }

    private function directorioBorrador(string $token): string
    {
        if (!preg_match('/^[A-Za-z0-9_-]{32}$/', $token)) {
            throw new NotFoundHttpException('El borrador del mantenimiento no existe.');
        }
        return Yii::getAlias('@runtime/mantenimiento-borradores/' . $token);
    }

    public function guardarBorradorEnTransaccion(string $token, $transaction): Mantenimiento
    {
        $datos = $this->obtenerBorrador($token);
        $modelo = new Mantenimiento();
        $modelo->setAttributes($datos['mantenimiento'], false);
        $modelo->evidenciasArchivos = [];
        if (!$modelo->validate() || !$modelo->save(false)) {
            throw new \RuntimeException('No se pudo guardar el mantenimiento pendiente.');
        }
        $this->actualizarSistemaOperativoEquipo($modelo);

        foreach ($datos['evidencias'] as $evidenciaTemporal) {
            $rutaTemporal = $evidenciaTemporal['ruta'] ?? '';
            $directorio = $this->directorioBorrador($token);
            if (!str_starts_with(realpath($rutaTemporal) ?: '', realpath($directorio) . DIRECTORY_SEPARATOR)) {
                throw new \RuntimeException('La evidencia pendiente no es válida.');
            }
            $extension = $evidenciaTemporal['extension'];
            $rutaRelativa = 'uploads/evidencias/' . Yii::$app->security->generateRandomString(24) . '.' . $extension;
            $rutaFisica = Yii::getAlias('@webroot/' . $rutaRelativa);
            FileHelper::createDirectory(dirname($rutaFisica));
            if (!copy($rutaTemporal, $rutaFisica)) {
                throw new \RuntimeException('No fue posible guardar una evidencia del mantenimiento.');
            }
            $datos['_archivos_creados'][] = $rutaFisica;
            Yii::$app->session->set('mantenimiento-borrador-' . $token, $datos);
            $evidencia = new Evidencia([
                'equipo_id' => $modelo->equipo_id,
                'mantenimiento_id' => $modelo->id,
                'nombre_archivo' => $evidenciaTemporal['nombre'],
                'ruta_relativa' => $rutaRelativa,
                'fecha_captura' => date('Y-m-d'),
            ]);
            if (!$evidencia->save()) {
                throw new \RuntimeException('No se pudo guardar una evidencia del mantenimiento.');
            }
        }

        $anteriores = [];
        foreach ($this->cargarCambios($datos['cambios']) as $cambio) {
            $cambio->mantenimiento_id = $modelo->id;
            $idAnterior = $cambio->componente_anterior_id;
            $cambio->componente_nuevo_id = null;
            foreach (['tipo', 'marca', 'modelo', 'numero_serie', 'capacidad', 'cantidad_modulos', 'estado', 'observaciones'] as $campo) {
                $cambio->{$campo . '_anterior'} = null;
            }
            if ($cambio->accion === 'Retirar') {
                foreach ([
                    'tipo' => 'tipo_nuevo',
                    'marca' => 'marca_nueva',
                    'modelo' => 'modelo_nuevo',
                    'numero_serie' => 'numero_serie_nuevo',
                    'capacidad' => 'capacidad_nueva',
                    'cantidad_modulos' => 'cantidad_modulos_nuevo',
                    'estado' => 'estado_nuevo',
                ] as $atributo) {
                    $cambio->$atributo = null;
                }
                $cambio->observaciones_nuevas = null;
            }
            if ($cambio->accion === 'Agregar') {
                $cambio->componente_anterior_id = null;
            } else {
                $cambio->componente_anterior_id = $idAnterior;
            }
            if (!$cambio->validate()) {
                throw new \RuntimeException('Revisa los cambios de componentes del mantenimiento antes de guardar el diagnóstico.');
            }
            $anterior = null;
            if ($cambio->componente_anterior_id !== null) {
                $id = (int) $cambio->componente_anterior_id;
                if (isset($anteriores[$id])) {
                    throw new \RuntimeException('Selecciona cada componente actual una sola vez.');
                }
                $anteriores[$id] = true;
                $anterior = Componente::findOne(['id' => $id, 'equipo_id' => $modelo->equipo_id]);
                if ($anterior === null) {
                    throw new \RuntimeException('Un componente seleccionado ya no pertenece al equipo.');
                }
                $this->copiarComponenteAnterior($cambio, $anterior);
            }
            $nuevo = null;
            if (in_array($cambio->accion, ['Agregar', 'Reemplazar'], true)) {
                $nuevo = new Componente([
                    'equipo_id' => $modelo->equipo_id, 'tipo' => $cambio->tipo_nuevo,
                    'marca' => $cambio->marca_nueva, 'modelo' => $cambio->modelo_nuevo,
                    'numero_serie' => $cambio->numero_serie_nuevo, 'capacidad' => $cambio->capacidad_nueva,
                    'cantidad_modulos' => $cambio->tipo_nuevo === 'RAM' ? $cambio->cantidad_modulos_nuevo : null,
                    'estado' => $cambio->estado_nuevo, 'observaciones' => $cambio->observaciones_nuevas,
                ]);
                if (!$nuevo->validate() || !$nuevo->save(false)) {
                    throw new \RuntimeException('Revisa los datos del nuevo componente antes de guardar el diagnóstico.');
                }
                $cambio->componente_nuevo_id = $nuevo->id;
                $this->copiarComponenteNuevo($cambio, $nuevo);
            }
            if (!$cambio->save(false)) {
                throw new \RuntimeException('No se pudo guardar el historial de componentes.');
            }
            if ($anterior !== null && $anterior->delete() === false) {
                throw new \RuntimeException('No se pudo retirar el componente reemplazado.');
            }
        }
        return $modelo;
    }

    public function limpiarBorrador(string $token): void
    {
        $this->obtenerBorrador($token);
        Yii::$app->session->remove('mantenimiento-borrador-' . $token);
        $directorio = $this->directorioBorrador($token);
        if (is_dir($directorio)) {
            FileHelper::removeDirectory($directorio);
        }
    }

    public function limpiarArchivosPersistidosBorrador(string $token): void
    {
        $datos = $this->obtenerBorrador($token);
        foreach ($datos['_archivos_creados'] ?? [] as $ruta) {
            if (is_file($ruta)) {
                unlink($ruta);
            }
        }
        unset($datos['_archivos_creados']);
        Yii::$app->session->set('mantenimiento-borrador-' . $token, $datos);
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
            // Compatibilidad con formularios o borradores antiguos que enviaron
            // "marca_nuevo". El atributo y la columna actuales se llaman
            // "marca_nueva".
            if (array_key_exists('marca_nuevo', $fila) && !array_key_exists('marca_nueva', $fila)) {
                $fila['marca_nueva'] = $fila['marca_nuevo'];
            }
            unset($fila['marca_nuevo']);

            // No intentar asignar campos desconocidos a ActiveRecord: Yii lanza
            // una excepción y bloquea el paso al diagnóstico.
            $atributosPermitidos = array_flip($cambio->attributes());
            $fila = array_intersect_key($fila, $atributosPermitidos);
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
                . ($componente->tipo === 'RAM' && $componente->cantidad_modulos
                    ? ' · ' . $componente->cantidad_modulos . ' módulos'
                    : '')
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
        $cambio->cantidad_modulos_anterior = $componente->cantidad_modulos;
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
        $cambio->cantidad_modulos_nuevo = $componente->cantidad_modulos;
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

            if ($model->validate()) {
                $transaction = Yii::$app->db->beginTransaction();

                try {
                    if (!$model->save(false)) {
                        throw new \RuntimeException(
                            'No se pudo guardar el mantenimiento.'
                        );
                    }

                    $this->actualizarSistemaOperativoEquipo($model);
                    $transaction->commit();

                    return $this->redirect([
                        '/equipo/view',
                        'id' => $equipoId,
                    ]);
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

    private function actualizarSistemaOperativoEquipo(Mantenimiento $mantenimiento): void
    {
        if (!$mantenimiento->cambio_sistema_operativo) {
            return;
        }

        $equipo = Equipo::findOne($mantenimiento->equipo_id);
        if ($equipo === null) {
            throw new \RuntimeException(
                'No se encontró el equipo para actualizar su sistema operativo.'
            );
        }

        $equipo->sistema_operativo_actual = $mantenimiento->sistema_operativo_nuevo;
        if (!$equipo->save(false)) {
            throw new \RuntimeException(
                'No se pudo actualizar el sistema operativo del equipo.'
            );
        }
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
