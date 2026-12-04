<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Equipo $model */
/** @var yii\widgets\ActiveForm $form */

$this->registerCss(<<<'CSS'
.equipo-form-page { max-width: 1180px; margin: 0 auto 2rem; }
.equipo-form-section {
    overflow: hidden;
    border: 1px solid var(--bs-border-color);
    border-radius: var(--bs-border-radius-lg);
    box-shadow: 0 .25rem .9rem rgba(31, 45, 61, .045);
}
.equipo-form-section > .card-header {
    padding: 1rem 1.25rem;
    border-bottom: 1px solid var(--bs-border-color);
    background: linear-gradient(110deg, var(--bs-body-bg), var(--bs-tertiary-bg));
}
.equipo-form-section > .card-header h2 { margin: 0; font-size: 1.1rem; font-weight: 650; }
.equipo-form-section > .card-body { padding: 1.25rem; }
.equipo-foto-card { position: sticky; top: 5.5rem; }
.equipo-file-picker {
    display: flex;
    min-width: 0;
    align-items: center;
    flex-wrap: wrap;
    gap: .65rem;
    margin-bottom: .4rem;
    text-align: left;
}
.equipo-file-picker .btn { flex: 1 1 auto; }
.equipo-file-field { position: relative; margin: 0 !important; }
.equipo-file-input {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    padding: 0 !important;
    margin: -1px !important;
    overflow: hidden !important;
    clip: rect(0, 0, 0, 0) !important;
    white-space: nowrap !important;
    border: 0 !important;
}
.equipo-file-field:focus-within + .equipo-file-picker .equipo-file-label {
    outline: 3px solid var(--bs-focus-ring-color);
    outline-offset: 2px;
}
.equipo-file-name {
    min-width: 0;
    max-width: 100%;
    flex: 1 1 9rem;
    overflow-wrap: anywhere;
    word-break: break-word;
    white-space: normal;
    color: var(--bs-secondary-color);
    font-size: .9rem;
}
.equipo-file-help { display: block; text-align: left; }
.equipo-form-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-top: 1.25rem;
}
@media (max-width: 991.98px) { .equipo-foto-card { position: static; } }
@media (max-width: 575.98px) {
    .equipo-form-section > .card-body { padding: 1rem; }
    .equipo-form-actions { align-items: stretch; flex-direction: column; }
    .equipo-form-actions .btn { width: 100%; }
}
CSS);
?>

