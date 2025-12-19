<?php

namespace app\controllers\api\trainer;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use yii\web\ForbiddenHttpException;
use yii\data\ActiveDataProvider;
use app\models\Lesson;
use app\models\Trainer;
use app\models\Booking;
use app\filters\AuthFilter;
use app\filters\TrainerFilter;

class LessonsController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => AuthFilter::class,
        ];
        $behaviors['trainer'] = [
            'class' => TrainerFilter::class,
        ];
        $behaviors['contentNegotiator']['formats']['text/html'] = Response::FORMAT_JSON;
        return $behaviors;
    }

    /**
     * Получение собственного расписания тренера
     * GET /api/trainer/lessons
     */
    public function actionIndex()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $user = Yii::$app->user->identity;
        $trainer = Trainer::findOne(['id_user' => $user->id]);
        
        if (!$trainer) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Trainer profile not found'
                ]
            ];
        }

        $query = Lesson::find()
            ->with(['hall', 'bookings.user'])
            ->where(['trainer_id' => $trainer->id]);

        $dateFrom = Yii::$app->request->get('date_from');
        if ($dateFrom) {
            $query->andWhere(['>=', 'datetime_start', $dateFrom]);
        }

        $dateTo = Yii::$app->request->get('date_to');
        if ($dateTo) {
            $query->andWhere(['<=', 'datetime_start', $dateTo]);
        }

        $status = Yii::$app->request->get('status');
        if ($status) {
            $query->andWhere(['status' => $status]);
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
     * Получение списка участников занятия
     * GET /api/trainer/lessons/{id}/participants
     */
    public function actionParticipants($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $user = Yii::$app->user->identity;
        $trainer = Trainer::findOne(['id_user' => $user->id]);
        
        if (!$trainer) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Trainer profile not found'
                ]
            ];
        }

        $lesson = Lesson::findOne($id);
        
        if (!$lesson) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Lesson not found'
                ]
            ];
        }

        if ($lesson->trainer_id !== $trainer->id) {
            throw new ForbiddenHttpException('Доступ запрещен. Это занятие не принадлежит вам.');
        }

        $bookings = Booking::find()
            ->with('user')
            ->where(['lesson_id' => $id, 'status' => Booking::STATUS_ACTIVE])
            ->all();

        $participants = [];
        foreach ($bookings as $booking) {
            if ($booking->user) {
                $participants[] = [
                    'id' => $booking->user->id,
                    'first_name' => $booking->user->first_name,
                    'last_name' => $booking->user->last_name,
                    'email' => $booking->user->email,
                    'phone' => $booking->user->phone,
                    'booking_id' => $booking->id,
                    'booking_created_at' => $booking->created_at,
                ];
            }
        }

        return [
            'lesson' => [
                'id' => $lesson->id,
                'title' => $lesson->title,
                'datetime_start' => $lesson->datetime_start,
                'capacity' => $lesson->capacity,
            ],
            'participants' => $participants,
            'total_participants' => count($participants),
        ];
    }

    /**
     * Изменение статуса занятия
     * PUT /api/trainer/lessons/{id}/status
     */
    public function actionStatus($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $user = Yii::$app->user->identity;
        $trainer = Trainer::findOne(['id_user' => $user->id]);
        
        if (!$trainer) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Trainer profile not found'
                ]
            ];
        }

        $lesson = Lesson::findOne($id);
        
        if (!$lesson) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Lesson not found'
                ]
            ];
        }

        if ($lesson->trainer_id !== $trainer->id) {
            throw new ForbiddenHttpException('Доступ запрещен. Это занятие не принадлежит вам.');
        }

        $data = Yii::$app->request->getRawBody() ? json_decode(Yii::$app->request->getRawBody(), true) : Yii::$app->request->post();
        
        if (!isset($data['status'])) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => [
                        'status' => ['Поле status обязательно']
                    ]
                ]
            ];
        }

        $allowedStatuses = [Lesson::STATUS_SCHEDULED, Lesson::STATUS_CANCELED, Lesson::STATUS_FINISHED];
        if (!in_array($data['status'], $allowedStatuses)) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => [
                        'status' => ['Статус должен быть одним из: scheduled, canceled, finished']
                    ]
                ]
            ];
        }

        $lesson->status = $data['status'];

        if (!$lesson->validate() || !$lesson->save()) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => $lesson->errors
                ]
            ];
        }

        return [
            'status' => 'updated',
            'lesson' => [
                'id' => $lesson->id,
                'title' => $lesson->title,
                'status' => $lesson->status,
            ]
        ];
    }
}

