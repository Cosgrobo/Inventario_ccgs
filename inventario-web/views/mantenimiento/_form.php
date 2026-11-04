<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\helpers\Url;
use app\models\Equipo;
use app\models\MantenimientoComponente;

/** @var yii\web\View $this */
/** @var app\models\Mantenimiento $model */
/** @var yii\widgets\ActiveForm $form */
$capturarCambios = $capturarCambios ?? false;
$datosClasificacionBloqueados = $datosClasificacionBloqueados ?? false;
$cambios = $cambios ?? [];
$componentesDisponibles = $componentesDisponibles ?? [];

// Mostrar únicamente equipos activos.
$equipos = ArrayHelper::map(
    Equipo::find()
        ->where(['estado_registro' => 'Activo'])
        ->orderBy(['codigo' => SORT_ASC])
        ->all(),
    'id',
    'codigo'
);

?>

<div class="mantenimiento-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'equipo_id')->dropDownList(
        $equipos,
        [
            'prompt' => 'Selecciona un equipo',
            'disabled' => $model->equipo_id !== null,
        ]
    ) ?>

    <?= $form->field($model, 'fecha')->input('date') ?>

    <?php if ($datosClasificacionBloqueados): ?>
        <?= $form->field($model, 'tipo')->textInput(['readonly' => true])->hint(
            'El tipo queda fijo porque ya existe un diagnóstico vinculado.'
        ) ?>
    <?php else: ?>
        <?= $form->field($model, 'tipo')->dropDownList(
            [
                'Preventivo' => 'Preventivo',
                'Correctivo' => 'Correctivo',
                'Mixto' => 'Preventivo y correctivo (mixto)',
                'Mejora' => 'Mejora',
            ],
            ['prompt' => 'Selecciona el tipo de mantenimiento']
        ) ?>
    <?php endif; ?>

    <?= $form->field($model, 'incluyo_mejora')->checkbox([
        'uncheck' => 0,
        'id' => 'mantenimiento-incluyo_mejora',
        'disabled' => $datosClasificacionBloqueados,
    ])->hint('Marca esta opción si un mantenimiento preventivo, correctivo o mixto también mejoró el equipo. Para una mejora por sí sola, selecciona “Mejora” como tipo.') ?>

    <?= $form->field($model, 'verifico_funcionamiento')->checkbox([
        'uncheck' => 0,
        'id' => 'mantenimiento-verifico_funcionamiento',
        'disabled' => $datosClasificacionBloqueados,
    ])->hint('En correctivos y mixtos se marca automáticamente y se solicitará un diagnóstico. Para preventivos o mejoras, marca esta casilla si también se verificó el funcionamiento y quieres registrar un diagnóstico.') ?>

    <?= $form->field($model, 'descripcion')->textarea([
        'rows' => 4,
        'placeholder' => 'Describe los trabajos realizados...',
    ]) ?>

    <?= $form->field($model, 'resultado')->textarea([
        'rows' => 4,
        'placeholder' => 'Describe el resultado del mantenimiento...',
    ]) ?>

    <?= $form->field($model, 'pendientes')->textarea([
        'rows' => 4,
        'placeholder' => 'Describe los trabajos que quedaron pendientes...',
    ]) ?>

    <?php if ($capturarCambios): ?>
        <hr>
        <h2>Cambios en componentes</h2>
        <p>
            Registra aquí los componentes agregados, reemplazados o retirados durante este mantenimiento.
            No es necesario agregar ningún cambio para guardar el mantenimiento.
        </p>

        <div id="lista-cambios-componentes">
            <?php foreach ($cambios as $i => $cambio): ?>
                <div class="cambio-componente card mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h3 class="h5 mb-0">Cambio <span class="numero-cambio"><?= $i + 1 ?></span></h3>
                            <button type="button" class="btn btn-outline-danger quitar-cambio">
                                Quitar cambio
                            </button>
                        </div>

                        <?= $form->field($cambio, "[$i]accion")->dropDownList([
                            'Agregar' => 'Agregar componente',
                            'Reemplazar' => 'Reemplazar componente',
                            'Retirar' => 'Retirar componente',
                        ], [
                            'prompt' => 'Selecciona el cambio',
                            'class' => 'form-select accion-componente',
                        ]) ?>

                        <div class="campos-anterior">
                            <?= $form->field($cambio, "[$i]componente_anterior_id")->dropDownList(
                                $componentesDisponibles,
                                [
                                    'prompt' => 'Selecciona un componente actual',
                                    'class' => 'form-select componente-anterior',
                                ]
                            ) ?>
                        </div>

                        <div class="campos-nuevos">
                            <h4 class="h6">Datos del componente agregado</h4>
                            <?= $form->field($cambio, "[$i]tipo_nuevo")->dropDownList([
                                'RAM' => 'RAM',
                                'Disco duro' => 'Disco duro',
                                'Disco SSD' => 'Disco SSD',
                                'Fuente de poder' => 'Fuente de poder',
                                'Tarjeta madre' => 'Tarjeta madre',
                                'Procesador' => 'Procesador',
                                'Tarjeta gráfica' => 'Tarjeta gráfica',
                                'Tarjeta de red' => 'Tarjeta de red',
                                'Ventilador' => 'Ventilador',
                                'Otro' => 'Otro',
                            ], ['prompt' => 'Selecciona el tipo']) ?>
                            <?= $form->field($cambio, "[$i]marca_nueva")->textInput(['maxlength' => true]) ?>
                            <?= $form->field($cambio, "[$i]modelo_nuevo")->textInput(['maxlength' => true]) ?>
                            <?= $form->field($cambio, "[$i]numero_serie_nuevo")->textInput(['maxlength' => true]) ?>
                            <?= $form->field($cambio, "[$i]capacidad_nueva")->textInput(['maxlength' => true]) ?>
                            <?= $form->field($cambio, "[$i]estado_nuevo")->dropDownList([
                                'Funcionando' => 'Funcionando',
                                'En revisión' => 'En revisión',
                                'En mantenimiento' => 'En mantenimiento',
                                'Fuera de servicio' => 'Fuera de servicio',
                            ], ['prompt' => 'Selecciona el estado']) ?>
                            <?= $form->field($cambio, "[$i]observaciones_nuevas")->textarea(['rows' => 2]) ?>
                        </div>

                        <?= $form->field($cambio, "[$i]motivo")->textarea([
                            'rows' => 3,
                            'placeholder' => 'Explica por qué se agregó, reemplazó o retiró el componente...',
                        ]) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <p>
            <button type="button" id="agregar-cambio-componente" class="btn btn-outline-primary">
                + Agregar cambio de componente
            </button>
        </p>
    <?php endif; ?>

    <div class="form-group">
        <?= Html::submitButton(
            'Guardar mantenimiento',
            ['class' => 'btn btn-success']
        ) ?>

        <?= Html::a('Volver al equipo',
                    ['/equipo/view', 'id' => $model->equipo_id],
                    ['class' => 'btn btn-default']
        ) ?>
        
    </div>

    <?php ActiveForm::end(); ?>

