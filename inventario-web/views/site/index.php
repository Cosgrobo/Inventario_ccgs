<?php

use app\models\Diagnostico;
use app\models\Equipo;
use app\models\Mantenimiento;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array<string, int> $estadosEquipo */
/** @var int $equiposSinEstadoAsignado */
/** @var int $totalEquiposActivos */
/** @var int $equiposFueraDeServicio */
/** @var int $mantenimientosDelMes */
/** @var Mantenimiento[] $mantenimientosRecientes */
/** @var Diagnostico[] $diagnosticosRecientes */
/** @var Equipo[] $equiposPorAtender */

$this->title = 'Panel general';
$this->params['breadcrumbs'][] = $this->title;

$tarjetasEstadisticas = [
    [
        'titulo' => 'Equipos activos',
        'valor' => $totalEquiposActivos,
        'detalle' => 'En el inventario',
        'icono' => '▦',
        'clase' => 'dashboard-tone-neutral',
    ],
    [
        'titulo' => 'Funcionando',
        'valor' => $estadosEquipo['Funcionando'],
        'detalle' => 'Estado general actual',
        'icono' => '✓',
        'clase' => 'dashboard-tone-good',
    ],
    [
        'titulo' => 'En revisión',
        'valor' => $estadosEquipo['En revisión'],
        'detalle' => 'Requieren seguimiento',
        'icono' => '⌕',
        'clase' => 'dashboard-tone-review',
    ],
    [
        'titulo' => 'Fuera de servicio',
        'valor' => $estadosEquipo['Fuera de servicio'],
        'detalle' => 'Situación técnica',
        'icono' => '!',
        'clase' => 'dashboard-tone-alert',
    ],
];

$clasesResultado = [
    'Funcional' => 'dashboard-badge-good',
    'Funcional con fallas' => 'dashboard-badge-review',
    'No funcional' => 'dashboard-badge-alert',
    'Pendiente' => 'dashboard-badge-neutral',
];

