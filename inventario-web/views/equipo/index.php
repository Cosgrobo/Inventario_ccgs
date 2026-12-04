<?php

use app\models\Equipo;
use app\models\Diagnostico;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\EquipoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Equipos';
$this->params['breadcrumbs'][] = $this->title;

$this->registerCss(<<<'CSS'
.equipo-index { max-width: 1440px; margin: 0 auto 2rem; }
.equipo-index-header { display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 1.5rem; }
.equipo-index-header h1 { margin: 0; font-size: clamp(1.65rem, 3vw, 2.15rem); font-weight: 700; letter-spacing: -.025em; }
.equipo-index-subtitle { margin: .4rem 0 0; color: var(--bs-secondary-color); }
.equipo-index-actions { display: flex; flex-wrap: wrap; gap: .65rem; }
.equipo-table-card { overflow: hidden; border: 1px solid var(--bs-border-color); border-radius: var(--bs-border-radius-lg); background: var(--bs-body-bg); box-shadow: 0 .25rem .9rem rgba(31, 45, 61, .045); }
.equipo-table-card .grid-view { overflow-x: auto; }
.equipo-table-card table { min-width: 900px; margin-bottom: 0; }
.equipo-table-card thead th { padding: .9rem .85rem; border-bottom-width: 1px; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .78rem; font-weight: 700; letter-spacing: .045em; text-transform: uppercase; white-space: nowrap; }
.equipo-table-card tbody td { padding: .85rem; vertical-align: middle; }
.equipo-table-card tbody tr { transition: background-color .15s ease; }
.equipo-table-card tbody tr:hover { background: color-mix(in srgb, var(--bs-primary) 3%, var(--bs-body-bg)); }
.equipo-table-card .filters input, .equipo-table-card .filters select { min-width: 7rem; font-size: .875rem; }
.equipo-lista-identidad { display: flex; min-width: 10rem; align-items: center; gap: .7rem; }
.equipo-lista-identidad .equipo-avatar-lista { flex: 0 0 auto; }
.equipo-lista-codigo { font-weight: 700; }
.equipo-lista-tipo { margin-top: .15rem; color: var(--bs-secondary-color); font-size: .82rem; }
.equipo-table-card .summary { padding: .85rem 1rem; color: var(--bs-secondary-color); font-size: .9rem; }
.equipo-table-card .pagination { margin: 0 1rem 1rem; }
@media (max-width: 767.98px) { .equipo-index-header { align-items: stretch; flex-direction: column; } .equipo-index-actions .btn { flex: 1 1 auto; } }
.estado-equipo {
    display: inline-flex;
    align-items: center;
    padding: .35rem .65rem;
    border: 1px solid transparent;
    border-radius: 999px;
    font-size: .875rem;
    font-weight: 600;
    white-space: nowrap;
}
.estado-equipo-funcionando {
    color: #276749;
    border-color: #d5eadc;
    background: linear-gradient(110deg, #fff 0%, #edf8f0 100%);
}
.estado-equipo-revision {
    color: #805b16;
    border-color: #f0e4c4;
    background: linear-gradient(110deg, #fff 0%, #fbf5e7 100%);
}
.estado-equipo-fuera-servicio {
    color: #963c3c;
    border-color: #f0dada;
    background: linear-gradient(110deg, #fff 0%, #fbefef 100%);
}
.estado-equipo-desconocido {
    color: #52606d;
    border-color: #e1e6eb;
    background: linear-gradient(110deg, #fff 0%, #f3f5f7 100%);
}
.estado-equipo-sin-diagnostico {
    color: #52606d;
    border-color: #dfe4e9;
    background: linear-gradient(110deg, #fff 0%, #eef1f4 100%);
}
CSS);

$equiposPagina = $dataProvider->getModels();
$idsEquiposPagina = array_map(static fn (Equipo $equipo) => $equipo->id, $equiposPagina);
$idsConDiagnosticoInicial = $idsEquiposPagina
    ? Diagnostico::find()
        ->select('equipo_id')
        ->where(['tipo' => 'Diagnóstico inicial'])
        ->andWhere(['equipo_id' => $idsEquiposPagina])
        ->column()
    : [];
$equiposConDiagnosticoInicial = array_fill_keys(
    array_map('intval', $idsConDiagnosticoInicial),
    true
);
?>
<div class="equipo-index">

    <header class="equipo-index-header">
        <div>
            <h1><?= Html::encode($this->title) ?></h1>
            <p class="equipo-index-subtitle">Consulta el inventario, identifica su estado y abre la ficha de cada equipo.</p>
        </div>
        <div class="equipo-index-actions">
        <?= Html::a('Registrar equipo', ['create'], [
            'class' => 'btn btn-success btn-lg',
        ]) ?>
        <?= Html::a('Equipos dados de baja', ['bajas'], [
            'class' => 'btn btn-outline-secondary',
        ]) ?>
        <?= Html::a('Descargar PDF', array_merge(['/equipo/pdf'], Yii::$app->request->queryParams), [
            'class' => 'btn btn-outline-danger btn-lg',
        ]) ?>
        </div>
    </header>


    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <section class="equipo-table-card">
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'tableOptions' => ['class' => 'table table-hover align-middle'],
        'summaryOptions' => ['class' => 'summary'],
        'emptyText' => 'No hay equipos que coincidan con la búsqueda.',
        'columns' => [
            [
                'attribute' => 'codigo',
                'label' => 'Equipo',
                'format' => 'raw',
                'value' => static function (Equipo $model) {
                    if ($model->foto_perfil) {
                        $foto = Html::img(Yii::getAlias('@web/' . $model->foto_perfil), [
                            'class' => 'equipo-avatar-lista',
                            'alt' => 'Foto de ' . $model->codigo,
                        ]);
                    } else {
                        $foto = Html::tag('div', '&#128187;', [
                            'class' => 'equipo-avatar-lista',
                            'aria-label' => 'Sin foto',
                        ]);
                    }

                    return Html::tag('div', $foto . Html::tag('div',
                        Html::tag('div', Html::encode($model->codigo), ['class' => 'equipo-lista-codigo'])
                        . Html::tag('div', Html::encode($model->tipo), ['class' => 'equipo-lista-tipo']),
                        ['class' => 'equipo-lista-texto']), ['class' => 'equipo-lista-identidad']);
                },
            ],
            'fabricante',
            'modelo',
            [
                'attribute' => 'numero_serie',
                'label' => 'N.S.',
            ],
            [
                'attribute' => 'estado_general',
                'label' => 'Estado del equipo',
                'filter' => [
                    'Sin diagnóstico inicial' => 'Sin diagnóstico inicial',
                    'Funcionando' => 'Funcionando',
                    'En revisión' => 'En revisión',
                    'En mantenimiento' => 'En mantenimiento',
                    'Fuera de servicio' => 'Fuera de servicio',
                ],
                'format' => 'raw',
                'value' => static function (Equipo $model) use ($equiposConDiagnosticoInicial) {
                    if (!isset($equiposConDiagnosticoInicial[(int) $model->id])) {
                        return Html::tag(
                            'span',
                            'Sin diagnóstico inicial',
                            ['class' => 'estado-equipo estado-equipo-sin-diagnostico']
                        );
                    }

                    $claseEstado = [
                        'Funcionando' => 'estado-equipo-funcionando',
                        'En revisión' => 'estado-equipo-revision',
                        'Fuera de servicio' => 'estado-equipo-fuera-servicio',
                    ][$model->estado_general] ?? 'estado-equipo-desconocido';

                    return Html::tag(
                        'span',
                        Html::encode($model->estado_general),
                        ['class' => 'estado-equipo ' . $claseEstado]
                    );
                },
            ],
            //'numero_serie',
            //'ubicacion',
            //'sistema_operativo_actual',
            'estado_registro',
            //'observaciones:ntext',
            //'fecha_baja',
            //'motivo_baja:ntext',
            //'created_at',
            //'updated_at',
            [
                'class' => ActionColumn::class,
                'template' => '{view} {update}',
                'header' => 'Acciones',
                'urlCreator' => function ($action, Equipo $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                },
            ],
        ],
    ]); ?>
    </section>


</div>
