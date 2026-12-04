<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Mantenimiento $model */

$this->title = 'Registrar mantenimiento';
$this->params['breadcrumbs'][] = ['label' => 'Mantenimientos'];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="mantenimiento-create">

    <header class="mb-4">
        <h1><?= Html::encode($this->title) ?></h1>
        <p class="lead text-muted">Registra los trabajos realizados, los cambios de componentes y las evidencias del equipo.</p>
    </header>

    <?= $this->render('_form', [
        'model' => $model,
        'cambios' => $cambios,
        'componentesDisponibles' => $componentesDisponibles,
        'capturarCambios' => $capturarCambios,
        'hayCambiosComponentes' => $hayCambiosComponentes ?? false,
        'borrador' => $borrador ?? null,
    ]) ?>

</div>
