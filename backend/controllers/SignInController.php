<?php

namespace backend\controllers;

use backend\models\AccountForm;
use backend\models\LoginForm;
use Intervention\Image\ImageManager;
use trntv\filekit\actions\DeleteAction;
use trntv\filekit\actions\UploadAction;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;

class SignInController extends Controller
{

    public $defaultAction = 'login';

    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                    'profile' => ['get', 'post'],
                    'avatar-upload' => ['post'],
                    'avatar-delete' => ['delete']
                ]
            ]
        ];
    }

    public function actions()
    {
        return [
            'avatar-upload' => [
                'class' => UploadAction::class,
                'deleteRoute' => 'avatar-delete',
                'disableCsrf' => false,
                'sessionKey' => $this->avatarSessionKey(),
                'validationRules' => [
                    ['file', 'image', 'extensions' => 'jpg, jpeg, png, gif', 'maxSize' => 5000000],
                ],
                'on afterSave' => function ($event) {
                    $filesystem = $event->filesystem;
                    $path = $event->path;
                    $image = ImageManager::gd()->read($filesystem->read($path))->cover(215, 215);
                    $filesystem->write($path, (string) $image->encode());
                }
            ],
            'avatar-delete' => [
                'class' => DeleteAction::class,
                'sessionKey' => $this->avatarSessionKey(),
                'on afterDelete' => function ($event) {
                    $key = $this->avatarSessionKey();
                    Yii::$app->session->set($key, array_values(array_diff(
                        Yii::$app->session->get($key, []), [$event->path]
                    )));
                }
            ]
        ];
    }


    private function avatarSessionKey(): string
    {
        return '_profileAvatars_' . Yii::$app->user->id;
    }

    public function beforeAction($action)
    {
        if (in_array($action->id, ['avatar-upload', 'avatar-delete'], true)) {
            if (Yii::$app->user->isGuest) {
                throw new ForbiddenHttpException();
            }
            if ($action->id === 'avatar-upload' && Yii::$app->request->get('upload-path') !== null) {
                throw new BadRequestHttpException();
            }
            if ($action->id === 'avatar-delete') {
                $path = Yii::$app->request->get('path');
                if (!is_string($path) || \common\models\UserProfile::find()->where(['avatar_path' => $path])->exists()) {
                    throw new ForbiddenHttpException();
                }
            }
        }
        return parent::beforeAction($action);
    }

    public function actionLogin()
    {
        $this->layout = 'base';
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        } else {
            return $this->render('login', [
                'model' => $model
            ]);
        }
    }

    public function actionLogout()
    {
        Yii::$app->user->logout();
        return $this->goHome();
    }

    public function actionProfile()
    {
        $model = Yii::$app->user->identity->userProfile;
        $data = Yii::$app->request->post($model->formName());
        if (Yii::$app->request->isPost && is_array($data)) {
            $fields = array_intersect_key($data, array_flip(['firstname', 'middlename', 'lastname', 'gender', 'locale']));
            $model->setAttributes($fields);
            if (array_key_exists('picture', $data)) {
                $picture = $data['picture'];
                if ($picture === '' || $picture === null) {
                    $model->picture = null;
                } else {
                    $path = is_array($picture) ? ($picture['path'] ?? null) : null;
                    if (!is_string($path) || ($path !== $model->avatar_path && (
                        !in_array($path, Yii::$app->session->get($this->avatarSessionKey(), []), true)
                        || !Yii::$app->fileStorage->getFilesystem()->fileExists($path)
                        || \common\models\UserProfile::find()->where(['avatar_path' => $path])->exists()
                    ))) {
                        throw new BadRequestHttpException(Yii::t('backend', 'Invalid profile picture.'));
                    }
                    $model->picture = [
                        'path' => $path,
                        'base_url' => $path === $model->avatar_path ? $model->avatar_base_url : Yii::$app->fileStorage->baseUrl,
                    ];
                }
            }
            if ($model->save()) {
                $key = $this->avatarSessionKey();
                Yii::$app->session->set($key, array_values(array_diff(
                    Yii::$app->session->get($key, []), [$model->avatar_path]
                )));
                Yii::$app->session->setFlash('alert', [
                    'options' => ['class' => 'alert-success'],
                    'body' => Yii::t('backend', 'Your profile has been successfully saved', [], $model->locale)
                ]);
                return $this->refresh();
            }
        }
        return $this->render('profile', ['model' => $model]);
    }

    public function actionAccount()
    {
        $user = Yii::$app->user->identity;
        $model = new AccountForm();
        $model->username = $user->username;
        $model->email = $user->email;
        if ($model->load($_POST) && $model->validate()) {
            $user->username = $model->username;
            $user->email = $model->email;
            if ($model->password) {
                $user->setPassword($model->password);
            }
            $user->save();
            Yii::$app->session->setFlash('alert', [
                'options' => ['class' => 'alert-success'],
                'body' => Yii::t('backend', 'Your account has been successfully saved')
            ]);
            return $this->refresh();
        }
        return $this->render('account', ['model' => $model]);
    }
}
