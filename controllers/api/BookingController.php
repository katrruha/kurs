<?php

namespace app\controllers\api;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use yii\web\UnauthorizedHttpException;
use yii\web\NotFoundHttpException;
use app\models\Booking;
use app\models\Lesson;
use app\models\Subscription;
use app\filters\AuthFilter;

class BookingController extends Controller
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
     * Запись на занятие
     * POST /api/bookings/{lesson_id}
     */
    public function actionCreate($lesson_id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        if (Yii::$app->user->isGuest) {
            throw new UnauthorizedHttpException('Требуется авторизация');
        }

        $lesson = Lesson::findOne($lesson_id);
        
        if (!$lesson) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Lesson not found'
                ]
            ];
        }

        $user = Yii::$app->user->identity;

        // Проверка наличия активного абонемента
        $activeSubscription = Subscription::find()
            ->where(['id_user' => $user->id])
            ->andWhere(['>=', 'end_date', date('Y-m-d')])
            ->andWhere(['or', 
                ['frozen_until' => null],
                ['<=', 'frozen_until', date('Y-m-d')]
            ])
            ->orderBy(['id' => SORT_DESC])
            ->one();

        if (!$activeSubscription || !$activeSubscription->isActive()) {
            Yii::$app->response->statusCode = 403;
            return [
                'error' => [
                    'code' => 403,
                    'message' => 'У вас нет активного абонемента'
                ]
            ];
        }

        // Проверка наличия мест
        if (!$lesson->hasAvailableSpots()) {
            Yii::$app->response->statusCode = 409;
            return [
                'error' => [
                    'code' => 409,
                    'message' => 'Нет свободных мест'
                ]
            ];
        }

        // Проверка, не записан ли уже пользователь
        $existingBooking = Booking::find()
            ->where(['id_user' => $user->id, 'lesson_id' => $lesson_id, 'status' => Booking::STATUS_ACTIVE])
            ->one();

        if ($existingBooking) {
            Yii::$app->response->statusCode = 409;
            return [
                'error' => [
                    'code' => 409,
                    'message' => 'Вы уже записаны на это занятие'
                ]
            ];
        }

        $booking = new Booking();
        $booking->id_user = $user->id;
        $booking->lesson_id = $lesson_id;
        $booking->status = Booking::STATUS_ACTIVE;

        if ($booking->save()) {
            // Уменьшаем количество оставшихся посещений, если это не безлимитный абонемент
            if ($activeSubscription->type !== Subscription::TYPE_UNLIMITED && $activeSubscription->remaining_visits !== null) {
                $activeSubscription->remaining_visits--;
                $activeSubscription->save();
            }

            Yii::$app->response->statusCode = 201;
            return [
                'status' => 'added'
            ];
        }

        Yii::$app->response->statusCode = 422;
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $booking->errors
            ]
        ];
    }

    /**
     * Отмена записи
     * DELETE /api/bookings/{lesson_id}
     */
    public function actionDelete($lesson_id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        if (Yii::$app->user->isGuest) {
            throw new UnauthorizedHttpException('Требуется авторизация');
        }

        $user = Yii::$app->user->identity;
        
        $booking = Booking::find()
            ->where(['id_user' => $user->id, 'lesson_id' => $lesson_id, 'status' => Booking::STATUS_ACTIVE])
            ->one();

        if (!$booking) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Booking not found'
                ]
            ];
        }

        $booking->status = Booking::STATUS_CANCELED;
        
        if ($booking->save()) {
            // Возвращаем посещение обратно, если это не безлимитный абонемент
            $activeSubscription = Subscription::find()
                ->where(['id_user' => $user->id])
                ->orderBy(['id' => SORT_DESC])
                ->one();
            
            if ($activeSubscription && $activeSubscription->type !== Subscription::TYPE_UNLIMITED && $activeSubscription->remaining_visits !== null) {
                $activeSubscription->remaining_visits++;
                $activeSubscription->save();
            }

            return [
                'status' => 'removed'
            ];
        }

        Yii::$app->response->statusCode = 422;
        return [
            'error' => [
                'code' => 422,
                'message' => 'Error canceling booking'
            ]
        ];
    }

    /**
     * Получение списка записанных занятий
     * GET /api/booked
     */
    public function actionIndex()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        if (Yii::$app->user->isGuest) {
            throw new UnauthorizedHttpException('Требуется авторизация');
        }

        $user = Yii::$app->user->identity;
        
        $bookings = Booking::find()
            ->where(['id_user' => $user->id, 'status' => Booking::STATUS_ACTIVE])
            ->with(['lesson.trainer.user', 'lesson.hall'])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();

        $result = [];
        foreach ($bookings as $booking) {
            $lesson = $booking->lesson;
            if ($lesson) {
                $result[] = [
                    'id' => $booking->id,
                    'lesson_id' => $lesson->id,
                    'title' => $lesson->title,
                    'trainer' => $lesson->trainer ? [
                        'id' => $lesson->trainer->id,
                        'name' => $lesson->trainer->user ? $lesson->trainer->user->first_name . ' ' . $lesson->trainer->user->last_name : null,
                        'specialization' => $lesson->trainer->specialization
                    ] : null,
                    'hall' => $lesson->hall ? [
                        'id' => $lesson->hall->id,
                        'name' => $lesson->hall->name
                    ] : null,
                    'datetime_start' => $lesson->datetime_start,
                    'duration_min' => $lesson->duration_min,
                    'difficulty' => $lesson->difficulty,
                    'status' => $lesson->status,
                    'created_at' => $booking->created_at
                ];
            }
        }

        return $result;
    }
}

