<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\db\Expression;
use yii\behaviors\TimestampBehavior;

/**
 * Lesson model
 *
 * @property integer $id
 * @property string $title
 * @property integer $trainer_id
 * @property integer $hall_id
 * @property string $datetime_start
 * @property integer $duration_min
 * @property integer $capacity
 * @property string $difficulty
 * @property string $description
 * @property string $status
 * @property string $created_at
 * @property string $updated_at
 */
class Lesson extends ActiveRecord
{
    const DIFFICULTY_EASY = 'easy';
    const DIFFICULTY_MEDIUM = 'medium';
    const DIFFICULTY_HARD = 'hard';

    const STATUS_SCHEDULED = 'scheduled';
    const STATUS_CANCELED = 'canceled';
    const STATUS_FINISHED = 'finished';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'lessons';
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
    public function rules()
    {
        return [
            [['title', 'trainer_id', 'hall_id', 'datetime_start', 'duration_min', 'capacity', 'difficulty'], 'required'],
            [['trainer_id', 'hall_id', 'duration_min', 'capacity'], 'integer'],
            [['duration_min'], 'integer', 'min' => 30, 'max' => 180],
            [['capacity'], 'integer', 'min' => 1],
            [['title'], 'string', 'min' => 3, 'max' => 100],
            [['description'], 'string', 'max' => 2000],
            [['difficulty'], 'in', 'range' => [self::DIFFICULTY_EASY, self::DIFFICULTY_MEDIUM, self::DIFFICULTY_HARD]],
            [['status'], 'in', 'range' => [self::STATUS_SCHEDULED, self::STATUS_CANCELED, self::STATUS_FINISHED]],
            [['status'], 'default', 'value' => self::STATUS_SCHEDULED],
            [['datetime_start'], 'datetime', 'format' => 'php:Y-m-d H:i:s'],
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getTrainer()
    {
        return $this->hasOne(Trainer::class, ['id' => 'trainer_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getHall()
    {
        return $this->hasOne(Hall::class, ['id' => 'hall_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getBookings()
    {
        return $this->hasMany(Booking::class, ['lesson_id' => 'id']);
    }

    /**
     * Get count of active bookings
     */
    public function getActiveBookingsCount()
    {
        return $this->getBookings()->where(['status' => Booking::STATUS_ACTIVE])->count();
    }

    /**
     * Check if lesson has available spots
     */
    public function hasAvailableSpots()
    {
        return $this->getActiveBookingsCount() < $this->capacity;
    }
}

