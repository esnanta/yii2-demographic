<?php

use common\widgets\ActionColumn;
use common\helpers\DemographicEventCodeHelper as Codes;
use backend\widgets\ReferenceSelect;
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
                        'value' => static fn ($model) => $model->family_id === null ? null : (Yii::$app->user->can('family.index') ? ($model->family?->family_register_number ?: '#' . $model->family_id) : '#' . $model->family_id),
                        'filter' => ReferenceSelect::widget([
                            'model' => $searchModel, 'attribute' => 'family_id', 'data' => $options['family_id'],
                            'route' => ['/family/reference-search'], 'options' => ['disabled' => !Yii::$app->user->can('family.index')],
                        ]),
                    ],
                    'head_of_family_name',
                    [
                        'attribute' => 'resident_id',
                        'value' => static fn ($model) => Yii::$app->user->can('resident.index') ? ($model->resident?->resident_name ?? '#' . $model->resident_id) : '#' . $model->resident_id,
                        'filter' => ReferenceSelect::widget([
                            'model' => $searchModel, 'attribute' => 'resident_id', 'data' => $options['resident_id'],
                            'route' => ['/resident/reference-search'], 'options' => ['disabled' => !Yii::$app->user->can('resident.index')],
                        ]),
                    ],
                    [
                        'attribute' => 'family_member_id',
                        'value' => static fn ($model) => $model->family_member_id === null ? null : (Yii::$app->user->can('familyMember.index') && Yii::$app->user->can('resident.index') && Yii::$app->user->can('family.index') ? ($model->familyMember?->resident?->resident_name ?? '#' . $model->family_member_id) : '#' . $model->family_member_id),
                        'filter' => ReferenceSelect::widget([
                            'model' => $searchModel, 'attribute' => 'family_member_id', 'data' => $options['family_member_id'],
                            'route' => ['/family-member/reference-search'],
                            'options' => ['disabled' => !Yii::$app->user->can('familyMember.index') || !Yii::$app->user->can('family.index') || !Yii::$app->user->can('resident.index')],
                        ]),
                    ],
                    'birth_time:time',
                    [
                        'attribute' => 'birth_type',
                        'value' => static fn ($model) => Codes::label(Codes::birthTypes(), $model->birth_type),
                        'filter' => Codes::withCurrent(Codes::birthTypes(), $searchModel->birth_type),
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
                        'value' => static fn ($model) => $model->mother_id === null ? null : (Yii::$app->user->can('resident.index') ? ($model->mother?->resident_name ?? '#' . $model->mother_id) : '#' . $model->mother_id),
                        'filter' => ReferenceSelect::widget([
                            'model' => $searchModel, 'attribute' => 'mother_id', 'data' => $options['mother_id'],
                            'route' => ['/resident/reference-search'], 'options' => ['disabled' => !Yii::$app->user->can('resident.index')],
                        ]),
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
                        'value' => static fn ($model) => $model->father_id === null ? null : (Yii::$app->user->can('resident.index') ? ($model->father?->resident_name ?? '#' . $model->father_id) : '#' . $model->father_id),
                        'filter' => ReferenceSelect::widget([
                            'model' => $searchModel, 'attribute' => 'father_id', 'data' => $options['father_id'],
                            'route' => ['/resident/reference-search'], 'options' => ['disabled' => !Yii::$app->user->can('resident.index')],
                        ]),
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
                        'value' => static fn ($model) => $model->informant_id === null ? null : (Yii::$app->user->can('resident.index') ? ($model->informant?->resident_name ?? '#' . $model->informant_id) : '#' . $model->informant_id),
                        'filter' => ReferenceSelect::widget([
                            'model' => $searchModel, 'attribute' => 'informant_id', 'data' => $options['informant_id'],
                            'route' => ['/resident/reference-search'], 'options' => ['disabled' => !Yii::$app->user->can('resident.index')],
                        ]),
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