</div>

<?php if ($capturarCambios): ?>
    <?php
    $urlComponentes = Json::htmlEncode(Url::to(['/mantenimiento/componentes-por-equipo']));
    $script = <<<'JS'
(function () {
    const lista = document.getElementById('lista-cambios-componentes');
    const agregar = document.getElementById('agregar-cambio-componente');
    const equipo = document.getElementById('mantenimiento-equipo_id');
    const urlComponentes = __COMPONENTES_URL__;
    let siguiente = lista ? lista.querySelectorAll('.cambio-componente').length : 0;

    function actualizarFila(fila) {
        const accion = fila.querySelector('.accion-componente');
        const grupoAnterior = fila.querySelector('.campos-anterior');
        const grupoNuevo = fila.querySelector('.campos-nuevos');
        const selectAnterior = fila.querySelector('.componente-anterior');
        const accionActual = accion ? accion.value : '';
        const mostrarAnterior = accionActual === 'Reemplazar' || accionActual === 'Retirar';
        const mostrarNuevo = accionActual === 'Agregar' || accionActual === 'Reemplazar';

        grupoAnterior.style.display = mostrarAnterior ? '' : 'none';
        grupoNuevo.style.display = mostrarNuevo ? '' : 'none';
        selectAnterior.required = mostrarAnterior;

        fila.querySelectorAll('.campos-nuevos select').forEach(function (campo) {
            campo.required = mostrarNuevo && campo.name.indexOf('[tipo_nuevo]') !== -1
                || mostrarNuevo && campo.name.indexOf('[estado_nuevo]') !== -1;
        });
    }

    function actualizarOpciones(componentes) {
        document.querySelectorAll('.componente-anterior').forEach(function (select) {
            const valorActual = select.value;
            select.innerHTML = '';
            select.add(new Option('Selecciona un componente actual', ''));
            componentes.forEach(function (componente) {
                select.add(new Option(componente.label, componente.id));
            });
            select.value = valorActual;
        });
    }

    if (equipo) {
        equipo.addEventListener('change', function () {
            if (!equipo.value) {
                actualizarOpciones([]);
                return;
            }
            fetch(urlComponentes + '?equipo_id=' + encodeURIComponent(equipo.value))
                .then(function (respuesta) { return respuesta.json(); })
                .then(actualizarOpciones)
                .catch(function () { actualizarOpciones([]); });
        });
    }

    if (!lista || !agregar) {
        return;
    }

    lista.querySelectorAll('.cambio-componente').forEach(function (fila) {
        actualizarFila(fila);
    });

    agregar.addEventListener('click', function () {
        const original = lista.querySelector('.cambio-componente');
        if (!original) {
            return;
        }

        const nueva = original.cloneNode(true);
        const indiceAnterior = original.querySelector('[name]')?.name.match(/\[(\d+)\]/)?.[1] || '0';
        nueva.querySelectorAll('input, select, textarea').forEach(function (campo) {
            campo.name = campo.name.replace('[' + indiceAnterior + ']', '[' + siguiente + ']');
            campo.id = campo.id.replace('-' + indiceAnterior + '-', '-' + siguiente + '-');
            campo.value = '';
            campo.classList.remove('is-valid', 'is-invalid');
            campo.required = false;
        });
        nueva.querySelectorAll('label').forEach(function (etiqueta) {
            if (etiqueta.htmlFor) {
                etiqueta.htmlFor = etiqueta.htmlFor.replace('-' + indiceAnterior + '-', '-' + siguiente + '-');
            }
        });
        nueva.querySelectorAll('.invalid-feedback, .help-block').forEach(function (error) {
            error.textContent = '';
        });
        nueva.querySelector('.numero-cambio').textContent = siguiente + 1;
        siguiente++;
        lista.appendChild(nueva);
        actualizarFila(nueva);
    });

    lista.addEventListener('change', function (evento) {
        if (evento.target.classList.contains('accion-componente')) {
            actualizarFila(evento.target.closest('.cambio-componente'));
        }
    });

    lista.addEventListener('click', function (evento) {
        const boton = evento.target.closest('.quitar-cambio');
        if (boton && lista.querySelectorAll('.cambio-componente').length > 1) {
            boton.closest('.cambio-componente').remove();
        }
    });
})();
JS;
    $this->registerJs(str_replace('__COMPONENTES_URL__', $urlComponentes, $script));
    ?>
