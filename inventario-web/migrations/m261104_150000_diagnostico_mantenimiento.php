<?php

use yii\db\Migration;

class m261104_150000_diagnostico_mantenimiento extends Migration
{
    public function safeUp()
    {
        $this->addColumn(
            '{{%mantenimiento}}',
            'verifico_funcionamiento',
            $this->boolean()->notNull()->defaultValue(false)
        );
        $this->addColumn(
            '{{%diagnostico}}',
            'mantenimiento_id',
            $this->integer()->null()
        );
        $this->createIndex(
            'idx-diagnostico-mantenimiento_id',
            '{{%diagnostico}}',
            'mantenimiento_id'
        );
        $this->addForeignKey(
            'fk-diagnostico-mantenimiento_id',
            '{{%diagnostico}}',
            'mantenimiento_id',
            '{{%mantenimiento}}',
            'id',
            'RESTRICT',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey(
            'fk-diagnostico-mantenimiento_id',
            '{{%diagnostico}}'
        );
        $this->dropIndex(
            'idx-diagnostico-mantenimiento_id',
            '{{%diagnostico}}'
        );
        $this->dropColumn('{{%diagnostico}}', 'mantenimiento_id');
        $this->dropColumn('{{%mantenimiento}}', 'verifico_funcionamiento');
    }
}
