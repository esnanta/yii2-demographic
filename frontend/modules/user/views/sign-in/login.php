<?php

use yii\authclient\widgets\AuthChoice;
use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var frontend\modules\user\models\LoginForm $model
 */

$this->title = Yii::t('frontend', 'Login');
?>

<div class="site-login">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-8 col-lg-6 col-xl-4">
            <div class="card card-outline card-primary">
                <div class="card-header text-center">
                    <h1 class="h4 mb-0"><?php echo Html::encode($this->title) ?></h1>
                </div>
                <div class="card-body login-card-body">
                    <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>

                    <?php echo $form->errorSummary($model) ?>
                    <?php echo $form->field($model, 'identity')->textInput(['autocomplete' => 'username']) ?>
                    <?php echo $form->field($model, 'password')->passwordInput(['autocomplete' => 'current-password']) ?>
                    <?php echo $form->field($model, 'rememberMe')->checkbox() ?>

                    <?php echo Html::submitButton(Yii::t('frontend', 'Login'), [
                        'class' => 'btn btn-primary btn-block',
                        'name' => 'login-button',
                    ]) ?>

                    <?php ActiveForm::end(); ?>

                    <div class="mt-3">
                        <p class="mb-1">
                            <?php echo Html::a(Yii::t('frontend', 'Forgot your password?'), ['sign-in/request-password-reset']) ?>
                        </p>
                        <?php if (Yii::$app->getModule('user')->shouldBeActivated): ?>
                            <p class="mb-1">
                                <?php echo Html::a(Yii::t('frontend', 'Resend my activation email'), ['sign-in/resend-email']) ?>
                            </p>
                        <?php endif; ?>
                        <p class="mb-0">
                            <?php echo Html::a(Yii::t('frontend', 'Need an account? Sign up.'), ['signup']) ?>
                        </p>
                    </div>
                </div>
                <div class="card-footer text-center">
                    <h2 class="h6"><?php echo Html::encode(Yii::t('frontend', 'Log in with')) ?></h2>

                    <?php $authChoice = AuthChoice::begin([
                        'baseAuthUrl' => ['sign-in/oauth'],
                    ]); ?>
                    <ul class="list-inline d-flex justify-content-center mb-0">
                        <?php foreach ($authChoice->getClients() as $client): ?>
                            <li class="list-inline-item"><?php echo $authChoice->clientLink($client) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php AuthChoice::end(); ?>
                </div>
            </div>
        </div>
    </div>
</div>
