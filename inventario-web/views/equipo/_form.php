<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Equipo $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="equipo-form">

    <?php $form = ActiveForm::begin([
        'options' => ['enctype' => 'multipart/form-data'],
    ]); ?>

    <div class="row g-4 align-items-start">
        <div class="col-12 col-lg-8">

    <?= $form->field($model, 'codigo')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'tipo')->dropDownList([ 'Computadora de escritorio' => 'Computadora de escritorio',
    'Laptop' => 'Laptop',
    'Servidor' => 'Servidor',
    'Cliente ligero' => 'Cliente ligero',], 
    ['prompt' => 'Selecciona el tipo de equipo']) ?>

    <?= $form->field($model, 'fabricante')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'modelo')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'numero_serie')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'ubicacion')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'sistema_operativo_actual')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'estado_general')->dropDownList([
    'Funcionando' => 'Funcionando',
    'En revisión' => 'En revisión',
    'En mantenimiento' => 'En mantenimiento',
    'Fuera de servicio' => 'Fuera de servicio',],
    ['prompt' => 'Selecciona el estado']) ?>

    <?= $form->field($model, 'estado_registro')->dropDownList([
        'Activo' => 'Activo',
        'Dado de baja' => 'Dado de baja',
        ], [
        'id' => 'estado-registro',
        'prompt' => 'Selecciona la situación',]) 
    ?>

    <?= $form->field($model, 'observaciones')->textarea(['rows' => 6]) ?>


   <div id="seccion-baja" style="display: none;" disabled>
    <?= $form->field($model, 'fecha_baja')->textInput([
        'type' => 'date',
        'readonly' => true,
    ]) ?>

    <?= $form->field($model, 'motivo_baja')->textarea([
        'rows' => 4,
    ]) ?>

    </div>

        </div>

        <aside class="col-12 col-lg-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <h2 class="h5 mb-3">Foto del equipo</h2>

                    <?php if ($model->foto_perfil): ?>
                        <?= Html::img(Yii::getAlias('@web/' . $model->foto_perfil), [
                            'id' => 'vista-previa-foto-equipo',
                'class' => 'equipo-detalle-foto mb-3 mx-auto',
                            'alt' => 'Foto actual del equipo',
                        ]) ?>
                    <?php else: ?>
            <div id="marco-foto-equipo" class="equipo-detalle-foto equipo-detalle-foto-vacia mb-3 mx-auto" aria-hidden="true">
                            &#128187;
                        </div>
                        <?= Html::img('', [
                            'id' => 'vista-previa-foto-equipo',
                'class' => 'equipo-detalle-foto mb-3 mx-auto d-none',
                            'alt' => 'Vista previa de la foto del equipo',
                        ]) ?>
                    <?php endif; ?>

                    <?= $form->field($model, 'fotoArchivo')->fileInput([
                        'accept' => '.jpg,.jpeg,.png,image/jpeg,image/png',
                        'capture' => 'environment',
                        'id' => 'equipo-fotoarchivo',
                    ])->hint('Foto JPG o PNG. Tamaño máximo: 5 MB.' . ($model->isNewRecord ? ' Obligatoria para registrar el equipo.' : ' Deja vacío para conservar la foto actual.')) ?>

                    <button type="button" id="abrir-camara-equipo" class="btn btn-outline-primary w-100">
                        Tomar foto con la cámara
                    </button>

                    <div id="captura-camara-equipo" class="mt-3 d-none">
                        <video id="video-camara-equipo" class="equipo-camera-preview" autoplay playsinline></video>
                        <div class="mt-2 d-flex gap-2 justify-content-center">
                            <button type="button" id="capturar-foto-equipo" class="btn btn-primary">
                                Capturar foto
                            </button>
                            <button type="button" id="cerrar-camara-equipo" class="btn btn-outline-secondary">
                                Cerrar cámara
                            </button>
                        </div>
                    </div>
                    <div id="error-camara-equipo" class="text-danger mt-2" role="alert"></div>
                </div>
            </div>
        </aside>
    </div>

    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>


    <?php
    $script = <<<'JS'
    function actualizarSeccionBaja() {
        const estado = document.getElementById('estado-registro');
        const seccion = document.getElementById('seccion-baja');

        if (!estado || !seccion) {
            return;
        }

        const mostrar = estado.value === 'Dado de baja';

        seccion.style.display = mostrar ? 'block' : 'none';

        const fechaBaja = document.getElementById('equipo-fecha_baja');
        if (mostrar && fechaBaja && !fechaBaja.value) {
            const hoy = new Date();
            const mes = String(hoy.getMonth() + 1).padStart(2, '0');
            const dia = String(hoy.getDate()).padStart(2, '0');
            fechaBaja.value = hoy.getFullYear() + '-' + mes + '-' + dia;
        }

        seccion.querySelectorAll('input, textarea, select').forEach(function (campo) {
            campo.disabled = !mostrar;
        });
    }

    document.getElementById('estado-registro')
        ?.addEventListener('change', actualizarSeccionBaja);

    actualizarSeccionBaja();
    JS;

    $this->registerJs($script);
    ?>

    <?php
    $previewScript = <<<'JS'
    (function () {
        const input = document.getElementById('equipo-fotoarchivo');
        const preview = document.getElementById('vista-previa-foto-equipo');
        const marco = document.getElementById('marco-foto-equipo');
        const abrir = document.getElementById('abrir-camara-equipo');
        const captura = document.getElementById('captura-camara-equipo');
        const video = document.getElementById('video-camara-equipo');
        const botonCapturar = document.getElementById('capturar-foto-equipo');
        const cerrar = document.getElementById('cerrar-camara-equipo');
        const mensaje = document.getElementById('error-camara-equipo');
        const formulario = input ? input.closest('form') : null;
        let flujoCamara = null;
        let urlPrevia = null;

        if (!input || !preview) {
            return;
        }

        function mostrarFoto(archivo) {
            if (urlPrevia) {
                URL.revokeObjectURL(urlPrevia);
            }
            urlPrevia = URL.createObjectURL(archivo);
            preview.src = urlPrevia;
            preview.classList.remove('d-none');
            if (marco) {
                marco.classList.add('d-none');
            }
        }

        function detenerCamara() {
            if (flujoCamara) {
                flujoCamara.getTracks().forEach(function (pista) {
                    pista.stop();
                });
                flujoCamara = null;
            }
            video.srcObject = null;
            captura.classList.add('d-none');
        }

        input.addEventListener('change', function () {
            const archivo = input.files && input.files[0];
            if (!archivo) {
                return;
            }
            mensaje.textContent = '';
            mostrarFoto(archivo);
        });

        abrir.addEventListener('click', async function () {
            mensaje.textContent = '';
            if (!window.isSecureContext) {
                mensaje.textContent = 'El navegador solo permite usar la cámara en una dirección segura. Abre el sitio con HTTPS o desde localhost.';
                return;
            }

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                mensaje.textContent = 'Este navegador no permite abrir la cámara aquí. Puedes usar el selector de foto.';
                return;
            }

            try {
                flujoCamara = await navigator.mediaDevices.getUserMedia({
                    audio: false,
                    video: { facingMode: { ideal: 'environment' } }
                });
                video.srcObject = flujoCamara;
                captura.classList.remove('d-none');
                await video.play();
            } catch (error) {
                detenerCamara();
                if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError') {
                    mensaje.textContent = 'El acceso a la cámara está bloqueado para este sitio o en la configuración del sistema. Permite la cámara desde el icono junto a la dirección del sitio, recarga la página e inténtalo otra vez.';
                } else if (error.name === 'NotFoundError' || error.name === 'DevicesNotFoundError') {
                    mensaje.textContent = 'No se encontró una cámara disponible en este dispositivo.';
                } else if (error.name === 'NotReadableError' || error.name === 'TrackStartError') {
                    mensaje.textContent = 'La cámara está ocupada o no se pudo iniciar. Cierra otras aplicaciones que la estén usando e inténtalo de nuevo.';
                } else if (error.name === 'SecurityError') {
                    mensaje.textContent = 'El navegador bloqueó la cámara por seguridad. Abre el sitio con HTTPS o desde localhost.';
                } else {
                    mensaje.textContent = 'No se pudo abrir la cámara (' + error.name + '). Revisa los permisos del sitio o selecciona una foto.';
                }
            }
        });

        botonCapturar.addEventListener('click', function () {
            if (!video.videoWidth || !video.videoHeight) {
                mensaje.textContent = 'La cámara todavía no está lista. Inténtalo de nuevo.';
                return;
            }

            const limite = 1600;
            const escala = Math.min(1, limite / Math.max(video.videoWidth, video.videoHeight));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(video.videoWidth * escala);
            canvas.height = Math.round(video.videoHeight * escala);
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

            canvas.toBlob(function (blob) {
                if (!blob) {
                    mensaje.textContent = 'No se pudo preparar la foto. Inténtalo de nuevo.';
                    return;
                }

                if (typeof DataTransfer === 'undefined') {
                    mensaje.textContent = 'No se pudo adjuntar la foto automáticamente. Usa el selector de archivos.';
                    return;
                }

                const archivo = new File([blob], 'foto-equipo.jpg', { type: 'image/jpeg' });
                const transferencia = new DataTransfer();
                transferencia.items.add(archivo);
                input.files = transferencia.files;
                input.dispatchEvent(new Event('change', { bubbles: true }));
                detenerCamara();
            }, 'image/jpeg', 0.85);
        });

        cerrar.addEventListener('click', detenerCamara);
        if (formulario) {
            formulario.addEventListener('submit', detenerCamara);
        }
        window.addEventListener('pagehide', detenerCamara);
    })();
    JS;
    $this->registerJs($previewScript);
    ?>


</div>
