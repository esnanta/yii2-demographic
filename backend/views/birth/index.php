<?php

use common\widgets\ActionColumn;
use rmrevin\yii\fontawesome\FAS;
use yii\grid\GridView;
use yii\grid\SerialColumn;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var backend\models\search\BirthSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 */

$this->title = Yii::t('backend', 'Births');
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="birth-index">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('birth.create')): ?>
                <?= Html::a(FAS::icon('plus') . ' ' . Yii::t('backend', 'Add New {modelClass}', ['modelClass' => Yii::t('backend', 'Birth')]), ['create'], [
                    'class' => 'btn btn-success',
                ]) ?>
            <?php endif; ?>
            <?= Html::a(Yii::t('backend', 'Reset'), ['index'], ['class' => 'btn btn-secondary']) ?>
        </div>

        <div class="card-body p-0">
            <?= $this->render('_search', ['model' => $searchModel]) ?>
            <?= Html::errorSummary($searchModel, ['class' => 'error-summary m-3']) ?>
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'layout' => "<div class=\"table-responsive\">{items}</div>\n<div class=\"p-2\">{pager}</div>",
                'options' => ['class' => 'grid-view'],
                'tableOptions' => ['class' => 'table table-striped table-bordered table-sm'],
                'columns' => [
                    ['class' => SerialColumn::class],
                    'document_number',
                    [
                        'attribute' => 'issued_date',
                        'format' => 'date',
                        'filter' => false,
                    ],
                    [
                        'attribute' => 'family_id',
                        'format' => 'integer',
                        'filter' => Html::activeInput('number', $searchModel, 'family_id', ['class' => 'form-control', 'step' => '1']),
                    ],
                    'head_of_family_name',
                    [
                        'attribute' => 'resident_id',
                        'format' => 'integer',
                        'filter' => Html::activeInput('number', $searchModel, 'resident_id', ['class' => 'form-control', 'step' => '1']),
                    ],
                    [
                        'attribute' => 'family_member_id',
                        'format' => 'integer',
                        'filter' => Html::activeInput('number', $searchModel, 'family_member_id', ['class' => 'form-control', 'step' => '1']),
                    ],
                    'birth_time:time',
                    [
                        'attribute' => 'birth_type',
                        'format' => 'integer',
                        'filter' => Html::activeInput('number', $searchModel, 'birth_type', ['class' => 'form-control', 'step' => '1']),
                    ],
                    [
                        'attribute' => 'birth_weight',
                        'format' => ['decimal', 2],
                        'filter' => Html::activeInput('number', $searchModel, 'birth_weight', ['class' => 'form-control', 'step' => '0.01']),
                    ],
                    [
                        'attribute' => 'birth_length',
                        'format' => ['decimal', 2],
                        'filter' => Html::activeInput('number', $searchModel, 'birth_length', ['class' => 'form-control', 'step' => '0.01']),
                    ],
                    [
                        'attribute' => 'birth_order',
                        'format' => 'integer',
                        'filter' => Html::activeInput('number', $searchModel, 'birth_order', ['class' => 'form-control', 'step' => '1']),
                    ],
                    [
                        'attribute' => 'mother_id',
                        'format' => 'integer',
                        'filter' => Html::activeInput('number', $searchModel, 'mother_id', ['class' => 'form-control', 'step' => '1']),
                    ],
                    'mother_name',
                    'mother_identity_number',
                    [
                        'attribute' => 'mother_birth_date',
                        'format' => 'date',
                        'filter' => false,
                    ],
                    'mother_occupation',
                    'mother_address:ntext',
                    [
                        'attribute' => 'father_id',
                        'format' => 'integer',
                        'filter' => Html::activeInput('number', $searchModel, 'father_id', ['class' => 'form-control', 'step' => '1']),
                    ],
                    'father_name',
                    'father_identity_number',
                    [
                        'attribute' => 'father_birth_date',
                        'format' => 'date',
                        'filter' => false,
                    ],
                    'father_occupation',
                    'father_address:ntext',
                    [
                        'attribute' => 'informant_id',
                        'format' => 'integer',
                        'filter' => Html::activeInput('number', $searchModel, 'informant_id', ['class' => 'form-control', 'step' => '1']),
                    ],
                    'informant_name',
                    'informant_identity_number',
                    [
                        'attribute' => 'informant_birth_date',
                        'format' => 'date',
                        'filter' => false,
                    ],
                    'informant_occupation',
                    'informant_address:ntext',
                    'notes:ntext',
                    [
                        'class' => ActionColumn::class,
                        'template' => '{view} {update}',
                        'contentOptions' => ['class' => 'text-nowrap'],
                        'visibleButtons' => [
                            'view' => static fn ($model): bool => Yii::$app->user->can('birth.view', ['model' => $model]),
                            'update' => static fn ($model): bool => Yii::$app->user->can('birth.update', ['model' => $model]),
                        ],
                    ],
                ],
            ]) ?>
        </div>
        <div class="card-footer">
            <?= getDataProviderSummary($dataProvider) ?>
        </div>
    </div>
</div>
