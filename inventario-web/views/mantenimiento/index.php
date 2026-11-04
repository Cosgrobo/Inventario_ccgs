<?php

use app\models\Mantenimiento;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\MantenimientoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Mantenimientos';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="mantenimiento-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Create Mantenimiento', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id',
            'equipo_id',
            'fecha',
            'tipo',
            [
                'attribute' => 'incluyo_mejora',
                'label' => 'Mejora adicional',
                'value' => static fn (Mantenimiento $model) => $model->incluyo_mejora ? 'Sí' : 'No',
            ],
            [
                'attribute' => 'verifico_funcionamiento',
                'label' => 'Funcionamiento verificado',
                'value' => static fn (Mantenimiento $model) => $model->verifico_funcionamiento ? 'Sí' : 'No',
            ],
            'descripcion:ntext',
            //'resultado:ntext',
            //'pendientes:ntext',
            [
                'class' => ActionColumn::className(),
                'urlCreator' => function ($action, Mantenimiento $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                 }
            ],
        ],
    ]); ?>


</div>
