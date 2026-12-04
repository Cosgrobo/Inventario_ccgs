<?php

namespace app\models;

use Yii;
use yii\web\UploadedFile;

/**
 * Modelo para la tabla mantenimiento.
 */
class Mantenimiento extends \yii\db\ActiveRecord
{
    /** @var UploadedFile[] */
    public $evidenciasArchivos = [];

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
            [['incluyo_mejora', 'verifico_funcionamiento', 'cambio_sistema_operativo'], 'default', 'value' => 0],
            [['sistema_operativo_nuevo'], 'default', 'value' => null],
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
            [['incluyo_mejora', 'verifico_funcionamiento', 'cambio_sistema_operativo'], 'boolean'],
            [['sistema_operativo_nuevo'], 'string', 'max' => 100],
            [['sistema_operativo_nuevo'], 'required',
                'when' => static fn (self $model) => (bool) $model->cambio_sistema_operativo,
                'whenClient' => "function () { return document.getElementById('mantenimiento-cambio_sistema_operativo').value === '1'; }",
            ],
            [['evidenciasArchivos'], 'file',
                'skipOnEmpty' => true,
                'extensions' => ['jpg', 'jpeg', 'png'],
                'maxSize' => 5 * 1024 * 1024,
                'maxFiles' => 10,
                'tooBig' => 'Cada foto debe pesar como máximo 5 MB.',
                'wrongExtension' => 'Las evidencias deben ser fotos JPG o PNG.',
                'tooMany' => 'Puedes adjuntar un máximo de 10 fotos.',
            ],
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
            'cambio_sistema_operativo' => '¿Se cambió el sistema operativo?',
            'sistema_operativo_nuevo' => 'Sistema operativo instalado',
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
        if (!$this->cambio_sistema_operativo) {
            $this->sistema_operativo_nuevo = null;
        } elseif ($this->sistema_operativo_nuevo !== null) {
            $this->sistema_operativo_nuevo = trim((string) $this->sistema_operativo_nuevo);
        }

        if ($this->tipo === 'Mejora') {
            $this->incluyo_mejora = 1;
        }
        if (in_array($this->tipo, ['Correctivo', 'Mixto'], true)) {
            $this->verifico_funcionamiento = 1;
        }

        return parent::beforeValidate();
    }
}
