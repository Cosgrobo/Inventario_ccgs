<?php

use yii\db\Migration;

class m261104_130000_foto_perfil_equipo extends Migration
{
    public function safeUp()
    {
        $this->addColumn(
            '{{%equipo}}',
            'foto_perfil',
            $this->string(500)->null()
        );
    }

    public function safeDown()
    {
        $this->dropColumn('{{%equipo}}', 'foto_perfil');
    }
}
