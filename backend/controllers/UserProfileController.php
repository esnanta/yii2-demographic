<?php

namespace backend\controllers;

use Intervention\Image\ImageManager;
use trntv\filekit\actions\DeleteAction;
use trntv\filekit\actions\UploadAction;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;

class UserProfileController extends Controller
{

    public function behaviors()
    {
        return [
            'profileAccess' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['loginToBackend', 'resident.index', 'manager', 'administrator'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'index' => ['get', 'post'],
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
        // GlobalAccessBehavior attaches its filter as 'access'. This controller owns its access policy.
        $this->detachBehavior('access');
        if (!parent::beforeAction($action)) {
            return false;
        }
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
        return true;
    }

    public function actionIndex()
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
        return $this->render('index', ['model' => $model]);
    }

}
