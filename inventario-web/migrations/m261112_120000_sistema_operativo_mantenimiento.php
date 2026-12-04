<?php

use yii\db\Migration;

class m261112_120000_sistema_operativo_mantenimiento extends Migration
{
    public function safeUp()
    {
        $this->addColumn(
            '{{%mantenimiento}}',
            'cambio_sistema_operativo',
            $this->boolean()->notNull()->defaultValue(0)
        );
        $this->addColumn(
            '{{%mantenimiento}}',
            'sistema_operativo_nuevo',
            $this->string(100)->null()
        );
    }

    public function safeDown()
    {
        $this->dropColumn('{{%mantenimiento}}', 'sistema_operativo_nuevo');
        $this->dropColumn('{{%mantenimiento}}', 'cambio_sistema_operativo');
    }
}