$this->registerCss(<<<'CSS'
.dashboard-home {
    --dashboard-card-border: var(--bs-border-color);
    padding-bottom: 2rem;
}
.dashboard-home-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 1.5rem;
}
.dashboard-home-header h1 {
    margin-bottom: .35rem;
    font-size: clamp(1.6rem, 2.2vw, 2rem);
    font-weight: 650;
}
.dashboard-home-subtitle {
    margin: 0;
    color: var(--bs-secondary-color);
}
.dashboard-home-actions {
    display: flex;
    flex-wrap: wrap;
    gap: .5rem;
}
.dashboard-card {
    height: 100%;
    border: 1px solid var(--dashboard-card-border);
    border-radius: var(--bs-border-radius-xl);
    background: var(--bs-body-bg);
    box-shadow: 0 .2rem .8rem rgba(31, 45, 61, .035);
}
.dashboard-maintenance-action {
    color: #d94717;
    border: 1px solid #f05a28;
    font-weight: 600;
}
.dashboard-maintenance-action:hover,
.dashboard-maintenance-action:focus-visible {
    color: #fff;
    border-color: #f05a28;
    background: #f05a28;
    box-shadow: 0 0 0 .2rem rgba(255, 202, 40, .32);
}
[data-bs-theme="dark"] .dashboard-maintenance-action {
    color: #ff9a73;
    border-color: #ff7040;
}
[data-bs-theme="dark"] .dashboard-maintenance-action:hover,
[data-bs-theme="dark"] .dashboard-maintenance-action:focus-visible {
    color: #fff;
    border-color: #ff7040;
    background: #c84417;
    box-shadow: 0 0 0 .2rem rgba(255, 211, 79, .3);
}
.dashboard-stat-card {
    min-height: 142px;
    padding: 1.1rem 1.2rem;
}
.dashboard-stat-heading {
    display: flex;
    align-items: center;
    gap: .65rem;
    color: var(--bs-secondary-color);
    font-size: .9rem;
    font-weight: 600;
}
.dashboard-stat-icon {
    display: inline-flex;
    width: 2rem;
    height: 2rem;
    align-items: center;
    justify-content: center;
    border-radius: .55rem;
    font-size: 1rem;
    font-weight: 700;
}
.dashboard-stat-value {
    margin-top: .6rem;
    font-size: 2rem;
    font-weight: 650;
    line-height: 1.1;
}
.dashboard-stat-detail {
    margin-top: .45rem;
    color: var(--bs-secondary-color);
    font-size: .82rem;
}
.dashboard-tone-neutral .dashboard-stat-icon { color: #475569; background: #f1f5f9; }
.dashboard-tone-good .dashboard-stat-icon { color: #276749; background: #edf8f0; }
.dashboard-tone-review .dashboard-stat-icon { color: #684b00; background: #fff4c2; }
.dashboard-tone-alert .dashboard-stat-icon { color: #963c3c; background: #fbefef; }
.dashboard-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    padding: 1.1rem 1.2rem;
    border-bottom: 1px solid var(--dashboard-card-border);
}
.dashboard-card-header h2 {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 650;
}
.dashboard-card-body { padding: 1.2rem; }
.dashboard-state-row { margin-bottom: 1.05rem; }
.dashboard-state-row:last-child { margin-bottom: 0; }
.dashboard-state-label {
    display: flex;
    justify-content: space-between;
    gap: .75rem;
    margin-bottom: .4rem;
    font-size: .9rem;
}
.dashboard-state-track {
    height: .48rem;
    overflow: hidden;
    border-radius: 1rem;
    background: var(--bs-secondary-bg);
}
.dashboard-state-fill { height: 100%; border-radius: inherit; }
.dashboard-fill-unassigned {
    background: linear-gradient(90deg, #778ba6, #b5c9e6);
    box-shadow: 0 0 7px rgba(90, 139, 205, .42);
}
.dashboard-fill-good {
    background: linear-gradient(90deg, #00a956, #48f28d);
    box-shadow: 0 0 8px rgba(0, 205, 105, .52);
}
.dashboard-fill-review {
    background: linear-gradient(90deg, #f05a28, #ffca28);
    box-shadow: 0 0 8px rgba(255, 202, 40, .42);
}
.dashboard-fill-service {
    background: linear-gradient(90deg, #0666ad, #168fe0);
    box-shadow: 0 0 8px rgba(8, 127, 209, .42);
}
.dashboard-fill-alert {
    background: linear-gradient(90deg, #dc3151, #ff7087);
    box-shadow: 0 0 8px rgba(231, 53, 83, .5);
}
[data-bs-theme="dark"] .dashboard-state-track {
    overflow: visible;
    background: #111827;
    box-shadow: inset 0 1px 3px rgba(0, 0, 0, .75), 0 0 0 1px rgba(148, 163, 184, .12);
}
[data-bs-theme="dark"] .dashboard-state-fill { filter:saturate(1.35); }
[data-bs-theme="dark"] .dashboard-fill-unassigned {
    background:linear-gradient(90deg,#7c8ba5,#cbd5e1);
    box-shadow:0 0 8px rgba(203,213,225,.62),0 0 15px rgba(203,213,225,.3);
}
[data-bs-theme="dark"] .dashboard-fill-good {
    background:linear-gradient(90deg,#00c96b,#39ff9a);
    box-shadow:0 0 8px rgba(57,255,154,.75),0 0 17px rgba(57,255,154,.4);
}
[data-bs-theme="dark"] .dashboard-fill-review {
    background:linear-gradient(90deg,#f05a28,#ffd34f);
    box-shadow:0 0 8px rgba(255,211,79,.65),0 0 17px rgba(255,211,79,.35);
}
[data-bs-theme="dark"] .dashboard-fill-service {
    background:linear-gradient(90deg,#087fd1,#54b5f2);
    box-shadow:0 0 8px rgba(84,181,242,.65),0 0 17px rgba(84,181,242,.35);
}
[data-bs-theme="dark"] .dashboard-fill-alert {
    background:linear-gradient(90deg,#e52c56,#ff6685);
    box-shadow:0 0 8px rgba(255,102,133,.78),0 0 17px rgba(255,102,133,.42);
}
.dashboard-badge {
    display: inline-block;
    padding: .28rem .55rem;
    border: 1px solid transparent;
    border-radius: 999px;
    font-size: .78rem;
    font-weight: 600;
    white-space: nowrap;
}
.dashboard-badge-good { color: #276749; border-color: #d5eadc; background: #edf8f0; }
.dashboard-badge-review { color: #684b00; border-color: #e6b817; background: #fff4c2; }
.dashboard-badge-service { color: #075b96; border-color: #a9d3ef; background: #e4f3ff; }
.dashboard-badge-alert { color: #963c3c; border-color: #f0dada; background: #fbefef; }
.dashboard-badge-neutral { color: #52606d; border-color: #e1e6eb; background: #f3f5f7; }
.dashboard-alert-summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    padding: .85rem 0;
    border-bottom: 1px solid var(--dashboard-card-border);
}
.dashboard-alert-summary:first-child { padding-top: 0; }
.dashboard-alert-summary:last-child { padding-bottom: 0; border-bottom: 0; }
.dashboard-alert-count { font-size: 1.25rem; font-weight: 650; }
.dashboard-alert-label { color: var(--bs-secondary-color); font-size: .85rem; }
.dashboard-attention-list { margin: 1rem 0 0; padding: 0; list-style: none; }
.dashboard-attention-list li + li { border-top: 1px solid var(--dashboard-card-border); }
.dashboard-attention-list a {
    display: flex;
    justify-content: space-between;
    gap: .75rem;
    padding: .65rem 0;
    color: inherit;
    text-decoration: none;
}
.dashboard-attention-list a:hover { color: var(--bs-link-color); }
.dashboard-recent-table { margin: 0; vertical-align: middle; }
.dashboard-recent-table th {
    padding: .75rem 1.2rem;
    border-bottom-width: 1px;
    color: var(--bs-secondary-color);
    font-size: .8rem;
    font-weight: 600;
    white-space: nowrap;
}
.dashboard-recent-table td { padding: .8rem 1.2rem; }
.dashboard-recent-table tbody tr { transition: background-color .15s ease; }
.dashboard-recent-table tbody tr:hover { background: color-mix(in srgb, var(--bs-primary) 3%, var(--bs-body-bg)); }
.dashboard-record-link { font-weight: 600; text-decoration: none; }
.dashboard-diagnosis-item {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: .75rem;
    padding: .85rem 0;
    border-bottom: 1px solid var(--dashboard-card-border);
}
.dashboard-diagnosis-item:first-child { padding-top: 0; }
.dashboard-diagnosis-item:last-child { padding-bottom: 0; border-bottom: 0; }
.dashboard-empty-state { color: var(--bs-secondary-color); font-size: .9rem; }
@media (max-width: 767.98px) {
    .dashboard-home-header { flex-direction: column; }
    .dashboard-home-actions { width: 100%; }
    .dashboard-home-actions .btn { flex: 1 1 auto; }
}
CSS);
?>

<div class="dashboard-home">
    <header class="dashboard-home-header">
        <div>
            <h1><?= Html::encode($this->title) ?></h1>
            <p class="dashboard-home-subtitle">Resumen del inventario y de la actividad técnica.</p>
        </div>
        <div class="dashboard-home-actions">
            <?= Html::a('Registrar equipo', ['/equipo/create'], ['class' => 'btn btn-success']) ?>
            <?= Html::a('Registrar mantenimiento', ['/mantenimiento/create'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </header>

    <div class="row g-3 mb-4">
        <?php foreach ($tarjetasEstadisticas as $tarjeta): ?>
            <div class="col-12 col-sm-6 col-xl-3">
                <section class="dashboard-card dashboard-stat-card <?= Html::encode($tarjeta['clase']) ?>">
                    <div class="dashboard-stat-heading">
                        <span class="dashboard-stat-icon" aria-hidden="true"><?= Html::encode($tarjeta['icono']) ?></span>
                        <?= Html::encode($tarjeta['titulo']) ?>
                    </div>
                    <div class="dashboard-stat-value"><?= Html::encode($tarjeta['valor']) ?></div>
                    <div class="dashboard-stat-detail"><?= Html::encode($tarjeta['detalle']) ?></div>
                </section>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-7">
            <section class="dashboard-card">
                <div class="dashboard-card-header">
                    <h2>Estado del inventario</h2>
                    <?= Html::a('Ver equipos', ['/equipo/index'], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
                </div>
                <div class="dashboard-card-body">
                    <?php
                    $configuracionEstados = [
                        'Sin estado asignado' => 'unassigned',
                        'Funcionando' => 'good',
                        'En revisión' => 'review',
                        'En mantenimiento' => 'service',
                        'Fuera de servicio' => 'alert',
                    ];
                    foreach ($configuracionEstados as $estado => $clase):
                        $cantidad = $estadosEquipo[$estado];
                        $porcentaje = $totalEquiposActivos > 0
                            ? (int) round($cantidad * 100 / $totalEquiposActivos)
                            : 0;
                    ?>
                        <div class="dashboard-state-row">
                            <div class="dashboard-state-label">
                                <span><?= Html::encode($estado) ?></span>
                                <span class="text-muted"><?= Html::encode($cantidad) ?> · <?= Html::encode($porcentaje) ?>%</span>
                            </div>
                            <div
                                class="dashboard-state-track"
                                role="progressbar"
                                aria-label="<?= Html::encode($estado) ?>"
                                aria-valuenow="<?= Html::encode($porcentaje) ?>"
                                aria-valuemin="0"
                                aria-valuemax="100"
                            >
                                <div class="dashboard-state-fill dashboard-fill-<?= Html::encode($clase) ?>" style="width: <?= Html::encode($porcentaje) ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-5">
            <section class="dashboard-card">
                <div class="dashboard-card-header">
                    <h2>Atención prioritaria</h2>
                </div>
                <div class="dashboard-card-body">
                    <div class="dashboard-alert-summary">
                        <div>
                            <div class="dashboard-alert-count"><?= Html::encode($equiposFueraDeServicio) ?></div>
                            <div class="dashboard-alert-label">Equipos activos fuera de servicio</div>
                        </div>
                        <?= Html::a('Revisar', ['/equipo/index', 'EquipoSearch' => ['estado_general' => 'Fuera de servicio']], ['class' => 'btn btn-sm btn-outline-danger']) ?>
                    </div>
                    <div class="dashboard-alert-summary">
                        <div>
                            <div class="dashboard-alert-count"><?= Html::encode($equiposSinEstadoAsignado) ?></div>
                            <div class="dashboard-alert-label">Equipos sin diagnóstico inicial</div>
                        </div>
                        <?= Html::a('Consultar', ['/equipo/index', 'EquipoSearch' => ['estado_general' => 'Sin diagnóstico inicial']], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
                    </div>
                    <div class="dashboard-alert-summary">
                        <div>
                            <div class="dashboard-alert-count"><?= Html::encode($mantenimientosDelMes) ?></div>
                            <div class="dashboard-alert-label">Mantenimientos registrados este mes</div>
                        </div>
                        <?= Html::a('Historial', ['/mantenimiento/index'], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
                    </div>

                    <?php if (!empty($equiposPorAtender)): ?>
                        <ul class="dashboard-attention-list">
                            <?php foreach ($equiposPorAtender as $equipo): ?>
                                <li>
                                    <?= Html::a(
                                        '<span>' . Html::encode($equipo->codigo) . '</span><span class="text-muted">Ver ficha →</span>',
                                        ['/equipo/view', 'id' => $equipo->id]
                                    ) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <section class="dashboard-card">
                <div class="dashboard-card-header">
                    <h2>Mantenimientos recientes</h2>
                    <?= Html::a('Ver historial', ['/mantenimiento/index'], ['class' => 'btn btn-sm dashboard-maintenance-action']) ?>
                </div>
                <?php if (empty($mantenimientosRecientes)): ?>
                    <div class="dashboard-card-body dashboard-empty-state">Aún no hay mantenimientos registrados.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table dashboard-recent-table">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Equipo</th>
                                    <th>Tipo</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mantenimientosRecientes as $mantenimiento): ?>
                                    <tr>
                                        <td><?= Html::encode(Yii::$app->formatter->asDate($mantenimiento->fecha)) ?></td>
                                        <td>
                                            <?= Html::a(
                                                Html::encode($mantenimiento->equipo->codigo ?? 'Equipo'),
                                                ['/equipo/view', 'id' => $mantenimiento->equipo_id],
                                                ['class' => 'dashboard-record-link']
                                            ) ?>
                                        </td>
                                        <td><?= Html::encode($mantenimiento->tipo) ?></td>
                                        <td>
                                            <?= Html::a('Ver mantenimiento', ['/mantenimiento/view', 'id' => $mantenimiento->id], [
                                                'class' => 'btn btn-sm dashboard-maintenance-action',
                                            ]) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <div class="col-12 col-xl-4">
            <section class="dashboard-card">
                <div class="dashboard-card-header">
                    <h2>Diagnósticos recientes</h2>
                    <?= Html::a('Ver todos', ['/diagnostico/index'], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
                </div>
                <div class="dashboard-card-body">
                    <?php if (empty($diagnosticosRecientes)): ?>
                        <div class="dashboard-empty-state">Aún no hay diagnósticos registrados.</div>
                    <?php else: ?>
                        <?php foreach ($diagnosticosRecientes as $diagnostico): ?>
                            <?php $claseResultado = $clasesResultado[$diagnostico->resultado] ?? 'dashboard-badge-neutral'; ?>
                            <div class="dashboard-diagnosis-item">
                                <div>
                                    <?= Html::a(
                                        Html::encode($diagnostico->equipo->codigo ?? 'Equipo'),
                                        ['/diagnostico/view', 'id' => $diagnostico->id],
                                        ['class' => 'dashboard-record-link']
                                    ) ?>
                                    <div class="small text-muted">
                                        <?= Html::encode($diagnostico->tipo) ?> ·
                                        <?= Html::encode(Yii::$app->formatter->asDate($diagnostico->fecha)) ?>
                                    </div>
                                </div>
                                <span class="dashboard-badge <?= Html::encode($claseResultado) ?>">
                                    <?= Html::encode($diagnostico->resultado) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>
</div>
