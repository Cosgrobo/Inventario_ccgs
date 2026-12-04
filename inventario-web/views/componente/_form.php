<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Componente $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="componente-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'equipo_id')->textInput() ?>

    <?= $form->field($model, 'tipo')->textInput([
        'maxlength' => true,
        'class' => 'form-control tipo-componente-individual',
    ]) ?>

    <?= $form->field($model, 'marca')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'modelo')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'numero_serie')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'capacidad')->textInput(['maxlength' => true]) ?>

    <div class="campo-modulos-ram" <?= $model->tipo === 'RAM' ? '' : 'hidden' ?>>
        <?= $form->field($model, 'cantidad_modulos')->input('number', [
            'min' => 1,
            'step' => 1,
            'class' => 'form-control ram-modules-input',
            'placeholder' => 'Ej. 4',
            'required' => $model->tipo === 'RAM',
        ])->hint('Ejemplo: 4 módulos de 2 GB.') ?>
    </div>

    <?= $form->field($model, 'estado')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'observaciones')->textarea(['rows' => 6]) ?>

    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>

        <?= Html::a('Volver al equipo',
            ['/equipo/view', 'id' => $model->equipo_id],
            ['class' => 'btn btn-default']
        ) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
<?php
$this->registerJs(<<<'JS'
(function () {
    const tipo = document.querySelector('.tipo-componente-individual');
    const grupo = document.querySelector('.componente-form .campo-modulos-ram');
    const cantidad = document.querySelector('.componente-form .ram-modules-input');
    if (!tipo || !grupo || !cantidad) return;

    function actualizarCampo() {
        const esRam = tipo.value.trim().toUpperCase() === 'RAM';
        grupo.hidden = !esRam;
        cantidad.required = esRam;
        if (!esRam) cantidad.value = '';
    }

    tipo.addEventListener('input', actualizarCampo);
    tipo.addEventListener('change', actualizarCampo);
    actualizarCampo();
})();
JS);
?>
