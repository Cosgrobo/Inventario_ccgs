<?php

use yii\helpers\Html;
use yii\grid\GridView;
use app\models\Equipo;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Equipos dados de baja';
$this->params['breadcrumbs'][] = [
    'label' => 'Equipos activos',
    'url' => ['index'],
];
$this->params['breadcrumbs'][] = $this->title;

$this->registerCss(<<<'CSS'
.equipo-bajas { max-width: 1440px; margin: 0 auto 2rem; }
.equipo-bajas-header { display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 1.5rem; }
.equipo-bajas-header h1 { margin: 0; font-size: clamp(1.65rem, 3vw, 2.15rem); font-weight: 700; letter-spacing: -.025em; }
.equipo-bajas-subtitle { margin: .4rem 0 0; color: var(--bs-secondary-color); }
.equipo-bajas-card { overflow: hidden; border: 1px solid var(--bs-border-color); border-radius: var(--bs-border-radius-lg); background: var(--bs-body-bg); box-shadow: 0 .25rem .9rem rgba(31, 45, 61, .045); }
.equipo-bajas-card .grid-view { overflow-x: auto; }
.equipo-bajas-card table { min-width: 1050px; margin-bottom: 0; }
.equipo-bajas-card thead th { padding: .9rem .85rem; border-bottom-width: 1px; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .78rem; font-weight: 700; letter-spacing: .045em; text-transform: uppercase; white-space: nowrap; }
.equipo-bajas-card tbody td { padding: .85rem; vertical-align: middle; }
.equipo-bajas-card tbody tr:hover { background: color-mix(in srgb, var(--bs-primary) 3%, var(--bs-body-bg)); }
.equipo-bajas-identidad { display: flex; min-width: 10rem; align-items: center; gap: .7rem; }
.equipo-bajas-identidad .equipo-avatar-lista { flex: 0 0 auto; }
.equipo-bajas-codigo { font-weight: 700; }
.equipo-bajas-tipo { margin-top: .15rem; color: var(--bs-secondary-color); font-size: .82rem; }
.equipo-bajas-card .summary { padding: .85rem 1rem; color: var(--bs-secondary-color); font-size: .9rem; }
.equipo-bajas-card .pagination { margin: 0 1rem 1rem; }
@media (max-width: 767.98px) { .equipo-bajas-header { align-items: stretch; flex-direction: column; } .equipo-bajas-header .btn { width: 100%; } }
CSS);
?>

<div class="equipo-bajas">

    <header class="equipo-bajas-header">
        <div>
            <h1><?= Html::encode($this->title) ?></h1>
            <p class="equipo-bajas-subtitle">Consulta el historial de equipos dados de baja y sus motivos.</p>
        </div>
        <?= Html::a('Volver a equipos activos', ['index'], [
            'class' => 'btn btn-outline-secondary btn-lg',
        ]) ?>
    </header>

    <section class="equipo-bajas-card">
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'tableOptions' => ['class' => 'table table-hover align-middle'],
        'summaryOptions' => ['class' => 'summary'],
        'columns' => [
            [
                'attribute' => 'codigo',
                'label' => 'Equipo',
                'format' => 'raw',
                'value' => static function (Equipo $model) {
                    $foto = $model->foto_perfil
                        ? Html::img(Yii::getAlias('@web/' . $model->foto_perfil), [
                            'class' => 'equipo-avatar-lista',
                            'alt' => 'Foto de ' . $model->codigo,
                        ])
                        : Html::tag('div', '&#128187;', [
                            'class' => 'equipo-avatar-lista',
                            'aria-label' => 'Sin foto',
                        ]);

                    return Html::tag('div', $foto . Html::tag('div',
                        Html::tag('div', Html::encode($model->codigo), ['class' => 'equipo-bajas-codigo'])
                        . Html::tag('div', Html::encode($model->tipo), ['class' => 'equipo-bajas-tipo']),
                        ['class' => 'equipo-bajas-texto']), ['class' => 'equipo-bajas-identidad']);
                },
            ],
            'fabricante',
            'modelo',
            'numero_serie',
            'fecha_baja:date',
            [
                'attribute' => 'motivo_baja',
                'format' => 'ntext',
            ],
            [
                'class' => 'yii\grid\ActionColumn',
                'template' => '{view}',
                'buttons' => [
                    'view' => function ($url, $model, $key) {
                        return Html::a(
                            'Consultar',
                            ['view', 'id' => $model->id],
                            ['class' => 'btn btn-sm btn-outline-primary']
                        );
                    },
                ],
            ],
        ],
        'emptyText' => 'No hay equipos dados de baja.',
    ]); ?>
    </section>

</div>
