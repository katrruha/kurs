<?php

namespace app\controllers\api;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use yii\data\ActiveDataProvider;
use app\models\Abonement;
use app\filters\AuthFilter;

class AbonementController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['contentNegotiator']['formats']['text/html'] = Response::FORMAT_JSON;
        return $behaviors;
    }

    /**
     * Получение списка абонементов
     * GET /api/abonement
     */
    public function actionIndex()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $query = Abonement::find();
        
        $page = Yii::$app->request->get('page', 1);
        $limit = Yii::$app->request->get('limit', 20);
        
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => $limit,
                'page' => $page - 1,
            ],
        ]);

        $abonements = [];
        foreach ($dataProvider->getModels() as $abonement) {
            $abonements[] = [
                'id' => $abonement->id,
                'title' => $abonement->title,
                'type' => $abonement->type,
                'price' => (float)$abonement->price,
                'region' => $abonement->region,
                'duration_days' => $abonement->duration_days,
                'visits_count' => $abonement->visits_count,
                'description' => $abonement->description,
                'main_photo' => $abonement->main_photo,
            ];
        }

        return $abonements;
    }

    /**
     * Получение абонемента по ID
     * POST /api/abonement/{id} (в ТЗ указан POST, но логичнее GET)
     * GET /api/abonement/{id}
     */
    public function actionView($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $abonement = Abonement::findOne($id);
        
        if (!$abonement) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Abonement not found'
                ]
            ];
        }

        return [
            'id' => $abonement->id,
            'title' => $abonement->title,
            'type' => $abonement->type,
            'price' => (float)$abonement->price,
            'region' => $abonement->region,
            'duration_days' => $abonement->duration_days,
            'visits_count' => $abonement->visits_count,
            'description' => $abonement->description,
            'main_photo' => $abonement->main_photo,
            'photos' => $abonement->main_photo ? [$abonement->main_photo] : []
        ];
    }

    /**
     * Покупка абонемента
     * POST /api/abonement/{id}/purchase
     */
    public function actionPurchase($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        if (Yii::$app->user->isGuest) {
            Yii::$app->response->statusCode = 401;
            return [
                'error' => [
                    'code' => 401,
                    'message' => 'Unauthorized'
                ]
            ];
        }

        $abonement = Abonement::findOne($id);
        
        if (!$abonement) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Abonement not found'
                ]
            ];
        }

        $user = Yii::$app->user->identity;
        
        // Создаем подписку на основе типа абонемента
        $subscription = new \app\models\Subscription();
        $subscription->id_user = $user->id;
        $subscription->type = $abonement->type;
        $subscription->start_date = date('Y-m-d');
        
        // Вычисляем дату окончания и количество посещений
        if ($abonement->type === \app\models\Subscription::TYPE_UNLIMITED) {
            $subscription->end_date = date('Y-m-d', strtotime('+1 year'));
            $subscription->remaining_visits = null;
        } elseif ($abonement->type === \app\models\Subscription::TYPE_MONTHLY) {
            $days = $abonement->duration_days ?: 30;
            $subscription->end_date = date('Y-m-d', strtotime("+{$days} days"));
            $subscription->remaining_visits = null;
        } elseif ($abonement->type === \app\models\Subscription::TYPE_VISITS10) {
            $subscription->end_date = date('Y-m-d', strtotime('+1 year'));
            $subscription->remaining_visits = 10;
        } elseif ($abonement->type === \app\models\Subscription::TYPE_VISITS20) {
            $subscription->end_date = date('Y-m-d', strtotime('+1 year'));
            $subscription->remaining_visits = 20;
        } else {
            $subscription->end_date = date('Y-m-d', strtotime('+7 days'));
            $subscription->remaining_visits = 1;
        }

        if ($subscription->save()) {
            Yii::$app->response->statusCode = 201;
            return [
                'status' => 'purchased',
                'subscription_id' => $subscription->id
            ];
        }

        Yii::$app->response->statusCode = 422;
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $subscription->errors
            ]
        ];
    }
}

