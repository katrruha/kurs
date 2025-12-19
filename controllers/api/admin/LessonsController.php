<?php

namespace app\controllers\api\admin;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use app\models\Lesson;
use app\models\Trainer;
use app\models\Hall;
use app\filters\AuthFilter;
use app\filters\AdminFilter;

class LessonsController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => AuthFilter::class,
        ];
        $behaviors['admin'] = [
            'class' => AdminFilter::class,
        ];
        $behaviors['contentNegotiator']['formats']['text/html'] = Response::FORMAT_JSON;
        return $behaviors;
    }

    /**
     * Создание занятия
     * POST /api/admin/lessons
     */
    public function actionCreate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $data = Yii::$app->request->getRawBody() ? json_decode(Yii::$app->request->getRawBody(), true) : Yii::$app->request->post();
        
        if (isset($data['trainer_id'])) {
            $trainer = Trainer::findOne($data['trainer_id']);
            if (!$trainer) {
                Yii::$app->response->statusCode = 422;
                return [
                    'error' => [
                        'code' => 422,
                        'message' => 'Validation error',
                        'errors' => [
                            'trainer_id' => ['Тренер с указанным ID не найден']
                        ]
                    ]
                ];
            }
        }
        
        if (isset($data['hall_id'])) {
            $hall = Hall::findOne($data['hall_id']);
            if (!$hall) {
                Yii::$app->response->statusCode = 422;
                return [
                    'error' => [
                        'code' => 422,
                        'message' => 'Validation error',
                        'errors' => [
                            'hall_id' => ['Зал с указанным ID не найден']
                        ]
                    ]
                ];
            }
        }
        
        $lesson = new Lesson();
        $lesson->title = $data['title'] ?? null;
        $lesson->trainer_id = $data['trainer_id'] ?? null;
        $lesson->hall_id = $data['hall_id'] ?? null;
        $lesson->datetime_start = $data['datetime_start'] ?? null;
        $lesson->duration_min = $data['duration_min'] ?? null;
        $lesson->capacity = $data['capacity'] ?? null;
        $lesson->difficulty = $data['difficulty'] ?? null;
        $lesson->description = $data['description'] ?? null;
        $lesson->status = $data['status'] ?? Lesson::STATUS_SCHEDULED;

        if (!$lesson->validate()) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => $lesson->errors
                ]
            ];
        }

        if ($lesson->save()) {
            Yii::$app->response->statusCode = 201;
            return [
                'id' => $lesson->id,
                'status' => 'created'
            ];
        }

        Yii::$app->response->statusCode = 422;
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $lesson->errors
            ]
        ];
    }

    /**
     * Обновление занятия
     * PUT /api/admin/lessons/{id}
     */
    public function actionUpdate($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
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

        $data = Yii::$app->request->getRawBody() ? json_decode(Yii::$app->request->getRawBody(), true) : Yii::$app->request->post();
        
        if (isset($data['trainer_id'])) {
            $trainer = Trainer::findOne($data['trainer_id']);
            if (!$trainer) {
                Yii::$app->response->statusCode = 422;
                return [
                    'error' => [
                        'code' => 422,
                        'message' => 'Validation error',
                        'errors' => [
                            'trainer_id' => ['Тренер с указанным ID не найден']
                        ]
                    ]
                ];
            }
        }
        
        if (isset($data['hall_id'])) {
            $hall = Hall::findOne($data['hall_id']);
            if (!$hall) {
                Yii::$app->response->statusCode = 422;
                return [
                    'error' => [
                        'code' => 422,
                        'message' => 'Validation error',
                        'errors' => [
                            'hall_id' => ['Зал с указанным ID не найден']
                        ]
                    ]
                ];
            }
        }
        
        if (isset($data['title'])) {
            $lesson->title = $data['title'];
        }
        if (isset($data['trainer_id'])) {
            $lesson->trainer_id = $data['trainer_id'];
        }
        if (isset($data['hall_id'])) {
            $lesson->hall_id = $data['hall_id'];
        }
        if (isset($data['datetime_start'])) {
            $lesson->datetime_start = $data['datetime_start'];
        }
        if (isset($data['duration_min'])) {
            $lesson->duration_min = $data['duration_min'];
        }
        if (isset($data['capacity'])) {
            $lesson->capacity = $data['capacity'];
        }
        if (isset($data['difficulty'])) {
            $lesson->difficulty = $data['difficulty'];
        }
        if (isset($data['description'])) {
            $lesson->description = $data['description'];
        }
        if (isset($data['status'])) {
            $lesson->status = $data['status'];
        }

        if (!$lesson->validate()) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => $lesson->errors
                ]
            ];
        }

        if ($lesson->save()) {
            return [
                'status' => 'updated'
            ];
        }

        Yii::$app->response->statusCode = 422;
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $lesson->errors
            ]
        ];
    }

    /**
     * Удаление занятия
     * DELETE /api/admin/lessons/{id}
     */
    public function actionDelete($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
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

        if ($lesson->delete()) {
            return [
                'status' => 'deleted'
            ];
        }

        Yii::$app->response->statusCode = 500;
        return [
            'error' => [
                'code' => 500,
                'message' => 'Error deleting lesson'
            ]
        ];
    }
}

