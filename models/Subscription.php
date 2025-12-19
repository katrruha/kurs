<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\db\Expression;
use yii\behaviors\TimestampBehavior;

/**
 * Subscription model
 *
 * @property integer $id
 * @property integer $id_user
 * @property string $type
 * @property string $start_date
 * @property string $end_date
 * @property integer $remaining_visits
 * @property string $frozen_until
 * @property string $created_at
 * @property string $updated_at
 */
class Subscription extends ActiveRecord
{
    const TYPE_MONTHLY = 'monthly';
    const TYPE_UNLIMITED = 'unlimited';
    const TYPE_TRIAL = 'trial';
    const TYPE_VISITS10 = 'visits10';
    const TYPE_VISITS20 = 'visits20';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'subscriptions';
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
            [['id_user', 'type', 'start_date', 'end_date'], 'required'],
            [['id_user', 'remaining_visits'], 'integer'],
            [['type'], 'in', 'range' => [self::TYPE_MONTHLY, self::TYPE_UNLIMITED, self::TYPE_TRIAL, self::TYPE_VISITS10, self::TYPE_VISITS20]],
            [['start_date', 'end_date', 'frozen_until'], 'date', 'format' => 'php:Y-m-d'],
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
     * Check if subscription is active
     */
    public function isActive()
    {
        $now = date('Y-m-d');
        $isNotExpired = $this->end_date >= $now;
        $isNotFrozen = empty($this->frozen_until) || $this->frozen_until <= $now;
        $hasVisits = $this->type === self::TYPE_UNLIMITED || ($this->remaining_visits !== null && $this->remaining_visits > 0);
        
        return $isNotExpired && $isNotFrozen && $hasVisits;
    }
}

