<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Historial de componentes agregados, reemplazados o retirados en mantenimiento.
 */
class MantenimientoComponente extends ActiveRecord
{
    public static function tableName()
    {
        return 'mantenimiento_componente';
    }

    public function rules()
    {
        return [
            [[
                'componente_anterior_id', 'componente_nuevo_id',
                'tipo_anterior', 'marca_anterior', 'modelo_anterior',
                'numero_serie_anterior', 'capacidad_anterior', 'estado_anterior',
                'cantidad_modulos_anterior', 'observaciones_anterior', 'tipo_nuevo', 'marca_nueva',
                'modelo_nuevo', 'numero_serie_nuevo', 'capacidad_nueva',
                'cantidad_modulos_nuevo', 'estado_nuevo', 'observaciones_nuevas',
            ], 'default', 'value' => null],
            [['mantenimiento_id'], 'required'],
            [['accion'], 'required',
                'when' => function ($model) { return $model->tieneDatosDeCambio(); },
                'whenClient' => "function (attribute, value) {
                    var fila = $('#' + attribute.id).closest('.cambio-componente');
                    return fila.find('input:not([type=hidden]), select, textarea')
                        .not('.accion-componente')
                        .filter(function () { return $(this).val() !== '' && $(this).val() !== null; })
                        .length > 0;
                }",
            ],
            [['motivo'], 'required',
                'when' => function ($model) {
                    return ($model->accion !== null && $model->accion !== '')
                        || $model->tieneDatosDeCambio();
                },
                'whenClient' => "function (attribute, value) {
                    var fila = $('#' + attribute.id).closest('.cambio-componente');
                    var accion = fila.find('.accion-componente').val();
                    var datos = fila.find('input:not([type=hidden]), select, textarea')
                        .not('.accion-componente')
                        .filter(function () { return $(this).val() !== '' && $(this).val() !== null; })
                        .length > 0;
                    return accion !== '' || datos;
                }",
            ],
            [['mantenimiento_id', 'componente_anterior_id', 'componente_nuevo_id'], 'integer'],
            [['cantidad_modulos_anterior', 'cantidad_modulos_nuevo'], 'integer', 'min' => 1],
            [['motivo', 'observaciones_anterior', 'observaciones_nuevas'], 'string'],
            [['accion'], 'in', 'range' => ['Agregar', 'Reemplazar', 'Retirar']],
            [['tipo_anterior', 'tipo_nuevo'], 'string', 'max' => 40],
            [[
                'marca_anterior', 'modelo_anterior', 'numero_serie_anterior',
                'marca_nueva', 'modelo_nuevo', 'numero_serie_nuevo',
            ], 'string', 'max' => 100],
            [['capacidad_anterior', 'capacidad_nueva'], 'string', 'max' => 50],
            [['estado_anterior', 'estado_nuevo'], 'string', 'max' => 30],
            [['componente_anterior_id'], 'required', 'when' => function ($model) {
                return in_array($model->accion, ['Reemplazar', 'Retirar'], true);
            }, 'whenClient' => "function (attribute, value) {
                var accion = $('#' + attribute.id).closest('.cambio-componente').find('.accion-componente').val();
                return accion === 'Reemplazar' || accion === 'Retirar';
            }"],
            [['tipo_nuevo', 'estado_nuevo'], 'required', 'when' => function ($model) {
                return in_array($model->accion, ['Agregar', 'Reemplazar'], true);
            }, 'whenClient' => "function (attribute, value) {
                var accion = $('#' + attribute.id).closest('.cambio-componente').find('.accion-componente').val();
                return accion === 'Agregar' || accion === 'Reemplazar';
            }"],
            [['cantidad_modulos_nuevo'], 'required', 'when' => function ($model) {
                return in_array($model->accion, ['Agregar', 'Reemplazar'], true)
                    && $model->tipo_nuevo === 'RAM';
            }, 'whenClient' => "function (attribute, value) {
                var fila = $('#' + attribute.id).closest('.cambio-componente');
                var accion = fila.find('.accion-componente').val();
                var tipo = fila.find('.tipo-componente-nuevo').val();
                return (accion === 'Agregar' || accion === 'Reemplazar') && tipo === 'RAM';
            }"],
            [['mantenimiento_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Mantenimiento::class, 'targetAttribute' => ['mantenimiento_id' => 'id']],
            [['componente_anterior_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Componente::class, 'targetAttribute' => ['componente_anterior_id' => 'id']],
            [['componente_nuevo_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Componente::class, 'targetAttribute' => ['componente_nuevo_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'accion' => 'Cambio',
            'componente_anterior_id' => 'Componente actual',
            'tipo_nuevo' => 'Tipo del componente nuevo',
            'cantidad_modulos_nuevo' => 'Número de módulos RAM nuevos',
            'marca_nueva' => 'Marca nueva',
            'modelo_nuevo' => 'Modelo nuevo',
            'numero_serie_nuevo' => 'Número de serie nuevo',
            'capacidad_nueva' => 'Capacidad nueva',
            'estado_nuevo' => 'Estado nuevo',
            'observaciones_nuevas' => 'Observaciones nuevas',
            'motivo' => 'Motivo del cambio',
        ];
    }

    public function getMantenimiento()
    {
        return $this->hasOne(Mantenimiento::class, ['id' => 'mantenimiento_id']);
    }

    public function getComponenteAnterior()
    {
        return $this->hasOne(Componente::class, ['id' => 'componente_anterior_id']);
    }

    public function getComponenteNuevo()
    {
        return $this->hasOne(Componente::class, ['id' => 'componente_nuevo_id']);
    }

    public function tieneDatosDeCambio(): bool
    {
        foreach ([
            'componente_anterior_id', 'tipo_nuevo', 'marca_nueva', 'modelo_nuevo',
            'numero_serie_nuevo', 'capacidad_nueva', 'cantidad_modulos_nuevo', 'estado_nuevo',
            'observaciones_nuevas', 'motivo',
        ] as $atributo) {
            if ($this->$atributo !== null && $this->$atributo !== '') {
                return true;
            }
        }

        return false;
    }
}
