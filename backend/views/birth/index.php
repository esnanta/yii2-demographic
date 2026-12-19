<?php

use common\widgets\ActionColumn;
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
            <?= $this->render('_search', ['model' => $searchModel, 'options' => $options]) ?>
            <?= Html::errorSummary($searchModel, ['class' => 'error-summary m-3']) ?>
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'filterSelector' => '#birth-applied-filters input',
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
                        'attribute' => 'resident_id',
                        'value' => static fn ($model) => Yii::$app->user->can('resident.index') ? ($model->resident?->resident_name ?? '#' . $model->resident_id) : '#' . $model->resident_id,
                        'filter' => ReferenceSelect::widget([
                            'model' => $searchModel, 'attribute' => 'resident_id', 'data' => $options['resident_id'],
                            'route' => ['/resident/reference-search'], 'options' => ['disabled' => !Yii::$app->user->can('resident.index')],
                        ]),
                    ],
                    'mother_name',
                    'father_name',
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
