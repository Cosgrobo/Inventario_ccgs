
<?php

use yii\helpers\Html;
use yii\helpers\ArrayHelper;
use yii\widgets\ActiveForm;
use app\models\Equipo;

/** @var yii\web\View $this */
/** @var app\models\Diagnostico $model */
/** @var yii\widgets\ActiveForm $form */
$tipoForzado = $tipoForzado ?? false;
$mostrarPanelBaja = $mostrarPanelBaja ?? false;
$motivoBaja = $motivoBaja ?? '';
$errorBaja = $errorBaja ?? null;
$mantenimientoBorrador = $mantenimientoBorrador ?? null;
$errorMantenimiento = $errorMantenimiento ?? null;

$equipos = ArrayHelper::map(
    Equipo::find()
        ->where(['estado_registro' => 'Activo'])
        ->orderBy(['codigo' => SORT_ASC])
        ->all(),
    'id',
    'codigo'
);

$this->registerCss(<<<'CSS'
.diagnostico-form { max-width:1100px; margin:0 auto 2rem; }
.diagnostico-form > form { padding:1.25rem; border:1px solid var(--bs-border-color); border-radius:var(--bs-border-radius-lg); background:var(--bs-body-bg); box-shadow:0 .25rem .9rem rgba(31,45,61,.045); }
.diagnostico-form .form-group { margin-bottom:1rem; }
.diagnostico-form .form-group:last-child { display:flex; flex-wrap:wrap; gap:.65rem; align-items:center; margin:1.25rem 0 0; padding-top:1rem; border-top:1px solid var(--bs-border-color); }
.diagnostico-form .alert { border-radius:var(--bs-border-radius-lg); }
@media(max-width:575.98px) { .diagnostico-form > form { padding:1rem; } .diagnostico-form .form-group:last-child .btn { width:100%; } }
CSS);
?>

