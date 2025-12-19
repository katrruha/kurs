<?php

namespace app\controllers\api;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use yii\data\ActiveDataProvider;
use app\models\Lesson;
use app\models\Trainer;
use app\models\Hall;

class LessonController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['contentNegotiator']['formats']['text/html'] = Response::FORMAT_JSON;
        return $behaviors;
    }

    /**
     * Получение списка занятий (расписание)
     * GET /api/lessons
     */
    public function actionIndex()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $query = Lesson::find()
            ->with(['trainer.user', 'hall'])
            ->where(['status' => Lesson::STATUS_SCHEDULED]);

        // Фильтры
        $trainerId = Yii::$app->request->get('trainer_id');
        if ($trainerId) {
            $query->andWhere(['trainer_id' => $trainerId]);
        }

        $hallId = Yii::$app->request->get('hall_id');
        if ($hallId) {
            $query->andWhere(['hall_id' => $hallId]);
        }

        $dateFrom = Yii::$app->request->get('date_from');
        if ($dateFrom) {
            $query->andWhere(['>=', 'datetime_start', $dateFrom]);
        }

        $dateTo = Yii::$app->request->get('date_to');
        if ($dateTo) {
            $query->andWhere(['<=', 'datetime_start', $dateTo]);
        }

        $difficulty = Yii::$app->request->get('difficulty');
        if ($difficulty) {
            $query->andWhere(['difficulty' => $difficulty]);
        }

        $query->orderBy(['datetime_start' => SORT_ASC]);

        $page = Yii::$app->request->get('page', 1);
        $limit = Yii::$app->request->get('limit', 20);
        
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => $limit,
                'page' => $page - 1,
            ],
        ]);

        $lessons = [];
        foreach ($dataProvider->getModels() as $lesson) {
            $lessons[] = [
                'id' => $lesson->id,
                'title' => $lesson->title,
                'trainer' => $lesson->trainer ? [
                    'id' => $lesson->trainer->id,
                    'name' => $lesson->trainer->user ? $lesson->trainer->user->first_name . ' ' . $lesson->trainer->user->last_name : null,
                    'specialization' => $lesson->trainer->specialization,
                    'rating' => $lesson->trainer->rating
                ] : null,
                'hall' => $lesson->hall ? [
                    'id' => $lesson->hall->id,
                    'name' => $lesson->hall->name,
                    'capacity' => $lesson->hall->capacity
                ] : null,
                'datetime_start' => $lesson->datetime_start,
                'duration_min' => $lesson->duration_min,
                'capacity' => $lesson->capacity,
                'booked_count' => $lesson->getActiveBookingsCount(),
                'available_spots' => $lesson->capacity - $lesson->getActiveBookingsCount(),
                'difficulty' => $lesson->difficulty,
                'description' => $lesson->description,
                'status' => $lesson->status,
            ];
        }

        return $lessons;
    }

    /**
     * Получение занятия по ID
     * GET /api/lessons/{id}
     */
    public function actionView($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $lesson = Lesson::find()
            ->with(['trainer.user', 'hall'])
            ->where(['id' => $id])
            ->one();
        
        if (!$lesson) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Lesson not found'
                ]
            ];
        }

        return [
            'id' => $lesson->id,
            'title' => $lesson->title,
            'trainer' => $lesson->trainer ? [
                'id' => $lesson->trainer->id,
                'name' => $lesson->trainer->user ? $lesson->trainer->user->first_name . ' ' . $lesson->trainer->user->last_name : null,
                'specialization' => $lesson->trainer->specialization,
                'experience_years' => $lesson->trainer->experience_years,
                'rating' => $lesson->trainer->rating,
                'description' => $lesson->trainer->description,
                'photo_url' => $lesson->trainer->photo_url
            ] : null,
            'hall' => $lesson->hall ? [
                'id' => $lesson->hall->id,
                'name' => $lesson->hall->name,
                'capacity' => $lesson->hall->capacity,
                'description' => $lesson->hall->description
            ] : null,
            'datetime_start' => $lesson->datetime_start,
            'duration_min' => $lesson->duration_min,
            'capacity' => $lesson->capacity,
            'booked_count' => $lesson->getActiveBookingsCount(),
            'available_spots' => $lesson->capacity - $lesson->getActiveBookingsCount(),
            'difficulty' => $lesson->difficulty,
            'description' => $lesson->description,
            'status' => $lesson->status,
        ];
    }
}

