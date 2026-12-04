<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Mantenimiento $model */

$this->title = 'Editar mantenimiento #' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Mantenimientos'];
$this->params['breadcrumbs'][] = ['label' => $model->id];
    $this->params['breadcrumbs'][] = 'Editar';
?>
<div class="mantenimiento-update">

    <header class="mb-4">
        <h1><?= Html::encode($this->title) ?></h1>
        <p class="lead text-muted">Actualiza la información registrada del mantenimiento.</p>
    </header>

    <?= $this->render('_form', [
        'model' => $model,
        'capturarCambios' => false,
        'datosClasificacionBloqueados' => $datosClasificacionBloqueados ?? false,
    ]) ?>

</div>
