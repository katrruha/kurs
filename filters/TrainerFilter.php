<?php

namespace app\filters;

use Yii;
use yii\base\ActionFilter;
use yii\web\ForbiddenHttpException;

class TrainerFilter extends ActionFilter
{
    /**
     * {@inheritdoc}
     */
    public function beforeAction($action)
    {
        if (Yii::$app->user->isGuest || !Yii::$app->user->identity->isTrainer()) {
            throw new ForbiddenHttpException('Доступ запрещен. Требуются права тренера.');
        }
        
        return parent::beforeAction($action);
    }
}

