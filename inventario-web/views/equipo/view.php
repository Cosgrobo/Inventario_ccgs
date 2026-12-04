<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Equipo $model */

$this->title = $model->codigo;
$this->params['breadcrumbs'][] = [
    'label' => 'Equipos activos',
    'url' => ['index'],
];
$this->params['breadcrumbs'][] = $this->title;

\yii\web\YiiAsset::register($this);

$diagnosticos = $model->getDiagnosticos()
    ->orderBy(['fecha' => SORT_DESC, 'id' => SORT_DESC])
    ->all();
$mantenimientos = $model->getMantenimientos()
    ->orderBy(['fecha' => SORT_DESC, 'id' => SORT_DESC])
    ->all();
$evidencias = $model->evidencias;
$tieneDiagnosticoInicial = false;
foreach ($diagnosticos as $diagnostico) {
    if ($diagnostico->tipo === 'Diagnóstico inicial') {
        $tieneDiagnosticoInicial = true;
        break;
    }
}
$estadoEquipo = $tieneDiagnosticoInicial
    ? ($model->estado_general ?: 'Sin diagnóstico inicial')
    : 'Sin diagnóstico inicial';
$claseEstado = [
    'Funcionando' => 'funcionando',
    'En revisión' => 'revision',
    'En mantenimiento' => 'mantenimiento',
    'Fuera de servicio' => 'fuera-servicio',
][$estadoEquipo] ?? 'desconocido';
$tabsId = 'equipo-historial-' . $model->id;
$fotoEquipo = $model->foto_perfil
    ? Yii::getAlias('@web/' . $model->foto_perfil)
    : null;
$fotoModalId = 'equipo-foto-modal-' . $model->id;

