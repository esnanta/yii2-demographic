<?php

use yii\helpers\Html;
use rmrevin\yii\fontawesome\FAS;
use yii\grid\GridView;

/**
 * @var yii\web\View $this
 * @var backend\models\search\MarriageSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $options
 */

$this->title = Yii::t('backend', 'Marriages');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="marriage-index">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('marriage.create')): ?>            <?php echo Html::a(FAS::icon('user-plus').' '.Yii::t('backend', 'Add New {modelClass}', [
    'modelClass' => 'Marriage',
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
                        'attribute' => 'groom_name',
                        'options' => ['style' => 'min-width: 25ch'],
                        'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
                    ],
                    [
                        'attribute' => 'bride_name',
                        'options' => ['style' => 'min-width: 25ch'],
                        'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
                    ],
                    [
                        'attribute' => 'marriage_date',
                        'options' => ['style' => 'min-width: 12ch'],
                        'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
                    ],
                    [
                        'attribute' => 'divorce_date',
                        'options' => ['style' => 'min-width: 12ch'],
                        'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
                    ],
                    [
                        'attribute' => 'recordStage',
                        'label' => Yii::t('common', 'Recorded event'),
                        'enableSorting' => false,
                        'value' => static function ($model) {
                            $events = [];
                            foreach (['proposal_date' => 'proposal', 'engagement_date' => 'engagement', 'marriage_date' => 'confirmed', 'divorce_date' => 'divorced'] as $attribute => $stage) {
                                if ($model->$attribute !== null && (!in_array($stage, ['confirmed', 'divorced'], true) || $model->$attribute <= date('Y-m-d'))) {
                                    $events[] = \backend\models\search\MarriageSearch::recordStages()[$stage];
                                }
                            }
                            return implode(', ', $events);
                        },
                    ],
                    [
                        'attribute' => 'partyType',
                        'label' => Yii::t('common', 'Party type'),
                        'enableSorting' => false,
                        'value' => static fn ($model) => \backend\models\search\MarriageSearch::partyTypes()[$model->groom_id === null || $model->bride_id === null ? 'external' : 'registered'],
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
                            'view' => static fn ($model) => Yii::$app->user->can('marriage.view', ['model' => $model]),
                            'update' => static fn ($model) => Yii::$app->user->can('marriage.update', ['model' => $model]),
                            'delete' => static fn ($model) => Yii::$app->user->can('marriage.delete', ['model' => $model]),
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
