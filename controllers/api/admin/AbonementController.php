<?php

namespace app\controllers\api\admin;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use app\models\Abonement;
use app\filters\AuthFilter;
use app\filters\AdminFilter;

class AbonementController extends Controller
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
     * Обновление абонемента
     * PUT /api/admin/abonement/{id}
     */
    public function actionUpdate($id)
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

        $data = Yii::$app->request->getRawBody() ? json_decode(Yii::$app->request->getRawBody(), true) : Yii::$app->request->post();
        
        if (isset($data['title'])) {
            $abonement->title = $data['title'];
        }
        if (isset($data['type'])) {
            $abonement->type = $data['type'];
        }
        if (isset($data['price'])) {
            $abonement->price = $data['price'];
        }
        if (isset($data['region'])) {
            $abonement->region = $data['region'];
        }
        if (isset($data['duration_days'])) {
            $abonement->duration_days = $data['duration_days'];
        }
        if (isset($data['visits_count'])) {
            $abonement->visits_count = $data['visits_count'];
        }
        if (isset($data['description'])) {
            $abonement->description = $data['description'];
        }
        // Обработка загрузки фото
        $photoFile = Yii::$app->fileUploader->getUploadedFile('main_photo');
        if ($photoFile) {
            try {
                // Удаляем старое фото
                if ($abonement->main_photo) {
                    Yii::$app->fileUploader->deleteFile($abonement->main_photo);
                }
                
                // Загружаем новое
                $photoUrl = Yii::$app->fileUploader->uploadFile($photoFile, 'abonements', $abonement->id, 'main_photo');
                if ($photoUrl) {
                    $abonement->main_photo = $photoUrl;
                }
            } catch (\Exception $e) {
                Yii::$app->response->statusCode = 422;
                return [
                    'error' => [
                        'code' => 422,
                        'message' => $e->getMessage()
                    ]
                ];
            }
        } elseif (isset($data['main_photo'])) {
            // Если передали URL напрямую, удаляем старое фото
            if ($abonement->main_photo && $abonement->main_photo !== $data['main_photo']) {
                Yii::$app->fileUploader->deleteFile($abonement->main_photo);
            }
            $abonement->main_photo = $data['main_photo'];
        }

        if (!$abonement->validate()) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => $abonement->errors
                ]
            ];
        }

        if ($abonement->save()) {
            return [
                'status' => 'updated'
            ];
        }

        Yii::$app->response->statusCode = 422;
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $abonement->errors
            ]
        ];
    }

    /**
     * Создание абонемента
     * POST /api/admin/abonement
     */
    public function actionCreate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $data = Yii::$app->request->post();
        
        $abonement = new Abonement();
        $abonement->title = $data['title'] ?? null;
        $abonement->type = $data['type'] ?? null;
        $abonement->price = $data['price'] ?? null;
        $abonement->region = $data['region'] ?? null;
        $abonement->duration_days = $data['duration_days'] ?? null;
        $abonement->visits_count = $data['visits_count'] ?? null;
        $abonement->description = $data['description'] ?? null;
        
        // Сохраняем сначала чтобы получить ID
        if (!$abonement->validate() || !$abonement->save()) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => $abonement->errors
                ]
            ];
        }
        
        // Загружаем фото если есть
        $photoFile = Yii::$app->fileUploader->getUploadedFile('main_photo');
        if ($photoFile) {
            try {
                $photoUrl = Yii::$app->fileUploader->uploadFile($photoFile, 'abonements', $abonement->id, 'main_photo');
                if ($photoUrl) {
                    $abonement->main_photo = $photoUrl;
                    $abonement->save();
                }
            } catch (\Exception $e) {
                $abonement->delete();
                Yii::$app->response->statusCode = 422;
                return [
                    'error' => [
                        'code' => 422,
                        'message' => $e->getMessage()
                    ]
                ];
            }
        } elseif (isset($data['main_photo'])) {
            $abonement->main_photo = $data['main_photo'];
            $abonement->save();
        }

        Yii::$app->response->statusCode = 201;
        return [
            'id' => $abonement->id,
            'status' => 'created',
            'main_photo' => $abonement->main_photo
        ];
    }
}

