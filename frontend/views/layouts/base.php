<?php
/**
 * @var yii\web\View $this
 * @var string $content
 */

use yii\helpers\Html;

$route = Yii::$app->controller->getRoute();
$isGuest = Yii::$app->user->isGuest;

$this->beginContent('@frontend/views/layouts/_clear.php');
?>
<div class="wrapper">
    <nav class="main-header navbar navbar-expand navbar-dark">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"
                   aria-label="<?php echo Html::encode(Yii::t('frontend', 'Toggle sidebar')) ?>">
                    <i class="fas fa-bars" aria-hidden="true"></i>
                </a>
            </li>
        </ul>
        <?php if (!$isGuest): ?>
            <ul class="navbar-nav ml-auto">
                <li class="nav-item">
                    <?php echo Html::a(
                        '<i class="fas fa-external-link-alt mr-1" aria-hidden="true"></i>' .
                        Html::encode(Yii::t('frontend', 'Backend')),
                        Yii::$app->urlManagerBackend->createAbsoluteUrl(['/site/index']),
                        ['class' => 'nav-link', 'id' => 'frontend-backend-link']
                    ) ?>
                </li>
            </ul>
        <?php endif; ?>
    </nav>

    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <?php echo Html::a(
            Html::tag('span', Html::encode(Yii::$app->name), ['class' => 'brand-text font-weight-bold']),
            ['/site/index'],
            ['class' => 'brand-link text-center']
        ) ?>
        <div class="sidebar">
            <nav class="mt-2" aria-label="<?php echo Html::encode(Yii::t('frontend', 'Main navigation')) ?>">
                <ul class="nav nav-pills nav-sidebar flex-column">
                    <li class="nav-item">
                        <?php echo Html::a(
                            '<i class="nav-icon fas fa-tachometer-alt" aria-hidden="true"></i>' .
                            Html::tag('p', Html::encode(Yii::t('frontend', 'Dashboard'))),
                            ['/site/index'],
                            ['class' => ['nav-link', $route === 'site/index' ? 'active' : null]]
                        ) ?>
                    </li>
                    <li class="nav-item">
                        <?php echo Html::a(
                            '<i class="nav-icon fas fa-users" aria-hidden="true"></i>' .
                            Html::tag('p', Html::encode(Yii::t('frontend', 'Population'))),
                            ['/site/population'],
                            ['class' => ['nav-link', $route === 'site/population' ? 'active' : null]]
                        ) ?>
                    </li>
                    <li class="nav-item">
                        <?php echo Html::a(
                            '<i class="nav-icon fas fa-chart-bar" aria-hidden="true"></i>' .
                            Html::tag('p', Html::encode(Yii::t('frontend', 'Socioeconomic'))),
                            ['/site/socioeconomic'],
                            ['class' => ['nav-link', $route === 'site/socioeconomic' ? 'active' : null]]
                        ) ?>
                    </li>
                    <li class="nav-item">
                        <?php if ($isGuest): ?>
                            <?php echo Html::a(
                                '<i class="nav-icon fas fa-sign-in-alt" aria-hidden="true"></i>' .
                                Html::tag('p', Html::encode(Yii::t('frontend', 'Login'))),
                                ['/user/sign-in/login'],
                                ['class' => ['nav-link', $route === 'user/sign-in/login' ? 'active' : null]]
                            ) ?>
                        <?php else: ?>
                            <?php echo Html::a(
                                '<i class="nav-icon fas fa-sign-out-alt" aria-hidden="true"></i>' .
                                Html::tag('p', Html::encode(Yii::t('frontend', 'Logout'))),
                                ['/user/sign-in/logout'],
                                [
                                    'class' => 'nav-link',
                                    'data-method' => 'post',
                                    'data-confirm' => Yii::t('frontend', 'Are you sure you want to logout?'),
                                ]
                            ) ?>
                        <?php endif; ?>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    <main class="content-wrapper" role="main">
        <div class="content pt-3">
            <?php echo $content ?>
        </div>
    </main>

    <footer class="main-footer">
        &copy; <?php echo Html::encode(Yii::$app->name) ?> <?php echo date('Y') ?>
    </footer>
</div>
<?php $this->endContent() ?>