$this->registerCss(<<<'CSS'
.equipo-view { max-width: 1440px; margin: 0 auto 2rem; }
.equipo-detalle-header { display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; margin-bottom:1.25rem; }
.equipo-detalle-titulo { margin:0; font-size:clamp(1.7rem,3vw,2.25rem); font-weight:750; letter-spacing:-.03em; }
.equipo-detalle-subtitulo { margin:.35rem 0 0; color:var(--bs-secondary-color); }
.equipo-detalle-badges { display:flex; flex-wrap:wrap; align-items:center; gap:.5rem; margin-top:.8rem; }
.equipo-detalle-badge { display:inline-flex; align-items:center; gap:.4rem; padding:.35rem .7rem; border:1px solid transparent; border-radius:999px; font-size:.85rem; font-weight:650; white-space:nowrap; }
.equipo-detalle-badge.funcionando { color:#276749; border-color:#d5eadc; background:#edf8f0; }
.equipo-detalle-badge.revision { color:#805b16; border-color:#f0e4c4; background:#fbf5e7; }
.equipo-detalle-badge.mantenimiento { color:#52606d; border-color:#dfe4e9; background:#eef1f4; }
.equipo-detalle-badge.fuera-servicio { color:#963c3c; border-color:#f0dada; background:#fbefef; }
.equipo-detalle-badge.desconocido { color:#52606d; border-color:#e1e6eb; background:#f3f5f7; }
.equipo-detalle-badge.registro { color:var(--bs-secondary-color); border-color:var(--bs-border-color); background:var(--bs-tertiary-bg); }
.equipo-detalle-actions { display:flex; flex-wrap:wrap; justify-content:flex-end; gap:.55rem; }
.equipo-detalle-overview { display:grid; grid-template-columns:minmax(0,1.7fr) minmax(230px,.8fr); gap:1rem; margin-bottom:1.5rem; }
.equipo-detalle-card { overflow:hidden; border:1px solid var(--bs-border-color); border-radius:var(--bs-border-radius-lg); background:var(--bs-body-bg); box-shadow:0 .25rem .9rem rgba(31,45,61,.04); }
.equipo-detalle-card-heading { padding:1rem 1.15rem; border-bottom:1px solid var(--bs-border-color); background:var(--bs-tertiary-bg); }
.equipo-detalle-card-heading h2,.equipo-detalle-section-heading h2 { margin:0; font-size:1.05rem; font-weight:700; }
.equipo-detalle-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:0; }
.equipo-detalle-dato { min-width:0; padding:.9rem 1.15rem; border-bottom:1px solid var(--bs-border-color); }
.equipo-detalle-dato:nth-last-child(-n+3) { border-bottom:0; }
.equipo-detalle-label { margin-bottom:.2rem; color:var(--bs-secondary-color); font-size:.76rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; }
.equipo-detalle-value { overflow-wrap:anywhere; font-weight:550; }
.equipo-detalle-foto-panel { display:flex; min-height:100%; flex-direction:column; }
.equipo-detalle-foto { display:block; width:100%; max-width:none; min-height:210px; max-height:270px; aspect-ratio:4/3; flex:1; border-radius:0; object-fit:cover; background:var(--bs-tertiary-bg); }
.equipo-detalle-foto-vacia { display:grid; min-height:210px; place-items:center; color:var(--bs-secondary-color); font-size:3rem; }
.equipo-detalle-foto-caption { padding:.7rem 1rem; color:var(--bs-secondary-color); font-size:.82rem; }
.equipo-foto-abrir { display:block; width:100%; padding:0; overflow:hidden; border:0; background:transparent; cursor:zoom-in; }
.equipo-foto-abrir:focus-visible { outline:3px solid var(--bs-primary); outline-offset:-3px; }
.equipo-foto-dialog { width:fit-content; max-width:94vw; max-height:92vh; padding:0; overflow:visible; border:0; border-radius:var(--bs-border-radius-lg); color:#fff; background:transparent; }
.equipo-foto-dialog::backdrop { background:rgba(12,16,20,.82); backdrop-filter:blur(2px); }
.equipo-foto-dialog-contenido { position:relative; display:grid; max-height:92vh; place-items:center; overflow:hidden; border-radius:var(--bs-border-radius-lg); background:#111820; }
.equipo-foto-dialog img { display:block; max-width:94vw; max-height:84vh; object-fit:contain; }
.equipo-foto-dialog-cerrar { position:absolute; z-index:1; top:.65rem; right:.65rem; display:grid; width:2.5rem; height:2.5rem; place-items:center; border:1px solid rgba(255,255,255,.45); border-radius:50%; color:#fff; background:rgba(0,0,0,.65); font-size:1.65rem; line-height:1; }
.equipo-detalle-section { margin:1.5rem 0; }
.equipo-detalle-section-heading { display:flex; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:.75rem; }
.equipo-detalle-section-note { margin:.3rem 0 0; color:var(--bs-secondary-color); font-size:.88rem; }
.equipo-detalle-table-wrap { overflow-x:auto; }
.equipo-detalle-table { min-width:720px; margin-bottom:0; }
.equipo-detalle-table thead th { background:var(--bs-tertiary-bg); color:var(--bs-secondary-color); font-size:.75rem; letter-spacing:.04em; text-transform:uppercase; white-space:nowrap; }
.equipo-detalle-table td,.equipo-detalle-table th { padding:.8rem .9rem; vertical-align:middle; }
.equipo-detalle-tabs { display:flex; flex-wrap:wrap; gap:.2rem; margin:0; padding:.4rem .5rem 0; border-bottom:1px solid var(--bs-border-color); background:var(--bs-tertiary-bg); }
.equipo-detalle-tab { padding:.7rem .9rem; border:0; border-bottom:2px solid transparent; border-radius:.35rem .35rem 0 0; color:var(--bs-secondary-color); background:transparent; font-weight:650; }
.equipo-detalle-tab:hover { color:var(--bs-primary); }
.equipo-detalle-tab[aria-selected="true"] { border-bottom-color:var(--bs-primary); color:var(--bs-primary); background:var(--bs-body-bg); }
.equipo-detalle-panel { padding:1rem; }
.equipo-detalle-panel[hidden] { display:none; }
.equipo-detalle-empty { padding:1rem; border:1px dashed var(--bs-border-color); border-radius:var(--bs-border-radius); color:var(--bs-secondary-color); background:var(--bs-tertiary-bg); }
.equipo-detalle-evidencia-foto { display:block; width:100%; aspect-ratio:4/3; object-fit:cover; background:var(--bs-tertiary-bg); }
.equipo-detalle-evidencia-pie { font-size:.9rem; line-height:1.4; }
@media(max-width:900px) { .equipo-detalle-overview { grid-template-columns:minmax(0,1.35fr) minmax(210px,.8fr); } .equipo-detalle-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } .equipo-detalle-dato:nth-last-child(-n+3) { border-bottom:1px solid var(--bs-border-color); } .equipo-detalle-dato:nth-last-child(-n+2) { border-bottom:0; } }
@media(max-width:650px) { .equipo-detalle-header { flex-direction:column; } .equipo-detalle-actions { justify-content:flex-start; } .equipo-detalle-overview { grid-template-columns:1fr; } .equipo-detalle-grid { grid-template-columns:1fr 1fr; } .equipo-detalle-tab { flex:1 1 auto; padding-inline:.55rem; font-size:.9rem; } .equipo-detalle-section-heading { align-items:flex-start; flex-direction:column; } }
CSS);
?>

<div class="equipo-view">
    <header class="equipo-detalle-header">
        <div>
            <h1 class="equipo-detalle-titulo"><?= Html::encode($model->codigo) ?></h1>
            <p class="equipo-detalle-subtitulo">
                <?= Html::encode($model->tipo) ?>
                <?php if ($model->fabricante || $model->modelo): ?>
                    · <?= Html::encode(trim(($model->fabricante ?? '') . ' ' . ($model->modelo ?? ''))) ?>
                <?php endif; ?>
            </p>
            <div class="equipo-detalle-badges">
                <span class="equipo-detalle-badge <?= $claseEstado ?>"><?= Html::encode($estadoEquipo) ?></span>
                <span class="equipo-detalle-badge registro">Registro: <?= Html::encode($model->estado_registro) ?></span>
            </div>
        </div>
        <nav class="equipo-detalle-actions" aria-label="Acciones del equipo">
            <?= Html::a('Editar equipo', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?php if (empty($model->componentes)): ?>
                <?= Html::a('Registrar componentes', ['/componente/multiple', 'equipo_id' => $model->id], ['class' => 'btn btn-success']) ?>
            <?php endif; ?>
            <?php if (
                $model->estado_registro === 'Activo'
                && !empty($model->componentes)
                && $tieneDiagnosticoInicial
            ): ?>
                <?= Html::a('Registrar mantenimiento', ['/mantenimiento/create', 'equipo_id' => $model->id], ['class' => 'btn btn-outline-success']) ?>
            <?php endif; ?>
            <?= Html::a('Registrar evidencia', ['/evidencia/create', 'equipo_id' => $model->id], ['class' => 'btn btn-outline-secondary']) ?>
            <?= Html::a('Volver a equipos', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </nav>
    </header>

    <section class="equipo-detalle-overview" aria-label="Resumen del equipo">
        <div class="equipo-detalle-card">
            <div class="equipo-detalle-card-heading"><h2>Datos del equipo</h2></div>
            <div class="equipo-detalle-grid">
                <div class="equipo-detalle-dato"><div class="equipo-detalle-label">Número de serie</div><div class="equipo-detalle-value"><?= Html::encode($model->numero_serie ?: '') ?></div></div>
                <div class="equipo-detalle-dato"><div class="equipo-detalle-label">Ubicación</div><div class="equipo-detalle-value"><?= Html::encode($model->ubicacion ?: '') ?></div></div>
                <div class="equipo-detalle-dato"><div class="equipo-detalle-label">Sistema operativo</div><div class="equipo-detalle-value"><?= Html::encode($model->sistema_operativo_actual ?: '') ?></div></div>
                <div class="equipo-detalle-dato"><div class="equipo-detalle-label">Fabricante</div><div class="equipo-detalle-value"><?= Html::encode($model->fabricante ?: '') ?></div></div>
                <div class="equipo-detalle-dato"><div class="equipo-detalle-label">Modelo</div><div class="equipo-detalle-value"><?= Html::encode($model->modelo ?: '') ?></div></div>
                <div class="equipo-detalle-dato"><div class="equipo-detalle-label">Fecha de registro</div><div class="equipo-detalle-value"><?= Html::encode($model->created_at ?: '') ?></div></div>
                <div class="equipo-detalle-dato"><div class="equipo-detalle-label">Última actualización</div><div class="equipo-detalle-value"><?= Html::encode($model->updated_at ?: '') ?></div></div>
                <?php if ($model->estado_registro === 'Dado de baja'): ?>
                    <div class="equipo-detalle-dato"><div class="equipo-detalle-label">Fecha de baja</div><div class="equipo-detalle-value"><?= Html::encode($model->fecha_baja ?: '') ?></div></div>
                    <div class="equipo-detalle-dato"><div class="equipo-detalle-label">Motivo de baja</div><div class="equipo-detalle-value"><?= Html::encode($model->motivo_baja ?: '') ?></div></div>
                <?php endif; ?>
                <?php if ($model->observaciones): ?>
                    <div class="equipo-detalle-dato" style="grid-column:1/-1"><div class="equipo-detalle-label">Observaciones</div><div class="equipo-detalle-value"><?= nl2br(Html::encode($model->observaciones)) ?></div></div>
                <?php endif; ?>
            </div>
        </div>

        <figure class="equipo-detalle-card equipo-detalle-foto-panel mb-0">
            <?php if ($fotoEquipo !== null): ?>
                <button class="equipo-foto-abrir" type="button" data-foto-abrir="<?= Html::encode($fotoModalId) ?>" aria-haspopup="dialog" aria-controls="<?= Html::encode($fotoModalId) ?>" aria-label="Ampliar foto de <?= Html::encode($model->codigo) ?>">
                    <?= Html::img($fotoEquipo, [
                        'class' => 'equipo-detalle-foto',
                        'alt' => 'Foto de ' . $model->codigo . '. Selecciona para ampliar.',
                    ]) ?>
                </button>
            <?php else: ?>
                <div class="equipo-detalle-foto equipo-detalle-foto-vacia" aria-label="Sin foto">&#128187;</div>
            <?php endif; ?>
            <figcaption class="equipo-detalle-foto-caption">Identificación visual del equipo · Haz clic en la foto para ampliarla</figcaption>
        </figure>
    </section>

    <?php if ($fotoEquipo !== null): ?>
        <dialog class="equipo-foto-dialog" id="<?= Html::encode($fotoModalId) ?>" aria-labelledby="<?= Html::encode($fotoModalId) ?>-titulo">
            <div class="equipo-foto-dialog-contenido">
                <h2 class="visually-hidden" id="<?= Html::encode($fotoModalId) ?>-titulo">Foto ampliada del equipo <?= Html::encode($model->codigo) ?></h2>
                <button class="equipo-foto-dialog-cerrar" type="button" data-foto-cerrar aria-label="Cerrar foto ampliada">&times;</button>
                <?= Html::img($fotoEquipo, ['alt' => 'Foto ampliada del equipo ' . $model->codigo]) ?>
            </div>
        </dialog>
    <?php endif; ?>

    <section class="equipo-detalle-section">
        <div class="equipo-detalle-section-heading">
            <div>
                <h2>Componentes</h2>
                <p class="equipo-detalle-section-note">Estado actual del hardware registrado. Las altas, reemplazos y retiros se documentan desde un mantenimiento.</p>
            </div>
        </div>
        <?php if (empty($model->componentes)): ?>
            <div class="equipo-detalle-empty">
                Este equipo todavía no tiene componentes registrados. Usa “Registrar componentes” para completar su ficha técnica.
            </div>
        <?php else: ?>
            <div class="equipo-detalle-card equipo-detalle-table-wrap">
                <table class="table table-hover equipo-detalle-table">
                    <thead><tr><th>Componente</th><th>Marca</th><th>Modelo</th><th>Número de serie</th><th>Capacidad</th><th>Estado</th><th>Observaciones</th></tr></thead>
                    <tbody>
                    <?php foreach ($model->componentes as $componente): ?>
                        <tr>
                            <td class="fw-semibold"><?= Html::encode($componente->tipo) ?></td>
                            <td><?= Html::encode($componente->marca ?? '') ?></td>
                            <td><?= Html::encode($componente->modelo ?? '') ?></td>
                            <td><?= Html::encode($componente->numero_serie ?? '') ?></td>
                            <td>
                                <?= Html::encode($componente->capacidad ?? '') ?>
                                <?php if ($componente->tipo === 'RAM' && $componente->cantidad_modulos): ?>
                                    <div class="small text-body-secondary"><?= Html::encode($componente->cantidad_modulos) ?> módulos</div>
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
    </section>

    <section class="equipo-detalle-section" aria-label="Historial del equipo">
        <h2 class="mb-3">Historial del equipo</h2>
        <div class="equipo-detalle-card">
            <div class="equipo-detalle-tabs" role="tablist" aria-label="Secciones del historial">
                <button class="equipo-detalle-tab" id="<?= $tabsId ?>-diagnosticos-tab" type="button" role="tab" aria-controls="<?= $tabsId ?>-diagnosticos" aria-selected="true">Diagnósticos <span class="badge text-bg-secondary ms-1"><?= count($diagnosticos) ?></span></button>
                <button class="equipo-detalle-tab" id="<?= $tabsId ?>-mantenimientos-tab" type="button" role="tab" aria-controls="<?= $tabsId ?>-mantenimientos" aria-selected="false" tabindex="-1">Mantenimientos <span class="badge text-bg-secondary ms-1"><?= count($mantenimientos) ?></span></button>
                <button class="equipo-detalle-tab" id="<?= $tabsId ?>-evidencias-tab" type="button" role="tab" aria-controls="<?= $tabsId ?>-evidencias" aria-selected="false" tabindex="-1">Evidencias <span class="badge text-bg-secondary ms-1"><?= count($evidencias) ?></span></button>
            </div>

            <div class="equipo-detalle-panel" id="<?= $tabsId ?>-diagnosticos" role="tabpanel" aria-labelledby="<?= $tabsId ?>-diagnosticos-tab" tabindex="0">
                <?php if (!$diagnosticos): ?>
                    <div class="equipo-detalle-empty">Este equipo todavía no tiene diagnósticos registrados.</div>
                <?php else: ?>
                    <div class="equipo-detalle-table-wrap"><table class="table table-hover equipo-detalle-table">
                        <thead><tr><th>Fecha</th><th>Tipo</th><th>Resultado</th><th>Fallas encontradas</th><th>Acciones</th></tr></thead>
                        <tbody><?php foreach ($diagnosticos as $diagnostico): ?>
                            <tr>
                                <td><?= Html::encode($diagnostico->fecha) ?></td>
                                <td><?= Html::encode($diagnostico->tipo) ?></td>
                                <td><?= Html::encode($diagnostico->resultado) ?></td>
                                <td><?= Html::encode($diagnostico->fallas_encontradas ?? '') ?></td>
                                <td><?= Html::a('Ver diagnóstico', ['/diagnostico/view', 'id' => $diagnostico->id], ['class' => 'btn btn-sm btn-outline-primary']) ?></td>
                            </tr>
                        <?php endforeach; ?></tbody>
                    </table></div>
                <?php endif; ?>
            </div>

            <div class="equipo-detalle-panel" id="<?= $tabsId ?>-mantenimientos" role="tabpanel" aria-labelledby="<?= $tabsId ?>-mantenimientos-tab" tabindex="0" hidden>
                <?php if (!$mantenimientos): ?>
                    <div class="equipo-detalle-empty">Este equipo todavía no tiene mantenimientos registrados.</div>
                <?php else: ?>
                    <div class="equipo-detalle-table-wrap"><table class="table table-hover equipo-detalle-table">
                        <thead><tr><th>Fecha</th><th>Tipo</th><th>Descripción</th><th>Resultado</th><th>Pendientes</th><th>Acciones</th></tr></thead>
                        <tbody><?php foreach ($mantenimientos as $mantenimiento): ?>
                            <tr>
                                <td><?= Html::encode($mantenimiento->fecha) ?></td>
                                <td><?= Html::encode($mantenimiento->tipo) ?></td>
                                <td><?= Html::encode($mantenimiento->descripcion ?? '') ?></td>
                                <td><?= Html::encode($mantenimiento->resultado ?? '') ?></td>
                                <td><?= Html::encode($mantenimiento->pendientes ?? '') ?></td>
                                <td><?= Html::a('Ver mantenimiento', ['/mantenimiento/view', 'id' => $mantenimiento->id], ['class' => 'btn btn-sm btn-outline-primary']) ?></td>
                            </tr>
                        <?php endforeach; ?></tbody>
                    </table></div>
                <?php endif; ?>
            </div>

            <div class="equipo-detalle-panel" id="<?= $tabsId ?>-evidencias" role="tabpanel" aria-labelledby="<?= $tabsId ?>-evidencias-tab" tabindex="0" hidden>
                <?php if (!$evidencias): ?>
                    <div class="equipo-detalle-empty">Este equipo todavía no tiene evidencias registradas.</div>
                <?php else: ?>
                    <?php
                    $evidenciasPorGrupo = ['mantenimientos' => [], 'diagnosticos' => [], 'otras' => []];
                    foreach ($evidencias as $evidencia) {
                        if ($evidencia->diagnostico_id !== null) {
                            $evidenciasPorGrupo['diagnosticos'][] = $evidencia;
                        } elseif ($evidencia->mantenimiento_id !== null) {
                            $evidenciasPorGrupo['mantenimientos'][] = $evidencia;
                        } else {
                            $evidenciasPorGrupo['otras'][] = $evidencia;
                        }
                    }
                    $titulosEvidencia = [
                        'mantenimientos' => 'Evidencias de mantenimientos',
                        'diagnosticos' => 'Evidencias de diagnósticos',
                        'otras' => 'Otras evidencias del equipo',
                    ];
                    ?>
                    <?php foreach (['mantenimientos', 'diagnosticos', 'otras'] as $grupoEvidencia): ?>
                        <?php if ($grupoEvidencia !== 'otras' || $evidenciasPorGrupo['otras']): ?>
                            <section class="mb-4">
                                <h3 class="h6 fw-bold mb-3"><?= Html::encode($titulosEvidencia[$grupoEvidencia]) ?></h3>
                                <?php if (!$evidenciasPorGrupo[$grupoEvidencia]): ?>
                                    <div class="equipo-detalle-empty">No hay evidencias registradas en este apartado.</div>
                                <?php else: ?>
                                    <div class="row g-3">
                                        <?php foreach ($evidenciasPorGrupo[$grupoEvidencia] as $evidencia): ?>
                                            <?php
                                            $mantenimientoRelacionado = $evidencia->mantenimiento;
                                            $diagnosticoRelacionado = $evidencia->diagnostico;
                                            if ($mantenimientoRelacionado === null && $diagnosticoRelacionado !== null) {
                                                $mantenimientoRelacionado = $diagnosticoRelacionado->mantenimiento;
                                            }
                                            $rutaArchivo = Yii::$app->request->baseUrl . '/' . ltrim($evidencia->ruta_relativa, '/');
                                            $esImagen = in_array(strtolower(pathinfo($evidencia->nombre_archivo, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'], true);
                                            ?>
                                            <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                                                <figure class="card h-100 mb-0">
                                                    <?php if ($esImagen): ?>
                                                        <?= Html::a(Html::img($rutaArchivo, ['class' => 'equipo-detalle-evidencia-foto card-img-top', 'alt' => 'Evidencia del equipo ' . $model->codigo]), $rutaArchivo, ['target' => '_blank', 'rel' => 'noopener noreferrer']) ?>
                                                    <?php else: ?>
                                                        <div class="card-body text-center bg-body-tertiary">
                                                            <span class="display-6" aria-hidden="true">📄</span>
                                                            <div><?= Html::encode($evidencia->nombre_archivo) ?></div>
                                                            <?= Html::a('Abrir archivo', $rutaArchivo, ['target' => '_blank', 'rel' => 'noopener noreferrer', 'class' => 'btn btn-outline-secondary btn-sm mt-2']) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <figcaption class="card-body equipo-detalle-evidencia-pie">
                                                        <?php if ($diagnosticoRelacionado !== null): ?>
                                                            <div class="fw-semibold">Diagnóstico #<?= Html::encode($diagnosticoRelacionado->id) ?> · <?= Html::encode($diagnosticoRelacionado->tipo) ?></div>
                                                            <div class="text-body-secondary"><?= Html::encode($diagnosticoRelacionado->fecha) ?></div>
                                                            <?php if ($mantenimientoRelacionado !== null): ?><div class="small mt-2">Mantenimiento #<?= Html::encode($mantenimientoRelacionado->id) ?> · <?= Html::encode($mantenimientoRelacionado->tipo) ?> · <?= Html::encode($mantenimientoRelacionado->fecha) ?></div><?php endif; ?>
                                                        <?php elseif ($mantenimientoRelacionado !== null): ?>
                                                            <div class="fw-semibold">Mantenimiento #<?= Html::encode($mantenimientoRelacionado->id) ?> · <?= Html::encode($mantenimientoRelacionado->tipo) ?></div>
                                                            <div class="text-body-secondary"><?= Html::encode($mantenimientoRelacionado->fecha) ?></div>
                                                        <?php else: ?>
                                                            <div class="fw-semibold">Evidencia del equipo</div>
                                                            <div class="text-body-secondary"><?= Html::encode($evidencia->fecha_captura ?? '') ?></div>
                                                        <?php endif; ?>
                                                        <?php if ($evidencia->descripcion): ?><div class="mt-2"><?= Html::encode($evidencia->descripcion) ?></div><?php endif; ?>
                                                    </figcaption>
                                                    <div class="card-footer bg-transparent"><?= Html::a('Ver registro', ['/evidencia/view', 'id' => $evidencia->id], ['class' => 'btn btn-outline-primary btn-sm']) ?></div>
                                                </figure>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<?php
$this->registerJs(<<<'JS'
(function () {
    document.querySelectorAll('[data-foto-abrir]').forEach(function (boton) {
        const dialog = document.getElementById(boton.getAttribute('data-foto-abrir'));
        if (!dialog || typeof dialog.showModal !== 'function') return;

        boton.addEventListener('click', function () {
            dialog.showModal();
        });

        const cerrar = dialog.querySelector('[data-foto-cerrar]');
        if (cerrar) cerrar.addEventListener('click', function () { dialog.close(); });

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) dialog.close();
        });
    });

    document.querySelectorAll('.equipo-detalle-tabs').forEach(function (tablist) {
        const tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));
        function activate(tab, moveFocus) {
            tabs.forEach(function (item) {
                const selected = item === tab;
                item.setAttribute('aria-selected', selected ? 'true' : 'false');
                item.tabIndex = selected ? 0 : -1;
                const panel = document.getElementById(item.getAttribute('aria-controls'));
                if (panel) panel.hidden = !selected;
            });
            if (moveFocus) tab.focus();
        }
        tabs.forEach(function (tab, index) {
            tab.addEventListener('click', function () { activate(tab, false); });
            tab.addEventListener('keydown', function (event) {
                let nextIndex = index;
                if (event.key === 'ArrowRight') nextIndex = (index + 1) % tabs.length;
                else if (event.key === 'ArrowLeft') nextIndex = (index - 1 + tabs.length) % tabs.length;
                else if (event.key === 'Home') nextIndex = 0;
                else if (event.key === 'End') nextIndex = tabs.length - 1;
                else return;
                event.preventDefault();
                activate(tabs[nextIndex], true);
            });
        });
    });
})();
JS);
?>
