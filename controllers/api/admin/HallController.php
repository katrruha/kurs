<?php

namespace app\controllers\api\admin;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use app\models\Hall;
use app\filters\AuthFilter;
use app\filters\AdminFilter;

class HallController extends Controller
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
     * Получение списка залов
     * GET /api/admin/halls
     */
    public function actionIndex()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $halls = Hall::find()->all();
        
        $result = [];
        foreach ($halls as $hall) {
            $result[] = [
                'id' => $hall->id,
                'name' => $hall->name,
                'capacity' => $hall->capacity,
                'description' => $hall->description,
                'created_at' => $hall->created_at
            ];
        }

        return $result;
    }

    /**
     * Создание зала
     * POST /api/admin/halls
     */
    public function actionCreate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $data = Yii::$app->request->post();
        
        $hall = new Hall();
        $hall->name = $data['name'] ?? null;
        $hall->capacity = $data['capacity'] ?? null;
        $hall->description = $data['description'] ?? null;

        if (!$hall->validate() || !$hall->save()) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => $hall->errors
                ]
            ];
        }

        Yii::$app->response->statusCode = 201;
        return [
            'id' => $hall->id,
            'status' => 'created'
        ];
    }

    /**
     * Обновление зала
     * PUT /api/admin/halls/{id}
     */
    public function actionUpdate($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $hall = Hall::findOne($id);
        
        if (!$hall) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Hall not found'
                ]
            ];
        }

        $data = Yii::$app->request->post();
        
        if (isset($data['name'])) {
            $hall->name = $data['name'];
        }
        if (isset($data['capacity'])) {
            $hall->capacity = $data['capacity'];
        }
        if (isset($data['description'])) {
            $hall->description = $data['description'];
        }

        if (!$hall->validate() || !$hall->save()) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => $hall->errors
                ]
            ];
        }

        return [
            'status' => 'updated'
        ];
    }

    /**
     * Удаление зала
     * DELETE /api/admin/halls/{id}
     */
    public function actionDelete($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $hall = Hall::findOne($id);
        
        if (!$hall) {
            Yii::$app->response->statusCode = 404;
            return [
                'error' => [
                    'code' => 404,
                    'message' => 'Hall not found'
                ]
            ];
        }

        if ($hall->delete()) {
            return [
                'status' => 'deleted'
            ];
        }

        Yii::$app->response->statusCode = 500;
        return [
            'error' => [
                'code' => 500,
                'message' => 'Error deleting hall'
            ]
        ];
    }
}

