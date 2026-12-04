<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Diagnostico $model */

$this->title = 'Editar diagnóstico #' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Diagnósticos', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
    $this->params['breadcrumbs'][] = 'Editar';
?>
<div class="diagnostico-update">

    <header class="mb-4">
        <h1><?= Html::encode($this->title) ?></h1>
        <p class="lead text-muted">Actualiza la evaluación y el resultado registrado para el equipo.</p>
    </header>

    <?= $this->render('_form', [
        'model' => $model,
        'tipoForzado' => $tipoForzado ?? false,
        'mostrarPanelBaja' => $mostrarPanelBaja ?? false,
        'motivoBaja' => $motivoBaja ?? '',
        'errorBaja' => $errorBaja ?? null,
    ]) ?>

</div>