<div class="equipo-form equipo-form-page">

    <?php $form = ActiveForm::begin([
        'options' => ['enctype' => 'multipart/form-data'],
    ]); ?>

    <?= $form->errorSummary($model, [
        'class' => 'alert alert-danger',
        'header' => 'No se pudo guardar el equipo. Revisa estos datos:',
    ]) ?>

    <div class="row g-4 align-items-start">
        <div class="col-12 col-lg-8">

            <section class="card equipo-form-section">
                <div class="card-header">
                    <h2>1. Información del equipo</h2>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <?= $form->field($model, 'codigo')->textInput([
                                'maxlength' => true,
                                'placeholder' => 'Ej. EQ-001',
                            ]) ?>
                        </div>
                        <div class="col-12 col-md-6">
                            <?= $form->field($model, 'tipo')->dropDownList([
                                'Computadora de escritorio' => 'Computadora de escritorio',
                                'Laptop' => 'Laptop',
                                'Servidor' => 'Servidor',
                                'Cliente ligero' => 'Cliente ligero',
                            ], ['prompt' => 'Selecciona el tipo de equipo']) ?>
                        </div>
                        <div class="col-12 col-md-6">
                            <?= $form->field($model, 'fabricante')->textInput([
                                'maxlength' => true,
                                'placeholder' => 'Ej. Dell, Lenovo, HP',
                            ]) ?>
                        </div>
                        <div class="col-12 col-md-6">
                            <?= $form->field($model, 'modelo')->textInput(['maxlength' => true]) ?>
                        </div>
                        <div class="col-12 col-md-6">
                            <?= $form->field($model, 'numero_serie')->textInput(['maxlength' => true]) ?>
                        </div>
                        <div class="col-12 col-md-6">
                            <?= $form->field($model, 'ubicacion')->textInput([
                                'maxlength' => true,
                                'placeholder' => 'Área o espacio físico',
                            ]) ?>
                        </div>
                        <div class="col-12">
                            <?= $form->field($model, 'sistema_operativo_actual')->textInput([
                                'maxlength' => true,
                                'placeholder' => 'Ej. Windows 11, Ubuntu 24.04',
                            ]) ?>
                        </div>
                        <?php if (!$model->isNewRecord): ?>
                            <div class="col-12 col-md-6">
                                <?= $form->field($model, 'estado_general')->dropDownList([
                                    'Funcionando' => 'Funcionando',
                                    'En revisión' => 'En revisión',
                                    'En mantenimiento' => 'En mantenimiento',
                                    'Fuera de servicio' => 'Fuera de servicio',
                                ], ['prompt' => 'Selecciona el estado']) ?>
                            </div>
                        <?php endif; ?>
                        <div class="col-12">
                            <?= $form->field($model, 'observaciones')->textarea([
                                'rows' => 4,
                                'placeholder' => 'Agrega detalles que ayuden a identificar o localizar el equipo...',
                            ]) ?>
                        </div>
                    </div>
                </div>
            </section>

        </div>

        <aside class="col-12 col-lg-4">
            <section class="card equipo-form-section equipo-foto-card">
                <div class="card-header">
                    <h2>2. Foto del equipo</h2>
                </div>
                <div class="card-body text-center">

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

                    <?= $form->field($model, 'fotoArchivo', [
                        'options' => ['class' => 'equipo-file-field'],
                    ])->fileInput([
                        'accept' => '.jpg,.jpeg,.png,image/jpeg,image/png',
                        'capture' => 'environment',
                        'id' => 'equipo-fotoarchivo',
                        'class' => 'equipo-file-input',
                        'aria-label' => 'Seleccionar foto del equipo',
                    ])->label(false)->hint(false) ?>
                    <div class="equipo-file-picker">
                        <?= Html::label('Elegir foto', 'equipo-fotoarchivo', [
                            'class' => 'btn btn-outline-primary equipo-file-label mb-0',
                        ]) ?>
                        <button type="button" id="abrir-camara-equipo" class="btn btn-outline-primary">
                            Tomar foto con la cámara
                        </button>
                    </div>
                    <span id="nombre-foto-equipo" class="equipo-file-name d-block mb-2" aria-live="polite">
                        <?= $model->isNewRecord
                            ? 'No se ha seleccionado ninguna foto'
                            : 'No se ha seleccionado una foto nueva' ?>
                    </span>
                    <small class="equipo-file-help text-muted mb-3">
                        Foto JPG o PNG. Tamaño máximo: 5 MB.<?= $model->isNewRecord ? ' Obligatoria para registrar el equipo.' : ' Deja vacío para conservar la foto actual.' ?>
                    </small>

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
            </section>
        </aside>
    </div>

    <div class="equipo-form-actions">
        <?= Html::submitButton($model->isNewRecord ? 'Guardar equipo' : 'Guardar cambios', [
            'class' => 'btn btn-success btn-lg',
        ]) ?>
        <?= Html::a(
            $model->isNewRecord ? 'Volver a equipos' : 'Cancelar',
            $model->isNewRecord ? ['/equipo/index'] : ['/equipo/view', 'id' => $model->id],
            ['class' => 'btn btn-outline-secondary']
        ) ?>
    </div>

    <?php ActiveForm::end(); ?>


    <?php
    $previewScript = <<<'JS'
    (function () {
        const input = document.getElementById('equipo-fotoarchivo');
        const preview = document.getElementById('vista-previa-foto-equipo');
        const nombreFoto = document.getElementById('nombre-foto-equipo');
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
            if (nombreFoto) {
                nombreFoto.textContent = archivo.name;
                nombreFoto.title = archivo.name;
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
