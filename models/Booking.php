<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Booking model
 *
 * @property integer $id
 * @property integer $id_user
 * @property integer $lesson_id
 * @property string $status
 * @property string $created_at
 */
class Booking extends ActiveRecord
{
    const STATUS_ACTIVE = 'active';
    const STATUS_CANCELED = 'canceled';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'bookings';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_user', 'lesson_id'], 'required'],
            [['id_user', 'lesson_id'], 'integer'],
            [['status'], 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_CANCELED]],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['id_user', 'lesson_id'], 'unique', 'targetAttribute' => ['id_user', 'lesson_id']],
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
    public function getLesson()
    {
        return $this->hasOne(Lesson::class, ['id' => 'lesson_id']);
    }
}

