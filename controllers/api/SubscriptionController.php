<?php

namespace app\controllers\api;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use yii\web\UnauthorizedHttpException;
use app\models\Subscription;
use app\filters\AuthFilter;

class SubscriptionController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => AuthFilter::class,
        ];
        $behaviors['contentNegotiator']['formats']['text/html'] = Response::FORMAT_JSON;
        return $behaviors;
    }

    /**
     * Получение списка абонементов пользователя
     * GET /api/subscriptions
     */
    public function actionIndex()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        if (Yii::$app->user->isGuest) {
            throw new UnauthorizedHttpException('Требуется авторизация');
        }

        $user = Yii::$app->user->identity;
        
        $subscriptions = Subscription::find()
            ->where(['id_user' => $user->id])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();

        $result = [];
        foreach ($subscriptions as $subscription) {
            $result[] = [
                'id' => $subscription->id,
                'type' => $subscription->type,
                'start_date' => $subscription->start_date,
                'end_date' => $subscription->end_date,
                'remaining_visits' => $subscription->remaining_visits,
                'frozen_until' => $subscription->frozen_until,
                'is_active' => $subscription->isActive(),
                'created_at' => $subscription->created_at
            ];
        }

        return $result;
    }

    /**
     * Заморозка абонемента
     * POST /api/subscriptions/{id}/freeze
     */
    public function actionFreeze($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        if (Yii::$app->user->isGuest) {
            throw new UnauthorizedHttpException('Требуется авторизация');
        }

        $user = Yii::$app->user->identity;
        
        $subscription = Subscription::find()
            ->where(['id' => $id, 'id_user' => $user->id])
            ->one();

        if (!$subscription) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Subscription not found'
                ]
            ];
        }

        $data = Yii::$app->request->post();
        $days = isset($data['days']) ? (int)$data['days'] : 30;
        
        $subscription->frozen_until = date('Y-m-d', strtotime("+{$days} days"));
        
        if ($subscription->save()) {
            return [
                'status' => 'frozen',
                'frozen_until' => $subscription->frozen_until
            ];
        }

        Yii::$app->response->statusCode = 422;
        return [
            'error' => [
                'code' => 422,
                'message' => 'Error freezing subscription',
                'errors' => $subscription->errors
            ]
        ];
    }

    /**
     * Разморозка абонемента
     * POST /api/subscriptions/{id}/unfreeze
     */
    public function actionUnfreeze($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        if (Yii::$app->user->isGuest) {
            throw new UnauthorizedHttpException('Требуется авторизация');
        }

        $user = Yii::$app->user->identity;
        
        $subscription = Subscription::find()
            ->where(['id' => $id, 'id_user' => $user->id])
            ->one();

        if (!$subscription) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Subscription not found'
                ]
            ];
        }

        $subscription->frozen_until = null;
        
        if ($subscription->save()) {
            return [
                'status' => 'unfrozen'
            ];
        }

        Yii::$app->response->statusCode = 422;
        return [
            'error' => [
                'code' => 422,
                'message' => 'Error unfreezing subscription',
                'errors' => $subscription->errors
            ]
        ];
    }
}

