<?php

use app\models\Equipo;
use yii\helpers\Html;

/** @var Equipo[] $equipos */
/** @var int[] $idsConDiagnosticoInicial */
/** @var string[] $filtros */
/** @var string $fechaEntrega */

$equiposConDiagnosticoInicial = array_fill_keys(
    array_map('intval', $idsConDiagnosticoInicial),
    true
);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Equipos</title>
    <style>
        @page { margin: 13mm 11mm 17mm; }
        body { color: #212529; font-family: "DejaVu Sans", sans-serif; font-size: 9pt; }
        .encabezado { margin-bottom: 5mm; }
        .institucion { margin: 0; color: #164f63; font-size: 11pt; font-weight: 600; text-align: center; }
        h1 { margin: 2mm 0 0; color: #233c56; font-size: 17pt; font-weight: 500; text-align: center; }
        .fecha-entrega { margin: 1mm 0 0; color: #233c56; font-size: 8.5pt; font-weight: 700; text-align: right; }
        .resumen { margin: 2mm 0 3mm; color: #6c757d; font-size: 7.5pt; }
        .filtros { margin-top: 1mm; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 8pt; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { padding: 2.4mm 2mm; border-bottom: .25mm solid #dee2e6; text-align: left; vertical-align: middle; overflow-wrap: break-word; }
        th { border-top: .25mm solid #dee2e6; background: #f8f9fa; color: #6c757d; font-size: 7pt; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        tbody tr:nth-child(even) { background: #fafbfc; }
        .identidad { white-space: nowrap; }
        .codigo { color: #212529; font-weight: 700; }
        .tipo { margin-top: .7mm; color: #6c757d; font-size: 7.5pt; }
        .badge { display: inline-block; padding: 1.1mm 2mm; border: .25mm solid; border-radius: 5mm; font-size: 7.5pt; font-weight: 600; white-space: nowrap; }
        .funcionando { color: #276749; border-color: #d5eadc; background: #edf8f0; }
        .revision { color: #805b16; border-color: #f0e4c4; background: #fbf5e7; }
        .fuera-servicio { color: #963c3c; border-color: #f0dada; background: #fbefef; }
        .desconocido, .sin-diagnostico { color: #52606d; border-color: #e1e6eb; background: #f3f5f7; }
        .sin-diagnostico { border-color: #dfe4e9; background: #eef1f4; }
    </style>
</head>
<body>
    <header class="encabezado">
        <p class="institucion">Centro del Cambio Global y la Sustentabilidad, A.C.</p>
        <h1>Relación de equipos</h1>
        <p class="fecha-entrega">Fecha de entrega: <?= Html::encode($fechaEntrega) ?></p>
        <p class="resumen">
            <?= count($equipos) ?> <?= count($equipos) === 1 ? 'equipo' : 'equipos' ?>
            · Inventario activo
            <?php if ($filtros): ?>
                <span class="filtros"><br>Filtros: <?= Html::encode(implode(' · ', $filtros)) ?></span>
            <?php endif; ?>
        </p>
    </header>

    <table>
        <thead>
            <tr>
                <th style="width: 22%">Equipo</th>
                <th style="width: 13%">Fabricante</th>
                <th style="width: 18%">Modelo</th>
                <th style="width: 13%">N.S.</th>
                <th style="width: 22%">Estado del equipo</th>
                <th style="width: 12%">Estado de registro</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($equipos as $equipo): ?>
                <?php
                $tieneDiagnosticoInicial = isset($equiposConDiagnosticoInicial[(int) $equipo->id]);
                if (!$tieneDiagnosticoInicial) {
                    $claseEstado = 'sin-diagnostico';
                    $textoEstado = 'Sin diagnóstico inicial';
                } else {
                    $textoEstado = (string) $equipo->estado_general;
                    $claseEstado = [
                        'Funcionando' => 'funcionando',
                        'En revisión' => 'revision',
                        'Fuera de servicio' => 'fuera-servicio',
                    ][$textoEstado] ?? 'desconocido';
                }
                ?>
                <tr>
                    <td class="identidad"><span class="codigo"><?= Html::encode($equipo->codigo) ?></span><br><span class="tipo"><?= Html::encode($equipo->tipo) ?></span></td>
                    <td><?= Html::encode($equipo->fabricante ?? '') ?></td>
                    <td><?= Html::encode($equipo->modelo ?? '') ?></td>
                    <td><?= Html::encode($equipo->numero_serie ?? '') ?></td>
                    <td><span class="badge <?= $claseEstado ?>"><?= Html::encode($textoEstado) ?></span></td>
                    <td><?= Html::encode($equipo->estado_registro) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$equipos): ?>
                <tr><td colspan="6">No hay equipos que coincidan con los filtros.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
