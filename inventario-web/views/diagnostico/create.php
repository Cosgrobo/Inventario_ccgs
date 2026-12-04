<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Diagnostico $model */

$this->title = 'Registrar diagnóstico';
$this->params['breadcrumbs'][] = ['label' => 'Diagnósticos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="diagnostico-create">

    <header class="mb-4">
        <h1><?= Html::encode($this->title) ?></h1>
        <p class="lead text-muted">Registra el resultado de la evaluación del equipo.</p>
    </header>

    <?= $this->render('_form', [
        'model' => $model,
        'tipoForzado' => $tipoForzado,
        'mostrarPanelBaja' => $mostrarPanelBaja ?? false,
        'motivoBaja' => $motivoBaja ?? '',
        'errorBaja' => $errorBaja ?? null,
        'mantenimientoBorrador' => $mantenimientoBorrador ?? null,
        'errorMantenimiento' => $errorMantenimiento ?? null,
    ]) ?>
    
</div>
