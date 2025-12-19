<?php

namespace app\controllers\api;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use yii\web\UnauthorizedHttpException;
use app\filters\AuthFilter;

class ProfileController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => AuthFilter::class,
            'except' => []
        ];
        $behaviors['contentNegotiator']['formats']['text/html'] = Response::FORMAT_JSON;
        return $behaviors;
    }

    /**
     * Получение профиля пользователя
     * GET /api/profile
     */
    public function actionIndex()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        if (Yii::$app->user->isGuest) {
            throw new UnauthorizedHttpException('Требуется авторизация');
        }

        $user = Yii::$app->user->identity;
        
        return [
            'id' => $user->id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar_url' => $user->avatar_url,
            'created_at' => $user->created_at
        ];
    }

    /**
     * Обновление профиля
     * PUT /api/profile
     */
    public function actionUpdate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        if (Yii::$app->user->isGuest) {
            throw new UnauthorizedHttpException('Требуется авторизация');
        }

        $user = Yii::$app->user->identity;
        $data = Yii::$app->request->getRawBody() ? json_decode(Yii::$app->request->getRawBody(), true) : Yii::$app->request->post();

        if (isset($data['first_name'])) {
            $user->first_name = $data['first_name'];
        }
        if (isset($data['last_name'])) {
            $user->last_name = $data['last_name'];
        }
        if (isset($data['phone'])) {
            $user->phone = $data['phone'];
        }

        if (!$user->validate()) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => $user->errors
                ]
            ];
        }

        if ($user->save()) {
            return [
                'status' => 'updated'
            ];
        }

        Yii::$app->response->statusCode = 422;
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $user->errors
            ]
        ];
    }

    /**
     * Загрузка/обновление аватара
     * POST /api/profile/avatar
     * Content-Type: multipart/form-data
     * Body: avatar (file)
     */
    public function actionAvatar()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        if (Yii::$app->user->isGuest) {
            throw new UnauthorizedHttpException('Требуется авторизация');
        }

        $user = Yii::$app->user->identity;
        
        $file = Yii::$app->fileUploader->getUploadedFile('avatar');
        
        if (!$file) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => [
                        'avatar' => ['Файл не загружен. Убедитесь, что используете form-data и поле называется "avatar"']
                    ]
                ]
            ];
        }

        try {
            if ($user->avatar_url) {
                Yii::$app->fileUploader->deleteFile($user->avatar_url);
            }

            $avatarUrl = Yii::$app->fileUploader->uploadFile($file, 'users', $user->id, 'avatar');
            
            if (!$avatarUrl) {
                Yii::$app->response->statusCode = 500;
                return [
                    'error' => [
                        'code' => 500,
                        'message' => 'Ошибка при загрузке файла: не удалось сохранить файл'
                    ]
                ];
            }
            
            $user->avatar_url = $avatarUrl;
            
            if (!$user->save(false)) {
                Yii::$app->fileUploader->deleteFile($avatarUrl);
                Yii::$app->response->statusCode = 500;
                return [
                    'error' => [
                        'code' => 500,
                        'message' => 'Ошибка при сохранении в базу данных'
                    ]
                ];
            }
            
            Yii::$app->response->statusCode = 200;
            return [
                'status' => 'uploaded',
                'avatar_url' => $avatarUrl
            ];
        } catch (\Exception $e) {
            Yii::$app->response->statusCode = 500;
            return [
                'error' => [
                    'code' => 500,
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]
            ];
        }
    }
}

