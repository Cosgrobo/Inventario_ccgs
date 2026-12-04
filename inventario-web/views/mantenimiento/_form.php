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
$hayCambiosComponentes = $hayCambiosComponentes ?? false;
$borrador = $borrador ?? null;
$datosClasificacionBloqueados = $datosClasificacionBloqueados ?? false;
$cambios = $cambios ?? [];
$componentesDisponibles = $componentesDisponibles ?? [];

$this->registerCss(<<<'CSS'
.mantenimiento-form {
    max-width: 1100px;
    margin: 0 auto 2rem;
}
.mantenimiento-seccion {
    overflow: hidden;
    border: 1px solid var(--bs-border-color);
    border-radius: var(--bs-border-radius-lg);
    box-shadow: 0 .25rem .9rem rgba(31, 45, 61, .045);
}
.mantenimiento-seccion > .card-header {
    padding: 1rem 1.25rem;
    border-bottom: 1px solid var(--bs-border-color);
    background: linear-gradient(110deg, var(--bs-body-bg), var(--bs-tertiary-bg));
}
.mantenimiento-seccion > .card-header h2 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 650;
}
.mantenimiento-seccion > .card-body {
    padding: 1.25rem;
}
.mantenimiento-opciones .form-check {
    height: 100%;
    padding: 1rem 1rem 1rem 2.5rem;
    border: 1px solid var(--bs-border-color);
    border-radius: var(--bs-border-radius);
    background: var(--bs-tertiary-bg);
}
.mantenimiento-opciones .hint-block {
    margin-left: 0;
    font-size: .875rem;
}
.mantenimiento-acciones {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding-top: .25rem;
}
@media (max-width: 575.98px) {
    .mantenimiento-seccion > .card-body {
        padding: 1rem;
    }
    .mantenimiento-acciones {
        align-items: stretch;
        flex-direction: column;
    }
    .mantenimiento-acciones .btn {
        width: 100%;
    }
}
CSS);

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

    <?php $form = ActiveForm::begin([
        'options' => ['enctype' => 'multipart/form-data'],
    ]); ?>
    <?php if ($borrador !== null): ?>
        <?= Html::hiddenInput('borrador', $borrador) ?>
    <?php endif; ?>

    <section class="card mantenimiento-seccion mb-4">
        <div class="card-header">
            <h2>1. Datos del mantenimiento</h2>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-12 col-md-6">
                    <?= $form->field($model, 'equipo_id')->dropDownList(
                        $equipos,
                        [
                            'prompt' => 'Selecciona un equipo',
                            'disabled' => $model->equipo_id !== null,
                        ]
                    ) ?>
                </div>
                <div class="col-12 col-md-3">
                    <?= $form->field($model, 'fecha')->input('date') ?>
                </div>
                <div class="col-12 col-md-3">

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
                </div>
            </div>

            <div class="row g-3 mantenimiento-opciones">
                <div class="col-12 col-lg-6">
                    <?= $form->field($model, 'incluyo_mejora')->checkbox([
                        'uncheck' => 0,
                        'id' => 'mantenimiento-incluyo_mejora',
                        'disabled' => $datosClasificacionBloqueados,
                    ])->hint('Marca esta opción si también hubo una mejora.') ?>
                </div>
                <div class="col-12 col-lg-6">
                    <?= $form->field($model, 'verifico_funcionamiento')->checkbox([
                        'uncheck' => 0,
                        'id' => 'mantenimiento-verifico_funcionamiento',
                        'disabled' => $datosClasificacionBloqueados,
                    ])->hint('En correctivos y mixtos se solicitará un diagnóstico. En otros tipos, marca si se verificó el equipo.') ?>
                </div>
            </div>
        </div>
    </section>

    <section class="card mantenimiento-seccion mb-4">
        <div class="card-header">
            <h2>2. Trabajo realizado</h2>
        </div>
        <div class="card-body">
            <?= $form->field($model, 'descripcion')->textarea([
                'rows' => 4,
                'placeholder' => 'Describe las tareas realizadas...',
            ]) ?>

            <div class="row">
                <div class="col-12 col-md-6">
                    <?= $form->field($model, 'resultado')->textarea([
                        'rows' => 4,
                        'placeholder' => 'Describe el resultado del mantenimiento...',
                    ]) ?>
                </div>
                <div class="col-12 col-md-6">
                    <?= $form->field($model, 'pendientes')->textarea([
                        'rows' => 4,
                        'placeholder' => 'Describe los trabajos que quedaron pendientes...',
                    ]) ?>
                </div>
            </div>

            <div class="border-top pt-3 mt-3">
                <h3 class="h5">Sistema operativo</h3>
                <?= $form->field($model, 'cambio_sistema_operativo')->dropDownList(
                    [0 => 'No', 1 => 'Sí'],
                    [
                        'id' => 'mantenimiento-cambio_sistema_operativo',
                        'class' => 'form-select',
                    ]
                )->hint('Si seleccionas Sí, el sistema instalado actualizará el dato de la ficha del equipo.') ?>

                <div id="panel-sistema-operativo-nuevo" <?= $model->cambio_sistema_operativo ? '' : 'hidden' ?>>
                    <?= $form->field($model, 'sistema_operativo_nuevo')->textInput([
                        'maxlength' => true,
                        'id' => 'mantenimiento-sistema_operativo_nuevo',
                        'placeholder' => 'Ej. Windows 11 Pro',
                        'disabled' => !$model->cambio_sistema_operativo,
                        'required' => (bool) $model->cambio_sistema_operativo,
                    ])->hint('Este nombre se guardará en el mantenimiento y en la ficha del equipo.') ?>
                </div>
            </div>
        </div>
    </section>

    <?php if ($capturarCambios): ?>
        <section class="card mantenimiento-seccion mb-4">
            <div class="card-header">
                <h2>3. Cambios de componentes</h2>
            </div>
            <div class="card-body">
                <p class="text-muted">Registra los componentes agregados, reemplazados o retirados durante el mantenimiento.</p>
                <?= Html::checkbox('hay_cambios_componentes', $hayCambiosComponentes, [
                    'id' => 'hay-cambios-componentes',
                    'value' => '1',
                    'uncheck' => '0',
                    'label' => '¿Se realizó algún cambio de componente?',
                    'labelOptions' => ['class' => 'font-weight-bold'],
                ]) ?>

                <div id="seccion-cambios-componentes" class="mt-3" <?= $hayCambiosComponentes ? '' : 'hidden' ?>>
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
                            ], [
                                'prompt' => 'Selecciona el tipo',
                                'class' => 'form-select tipo-componente-nuevo',
                            ]) ?>
                            <?= $form->field($cambio, "[$i]marca_nueva")->textInput(['maxlength' => true]) ?>
                            <?= $form->field($cambio, "[$i]modelo_nuevo")->textInput(['maxlength' => true]) ?>
                            <?= $form->field($cambio, "[$i]numero_serie_nuevo")->textInput(['maxlength' => true]) ?>
                            <?= $form->field($cambio, "[$i]capacidad_nueva")->textInput(['maxlength' => true]) ?>
                            <div class="campo-modulos-ram" <?= $cambio->tipo_nuevo === 'RAM' ? '' : 'hidden' ?>>
                                <?= $form->field($cambio, "[$i]cantidad_modulos_nuevo")->input('number', [
                                    'min' => 1,
                                    'step' => 1,
                                    'class' => 'form-control cantidad-modulos-nuevo',
                                    'placeholder' => 'Ej. 4',
                                    'required' => $cambio->tipo_nuevo === 'RAM',
                                ])->hint('Ejemplo: 4 módulos de 2 GB.') ?>
                            </div>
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

                    <button type="button" id="agregar-cambio-componente" class="btn btn-outline-primary">
                        + Agregar cambio de componente
                    </button>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="card mantenimiento-seccion mb-4">
        <div class="card-header">
            <h2>4. Evidencias</h2>
        </div>
        <div class="card-body">
            <p class="text-muted">Adjunta fotos del trabajo si ayudan a documentar el mantenimiento. Es opcional.</p>
            <?= Html::button('＋ Añadir fotos de evidencia', [
                'id' => 'alternar-evidencias-mantenimiento',
                'class' => 'btn btn-outline-secondary',
                'type' => 'button',
                'aria-expanded' => 'false',
                'aria-controls' => 'panel-evidencias-mantenimiento',
            ]) ?>
            <div id="panel-evidencias-mantenimiento" class="mt-3" hidden>
                <label for="mantenimiento-evidencias-archivos">Fotos del mantenimiento</label>
                <?= Html::fileInput('Mantenimiento[evidenciasArchivos][]', null, [
                    'id' => 'mantenimiento-evidencias-archivos',
                    'class' => 'form-control',
                    'multiple' => true,
                    'accept' => '.jpg,.jpeg,.png,image/jpeg,image/png',
                ]) ?>
                <small class="form-text text-muted">
                    JPG o PNG; hasta 10 fotos y 5 MB por foto.
                </small>
                <?= Html::error($model, 'evidenciasArchivos', ['class' => 'help-block text-danger']) ?>
            </div>
        </div>
    </section>

    <div class="mantenimiento-acciones">
        <?= Html::submitButton($capturarCambios ? 'Continuar al diagnóstico' : 'Guardar mantenimiento', [
            'class' => 'btn btn-success btn-lg',
        ]) ?>

        <?= Html::a(
            'Volver al equipo',
            ['/equipo/view', 'id' => $model->equipo_id],
            ['class' => 'btn btn-outline-secondary']
        ) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<?php
