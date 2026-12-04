<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Mantenimiento $model */

$codigoEquipo = $model->equipo->codigo ?? 'Equipo';
$this->title = 'Mantenimiento #' . $model->id;
$cambioSistema = (bool) $model->cambio_sistema_operativo;
\yii\web\YiiAsset::register($this);
$this->registerCss(<<<'CSS'
.mantenimiento-view { width:100%; max-width:1440px; margin:0 auto 2rem; }
.operacion-detail-header { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; margin-bottom:1.25rem; }
.operacion-detail-header h1 { margin:0; font-size:clamp(1.65rem,3vw,2.15rem); font-weight:700; }
.operacion-detail-eyebrow { margin:0 0 .3rem; color:var(--bs-secondary-color); font-size:.8rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
.operacion-detail-subtitle { margin:.4rem 0 0; color:var(--bs-secondary-color); }
.operacion-detail-heading { display:flex; align-items:center; flex-wrap:wrap; gap:.55rem; }
.operacion-detail-heading h1 { margin:0; }
.operacion-detail-badge { display:inline-flex; align-items:center; padding:.35rem .7rem; border:1px solid var(--bs-border-color); border-radius:999px; color:var(--bs-secondary-color); background:var(--bs-tertiary-bg); font-size:.85rem; font-weight:650; }
.operacion-detail-badge.tipo { border-color:var(--bs-primary-border-subtle); color:var(--bs-primary-text-emphasis); background:var(--bs-primary-bg-subtle); }
.operacion-detail-badge.resultado { border-color:#d5eadc; color:#276749; background:#edf8f0; }
.operacion-detail-badge.pendiente { border-color:#f0e4c4; color:#805b16; background:#fbf5e7; }
.operacion-detail-summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.75rem; margin-bottom:1rem; }
.operacion-detail-summary-item { min-width:0; padding:.9rem 1rem; border:1px solid var(--bs-border-color); border-radius:var(--bs-border-radius-lg); background:var(--bs-body-bg); }
.operacion-detail-summary-label { margin-bottom:.2rem; color:var(--bs-secondary-color); font-size:.75rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; }
.operacion-detail-summary-value { overflow-wrap:anywhere; font-weight:650; }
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
@media(max-width:800px) { .operacion-detail-summary { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media(max-width:420px) { .operacion-detail-summary { grid-template-columns:1fr 1fr; gap:.5rem; } .operacion-detail-summary-item { padding:.7rem; } }
CSS);
?>
<div class="mantenimiento-view">

    <header class="operacion-detail-header">
        <div>
            <p class="operacion-detail-eyebrow">Historial de servicio</p>
            <div class="operacion-detail-heading"><h1><?= Html::encode($this->title) ?></h1><span class="operacion-detail-badge tipo"><?= Html::encode($model->tipo) ?></span></div>
            <p class="operacion-detail-subtitle">
                Equipo <?= Html::a(Html::encode($codigoEquipo), ['/equipo/view', 'id' => $model->equipo_id]) ?>
                · <?= Html::encode(Yii::$app->formatter->asDate($model->fecha)) ?>
            </p>
        </div>
        <?= Html::a('Volver al equipo',
                    ['/equipo/view', 'id' => $model->equipo_id],
                    ['class' => 'btn btn-outline-secondary']) ?>
    </header>

    <section class="operacion-detail-summary" aria-label="Resumen del mantenimiento">
        <div class="operacion-detail-summary-item"><div class="operacion-detail-summary-label">Fecha</div><div class="operacion-detail-summary-value"><?= Html::encode(Yii::$app->formatter->asDate($model->fecha)) ?></div></div>
        <div class="operacion-detail-summary-item"><div class="operacion-detail-summary-label">Tipo de mantenimiento</div><div class="operacion-detail-summary-value"><?= Html::encode($model->tipo) ?></div></div>
        <div class="operacion-detail-summary-item"><div class="operacion-detail-summary-label">Cambio de sistema operativo</div><div class="operacion-detail-summary-value"><?= $cambioSistema ? 'Sí · ' . Html::encode($model->sistema_operativo_nuevo) : 'No' ?></div></div>
        <div class="operacion-detail-summary-item"><div class="operacion-detail-summary-label">Verificación funcional</div><div class="operacion-detail-summary-value"><?= $model->verifico_funcionamiento ? 'Realizada' : 'No realizada' ?></div></div>
    </section>

    <section class="card operacion-detail-card">
        <div class="card-header"><h2>Información del mantenimiento</h2></div>
        <div class="card-body">
    <?= DetailView::widget([
        'model' => $model,
        'options' => ['class' => 'table table-striped detail-view'],
        'attributes' => [
            ['attribute' => 'id', 'label' => 'Número de registro'],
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
            'tipo',
            [
                'attribute' => 'cambio_sistema_operativo',
                'value' => $model->cambio_sistema_operativo ? 'Sí' : 'No',
            ],
            [
                'attribute' => 'sistema_operativo_nuevo',
                'visible' => (bool) $model->cambio_sistema_operativo,
            ],
            [
                'attribute' => 'incluyo_mejora',
                'value' => $model->incluyo_mejora ? 'Sí' : 'No',
            ],
            [
                'attribute' => 'verifico_funcionamiento',
                'value' => $model->verifico_funcionamiento ? 'Sí' : 'No',
            ],
            'descripcion:ntext',
            'resultado:ntext',
            'pendientes:ntext',
        ],
    ]) ?>
        </div>
    </section>

    <section class="card operacion-detail-card">
        <div class="card-header"><h2>Cambios de componentes</h2></div>
        <div class="card-body">

    <?php if (empty($model->cambiosComponentes)): ?>
        <div class="alert alert-info">
            Este mantenimiento no registró cambios en componentes.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Acción</th>
                        <th>Componente anterior</th>
                        <th>Componente nuevo</th>
                        <th>Motivo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($model->cambiosComponentes as $cambio): ?>
                        <?php
                        $anterior = array_filter([
                            $cambio->tipo_anterior,
                            $cambio->marca_anterior,
                            $cambio->modelo_anterior,
                            $cambio->numero_serie_anterior
                                ? 'Serie: ' . $cambio->numero_serie_anterior
                                : null,
                            $cambio->capacidad_anterior
                                ? 'Capacidad: ' . $cambio->capacidad_anterior
                                    . ($cambio->cantidad_modulos_anterior
                                        ? ' · ' . $cambio->cantidad_modulos_anterior . ' módulos'
                                        : '')
                                : ($cambio->cantidad_modulos_anterior
                                    ? 'Módulos RAM: ' . $cambio->cantidad_modulos_anterior
                                    : null),
                            $cambio->estado_anterior
                                ? 'Estado: ' . $cambio->estado_anterior
                                : null,
                            $cambio->observaciones_anterior,
                        ]);
                        $nuevo = array_filter([
                            $cambio->tipo_nuevo,
                            $cambio->marca_nueva,
                            $cambio->modelo_nuevo,
                            $cambio->numero_serie_nuevo
                                ? 'Serie: ' . $cambio->numero_serie_nuevo
                                : null,
                            $cambio->capacidad_nueva
                                ? 'Capacidad: ' . $cambio->capacidad_nueva
                                    . ($cambio->cantidad_modulos_nuevo
                                        ? ' · ' . $cambio->cantidad_modulos_nuevo . ' módulos'
                                        : '')
                                : ($cambio->cantidad_modulos_nuevo
                                    ? 'Módulos RAM: ' . $cambio->cantidad_modulos_nuevo
                                    : null),
                            $cambio->estado_nuevo
                                ? 'Estado: ' . $cambio->estado_nuevo
                                : null,
                            $cambio->observaciones_nuevas,
                        ]);
                        ?>
                        <tr>
                            <td><?= Html::encode($cambio->accion) ?></td>
                            <td><?= Html::encode($anterior ? implode(' · ', $anterior) : '—') ?></td>
                            <td><?= Html::encode($nuevo ? implode(' · ', $nuevo) : '—') ?></td>
                            <td><?= Html::encode($cambio->motivo) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
        </div>
    </section>

    <section class="card operacion-detail-card">
        <div class="card-header"><h2>Evidencias del mantenimiento</h2></div>
        <div class="card-body">

    <?php if (empty($model->evidencias)): ?>
        <div class="alert alert-info">
            Este mantenimiento no tiene fotos de evidencia.
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($model->evidencias as $evidencia): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <?= Html::a(
                        Html::img(Yii::getAlias('@web/' . $evidencia->ruta_relativa), [
                            'class' => 'img-thumbnail',
                            'alt' => 'Evidencia del mantenimiento ' . $model->id,
                            'style' => 'width: 100%; height: 180px; object-fit: cover;',
                        ]),
                        ['/evidencia/view', 'id' => $evidencia->id],
                        ['title' => 'Ver evidencia']
                    ) ?>
                    <div class="small text-muted mt-1">
                        <?= Html::encode($evidencia->fecha_captura) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
        </div>
    </section>

    <section class="card operacion-detail-card">
        <div class="card-header"><h2>Diagnósticos relacionados</h2></div>
        <div class="card-body">

    <?php if (empty($model->diagnosticos)): ?>
        <div class="alert alert-info">
            Este mantenimiento todavía no tiene un diagnóstico relacionado.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Resultado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($model->diagnosticos as $diagnostico): ?>
                        <tr>
                            <td><?= Html::encode($diagnostico->fecha) ?></td>
                            <td><?= Html::encode($diagnostico->tipo) ?></td>
                            <td><?= Html::encode($diagnostico->resultado) ?></td>
                            <td><?= Html::a('Ver diagnóstico', ['/diagnostico/view', 'id' => $diagnostico->id], ['class' => 'btn btn-info btn-sm']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
        </div>
    </section>

</div>
