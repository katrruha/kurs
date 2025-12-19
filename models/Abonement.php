<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\db\Expression;
use yii\behaviors\TimestampBehavior;

/**
 * Abonement model - типы абонементов для покупки
 *
 * @property integer $id
 * @property string $title
 * @property string $type
 * @property float $price
 * @property string $region
 * @property integer $duration_days
 * @property integer $visits_count
 * @property string $description
 * @property string $main_photo
 * @property string $created_at
 * @property string $updated_at
 */
class Abonement extends ActiveRecord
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
        return 'abonements';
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
        // Удаляем папку с файлами абонемента
        if (Yii::$app->has('fileUploader')) {
            Yii::$app->fileUploader->deleteFolder('abonements', $this->id);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['title', 'type', 'price'], 'required'],
            [['title'], 'string', 'max' => 255],
            [['type'], 'in', 'range' => [self::TYPE_MONTHLY, self::TYPE_UNLIMITED, self::TYPE_TRIAL, self::TYPE_VISITS10, self::TYPE_VISITS20]],
            [['price'], 'number', 'min' => 0],
            [['region'], 'string', 'max' => 100],
            [['duration_days', 'visits_count'], 'integer'],
            [['description'], 'string'],
            [['main_photo'], 'string', 'max' => 500],
        ];
    }
}

