<?php

namespace app\models;

use Yii;

/**
 * Modelo para la tabla mantenimiento.
 */
class Mantenimiento extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'mantenimiento';
    }

    public function rules()
    {
        return [
            [
                ['descripcion', 'resultado', 'pendientes'],
                'default',
                'value' => null,
            ],
            [['incluyo_mejora', 'verifico_funcionamiento'], 'default', 'value' => 0],
            [
                ['equipo_id', 'fecha', 'tipo'],
                'required',
            ],
            [['equipo_id'], 'integer'],
            [
                ['fecha'],
                'date',
                'format' => 'php:Y-m-d',
            ],
            [
                ['descripcion', 'resultado', 'pendientes'],
                'string',
            ],
            [['tipo'], 'string', 'max' => 50],
            [['tipo'], 'in', 'range' => ['Preventivo', 'Correctivo', 'Mixto', 'Mejora']],
            [['incluyo_mejora', 'verifico_funcionamiento'], 'boolean'],
            [
                ['equipo_id'],
                'exist',
                'skipOnError' => true,
                'targetClass' => Equipo::class,
                'targetAttribute' => ['equipo_id' => 'id'],
            ],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'equipo_id' => 'Equipo',
            'fecha' => 'Fecha del mantenimiento',
            'tipo' => 'Tipo de mantenimiento',
            'incluyo_mejora' => '¿Incluyó una mejora adicional?',
            'verifico_funcionamiento' => '¿Se verificó el funcionamiento al terminar?',
            'descripcion' => 'Descripción del trabajo realizado',
            'resultado' => 'Resultado',
            'pendientes' => 'Trabajos pendientes',
        ];
    }

    public function getEquipo()
    {
        return $this->hasOne(Equipo::class, [
            'id' => 'equipo_id',
        ]);
    }

    public function getEvidencias()
    {
        return $this->hasMany(Evidencia::class, [
            'mantenimiento_id' => 'id',
        ]);
    }

    public function getCambiosComponentes()
    {
        return $this->hasMany(MantenimientoComponente::class, [
            'mantenimiento_id' => 'id',
        ]);
    }

    public function getDiagnosticos()
    {
        return $this->hasMany(Diagnostico::class, ['mantenimiento_id' => 'id']);
    }

    public function beforeValidate()
    {
        if ($this->tipo === 'Mejora') {
            $this->incluyo_mejora = 1;
        }
        if (in_array($this->tipo, ['Correctivo', 'Mixto'], true)) {
            $this->verifico_funcionamiento = 1;
        }

        return parent::beforeValidate();
    }
}
