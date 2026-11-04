<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Mantenimiento $model */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Mantenimientos'];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="mantenimiento-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Volver al equipo',
                    ['/equipo/view', 'id' => $model->equipo_id],
                    ['class' => 'btn btn-default']) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            'equipo_id',
            'fecha',
            'tipo',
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

    <hr>
    <h2>Cambios de componentes</h2>

    <?php if (empty($model->cambiosComponentes)): ?>
        <div class="alert alert-info">
            Este mantenimiento no registró cambios en componentes.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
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
                                : null,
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
                                : null,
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

    <hr>
    <h2>Diagnósticos relacionados</h2>

    <?php if (empty($model->diagnosticos)): ?>
        <div class="alert alert-info">
            Este mantenimiento todavía no tiene un diagnóstico relacionado.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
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
