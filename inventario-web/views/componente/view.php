<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Componente $model */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Componentes'];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="componente-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Update', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Delete', ['delete', 'id' => $model->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => 'Are you sure you want to delete this item?',
                'method' => 'post',
            ],
        ]) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            'equipo_id',
            'tipo',
            'marca',
            'modelo',
            'numero_serie',
            [
                'attribute' => 'capacidad',
                'format' => 'raw',
                'value' => Html::encode($model->capacidad ?? '')
                    . ($model->tipo === 'RAM' && $model->cantidad_modulos
                        ? Html::tag('div', Html::encode($model->cantidad_modulos) . ' módulos', ['class' => 'small text-muted'])
                        : ''),
            ],
            'estado',
            'observaciones:ntext',
        ],
    ]) ?>

</div>
