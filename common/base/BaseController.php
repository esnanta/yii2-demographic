<?php

namespace common\base;

use Yii;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\BadRequestHttpException;
use yii\web\ConflictHttpException;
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

    /** Validate an explicitly submitted version without rebasing the loaded model. */
    protected function requireExpectedVersion(BaseActiveRecord $model, mixed $value): int
    {
        if (!BaseActiveRecord::isValidLockVersion($value)) {
            throw new BadRequestHttpException(Yii::t('common', 'Invalid record version. Reload the page.'));
        }
        if (!$model->matchesLockVersion($value)) {
            throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
        }
        return (int) $value;
    }

    /** Set a success message after the complete user operation has succeeded. */
    protected function flashSuccess(string $message): void
    {
        Yii::$app->session->setFlash('alert', [
            'body' => Html::encode($message),
            'options' => ['class' => 'alert-success'],
        ]);
    }

    protected function checkAccess(string $permission, $model = null): void
    {
        if (Yii::$app->user->isGuest || !Yii::$app->user->can($permission, $model === null ? [] : ['model' => $model])) {
            throw new ForbiddenHttpException(Yii::t('common', 'Access denied.'));
        }
    }
}
