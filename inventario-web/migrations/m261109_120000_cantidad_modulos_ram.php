<?php

use yii\db\Migration;

class m261109_120000_cantidad_modulos_ram extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%componente}}', 'cantidad_modulos', $this->integer()->null());
        $this->addColumn('{{%diagnostico_componente}}', 'cantidad_modulos', $this->integer()->null());
        $this->addColumn('{{%mantenimiento_componente}}', 'cantidad_modulos_anterior', $this->integer()->null());
        $this->addColumn('{{%mantenimiento_componente}}', 'cantidad_modulos_nuevo', $this->integer()->null());
    }

    public function safeDown()
    {
        $this->dropColumn('{{%mantenimiento_componente}}', 'cantidad_modulos_nuevo');
        $this->dropColumn('{{%mantenimiento_componente}}', 'cantidad_modulos_anterior');
        $this->dropColumn('{{%diagnostico_componente}}', 'cantidad_modulos');
        $this->dropColumn('{{%componente}}', 'cantidad_modulos');
    }
}
