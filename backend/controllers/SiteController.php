<?php

namespace backend\controllers;

use Yii;

/**
 * Site controller
 */
class SiteController extends \yii\web\Controller
{
    /**
     * @inheritdoc
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
            ],
        ];
    }

    public function actionIndex(): \yii\web\Response
    {
        if (Yii::$app->user->can('manager') || Yii::$app->user->can('administrator')) {
            return $this->redirect(['/timeline-event/index']);
        }
        if (Yii::$app->user->can('resident.index')) {
            return $this->redirect(['/resident/index']);
        }

        throw new \yii\web\ForbiddenHttpException(Yii::t('common', 'Access denied.'));
    }

    public function beforeAction($action)
    {
        $this->layout = Yii::$app->user->isGuest || !(Yii::$app->user->can('loginToBackend') || Yii::$app->user->can('resident.index')) ? 'base' : 'common';

        return parent::beforeAction($action);
    }
}
