<?php

use yii\db\Migration;

class m261104_120000_mantenimiento_componentes extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%mantenimiento_componente}}', [
            'id' => $this->primaryKey(),
            'mantenimiento_id' => $this->integer()->notNull(),
            'componente_anterior_id' => $this->integer()->null(),
            'componente_nuevo_id' => $this->integer()->null(),
            'accion' => $this->string(20)->notNull(),
            'tipo_anterior' => $this->string(40)->null(),
            'marca_anterior' => $this->string(100)->null(),
            'modelo_anterior' => $this->string(100)->null(),
            'numero_serie_anterior' => $this->string(100)->null(),
            'capacidad_anterior' => $this->string(50)->null(),
            'estado_anterior' => $this->string(30)->null(),
            'observaciones_anterior' => $this->text()->null(),
            'tipo_nuevo' => $this->string(40)->null(),
            'marca_nueva' => $this->string(100)->null(),
            'modelo_nuevo' => $this->string(100)->null(),
            'numero_serie_nuevo' => $this->string(100)->null(),
            'capacidad_nueva' => $this->string(50)->null(),
            'estado_nuevo' => $this->string(30)->null(),
            'observaciones_nuevas' => $this->text()->null(),
            'motivo' => $this->text()->notNull(),
        ]);

        $this->createIndex(
            'idx-mantenimiento_componente-mantenimiento_id',
            '{{%mantenimiento_componente}}',
            'mantenimiento_id'
        );
        $this->createIndex(
            'idx-mantenimiento_componente-anterior_id',
            '{{%mantenimiento_componente}}',
            'componente_anterior_id'
        );
        $this->createIndex(
            'idx-mantenimiento_componente-nuevo_id',
            '{{%mantenimiento_componente}}',
            'componente_nuevo_id'
        );

        $this->addForeignKey(
            'fk-mantenimiento_componente-mantenimiento_id',
            '{{%mantenimiento_componente}}',
            'mantenimiento_id',
            '{{%mantenimiento}}',
            'id',
            'RESTRICT',
            'RESTRICT'
        );
        $this->addForeignKey(
            'fk-mantenimiento_componente-anterior_id',
            '{{%mantenimiento_componente}}',
            'componente_anterior_id',
            '{{%componente}}',
            'id',
            'SET NULL',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk-mantenimiento_componente-nuevo_id',
            '{{%mantenimiento_componente}}',
            'componente_nuevo_id',
            '{{%componente}}',
            'id',
            'SET NULL',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey(
            'fk-mantenimiento_componente-nuevo_id',
            '{{%mantenimiento_componente}}'
        );
        $this->dropForeignKey(
            'fk-mantenimiento_componente-anterior_id',
            '{{%mantenimiento_componente}}'
        );
        $this->dropForeignKey(
            'fk-mantenimiento_componente-mantenimiento_id',
            '{{%mantenimiento_componente}}'
        );
        $this->dropTable('{{%mantenimiento_componente}}');
    }
}
