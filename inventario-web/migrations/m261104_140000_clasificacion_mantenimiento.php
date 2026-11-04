<?php

use yii\db\Migration;

class m261104_140000_clasificacion_mantenimiento extends Migration
{
    public function safeUp()
    {
        $this->addColumn(
            '{{%mantenimiento}}',
            'incluyo_mejora',
            $this->boolean()->notNull()->defaultValue(false)
        );
    }

    public function safeDown()
    {
        $this->dropColumn('{{%mantenimiento}}', 'incluyo_mejora');
    }
}
