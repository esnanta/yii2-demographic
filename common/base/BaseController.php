<?php

namespace common\base;

use Yii;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;

class BaseController extends Controller
{
    protected function checkAccess(string $permission, $model = null): void
    {
        if (!Yii::$app->user->can($permission, $model === null ? [] : ['model' => $model])) {
            throw new ForbiddenHttpException(Yii::t('common', 'Access denied.'));
        }
    }
}
