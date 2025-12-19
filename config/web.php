<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'basic',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'components' => [
        'request' => [
            // !!! insert a secret key in the following (if it is empty) - this is required by cookie validation
            'cookieValidationKey' => '123',
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ],
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'user' => [
            'identityClass' => 'app\models\User',
            'enableAutoLogin' => true,
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => [
            'class' => \yii\symfonymailer\Mailer::class,
            'viewPath' => '@app/mail',
            // send all mails to a file by default.
            'useFileTransport' => true,
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        
        'jwtAuth' => [
            'class' => 'app\components\JwtAuth',
        ],
        
        'fileUploader' => [
            'class' => 'app\components\FileUploader',
        ],
        
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                // Auth
                'POST api/auth/register' => 'api/auth/register',
                'POST api/auth/login' => 'api/auth/login',
                
                // Profile
                'GET api/profile' => 'api/profile/index',
                'PUT api/profile' => 'api/profile/update',
                'POST api/profile/avatar' => 'api/profile/avatar',
                
                // Abonements
                'GET api/abonement' => 'api/abonement/index',
                'GET api/abonement/<id:\d+>' => 'api/abonement/view',
                'POST api/abonement/<id:\d+>' => 'api/abonement/view',
                'POST api/abonement/<id:\d+>/purchase' => 'api/abonement/purchase',
                
                // Bookings
                'GET api/booked' => 'api/booking/index',
                'POST api/bookings/<lesson_id:\d+>' => 'api/booking/create',
                'DELETE api/bookings/<lesson_id:\d+>' => 'api/booking/delete',
                
                // Lessons
                'GET api/lessons' => 'api/lesson/index',
                'GET api/lessons/<id:\d+>' => 'api/lesson/view',
                
                // Trainers
                'GET api/trainers' => 'api/trainer/index',
                'GET api/trainers/<id:\d+>' => 'api/trainer/view',
                
                // Subscriptions
                'GET api/subscriptions' => 'api/subscription/index',
                'POST api/subscriptions/<id:\d+>/freeze' => 'api/subscription/freeze',
                'POST api/subscriptions/<id:\d+>/unfreeze' => 'api/subscription/unfreeze',
                
                // Trainer - Lessons
                'GET api/trainer/lessons' => 'api/trainer/lessons/index',
                'GET api/trainer/lessons/<id:\d+>/participants' => 'api/trainer/lessons/participants',
                'PUT api/trainer/lessons/<id:\d+>/status' => 'api/trainer/lessons/status',
                
                // Admin - Users
                'GET api/admin/users' => 'api/admin/users/index',
                'GET api/admin/users/<id:\d+>' => 'api/admin/users/view',
                
                // Admin - Lessons
                'POST api/admin/lessons' => 'api/admin/lessons/create',
                'PUT api/admin/lessons/<id:\d+>' => 'api/admin/lessons/update',
                'DELETE api/admin/lessons/<id:\d+>' => 'api/admin/lessons/delete',
                
                // Admin - Abonements
                'POST api/admin/abonement' => 'api/admin/abonement/create',
                'PUT api/admin/abonement/<id:\d+>' => 'api/admin/abonement/update',
                
                // Admin - Trainers
                'GET api/admin/trainers' => 'api/admin/trainer/index',
                'POST api/admin/trainers' => 'api/admin/trainer/create',
                'PUT api/admin/trainers/<id:\d+>' => 'api/admin/trainer/update',
                'POST api/admin/trainers/<id:\d+>/photo' => 'api/admin/trainer/photo',
                'DELETE api/admin/trainers/<id:\d+>' => 'api/admin/trainer/delete',
                
                // Admin - Halls
                'GET api/admin/halls' => 'api/admin/hall/index',
                'POST api/admin/halls' => 'api/admin/hall/create',
                'PUT api/admin/halls/<id:\d+>' => 'api/admin/hall/update',
                'DELETE api/admin/halls/<id:\d+>' => 'api/admin/hall/delete',
            ],
        ],
        
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => 'yii\debug\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        'allowedIPs' => ['127.0.0.1', '::1','*'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        'allowedIPs' => ['127.0.0.1', '::1', '*'],
    ];
}

return $config;
