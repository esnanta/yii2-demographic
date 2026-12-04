<?php

namespace common\base;

use Yii;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;

class BaseController extends Controller
{
    public function beforeAction($action)
    {
        // Enforce the CRUD method contract even if a subclass replaces behaviors().
        $methods = [
            'index' => ['GET', 'HEAD'],
            'view' => ['GET', 'HEAD'],
            'create' => ['GET', 'HEAD', 'POST'],
            'update' => ['GET', 'HEAD', 'POST'],
            'delete' => ['POST'],
        ];
        if (isset($methods[$action->id]) && !in_array(Yii::$app->request->method, $methods[$action->id], true)) {
            Yii::$app->response->headers->set('Allow', implode(', ', $methods[$action->id]));
            throw new \yii\web\MethodNotAllowedHttpException();
        }

        return parent::beforeAction($action);
    }

    protected function checkAccess(string $permission, $model = null): void
    {
        if (Yii::$app->user->isGuest || !Yii::$app->user->can($permission, $model === null ? [] : ['model' => $model])) {
            throw new ForbiddenHttpException(Yii::t('common', 'Access denied.'));
        }
    }
}
