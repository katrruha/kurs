<?php

namespace app\controllers\api;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use yii\web\BadRequestHttpException;
use yii\web\ConflictHttpException;
use yii\web\UnprocessableEntityHttpException;
use app\models\User;

class AuthController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['contentNegotiator']['formats']['text/html'] = Response::FORMAT_JSON;
        return $behaviors;
    }

    /**
     * Регистрация пользователя
     * POST /api/auth/register
     */
    public function actionRegister()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $data = Yii::$app->request->post();
        
        $user = new User();
        $user->scenario = 'register';
        $user->first_name = $data['first_name'] ?? null;
        $user->last_name = $data['last_name'] ?? null;
        $user->email = $data['email'] ?? null;
        $user->phone = $data['phone'] ?? null;
        
        if (isset($data['password'])) {
            $user->setPassword($data['password']);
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

        if (User::findByEmail($user->email)) {
            Yii::$app->response->statusCode = 409;
            return [
                'error' => [
                    'code' => 409,
                    'message' => 'Conflict',
                    'errors' => [
                        'email' => ['Пользователь с таким email уже существует']
                    ]
                ]
            ];
        }

        if (User::find()->where(['phone' => $user->phone])->exists()) {
            Yii::$app->response->statusCode = 409;
            return [
                'error' => [
                    'code' => 409,
                    'message' => 'Conflict',
                    'errors' => [
                        'phone' => ['Пользователь с таким телефоном уже существует']
                    ]
                ]
            ];
        }

        if ($user->save()) {
            Yii::$app->response->statusCode = 204;
            return null;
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
     * Авторизация пользователя
     * POST /api/auth/login
     */
    public function actionLogin()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $data = Yii::$app->request->post();
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;

        if (!$email || !$password) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => [
                        'email' => $email ? [] : ['Email обязателен'],
                        'password' => $password ? [] : ['Пароль обязателен']
                    ]
                ]
            ];
        }

        $user = User::findByEmail($email);
        
        if (!$user || !$user->validatePassword($password)) {
            Yii::$app->response->statusCode = 422;
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => [
                        'email' => ['Неверный email или пароль']
                    ]
                ]
            ];
        }

        $token = Yii::$app->jwtAuth->generateToken($user->id);
        
        return [
            'token' => $token
        ];
    }
}

