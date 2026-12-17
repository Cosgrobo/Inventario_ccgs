<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Expression;
use app\models\Equipo;
use app\models\Diagnostico;

/**
 * EquipoSearch represents the model behind the search form of `app\models\Equipo`.
 */
class EquipoSearch extends Equipo
{
    public $q;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id'], 'integer'],
            [['q'], 'safe'],
            [['codigo', 'tipo', 'fabricante', 'modelo', 'numero_serie', 'ubicacion', 'sistema_operativo_actual', 'estado_general', 'observaciones', 'fecha_baja', 'motivo_baja', 'created_at', 'updated_at'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @param string|null $formName Form name to be used into `->load()` method.
     *
     * @return ActiveDataProvider
     */
    public function search($params, $formName = null)
    {
        $query = Equipo::find()
            ->andWhere(['estado_registro' => 'Activo'])
            ->orderBy(new Expression(
                "CASE WHEN estado_general = 'Funcionando' THEN 0 ELSE 1 END, codigo ASC"
            ));

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        $termino = trim((string) $this->q);
        if ($termino !== '') {
            $query->andWhere([
                'or',
                ['like', 'codigo', $termino],
                ['like', 'tipo', $termino],
                ['like', 'fabricante', $termino],
                ['like', 'modelo', $termino],
                ['like', 'numero_serie', $termino],
                ['like', 'ubicacion', $termino],
                ['like', 'sistema_operativo_actual', $termino],
            ]);
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'fecha_baja' => $this->fecha_baja,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ]);

        $query->andFilterWhere(['like', 'codigo', $this->codigo])
            ->andFilterWhere(['like', 'tipo', $this->tipo])
            ->andFilterWhere(['like', 'fabricante', $this->fabricante])
            ->andFilterWhere(['like', 'modelo', $this->modelo])
            ->andFilterWhere(['like', 'numero_serie', $this->numero_serie])
            ->andFilterWhere(['like', 'ubicacion', $this->ubicacion])
            ->andFilterWhere(['like', 'sistema_operativo_actual', $this->sistema_operativo_actual])
            ->andFilterWhere(['like', 'observaciones', $this->observaciones])
            ->andFilterWhere(['like', 'motivo_baja', $this->motivo_baja]);

        if ($this->estado_general !== null && $this->estado_general !== '') {
            $diagnosticosIniciales = Diagnostico::find()
                ->select(['equipo_id'])
                ->where(['tipo' => 'Diagnóstico inicial']);

            if ($this->estado_general === 'Sin diagnóstico inicial') {
                $query->andWhere(['not in', 'id', $diagnosticosIniciales]);
            } else {
                $query->andWhere(['in', 'id', $diagnosticosIniciales]);
                $query->andFilterWhere(['like', 'estado_general', $this->estado_general]);
            }
        }

        return $dataProvider;
    }
}