$this->registerJs(<<<'JS'
(function () {
    const cambio = document.getElementById('mantenimiento-cambio_sistema_operativo');
    const panel = document.getElementById('panel-sistema-operativo-nuevo');
    const sistema = document.getElementById('mantenimiento-sistema_operativo_nuevo');
    if (!cambio || !panel || !sistema) return;

    function actualizarCampoSistemaOperativo() {
        const mostrar = cambio.value === '1';
        panel.hidden = !mostrar;
        sistema.disabled = !mostrar;
        sistema.required = mostrar;
        if (!mostrar) sistema.value = '';
    }

    cambio.addEventListener('change', actualizarCampoSistemaOperativo);
    actualizarCampoSistemaOperativo();
})();
JS);
?>

<?php if ($capturarCambios): ?>
    <?php
    $urlComponentes = Json::htmlEncode(Url::to(['/mantenimiento/componentes-por-equipo']));
    $script = <<<'JS'
(function () {
    const lista = document.getElementById('lista-cambios-componentes');
    const agregar = document.getElementById('agregar-cambio-componente');
    const selectorCambios = document.getElementById('hay-cambios-componentes');
    const seccionCambios = document.getElementById('seccion-cambios-componentes');
    const equipo = document.getElementById('mantenimiento-equipo_id');
    const urlComponentes = __COMPONENTES_URL__;
    let siguiente = lista ? lista.querySelectorAll('.cambio-componente').length : 0;

    function actualizarFila(fila) {
        const accion = fila.querySelector('.accion-componente');
        const grupoAnterior = fila.querySelector('.campos-anterior');
        const grupoNuevo = fila.querySelector('.campos-nuevos');
        const selectAnterior = fila.querySelector('.componente-anterior');
        const tipoNuevo = fila.querySelector('.tipo-componente-nuevo');
        const grupoModulos = fila.querySelector('.campo-modulos-ram');
        const cantidadModulos = fila.querySelector('.cantidad-modulos-nuevo');
        const accionActual = accion ? accion.value : '';
        const mostrarAnterior = accionActual === 'Reemplazar' || accionActual === 'Retirar';
        const mostrarNuevo = accionActual === 'Agregar' || accionActual === 'Reemplazar';

        grupoAnterior.style.display = mostrarAnterior ? '' : 'none';
        grupoNuevo.style.display = mostrarNuevo ? '' : 'none';
        selectAnterior.required = mostrarAnterior;
        const esRam = mostrarNuevo && tipoNuevo && tipoNuevo.value === 'RAM';
        if (grupoModulos) grupoModulos.hidden = !esRam;
        if (cantidadModulos) {
            cantidadModulos.required = esRam;
            if (!esRam) cantidadModulos.value = '';
        }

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

    function actualizarSeccionCambios() {
        if (!selectorCambios || !seccionCambios) {
            return;
        }

        const mostrar = selectorCambios.checked;
        seccionCambios.hidden = !mostrar;
        seccionCambios.querySelectorAll('input, select, textarea').forEach(function (campo) {
            campo.disabled = !mostrar;
        });
        if (mostrar && lista) {
            lista.querySelectorAll('.cambio-componente').forEach(actualizarFila);
        }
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
        actualizarSeccionCambios();
        return;
    }

    lista.querySelectorAll('.cambio-componente').forEach(function (fila) {
        actualizarFila(fila);
    });

    if (selectorCambios) {
        selectorCambios.addEventListener('change', actualizarSeccionCambios);
    }
    actualizarSeccionCambios();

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
        } else if (evento.target.classList.contains('tipo-componente-nuevo')) {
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
$scriptEvidencias = <<<'JS'
(function () {
    const boton = document.getElementById('alternar-evidencias-mantenimiento');
    const panel = document.getElementById('panel-evidencias-mantenimiento');
    if (!boton || !panel) {
        return;
    }

    boton.addEventListener('click', function () {
        const mostrar = panel.hidden;
        panel.hidden = !mostrar;
        boton.setAttribute('aria-expanded', mostrar ? 'true' : 'false');
    });
})();
JS;
$this->registerJs($scriptEvidencias);
?>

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
