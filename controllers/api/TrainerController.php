<?php

namespace app\controllers\api;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use yii\data\ActiveDataProvider;
use app\models\Trainer;

class TrainerController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['contentNegotiator']['formats']['text/html'] = Response::FORMAT_JSON;
        return $behaviors;
    }

    /**
     * Получение списка тренеров
     * GET /api/trainers
     */
    public function actionIndex()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $query = Trainer::find()->with('user');

        $page = Yii::$app->request->get('page', 1);
        $limit = Yii::$app->request->get('limit', 20);
        
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => $limit,
                'page' => $page - 1,
            ],
        ]);

        $trainers = [];
        foreach ($dataProvider->getModels() as $trainer) {
            $trainers[] = [
                'id' => $trainer->id,
                'name' => $trainer->user ? $trainer->user->first_name . ' ' . $trainer->user->last_name : null,
                'specialization' => $trainer->specialization,
                'experience_years' => $trainer->experience_years,
                'description' => $trainer->description,
                'photo_url' => $trainer->photo_url,
                'rating' => $trainer->rating ? (float)$trainer->rating : null,
            ];
        }

        return $trainers;
    }

    /**
     * Получение тренера по ID
     * GET /api/trainers/{id}
     */
    public function actionView($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $trainer = Trainer::find()
            ->with('user')
            ->where(['id' => $id])
            ->one();
        
        if (!$trainer) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Trainer not found'
                ]
            ];
        }

        return [
            'id' => $trainer->id,
            'name' => $trainer->user ? $trainer->user->first_name . ' ' . $trainer->user->last_name : null,
            'email' => $trainer->user ? $trainer->user->email : null,
            'phone' => $trainer->user ? $trainer->user->phone : null,
            'specialization' => $trainer->specialization,
            'experience_years' => $trainer->experience_years,
            'description' => $trainer->description,
            'photo_url' => $trainer->photo_url,
            'rating' => $trainer->rating ? (float)$trainer->rating : null,
        ];
    }
}

