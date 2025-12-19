<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Hall model
 *
 * @property integer $id
 * @property string $name
 * @property integer $capacity
 * @property string $description
 * @property string $created_at
 */
class Hall extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'halls';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name', 'capacity'], 'required'],
            [['name'], 'string', 'max' => 100],
            [['capacity'], 'integer', 'min' => 1],
            [['description'], 'string', 'max' => 1000],
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getLessons()
    {
        return $this->hasMany(Lesson::class, ['hall_id' => 'id']);
    }
}

