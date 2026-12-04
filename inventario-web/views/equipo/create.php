<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Equipo $model */

$this->title = 'Registrar equipo';
$this->params['breadcrumbs'][] = ['label' => 'Equipos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="equipo-create">

    <h1><?= Html::encode($this->title) ?></h1>
    <p class="lead text-muted">Completa los datos de identificación y agrega una foto para reconocerlo fácilmente.</p>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