<div class="diagnostico-form">

    <?php $form = ActiveForm::begin(); ?>
    <?php if ($mantenimientoBorrador !== null): ?>
        <?= Html::hiddenInput('mantenimiento_borrador', $mantenimientoBorrador) ?>
    <?php endif; ?>

    <?php if ($errorMantenimiento): ?>
        <div class="alert alert-danger"><?= Html::encode($errorMantenimiento) ?></div>
    <?php endif; ?>

    <?= $form->field($model, 'equipo_id')->dropDownList(
        $equipos,
        [
            'prompt' => 'Selecciona un equipo',
            'disabled' => $model->equipo_id !== null,
        ]
    ) ?>

    <?= $form->field($model, 'fecha')->input('date') ?>

    <?php if ($tipoForzado): ?>
        <?= $form->field($model, 'tipo')->textInput([
            'disabled' => true,
        ])->hint('Asignado automáticamente según el mantenimiento realizado.') ?>
    <?php else: ?>
        <?= $form->field($model, 'tipo')->dropDownList(
            [
                'Preventivo' => 'Preventivo',
                'Correctivo' => 'Correctivo',
                'Mixto' => 'Mixto',
                'Mejora' => 'Mejora',
                'Diagnóstico inicial' => 'Diagnóstico inicial',
            ],
            ['prompt' => 'Selecciona el tipo de diagnóstico']
        ) ?>
    <?php endif; ?>

    <?= $form->field($model, 'resultado')->dropDownList(
        [
            'Funcional' => 'Funcional',
            'Funcional con fallas' => 'Funcional con fallas',
            'No funcional' => 'No funcional',
            'Pendiente' => 'Pendiente',
        ],
        ['prompt' => 'Selecciona el resultado']
    ) ?>

    <div id="opcion-baja-equipo" class="alert alert-warning mt-3" hidden>
        <p class="mb-2">
            El resultado indica que el equipo no funciona. Si también debe retirarse administrativamente, puedes darlo de baja.
        </p>
        <?= Html::button('Dar de baja', [
            'id' => 'mostrar-formulario-baja',
            'type' => 'button',
            'class' => 'btn btn-outline-danger',
            'aria-expanded' => $mostrarPanelBaja ? 'true' : 'false',
            'aria-controls' => 'panel-confirmar-baja',
        ]) ?>

        <div id="panel-confirmar-baja" class="mt-3" <?= $mostrarPanelBaja ? '' : 'hidden' ?>>
            <label for="motivo-baja-diagnostico" class="form-label">Motivo de baja</label>
            <?= Html::textarea('motivo_baja_diagnostico', $motivoBaja, [
                'id' => 'motivo-baja-diagnostico',
                'class' => 'form-control',
                'rows' => 3,
                'placeholder' => 'Indica por qué se retira administrativamente el equipo...',
                'disabled' => !$mostrarPanelBaja,
                'required' => $mostrarPanelBaja,
            ]) ?>
            <div class="form-text">La fecha de baja se establecerá automáticamente al guardar.</div>
            <?php if ($errorBaja): ?>
                <div class="invalid-feedback d-block"><?= Html::encode($errorBaja) ?></div>
            <?php endif; ?>
            <?= Html::submitButton($mantenimientoBorrador !== null
                ? 'Guardar mantenimiento, diagnóstico y dar de baja'
                : 'Guardar diagnóstico y dar de baja', [
                'name' => 'dar_de_baja',
                'value' => '1',
                'class' => 'btn btn-danger mt-3',
            ]) ?>
        </div>
    </div>

    <?= $form->field($model, 'pruebas_realizadas')->textarea([
        'rows' => 4,
        'placeholder' => 'Describe las pruebas realizadas...',
    ]) ?>

    <?= $form->field($model, 'fallas_encontradas')->textarea([
        'rows' => 4,
        'placeholder' => 'Describe las fallas encontradas, si existen...',
    ]) ?>

    <?= $form->field($model, 'observaciones')->textarea([
        'rows' => 4,
        'placeholder' => 'Agrega observaciones adicionales...',
    ]) ?>

    <div class="form-group">
        <?= Html::submitButton(
            $mantenimientoBorrador !== null
                ? 'Guardar mantenimiento y diagnóstico'
                : 'Guardar diagnóstico',
            ['class' => 'btn btn-success']
        ) ?>

        
     <?= Html::a('Volver',
            $mantenimientoBorrador !== null
                ? ['/mantenimiento/create', 'equipo_id' => $model->equipo_id, 'borrador' => $mantenimientoBorrador]
                : ($model->mantenimiento_id !== null
                ? ['/mantenimiento/view', 'id' => $model->mantenimiento_id]
                : ['/equipo/view', 'id' => $model->equipo_id]),
            ['class' => 'btn btn-default']
        ) ?>
    </div>


    <?php ActiveForm::end(); ?>

</div>

<?php
$scriptBaja = <<<'JS'
(function () {
    const resultado = document.getElementById('diagnostico-resultado');
    const opcion = document.getElementById('opcion-baja-equipo');
    const abrir = document.getElementById('mostrar-formulario-baja');
    const panel = document.getElementById('panel-confirmar-baja');
    const motivo = document.getElementById('motivo-baja-diagnostico');
    if (!resultado || !opcion || !abrir || !panel || !motivo) {
        return;
    }

    function actualizarOpcionBaja() {
        const noFuncional = resultado.value === 'No funcional';
        opcion.hidden = !noFuncional;
        if (!noFuncional) {
            panel.hidden = true;
            motivo.disabled = true;
            motivo.required = false;
            motivo.value = '';
            abrir.setAttribute('aria-expanded', 'false');
        }
    }

    abrir.addEventListener('click', function () {
        panel.hidden = false;
        motivo.disabled = false;
        motivo.required = true;
        abrir.setAttribute('aria-expanded', 'true');
        motivo.focus();
    });
    resultado.addEventListener('change', actualizarOpcionBaja);
    actualizarOpcionBaja();
})();
JS;
$this->registerJs($scriptBaja);
?>
