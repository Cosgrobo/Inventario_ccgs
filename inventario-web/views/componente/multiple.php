
<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Equipo $equipo */
/** @var app\models\Componente[] $componentes */

$modoEdicion = $modoEdicion ?? false;
$this->title = ($modoEdicion ? 'Administrar componentes: ' : 'Inventario de componentes: ')
    . $equipo->codigo;
$this->params['breadcrumbs'][] = [
    'label' => 'Equipos',
    'url' => ['/equipo/index'],
];
$this->params['breadcrumbs'][] = [
    'label' => $equipo->codigo,
    'url' => ['/equipo/view', 'id' => $equipo->id],
];
$this->params['breadcrumbs'][] = $this->title;
$this->registerCss(<<<'CSS'
.componente-multiple { width:100%; max-width:1120px; margin:0 auto 2rem; }
.componente-page-header { margin-bottom:1.25rem; }
.componente-page-header h1 { margin:0; font-size:clamp(1.65rem,3vw,2.15rem); font-weight:700; letter-spacing:-.025em; }
.componente-page-subtitle { margin:.45rem 0 0; color:var(--bs-secondary-color); }
.equipo-context-card,.componente-entry-card { overflow:hidden; border:1px solid var(--bs-border-color); border-radius:var(--bs-border-radius-lg); background:var(--bs-body-bg); box-shadow:0 .25rem .9rem rgba(31,45,61,.045); }
.equipo-context-card .card-body { display:flex; align-items:center; gap:.9rem; padding:1rem 1.25rem; }
.equipo-context-mark { display:inline-flex; width:2.6rem; height:2.6rem; flex:0 0 auto; align-items:center; justify-content:center; border-radius:.75rem; background:var(--bs-tertiary-bg); font-size:1.3rem; }
.equipo-context-label { color:var(--bs-secondary-color); font-size:.8rem; }
.equipo-context-code { font-weight:700; }
.equipo-context-meta { color:var(--bs-secondary-color); font-size:.9rem; }
.componente-entry-card { margin-bottom:1rem; }
.componente-entry-card > .card-header { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:.9rem 1.15rem; border-bottom:1px solid var(--bs-border-color); background:linear-gradient(110deg,var(--bs-body-bg),var(--bs-tertiary-bg)); }
.componente-entry-card > .card-header h2 { margin:0; font-size:1.05rem; font-weight:650; }
.componente-entry-card > .card-body { padding:1.15rem; }
.componente-entry-card .form-group { margin-bottom:.25rem; }
.componente-error-resumen { margin-bottom:1rem; }
.componente-error-resumen:focus { outline:3px solid rgba(220,53,69,.25); outline-offset:2px; }
.componente-error-resumen ul { margin:.4rem 0 0; padding-left:1.25rem; }
.componente-error-resumen li + li { margin-top:.2rem; }
.componente-form-actions { display:flex; flex-wrap:wrap; align-items:center; gap:.65rem; margin-top:1.25rem; padding-top:1rem; border-top:1px solid var(--bs-border-color); }
.btn-componente-save { color:#d94717; border:1px solid #f05a28; font-weight:600; }
.btn-componente-save:hover,.btn-componente-save:focus-visible { color:#fff; border-color:#f05a28; background:#f05a28; box-shadow:0 0 0 .2rem rgba(255,202,40,.32); }
[data-bs-theme="dark"] .btn-componente-save { color:#ff9a73; border-color:#ff7040; }
[data-bs-theme="dark"] .btn-componente-save:hover,[data-bs-theme="dark"] .btn-componente-save:focus-visible { color:#fff; border-color:#ff7040; background:#c84417; box-shadow:0 0 0 .2rem rgba(255,211,79,.3); }
@media(max-width:575.98px) {
    .equipo-context-card .card-body { align-items:flex-start; padding:1rem; }
    .componente-entry-card > .card-header { align-items:flex-start; }
    .componente-entry-card > .card-body { padding:1rem; }
    .componente-form-actions { align-items:stretch; flex-direction:column; }
    .componente-form-actions .btn { width:100%; }
}
CSS);

$tipos = [
    'RAM' => 'RAM',
    'Disco duro' => 'Disco duro',
    'Disco SSD' => 'Disco SSD',
    'Fuente de poder' => 'Fuente de poder',
    'Tarjeta madre' => 'Tarjeta madre',
    'Procesador' => 'Procesador',
    'Tarjeta gráfica' => 'Tarjeta gráfica',
    'Tarjeta de red' => 'Tarjeta de red',
    'Ventilador' => 'Ventilador',
    'Otro' => 'Otro',
];

$estados = [
    'Funcionando' => 'Funcionando',
    'En revisión' => 'En revisión',
    'En mantenimiento' => 'En mantenimiento',
    'Fuera de servicio' => 'Fuera de servicio',
];
?>

<div class="componente-multiple">

    <header class="componente-page-header">
        <h1><?= Html::encode($this->title) ?></h1>
        <p class="componente-page-subtitle">
            <?= $modoEdicion
                ? 'Los componentes actuales están precargados. Actualiza sus datos o agrega nuevos.'
                : 'Registra los componentes identificados. Los datos que aún desconozcas pueden quedar vacíos.' ?>
        </p>
    </header>

    <section class="card equipo-context-card mb-4">
        <div class="card-body">
            <span class="equipo-context-mark" aria-hidden="true">▣</span>
            <div>
                <div class="equipo-context-label">Componentes del equipo</div>
                <div class="equipo-context-code"><?= Html::encode($equipo->codigo) ?></div>
                <div class="equipo-context-meta">
                    <?= Html::encode($equipo->modelo ?? 'Modelo no especificado') ?>
                    <?php if ($equipo->numero_serie): ?>
                        · Serie <?= Html::encode($equipo->numero_serie) ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <?php $form = ActiveForm::begin([
        'enableClientValidation' => false,
    ]); ?>

    <?= $form->errorSummary($componentes, [
        'id' => 'errores-componentes',
        'tabindex' => '-1',
        'class' => 'alert alert-danger componente-error-resumen',
        'header' => '<strong>No se pudieron guardar los componentes.</strong> Revisa lo que hace falta:',
    ]) ?>

    <div id="lista-componentes">

        <?php foreach ($componentes as $i => $componente): ?>

            <section class="fila-componente card componente-entry-card">

                <?= Html::activeHiddenInput($componente, "[$i]id") ?>

                <div class="card-header">
                    <h2>Componente <?= $i + 1 ?></h2>
                    <button type="button"
                            class="btn btn-sm btn-outline-danger quitar-fila">
                        Quitar componente
                    </button>
                </div>

                <div class="card-body">
                    <div class="row g-3">
                <div class="col-12 col-md-6">
                <?= $form->field($componente, "[$i]tipo")
                    ->dropDownList($tipos, [
                        'prompt' => 'Selecciona el tipo',
                        'class' => 'form-select tipo-componente',
                    ]) ?>
                </div>

                <div class="col-12 col-md-6">
                <?= $form->field($componente, "[$i]marca")
                    ->textInput(['maxlength' => true]) ?>
                </div>

                <div class="col-12 col-md-6">
                <?= $form->field($componente, "[$i]modelo")
                    ->textInput(['maxlength' => true]) ?>
                </div>

                <div class="col-12 col-md-6">
                <?= $form->field($componente, "[$i]numero_serie")
                    ->textInput(['maxlength' => true]) ?>
                </div>

                <div class="col-12 col-md-6">
                <?= $form->field($componente, "[$i]capacidad")
                    ->textInput(['maxlength' => true]) ?>
                </div>

                <div class="col-12 col-md-6 campo-modulos-ram" <?= $componente->tipo === 'RAM' ? '' : 'hidden' ?>>
                    <?= $form->field($componente, "[$i]cantidad_modulos")->input('number', [
                        'min' => 1,
                        'step' => 1,
                        'class' => 'form-control ram-modules-input',
                        'placeholder' => 'Ej. 4',
                    ])->hint('Ejemplo: 4 módulos de 2 GB.') ?>
                </div>

                <div class="col-12 col-md-6">
                <?= $form->field($componente, "[$i]estado")
                    ->dropDownList($estados, [
                        'prompt' => 'Selecciona el estado',
                    ]) ?>
                </div>

                <div class="col-12">
                <?= $form->field($componente, "[$i]observaciones")
                    ->textarea(['rows' => 2]) ?>
                </div>
                    </div>
                </div>

            </section>

        <?php endforeach; ?>

    </div>

    <div class="componente-form-actions">
        <button type="button" id="agregar-fila" class="btn btn-outline-primary">
            + Agregar otro componente
        </button>
        <?= Html::submitButton($modoEdicion ? 'Guardar cambios' : 'Guardar componentes', [
            'class' => 'btn btn-componente-save',
        ]) ?>

        <?= Html::a('Volver al equipo', [
            '/equipo/view',
            'id' => $equipo->id,
        ], [
            'class' => 'btn btn-outline-secondary',
        ]) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<?php
$tiposJson = json_encode(
    $tipos,
    JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT
);

$estadosJson = json_encode(
    $estados,
    JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT
);



$script = <<<'JS'
const resumenErrores = document.getElementById('errores-componentes');
if (resumenErrores && resumenErrores.querySelector('li')) {
    window.setTimeout(function () {
        resumenErrores.scrollIntoView({ behavior: 'smooth', block: 'center' });
        resumenErrores.focus({ preventScroll: true });
    }, 0);
}

let siguienteFila = document.querySelectorAll(
    '#lista-componentes .fila-componente'
).length;

const contenedor = document.getElementById('lista-componentes');
const botonAgregar = document.getElementById('agregar-fila');

if (contenedor && botonAgregar) {
    function actualizarCampoModulos(fila) {
        const tipo = fila.querySelector('.tipo-componente');
        const grupo = fila.querySelector('.campo-modulos-ram');
        const cantidad = fila.querySelector('.ram-modules-input');
        if (!tipo || !grupo || !cantidad) return;

        const esRam = tipo.value === 'RAM';
        grupo.hidden = !esRam;
        // La validación se muestra después del envío en el resumen rojo,
        // también para las filas dinámicas y los campos que empiezan ocultos.
        cantidad.required = false;
        if (!esRam) cantidad.value = '';
    }

    contenedor.querySelectorAll('.fila-componente').forEach(actualizarCampoModulos);

    contenedor.addEventListener('change', function (evento) {
        if (evento.target.classList.contains('tipo-componente')) {
            actualizarCampoModulos(evento.target.closest('.fila-componente'));
        }
    });

    botonAgregar.addEventListener('click', function () {
        const original = contenedor.querySelector('.fila-componente');

        if (!original) {
            return;
        }

        const nuevaFila = original.cloneNode(true);
        const indice = siguienteFila++;

        nuevaFila.querySelectorAll('input, select, textarea').forEach(function (campo) {
            campo.name = campo.name.replace(
                /Componente\[\d+\]/,
                'Componente[' + indice + ']'
            );

            campo.id = campo.id.replace(
                /componente-\d+-/,
                'componente-' + indice + '-'
            );

            campo.value = '';

            campo.classList.remove('is-valid', 'is-invalid');
        });

        nuevaFila.querySelectorAll('label').forEach(function (etiqueta) {
            if (etiqueta.htmlFor) {
                etiqueta.htmlFor = etiqueta.htmlFor.replace(
                    /componente-\d+-/,
                    'componente-' + indice + '-'
                );
            }
        });

        const titulo = nuevaFila.querySelector('.card-header h2');

        if (titulo) {
            titulo.textContent = 'Componente ' + (indice + 1);
        }

        contenedor.appendChild(nuevaFila);
        actualizarCampoModulos(nuevaFila);
    });

    contenedor.addEventListener('click', function (evento) {
        const botonQuitar = evento.target.closest('.quitar-fila');

        if (!botonQuitar) {
            return;
        }

        const filas = contenedor.querySelectorAll('.fila-componente');

        if (filas.length > 1) {
            botonQuitar.closest('.fila-componente').remove();
        }
    });
}
JS;

$this->registerJs($script);
?>

