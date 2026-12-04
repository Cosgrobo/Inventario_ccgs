<?php

use app\models\Diagnostico;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\DiagnosticoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$soloPendientes = $soloPendientes ?? false;
$this->title = $soloPendientes ? 'Diagnósticos con resultado pendiente' : 'Diagnósticos';
$this->params['breadcrumbs'][] = $this->title;
$this->registerCss(<<<'CSS'
.diagnostico-index { max-width:1440px; margin:0 auto 2rem; }
.operacion-index-header { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; margin-bottom:1.5rem; }
.operacion-index-header h1 { margin:0; font-size:clamp(1.65rem,3vw,2.15rem); font-weight:700; letter-spacing:-.025em; }
.operacion-index-subtitle { margin:.4rem 0 0; color:var(--bs-secondary-color); }
.operacion-index-actions { display:flex; flex-wrap:wrap; gap:.65rem; }
.operacion-index-card { overflow:hidden; border:1px solid var(--bs-border-color); border-radius:var(--bs-border-radius-lg); background:var(--bs-body-bg); box-shadow:0 .25rem .9rem rgba(31,45,61,.045); }
.operacion-index-card .grid-view { overflow-x:auto; }
.operacion-index-card table { min-width:850px; margin-bottom:0; }
.operacion-index-card thead th { padding:.9rem .85rem; border-bottom-width:1px; background:var(--bs-tertiary-bg); color:var(--bs-secondary-color); font-size:.78rem; font-weight:700; letter-spacing:.045em; text-transform:uppercase; white-space:nowrap; }
.operacion-index-card tbody td { padding:.85rem; vertical-align:middle; }
.operacion-index-card .filters input,.operacion-index-card .filters select { min-width:7rem; font-size:.875rem; }
.operacion-index-card .summary { padding:.85rem 1rem; color:var(--bs-secondary-color); font-size:.9rem; }
.operacion-index-card .pagination { margin:0 1rem 1rem; }
@media(max-width:767.98px) { .operacion-index-header { align-items:stretch; flex-direction:column; } .operacion-index-actions .btn { flex:1 1 auto; } }
CSS);
?>
<div class="diagnostico-index">

    <header class="operacion-index-header">
        <div>
            <h1><?= Html::encode($this->title) ?></h1>
            <p class="operacion-index-subtitle">
                <?= $soloPendientes
                    ? 'Revisa los diagnósticos que aún necesitan un resultado.'
                    : 'Consulta los resultados y el historial de evaluación de los equipos.' ?>
            </p>
        </div>
        <div class="operacion-index-actions">
            <?php if ($soloPendientes): ?>
                <?= Html::a('Ver todos los diagnósticos', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
            <?php endif; ?>
        </div>
    </header>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <section class="operacion-index-card">
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'tableOptions' => ['class' => 'table table-hover align-middle'],
        'summaryOptions' => ['class' => 'summary'],
        'emptyText' => $soloPendientes
            ? 'No hay diagnósticos con resultado pendiente.'
            : 'No hay diagnósticos registrados.',
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            [
                'attribute' => 'equipo_id',
                'label' => 'Equipo',
                'format' => 'raw',
                'value' => static function (Diagnostico $model) {
                    $codigo = $model->equipo->codigo ?? '—';
                    return Html::a(
                        Html::encode($codigo),
                        ['/equipo/view', 'id' => $model->equipo_id]
                    );
                },
                'filter' => false,
            ],
            'fecha',
            'tipo',
            'resultado',
            //'pruebas_realizadas:ntext',
            //'fallas_encontradas:ntext',
            //'observaciones:ntext',
            [
                'class' => ActionColumn::className(),
                'template' => '{view}',
                'buttons' => [
                    'view' => static function ($url, Diagnostico $model) use ($soloPendientes) {
                        return Html::a(
                            $soloPendientes ? 'Ver equipo' : 'Ver diagnóstico',
                            $soloPendientes
                                ? ['/equipo/view', 'id' => $model->equipo_id]
                                : ['/diagnostico/view', 'id' => $model->id],
                            ['class' => 'btn btn-sm btn-outline-primary']
                        );
                    },
                ],
                'urlCreator' => function ($action, Diagnostico $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                 }
            ],
        ],
    ]); ?>
    </section>


</div>
