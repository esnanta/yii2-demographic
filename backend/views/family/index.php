<?php

use yii\helpers\Html;
use rmrevin\yii\fontawesome\FAS;
use yii\grid\GridView;

/**
 * @var yii\web\View $this
 * @var backend\models\search\FamilySearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $options
 */

$this->title = Yii::t('backend', 'Families');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="family-index">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('family.create')): ?>            <?php echo Html::a(FAS::icon('user-plus').' '.Yii::t('backend', 'Add New {modelClass}', [
    'modelClass' => 'Family',
]), ['create'], ['class' => 'btn btn-success']); ?>
            <?php endif; ?>        </div>

        <div class="card-body p-0">
            <details class="p-3" <?= Yii::$app->request->get($searchModel->formName()) !== null ? 'open' : '' ?>>
                <summary><?= Html::encode(Yii::t('backend', 'Search')) ?></summary>
                <?= $this->render('_search', ['model' => $searchModel, 'options' => $options]) ?>
            </details>
    
            <?php echo GridView::widget([
                'layout' => "{items}\n<div class='p-2'>{pager}</div>",
                'options' => [
                    'class' => ['gridview', 'table-responsive'],
                ],
                'tableOptions' => [
                    'class' => ['table', 'table-striped', 'table-bordered', 'mb-0', 'table-sm'],
                    'style' => 'width: 100%; table-layout: auto;',
                ],
                'dataProvider' => $dataProvider,
                'columns' => [
                    [
                        'class' => 'yii\grid\SerialColumn',
                        'options' => ['style' => 'width: 1%; white-space: nowrap;'],
                        'contentOptions' => ['style' => 'white-space: nowrap;'],
                    ],

                    [
                        'attribute' => 'family_register_number',
                        'options' => ['style' => 'min-width: 25ch'],
                        'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
                    ],
                    [
                        'attribute' => 'head_id',
                        'value' => static fn ($model) => $model->head?->resident_name,
                        'options' => ['style' => 'min-width: 12ch'],
                        'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
                    ],
                    [
                        'attribute' => 'address',
                        'format' => 'ntext',
                        'options' => ['style' => 'min-width: 25ch'],
                        'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
                    ],
                    [
                        'attribute' => 'village_id',
                        'value' => static fn ($model) => $model->village?->title,
                        'options' => ['style' => 'min-width: 12ch'],
                        'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
                    ],
                    [
                        'class' => \common\widgets\ActionColumn::class,
                        'buttons' => [
                            'delete' => static fn ($url, $model) => Html::a(FAS::icon('trash', ['aria' => ['hidden' => true], 'class' => ['fa-fw']]), $url, [
                                'class' => ['btn', 'btn-danger', 'btn-xs'],
                                'title' => Yii::t('yii', 'Delete'),
                                'aria-label' => Yii::t('yii', 'Delete'),
                                'data-pjax' => '0',
                                'data-confirm' => Yii::t('yii', 'Are you sure you want to delete this item?'),
                                'data-method' => 'post',
                                'data-params' => ['verlock' => $model->verlock],
                            ]),
                        ],
                        'visibleButtons' => [
                            'view' => static fn ($model) => Yii::$app->user->can('family.view', ['model' => $model]),
                            'update' => static fn ($model) => Yii::$app->user->can('family.update', ['model' => $model]),
                            'delete' => static fn ($model) => Yii::$app->user->can('family.delete', ['model' => $model]),
                        ],
                        'options' => ['style' => 'width: 1%; white-space: nowrap;'],
                        'contentOptions' => ['style' => 'white-space: nowrap;'],
                    ],
                ],
            ]); ?>
    
        </div>
        <div class="card-footer">
            <?php echo getDataProviderSummary($dataProvider) ?>
        </div>
    </div>

</div>
