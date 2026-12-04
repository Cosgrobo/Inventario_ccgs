
<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Diagnostico $model */

$codigoEquipo = $model->equipo->codigo ?? 'Equipo';
$this->title = 'Diagnóstico del equipo ' . $codigoEquipo;
$claseResultado = match ($model->resultado) {
    'Funcional' => 'funcional',
    'Funcional con fallas' => 'con-fallas',
    'No funcional' => 'no-funcional',
    'Pendiente' => 'pendiente',
    default => 'desconocido',
};
$evidencias = \app\models\Evidencia::find()
    ->where(['diagnostico_id' => $model->id])
    ->orderBy(['id' => SORT_DESC])
    ->all();

\yii\web\YiiAsset::register($this);
$this->registerCss(<<<'CSS'
.diagnostico-view { width:100%; max-width:1440px; margin:0 auto 2rem; }
.operacion-detail-header { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; margin-bottom:1.25rem; }
.operacion-detail-header h1 { margin:0; font-size:clamp(1.65rem,3vw,2.15rem); font-weight:700; }
.operacion-detail-eyebrow { margin:0 0 .3rem; color:var(--bs-secondary-color); font-size:.8rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
.operacion-detail-subtitle { margin:.4rem 0 0; color:var(--bs-secondary-color); }
.operacion-detail-heading { display:flex; align-items:center; flex-wrap:wrap; gap:.55rem; }
.operacion-detail-heading h1 { margin:0; }
.diagnostico-result-badge { display:inline-flex; align-items:center; padding:.38rem .75rem; border:1px solid transparent; border-radius:999px; font-size:.88rem; font-weight:700; }
.diagnostico-result-badge.funcional { color:#276749; border-color:#d5eadc; background:#edf8f0; }
.diagnostico-result-badge.con-fallas,.diagnostico-result-badge.pendiente { color:#805b16; border-color:#f0e4c4; background:#fbf5e7; }
.diagnostico-result-badge.no-funcional { color:#963c3c; border-color:#f0dada; background:#fbefef; }
.diagnostico-result-badge.desconocido { color:var(--bs-secondary-color); border-color:var(--bs-border-color); background:var(--bs-tertiary-bg); }
.diagnostico-summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.75rem; margin-bottom:1rem; }
.diagnostico-summary-item { min-width:0; padding:.9rem 1rem; border:1px solid var(--bs-border-color); border-radius:var(--bs-border-radius-lg); background:var(--bs-body-bg); }
.diagnostico-summary-label { margin-bottom:.2rem; color:var(--bs-secondary-color); font-size:.75rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; }
.diagnostico-summary-value { overflow-wrap:anywhere; font-weight:650; }
.operacion-detail-card { overflow:hidden; margin-bottom:1rem; border:1px solid var(--bs-border-color); border-radius:var(--bs-border-radius-lg); background:var(--bs-body-bg); box-shadow:0 .25rem .9rem rgba(31,45,61,.045); }
.operacion-detail-card > .card-header { padding:1rem 1.25rem; border-bottom:1px solid var(--bs-border-color); background:linear-gradient(110deg,var(--bs-body-bg),var(--bs-tertiary-bg)); }
.operacion-detail-card > .card-header h2 { margin:0; font-size:1.1rem; font-weight:650; }
.operacion-detail-card > .card-body { padding:1rem 1.25rem; }
.operacion-detail-card .detail-view { margin:0; }
.operacion-detail-card .table { margin-bottom:0; }
.operacion-detail-card .detail-view th,
.operacion-detail-card .detail-view td { padding:.75rem 1.5rem; vertical-align:middle; }
.operacion-detail-card .table-responsive th,
.operacion-detail-card .table-responsive td { padding:.75rem 1.25rem; vertical-align:middle; }
.operacion-detail-card .table thead th { background:var(--bs-tertiary-bg); color:var(--bs-secondary-color); font-size:.75rem; letter-spacing:.04em; text-transform:uppercase; }
.operacion-detail-card .table { --bs-table-border-color:var(--bs-border-color); }
@media(max-width:575.98px) { .operacion-detail-header { align-items:stretch; flex-direction:column; } .operacion-detail-header .btn { width:100%; } .operacion-detail-card > .card-body { padding:1rem; } }
@media(max-width:800px) { .diagnostico-summary { grid-template-columns:repeat(2,minmax(0,1fr)); } }
CSS);
?>

<div class="diagnostico-view">

    <header class="operacion-detail-header">
        <div>
            <p class="operacion-detail-eyebrow">Historial técnico</p>
            <div class="operacion-detail-heading"><h1><?= Html::encode($this->title) ?></h1><span class="diagnostico-result-badge <?= $claseResultado ?>"><?= Html::encode($model->resultado) ?></span></div>
            <p class="operacion-detail-subtitle">
                Equipo <?= Html::a(Html::encode($codigoEquipo), ['/equipo/view', 'id' => $model->equipo_id]) ?>
                · <?= Html::encode($model->tipo) ?>
                · <?= Html::encode(Yii::$app->formatter->asDate($model->fecha)) ?>
            </p>
        </div>
        <?= Html::a(
            'Volver al equipo',
            ['/equipo/view', 'id' => $model->equipo_id],
            ['class' => 'btn btn-outline-secondary']
        ) ?>
    </header>

    <section class="diagnostico-summary" aria-label="Resumen del diagnóstico">
        <div class="diagnostico-summary-item"><div class="diagnostico-summary-label">Resultado</div><div class="diagnostico-summary-value"><?= Html::encode($model->resultado) ?></div></div>
        <div class="diagnostico-summary-item"><div class="diagnostico-summary-label">Fecha</div><div class="diagnostico-summary-value"><?= Html::encode(Yii::$app->formatter->asDate($model->fecha)) ?></div></div>
        <div class="diagnostico-summary-item"><div class="diagnostico-summary-label">Tipo</div><div class="diagnostico-summary-value"><?= Html::encode($model->tipo) ?></div></div>
        <div class="diagnostico-summary-item"><div class="diagnostico-summary-label">Mantenimiento vinculado</div><div class="diagnostico-summary-value"><?= $model->mantenimiento_id === null ? 'Ninguno' : Html::a('Mantenimiento #' . $model->mantenimiento_id, ['/mantenimiento/view', 'id' => $model->mantenimiento_id]) ?></div></div>
    </section>

    <section class="card operacion-detail-card">
        <div class="card-header"><h2>Información del diagnóstico</h2></div>
        <div class="card-body">
    <?= DetailView::widget([
        'model' => $model,
        'options' => ['class' => 'table table-striped detail-view'],
        'attributes' => [
            [
                'attribute' => 'equipo_id',
                'label' => 'Equipo',
                'format' => 'raw',
                'value' => Html::a(
                    Html::encode($codigoEquipo),
                    ['/equipo/view', 'id' => $model->equipo_id]
                ),
            ],
            'fecha',
            'pruebas_realizadas:ntext',
            [
                'attribute' => 'fallas_encontradas',
                'format' => 'ntext',
                'value' => $model->fallas_encontradas ?? '',
            ],
            [
                'attribute' => 'observaciones',
                'format' => 'ntext',
                'value' => $model->observaciones ?? '',
            ],
        ],
    ]) ?>
        </div>
    </section>

    <section class="card operacion-detail-card">
        <div class="card-header"><h2>Componentes registrados en este diagnóstico</h2></div>
        <div class="card-body">

    <?php $componentes = $model->componentesHistoricos; ?>

    <?php if (empty($componentes)): ?>

        <div class="alert alert-info">
            Este diagnóstico no tiene componentes históricos registrados.
        </div>

    <?php else: ?>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Marca</th>
                        <th>Modelo</th>
                        <th>Número de serie</th>
                        <th>Capacidad</th>
                        <th>Estado registrado</th>
                        <th>Observaciones</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($componentes as $componente): ?>
                        <tr>
                            <td><?= Html::encode($componente->tipo) ?></td>
                            <td><?= Html::encode($componente->marca ?? '') ?></td>
                            <td><?= Html::encode($componente->modelo ?? '') ?></td>
                            <td><?= Html::encode($componente->numero_serie ?? '') ?></td>
                            <td>
                                <?= Html::encode($componente->capacidad ?? '') ?>
                                <?php if ($componente->tipo === 'RAM' && $componente->cantidad_modulos): ?>
                                    <div class="small text-muted"><?= Html::encode($componente->cantidad_modulos) ?> módulos</div>
                                <?php endif; ?>
                            </td>
                            <td><?= Html::encode($componente->estado) ?></td>
                            <td><?= Html::encode($componente->observaciones ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>
        </div>
    </section>

    <section class="card operacion-detail-card">
        <div class="card-header d-flex align-items-center justify-content-between gap-2 flex-wrap">
            <h2>Evidencias del diagnóstico</h2>

        <?= Html::a(
            'Registrar evidencia',
            [
                '/evidencia/create',
                'equipo_id' => $model->equipo_id,
                'diagnostico_id' => $model->id,
            ],
            ['class' => 'btn btn-success btn-sm']
        ) ?>
        </div>
        <div class="card-body">

    <?php
    ?>

    <?php if (empty($evidencias)): ?>

        <div class="alert alert-info">
            Este diagnóstico todavía no tiene evidencias registradas.
        </div>

    <?php else: ?>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Archivo</th>
                        <th>Descripción</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($evidencias as $evidencia): ?>
                        <tr>
                            <td>
                                <?= Html::encode($evidencia->fecha_captura ?? '') ?>
                            </td>

                            <td>
                                <?= Html::encode($evidencia->nombre_archivo) ?>
                            </td>

                            <td>
                                <?= Html::encode($evidencia->descripcion ?? '') ?>
                            </td>

                            <td>
                                <?= Html::a(
                                    'Abrir archivo',
                                    Yii::$app->request->baseUrl . '/'
                                        . ltrim($evidencia->ruta_relativa, '/'),
                                    [
                                        'class' => 'btn btn-info btn-sm',
                                        'target' => '_blank',
                                        'rel' => 'noopener noreferrer',
                                    ]
                                ) ?>

                                <?= Html::a(
                                    'Ver registro',
                                    ['/evidencia/view', 'id' => $evidencia->id],
                                    ['class' => 'btn btn-primary btn-sm']
                                ) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>
        </div>
    </section>

</div>
