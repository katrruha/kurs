<?php

namespace app\filters;

use Yii;
use yii\base\ActionFilter;
use yii\web\UnauthorizedHttpException;
use app\models\User;

class AuthFilter extends ActionFilter
{
    /**
     * {@inheritdoc}
     */
    public function beforeAction($action)
    {
        $authHeader = Yii::$app->request->headers->get('Authorization');
        
        if (!$authHeader || !preg_match('/^Bearer\s+(.*)$/i', $authHeader, $matches)) {
            throw new UnauthorizedHttpException('Токен не предоставлен');
        }

        $token = $matches[1];
        $userId = Yii::$app->jwtAuth->getUserIdFromToken($token);

        if (!$userId) {
            throw new UnauthorizedHttpException('Недействительный токен');
        }

        $user = User::findOne($userId);
        if (!$user) {
            throw new UnauthorizedHttpException('Пользователь не найден');
        }

        Yii::$app->user->login($user);
        
        return parent::beforeAction($action);
    }
}

