<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\db\Expression;
use yii\behaviors\TimestampBehavior;

/**
 * Trainer model
 *
 * @property integer $id
 * @property integer $id_user
 * @property string $specialization
 * @property integer $experience_years
 * @property string $description
 * @property string $photo_url
 * @property float $rating
 * @property string $created_at
 * @property string $updated_at
 */
class Trainer extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'trainers';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'value' => new Expression('NOW()'),
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function afterDelete()
    {
        parent::afterDelete();
        if (Yii::$app->has('fileUploader')) {
            Yii::$app->fileUploader->deleteFolder('trainers', $this->id);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_user', 'specialization', 'experience_years'], 'required'],
            [['id_user', 'experience_years'], 'integer'],
            [['experience_years'], 'integer', 'min' => 0],
            [['specialization'], 'string', 'min' => 2, 'max' => 100],
            [['description'], 'string', 'max' => 2000],
            [['photo_url'], 'string', 'max' => 500],
            [['rating'], 'number', 'min' => 0, 'max' => 5],
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'id_user']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getLessons()
    {
        return $this->hasMany(Lesson::class, ['trainer_id' => 'id']);
    }
}

