<?php

namespace app\controllers\api\admin;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use app\models\Trainer;
use app\models\User;
use app\filters\AuthFilter;
use app\filters\AdminFilter;

class TrainerController extends Controller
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
     * Получение списка тренеров
     * GET /api/admin/trainers
     */
    public function actionIndex()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $trainers = Trainer::find()->with('user')->all();
        
        $result = [];
        foreach ($trainers as $trainer) {
            $result[] = [
                'id' => $trainer->id,
                'user_id' => $trainer->id_user,
                'name' => $trainer->user ? $trainer->user->first_name . ' ' . $trainer->user->last_name : null,
                'email' => $trainer->user ? $trainer->user->email : null,
                'specialization' => $trainer->specialization,
                'experience_years' => $trainer->experience_years,
                'description' => $trainer->description,
                'photo_url' => $trainer->photo_url,
                'rating' => $trainer->rating ? (float)$trainer->rating : null,
            ];
        }

        return $result;
    }

    /**
     * Создание тренера
     * POST /api/admin/trainers
     */
    public function actionCreate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $data = Yii::$app->request->post();
        
        $user = new User();
        $user->first_name = $data['first_name'] ?? null;
        $user->last_name = $data['last_name'] ?? null;
        $user->email = $data['email'] ?? null;
        $user->phone = $data['phone'] ?? null;
        $user->role = User::ROLE_TRAINER;
        
        if (isset($data['password'])) {
            $user->setPassword($data['password']);
        } else {
            $user->setPassword('default123');
        }

        if (!$user->validate() || !$user->save()) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => $user->errors
                ]
            ];
        }

        // Создаем тренера
        $trainer = new Trainer();
        $trainer->id_user = $user->id;
        $trainer->specialization = $data['specialization'] ?? null;
        $trainer->experience_years = $data['experience_years'] ?? 0;
        $trainer->description = $data['description'] ?? null;
        $trainer->rating = $data['rating'] ?? null;

        if (!$trainer->validate() || !$trainer->save()) {
            $user->delete();
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => $trainer->errors
                ]
            ];
        }
        
        $photoFile = Yii::$app->fileUploader->getUploadedFile('photo');
        if ($photoFile) {
            try {
                $photoUrl = Yii::$app->fileUploader->uploadFile($photoFile, 'trainers', $trainer->id, 'photo');
                if ($photoUrl) {
                    $trainer->photo_url = $photoUrl;
                    $trainer->save();
                }
            } catch (\Exception $e) {
                $trainer->delete();
                $user->delete();
                Yii::$app->response->statusCode = 422;
                return [
                    'error' => [
                        'code' => 422,
                        'message' => $e->getMessage()
                    ]
                ];
            }
        } elseif (isset($data['photo_url'])) {
            $trainer->photo_url = $data['photo_url'];
            $trainer->save();
        }

        Yii::$app->response->statusCode = 201;
        return [
            'id' => $trainer->id,
            'status' => 'created'
        ];
    }

    /**
     * Обновление тренера
     * PUT /api/admin/trainers/{id}
     */
    public function actionUpdate($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $trainer = Trainer::findOne($id);
        
        if (!$trainer) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Trainer not found'
                ]
            ];
        }

        $data = Yii::$app->request->post();
        
        if (isset($data['specialization'])) {
            $trainer->specialization = $data['specialization'];
        }
        if (isset($data['experience_years'])) {
            $trainer->experience_years = $data['experience_years'];
        }
        if (isset($data['description'])) {
            $trainer->description = $data['description'];
        }
        if (isset($data['rating'])) {
            $trainer->rating = $data['rating'];
        }

        if (!$trainer->validate() || !$trainer->save()) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => $trainer->errors
                ]
            ];
        }

        return [
            'status' => 'updated'
        ];
    }

    /**
     * Загрузка/обновление фото тренера
     * POST /api/admin/trainers/{id}/photo
     * Content-Type: multipart/form-data
     * Body: photo (file)
     */
    public function actionPhoto($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $trainer = Trainer::findOne($id);
        
        if (!$trainer) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Trainer not found'
                ]
            ];
        }
        
        $file = Yii::$app->fileUploader->getUploadedFile('photo');
        
        if (!$file) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => [
                        'photo' => ['Файл не загружен. Убедитесь, что используете form-data и поле называется "photo"']
                    ]
                ]
            ];
        }

        try {
            if ($trainer->photo_url) {
                Yii::$app->fileUploader->deleteFile($trainer->photo_url);
            }

            $photoUrl = Yii::$app->fileUploader->uploadFile($file, 'trainers', $trainer->id, 'photo');
            
            if (!$photoUrl) {
                Yii::$app->response->statusCode = 500;
                return [
                    'error' => [
                        'code' => 500,
                        'message' => 'Ошибка при загрузке файла: не удалось сохранить файл'
                    ]
                ];
            }
            
            $trainer->photo_url = $photoUrl;
            
            if (!$trainer->save(false)) {
                Yii::$app->fileUploader->deleteFile($photoUrl);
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
                'photo_url' => $photoUrl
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

    /**
     * Удаление тренера
     * DELETE /api/admin/trainers/{id}
     */
    public function actionDelete($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $trainer = Trainer::findOne($id);
        
        if (!$trainer) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Trainer not found'
                ]
            ];
        }

        Yii::$app->fileUploader->deleteFolder('trainers', $trainer->id);
        
        if ($trainer->delete()) {
            return [
                'status' => 'deleted'
            ];
        }

        Yii::$app->response->statusCode = 500;
        return [
            'error' => [
                'code' => 500,
                'message' => 'Error deleting trainer'
            ]
        ];
    }
}

