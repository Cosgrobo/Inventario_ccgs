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
.equipo-index { --equipo-azul: #087fd1; --equipo-azul-oscuro: #0666ad; --equipo-naranja: #f05a28; --equipo-amarillo: #ffca28; max-width: 1500px; margin: 0 auto 2.5rem; }
.equipo-index-header { display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; margin-bottom: 1.5rem; padding: clamp(1.25rem, 3vw, 2rem); border: 1px solid var(--bs-border-color); border-left: 4px solid var(--equipo-azul); border-radius: .9rem; color: var(--bs-body-color); background: var(--bs-body-bg); box-shadow: 0 5px 18px rgba(24,39,56,.045); }
.equipo-index-heading, .equipo-index-actions { position: relative; z-index: 1; }
.equipo-index-eyebrow { display: inline-flex; align-items: center; gap: .45rem; margin-bottom: .55rem; color: var(--equipo-azul-oscuro); font-size: .7rem; font-weight: 750; letter-spacing: .12em; text-transform: uppercase; }
.equipo-index-eyebrow::before { width: .42rem; height: .42rem; border-radius: 50%; background: var(--equipo-amarillo); content: ''; }
.equipo-index-header h1 { margin: 0; color: var(--bs-emphasis-color); font-size: clamp(1.7rem, 3vw, 2.35rem); font-weight: 750; letter-spacing: -.035em; }
.equipo-index-subtitle { max-width: 38rem; margin: .45rem 0 0; color: var(--bs-secondary-color); }
.equipo-index-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: .6rem; }
.equipo-index-actions .btn { min-height: 2.65rem; border-radius: .65rem; font-size: .88rem; font-weight: 650; box-shadow: none; }
.equipo-index-actions .btn-success { border-color: var(--equipo-naranja); color: #fff; background: var(--equipo-naranja); }
.equipo-index-actions .btn-success:hover { border-color: #d94717; background: #d94717; }
.equipo-index-actions .btn-outline-secondary:hover { border-color: var(--equipo-azul); color: var(--equipo-azul-oscuro); background: color-mix(in srgb, var(--equipo-azul) 7%, var(--bs-body-bg)); }
.equipo-index-actions .btn-outline-danger { border-color: color-mix(in srgb, var(--equipo-naranja) 55%, var(--bs-border-color)); color: #9b431a; }
.equipo-index-actions .btn-outline-danger:hover { border-color: var(--equipo-naranja); color: #fff; background: var(--equipo-naranja); }
.equipo-table-card { overflow: hidden; border: 1px solid var(--bs-border-color); border-radius: 1.1rem; background: var(--bs-body-bg); box-shadow: 0 12px 32px rgba(24,39,56,.07); }
.equipo-filterbar { padding: .9rem 1.2rem; border-bottom: 1px solid var(--bs-border-color); background: var(--bs-body-bg); }
.equipo-filter-form { display: grid; grid-template-columns: minmax(15rem, 2fr) minmax(10rem, .85fr) minmax(12rem, 1fr) auto auto; gap: .65rem; align-items: center; }
.equipo-filter-form .form-control, .equipo-filter-form .form-select { min-height: 2.7rem; border-color: var(--bs-border-color); border-radius: .65rem; background-color: var(--bs-body-bg); font-size: .9rem; }
.equipo-filter-form .form-control::placeholder { color: #92999f; }
.equipo-filter-form .btn { min-height: 2.7rem; padding-inline: 1rem; border-radius: .65rem; font-size: .88rem; font-weight: 650; white-space: nowrap; }
.equipo-filter-form .form-control:focus, .equipo-filter-form .form-select:focus { border-color: var(--equipo-azul); box-shadow: 0 0 0 .22rem rgba(255,202,40,.48); }
.equipo-filter-submit { border-color: var(--equipo-azul); color: #fff; background: var(--equipo-azul); }
.equipo-filter-submit:hover { border-color: var(--equipo-azul-oscuro); color: #fff; background: var(--equipo-azul-oscuro); }
.equipo-filter-form .equipo-filter-reset { border-color: #c9cfd4 !important; color: #4d5962 !important; background: #f0f2f3 !important; transition: border-color .15s ease, color .15s ease, background .15s ease, box-shadow .15s ease; }
.equipo-filter-form .equipo-filter-reset:hover { border-color: #aeb7be !important; color: #26323a !important; background: #e1e5e8 !important; }
.equipo-filter-form .equipo-filter-reset:focus-visible { outline: 3px solid rgba(255,202,40,.58); outline-offset: 2px; }
.equipo-table-intro { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.2rem; border-bottom: 1px solid var(--bs-border-color); background: var(--bs-body-bg); }
.equipo-table-intro strong { color: var(--bs-emphasis-color); font-size: .98rem; font-weight: 750; }
.equipo-table-intro span { color: var(--bs-secondary-color); font-size: .84rem; }
.equipo-table-card .grid-view { overflow-x: auto; }
.equipo-table-card table { min-width: 1020px; margin-bottom: 0; }
.equipo-table-card thead th { padding: .85rem .9rem; border-bottom: 1px solid var(--bs-border-color); background: #f4f4f2; color: #555b60; font-size: .72rem; font-weight: 750; letter-spacing: .075em; text-transform: uppercase; white-space: nowrap; }
.equipo-table-card thead th:not(.equipo-actions-heading) { text-align: left; }
.equipo-table-card thead th.equipo-actions-heading { text-align: center !important; }
.equipo-table-card thead th a { color: inherit; text-decoration: none; }
.equipo-table-card thead th a:hover { color: var(--bs-primary); }
.equipo-table-card tbody td { padding: .78rem .9rem; border-color: color-mix(in srgb, var(--bs-border-color) 68%, transparent); vertical-align: middle; }
.equipo-table-card tbody tr { transition: background-color .15s ease, box-shadow .15s ease; }
.equipo-table-card tbody tr:hover { background: color-mix(in srgb, #087fd1 5%, var(--bs-body-bg)); box-shadow: inset 3px 0 #087fd1; }
.equipo-table-card .filters td { padding: .6rem .7rem; background: color-mix(in srgb, var(--bs-tertiary-bg) 55%, var(--bs-body-bg)); }
.equipo-table-card .filters input, .equipo-table-card .filters select { min-width: 7rem; border-radius: .55rem; font-size: .84rem; }
.equipo-lista-identidad { display: flex; min-width: 12rem; align-items: center; gap: .8rem; }
.equipo-lista-identidad .equipo-avatar-lista { flex: 0 0 auto; }
.equipo-lista-identidad img.equipo-avatar-lista, .equipo-lista-identidad div.equipo-avatar-lista { width: 54px; height: 54px; border: 1px solid var(--bs-border-color); border-radius: .85rem; }
.equipo-lista-identidad div.equipo-avatar-lista { color: #0666ad; background: #e4f3ff; }
.equipo-lista-codigo { color: var(--bs-emphasis-color); font-size: .95rem; font-weight: 800; letter-spacing: -.015em; }
.equipo-lista-tipo { margin-top: .16rem; color: var(--bs-secondary-color); font-size: .79rem; }
.equipo-registro-activo { display: inline-flex; align-items: center; gap: .45rem; color: #27734b; font-size: .87rem; font-weight: 700; white-space: nowrap; }
.equipo-registro-activo::before { width: .48rem; height: .48rem; border-radius: 50%; background: #37a66a; box-shadow: 0 0 0 .2rem rgba(55,166,106,.13); content: ''; }
.equipo-table-card .action-column { min-width: 9rem; text-align: center !important; white-space: nowrap; }
.equipo-table-card td.action-column .equipo-action-btn { display: inline-flex !important; align-items: center; justify-content: center; min-width: 3.7rem; min-height: 2.25rem; margin: 0 .15rem; padding: .42rem .78rem; border: 1px solid transparent !important; border-radius: .55rem !important; font-size: .82rem; font-weight: 700; line-height: 1; text-decoration: none !important; box-shadow: 0 2px 5px rgba(0,0,0,.17); transition: transform .15s ease, border-color .15s ease, color .15s ease, background .15s ease, box-shadow .15s ease; }
.equipo-table-card td.action-column .equipo-action-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 9px rgba(0,0,0,.22); }
.equipo-table-card td.action-column .equipo-action-view { border-color: #0666ad !important; color: #fff !important; background: #087fd1 !important; }
.equipo-table-card td.action-column .equipo-action-view:hover { border-color: #04518b !important; color: #fff !important; background: #0666ad !important; }
.equipo-table-card td.action-column .equipo-action-edit { border-color: #f29a78 !important; color: #963509 !important; background: #fff0e8 !important; }
.equipo-table-card td.action-column .equipo-action-edit:hover { border-color: #f05a28 !important; color: #fff !important; background: #f05a28 !important; }
.equipo-table-card td.action-column .equipo-action-btn:focus-visible { outline: 3px solid rgba(255,202,40,.75); outline-offset: 2px; }
.equipo-table-card .summary { padding: .9rem 1.2rem; color: var(--bs-secondary-color); font-size: .88rem; }
.equipo-table-card .pagination { margin: 0 1.2rem 1.1rem; }
.equipo-pagination-wrap { display: flex; justify-content: flex-end; padding: 0 1.2rem 1.1rem; }
.equipo-pagination, .equipo-table-card .equipo-pagination { gap: .35rem; margin: 0; }
.equipo-pagination .page-link { display: inline-flex; align-items: center; justify-content: center; gap: .42rem; min-width: 2.5rem; min-height: 2.5rem; padding: .45rem .75rem; border: 1px solid var(--bs-border-color); border-radius: .7rem !important; color: var(--bs-emphasis-color); background: var(--bs-body-bg); font-size: .88rem; font-weight: 650; box-shadow: 0 2px 5px rgba(24,39,56,.04); transition: color .15s ease, border-color .15s ease, background .15s ease, transform .15s ease; }
.equipo-pagination .page-item:not(.active):not(.disabled) .page-link:hover { transform: translateY(-1px); border-color: #087fd1; color: #0666ad; background: #e4f3ff; }
.equipo-pagination .page-item.active .page-link { border-color: #087fd1; color: #fff; background: #087fd1; box-shadow: 0 3px 8px rgba(8,127,209,.25); }
.equipo-pagination .page-item.disabled .page-link { color: var(--bs-secondary-color); background: var(--bs-tertiary-bg); box-shadow: none; opacity: .58; }
.equipo-pager-arrow { font-size: 1.1rem; line-height: 1; }
[data-bs-theme="dark"] .equipo-index-header { border-left-color: #087fd1; }
[data-bs-theme="dark"] .equipo-index-eyebrow { color: #7fc8f6; }
[data-bs-theme="dark"] .equipo-table-card thead th { background: #24282b; color: #c2c7ca; }
[data-bs-theme="dark"] .equipo-table-card .filters td { background: #182430; }
[data-bs-theme="dark"] .estado-equipo-revision { border-color: #a98914; color: #ffdc62; background: #403511; }
[data-bs-theme="dark"] .equipo-filter-submit { border-color: #087fd1; background: #087fd1; }
[data-bs-theme="dark"] .equipo-filter-form .equipo-filter-reset { border-color: #555f67 !important; color: #e0e5e8 !important; background: #353c42 !important; }
[data-bs-theme="dark"] .equipo-filter-form .equipo-filter-reset:hover { border-color: #737d85 !important; color: #fff !important; background: #454e54 !important; }
[data-bs-theme="dark"] .equipo-lista-identidad div.equipo-avatar-lista { color: #9bc9e5; background: #203544; }
[data-bs-theme="dark"] .equipo-table-card td.action-column .equipo-action-view { border-color: #28a0f5 !important; color: #fff !important; background: #087fd1 !important; }
[data-bs-theme="dark"] .equipo-table-card td.action-column .equipo-action-view:hover { border-color: #69baf2 !important; background: #0666ad !important; }
[data-bs-theme="dark"] .equipo-table-card td.action-column .equipo-action-edit { border-color: #a94c27 !important; color: #ffd1bd !important; background: #42251b !important; }
[data-bs-theme="dark"] .equipo-table-card td.action-column .equipo-action-edit:hover { border-color: #ff7547 !important; color: #fff !important; background: #c84417 !important; }
[data-bs-theme="dark"] .equipo-pagination .page-link { background: #192632; }
[data-bs-theme="dark"] .equipo-pagination .page-item:not(.active):not(.disabled) .page-link:hover { border-color: #28a0f5; color: #bce2ff; background: #203544; }
[data-bs-theme="dark"] .equipo-pagination .page-item.active .page-link { border-color: #087fd1; color: #fff; background: #087fd1; }
@media (max-width: 991.98px) { .equipo-filter-form { grid-template-columns: minmax(0, 1fr) minmax(10rem, .7fr) minmax(11rem, .8fr); } .equipo-filter-form .equipo-filter-submit, .equipo-filter-form .equipo-filter-reset { grid-row: 2; } }
@media (max-width: 767.98px) { .equipo-index-header { align-items: stretch; flex-direction: column; } .equipo-index-actions { justify-content: flex-start; } .equipo-index-actions .btn { flex: 1 1 auto; } .equipo-filter-form { grid-template-columns: 1fr 1fr; } .equipo-filter-form .equipo-filter-search { grid-column: 1 / -1; } .equipo-filter-form .equipo-filter-submit, .equipo-filter-form .equipo-filter-reset { grid-row: auto; } .equipo-table-intro { align-items: flex-start; flex-direction: column; gap: .25rem; } }
@media (max-width: 479.98px) { .equipo-filter-form { grid-template-columns: 1fr; } .equipo-filter-form .equipo-filter-search { grid-column: auto; } .equipo-filter-form .btn { width: 100%; } }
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
    color: #684b00;
    border-color: #e6b817;
    background: #fff4c2;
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
$tiposEquipo = Equipo::find()
    ->select('tipo')
    ->distinct()
    ->where(['estado_registro' => 'Activo'])
    ->orderBy(['tipo' => SORT_ASC])
    ->column();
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
        <div class="equipo-index-heading">
            <div class="equipo-index-eyebrow">Inventario tecnológico</div>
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


    <section class="equipo-table-card">
    <?= Html::beginForm(['/equipo/index'], 'get', ['class' => 'equipo-filterbar', 'role' => 'search']) ?>
        <div class="equipo-filter-form">
            <?= Html::label('Buscar equipos', 'equipo-search-q', ['class' => 'visually-hidden']) ?>
            <?= Html::textInput('EquipoSearch[q]', $searchModel->q, [
                'id' => 'equipo-search-q',
                'class' => 'form-control equipo-filter-search',
                'placeholder' => 'Buscar por código, número de serie, marca o modelo…',
                'autocomplete' => 'off',
            ]) ?>
            <?= Html::label('Tipo de equipo', 'equipo-search-tipo', ['class' => 'visually-hidden']) ?>
            <?= Html::dropDownList('EquipoSearch[tipo]', $searchModel->tipo, array_combine($tiposEquipo, $tiposEquipo) ?: [], [
                'id' => 'equipo-search-tipo',
                'class' => 'form-select',
                'prompt' => 'Todos los tipos',
            ]) ?>
            <?= Html::label('Estado del equipo', 'equipo-search-estado', ['class' => 'visually-hidden']) ?>
            <?= Html::dropDownList('EquipoSearch[estado_general]', $searchModel->estado_general, [
                'Sin diagnóstico inicial' => 'Sin diagnóstico inicial',
                'Funcionando' => 'Funcionando',
                'En revisión' => 'En revisión',
                'En mantenimiento' => 'En mantenimiento',
                'Fuera de servicio' => 'Fuera de servicio',
            ], [
                'id' => 'equipo-search-estado',
                'class' => 'form-select',
                'prompt' => 'Todos los estados',
            ]) ?>
            <?= Html::submitButton('Buscar', ['class' => 'btn equipo-filter-submit']) ?>
            <?= Html::a('Limpiar', ['/equipo/index'], ['class' => 'btn btn-outline-secondary equipo-filter-reset']) ?>
        </div>
    <?= Html::endForm() ?>
    <div class="equipo-table-intro">
        <strong>Inventario registrado</strong>
        <span>Busca por texto o limita los resultados por tipo y estado.</span>
    </div>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'tableOptions' => ['class' => 'table table-hover align-middle'],
        'summaryOptions' => ['class' => 'summary'],
        'pager' => [
            'class' => yii\bootstrap5\LinkPager::class,
            'options' => ['class' => 'equipo-pagination-wrap', 'aria-label' => 'Paginación de equipos'],
            'listOptions' => ['class' => 'pagination equipo-pagination'],
            'prevPageLabel' => '<span class="equipo-pager-arrow" aria-hidden="true">&#8592;</span><span>Anterior</span>',
            'nextPageLabel' => '<span>Siguiente</span><span class="equipo-pager-arrow" aria-hidden="true">&#8594;</span>',
            'linkOptions' => ['class' => 'page-link'],
        ],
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
            [
                'attribute' => 'estado_registro',
                'label' => 'Situación administrativa',
                'format' => 'raw',
                'value' => static function (Equipo $model) {
                    return Html::tag('span', Html::encode($model->estado_registro), [
                        'class' => $model->estado_registro === 'Activo' ? 'equipo-registro-activo' : 'estado-equipo estado-equipo-desconocido',
                    ]);
                },
            ],
            //'observaciones:ntext',
            //'fecha_baja',
            //'motivo_baja:ntext',
            //'created_at',
            //'updated_at',
            [
                'class' => ActionColumn::class,
                'template' => '{view} {update}',
                'header' => 'Acciones',
                'headerOptions' => ['class' => 'equipo-actions-heading'],
                'contentOptions' => ['class' => 'action-column'],
                'buttons' => [
                    'view' => static function ($url) {
                        return Html::a('Ver', $url, ['class' => 'btn btn-sm btn-secondary equipo-action-btn equipo-action-view', 'title' => 'Ver equipo']);
                    },
                    'update' => static function ($url) {
                        return Html::a('Editar', $url, ['class' => 'btn btn-sm btn-outline-secondary equipo-action-btn equipo-action-edit', 'title' => 'Editar equipo']);
                    },
                ],
                'urlCreator' => function ($action, Equipo $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                },
            ],
        ],
    ]); ?>
    </section>


</div>