<?php endif; ?>

<?php
$scriptMejora = <<<'JS'
(function () {
    const tipo = document.getElementById('mantenimiento-tipo');
    const mejora = document.getElementById('mantenimiento-incluyo_mejora');
    if (!tipo || !mejora) {
        return;
    }

    const mejoraBloqueada = mejora.disabled;
    function actualizarCampoMejora() {
        const mejoraUnica = tipo.value === 'Mejora';
        if (mejoraUnica) {
            mejora.checked = true;
        }
        mejora.disabled = mejoraUnica || mejoraBloqueada;
    }

    tipo.addEventListener('change', actualizarCampoMejora);
    actualizarCampoMejora();
})();
JS;
$this->registerJs($scriptMejora);
?>

<?php
$scriptVerificacion = <<<'JS'
(function () {
    const tipo = document.getElementById('mantenimiento-tipo');
    const verificado = document.getElementById('mantenimiento-verifico_funcionamiento');
    if (!tipo || !verificado) {
        return;
    }

    const bloqueado = verificado.disabled;
    function actualizarVerificacion() {
        const requiereDiagnostico = tipo.value === 'Correctivo' || tipo.value === 'Mixto';
        if (requiereDiagnostico) {
            verificado.checked = true;
        }
        verificado.disabled = requiereDiagnostico || bloqueado;
    }

    tipo.addEventListener('change', actualizarVerificacion);
    actualizarVerificacion();
})();
JS;
$this->registerJs($scriptVerificacion);
?>
