<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\Response;
use yii\filters\VerbFilter;
use app\models\LoginForm;
use app\models\ContactForm;
use app\models\Courses;
use app\models\User;
use app\models\UserOrder;
use app\models\Video;
use yii\data\ActiveDataProvider;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\ActiveController;

class SiteController extends ActiveController
{

    public $modelClass = '';
    public $enableCsrfValidation = '';

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        $behaviors = parent::behaviors();

        // remove authentication filter
        $auth = $behaviors['authenticator'];
        unset($behaviors['authenticator']);

        // add CORS filter
        $behaviors['corsFilter'] = [
            'class' => \yii\filters\Cors::class,
            'cors' => [
                // 'Origin' => [isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : 'http://' . $_SERVER["REMOTE_ADDR"]],
                'Origin' => [$_SERVER['HTTP_ORIGIN'] ?? 'http://' . $_SERVER["REMOTE_ADDR"]],
                'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'],
                'Access-Control-Request-Headers' => ['*'],
            ],
            'actions' => [
                'login' => [
                    'Access-Control-Allow-Credentials' => true,
                ],
                'courses' => [
                    'Access-Control-Allow-Credentials' => true,
                ]
            ]
        ];

        $auth = [
            'class' => HttpBearerAuth::class,
            'only' => ['logout', 'courses'],
        ];

        // re-add authentication filter
        $behaviors['authenticator'] = $auth;
        // avoid authentication on CORS-pre-flight requests (HTTP OPTIONS method)
        $behaviors['authenticator']['except'] = ['options'];

        return $behaviors;
    }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
            ],
            'captcha' => [
                'class' => 'yii\captcha\CaptchaAction',
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return string
     */
    public function actionIndex()
    {
        return $this->render('index');
    }

    /**
     * Login action.
     *
     * @return Response|string
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';
        return $this->render('login', [
            'model' => $model,
        ]);
    }
    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    public function actionCourses()
    {
        $query = Courses::find();

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 5,
            ]
        ]);

        return $this->asJson([
            'data' => [
                $dataProvider->models,
                'pagination' => [
                    'total' => $dataProvider->totalCount,
                    'current' => $dataProvider->pagination->page + 1,
                    'per_page' => $dataProvider->count,
                ]
            ]
            ]);
    }

    public function actionGetInfoCourse($course_id)
    {
        $model = Courses::findOne($course_id);
        if ($model) {
            $videos = Video::findAll(['courses_id' => $course_id]);
            return $this->asJson([
                'data' => $videos
            ]);
        } else {
            Yii::$app->response->statusCode = 403;
            return "";
        }
    }

    public function actionBuy($course_id)
    {
        
        $model = Courses::findOne(['id' => $course_id]);
        $userOrder = UserOrder::findOne(['id' => $course_id, 'user_id' => Yii::$app->user->id]);
        if (!$model || $userOrder) {
            Yii::$app->response->statusCode = 403;
        } 
        $model = new UserOrder();

        $model->user_id = Yii::$app->user->id;
        $model->course_id = $course_id;
        $model->payment_status_id = 1;
        $model->status_id = 3;
        $model->save();

        return $this->asJson([
            'pay_url' => "http://other2/$model->id"
        ]);

    }
}
