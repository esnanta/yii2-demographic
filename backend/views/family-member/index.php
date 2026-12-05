<?php

use yii\helpers\Html;
use rmrevin\yii\fontawesome\FAS;
use yii\grid\GridView;

/**
 * @var yii\web\View $this
 * @var backend\models\search\FamilyMemberSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $options
 * @var string $visibility
 */

$this->title = Yii::t('backend', 'Family Members');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="family-member-index">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('familyMember.create')): ?>            <?php echo Html::a(FAS::icon('user-plus').' '.Yii::t('backend', 'Add New {modelClass}', [
    'modelClass' => Yii::t('backend', 'Family Member'),
]), ['create'], ['class' => 'btn btn-success']); ?>
            <?php endif; ?>        </div>

        <?php if (Yii::$app->user->can('familyMember.viewDeleted')): ?>
            <div class="card-header">
                <?php foreach (['active' => 'Active records', 'deleted' => 'Deleted records', 'all' => 'All records'] as $scope => $label): ?>
                    <?= Html::a(Yii::t('common', $label), ['index', 'visibility' => $scope], [
                        'class' => 'btn ' . ($visibility === $scope ? 'btn-primary' : 'btn-outline-secondary'),
                    ]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="card-body p-0">
            <details class="p-3" <?= Yii::$app->request->get($searchModel->formName()) !== null ? 'open' : '' ?>>
                <summary><?= Html::encode(Yii::t('backend', 'Search')) ?></summary>
                <?= $this->render('_search', ['model' => $searchModel, 'options' => $options, 'visibility' => $visibility]) ?>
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
                        'attribute' => 'family_id',
                        'value' => static fn ($model) => ($model->family?->family_register_number ?: '#'.$model->family_id),
                        'options' => ['style' => 'min-width: 12ch'],
                        'contentOptions' => ['style' => 'white-space: normal; overflow-wrap: anywhere;'],
                    ],
                    [
                        'attribute' => 'resident_id',
                        'value' => static fn ($model) => $model->resident?->resident_name,
                        'options' => ['style' => 'min-width: 12ch'],
                        'contentOptions' => ['style' => 'white-space: normal; overflow-wrap: anywhere;'],
                    ],
                    [
                        'attribute' => 'family_relationship',
                        'value' => static fn ($model) => $model->family_relationship === null ? null : \common\helpers\FamilyRelationshipHelper::getLabel((int) $model->family_relationship),
                        'options' => ['style' => 'min-width: 25ch'],
                        'contentOptions' => ['style' => 'white-space: normal; overflow-wrap: anywhere;'],
                    ],
                    [
                        'attribute' => 'start_date',
                        'options' => ['style' => 'min-width: 12ch'],
                        'contentOptions' => ['style' => 'white-space: normal; overflow-wrap: anywhere;'],
                    ],
                    [
                        'attribute' => 'end_date',
                        'options' => ['style' => 'min-width: 12ch'],
                        'contentOptions' => ['style' => 'white-space: normal; overflow-wrap: anywhere;'],
                    ],
                    [
                        'attribute' => 'membershipStatus',
                        'label' => Yii::t('common', 'Membership status'),
                        'enableSorting' => false,
                        'value' => static function ($row) {
                            $today = date('Y-m-d');
                            $status = $row->end_date !== null && $row->end_date <= $today ? 'ended' : ($row->start_date !== null && $row->start_date > $today ? 'future' : 'current');
                            return \backend\models\search\FamilyMemberSearch::membershipStatuses()[$status];
                        },
                    ],
                    [
                        'label' => Yii::t('common', 'Record status'),
                        'value' => static fn ($model) => Yii::t('common', (bool) $model->is_deleted ? 'Deleted records' : 'Active records'),
                        'visible' => $visibility !== 'active',
                    ],
                    [
                        'class' => \common\widgets\ActionColumn::class,
                        'template' => '{view} {update} {delete} {restore}',
                        'urlCreator' => static fn ($action, $model) => \yii\helpers\Url::to(
                            $action === 'view' && (bool) $model->is_deleted
                                ? ['view', 'id' => $model->id, 'visibility' => 'deleted']
                                : [$action, 'id' => $model->id]
                        ),
                        'buttons' => [
                            'restore' => static fn ($url, $model) => Html::a(Yii::t('common', 'Restore'), $url, [
                                'class' => 'btn btn-success btn-xs',
                                'data-pjax' => '0',
                                'data-method' => 'post',
                                'data-confirm' => Yii::t('common', 'Restore this record?'),
                                'data-params' => ['verlock' => $model->verlock],
                            ]),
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
                            'view' => static fn ($model) => Yii::$app->user->can('familyMember.view', ['model' => $model])
                                && (!(bool) $model->is_deleted || Yii::$app->user->can('familyMember.viewDeleted', ['model' => $model])),
                            'restore' => static fn ($model) => (bool) $model->is_deleted
                                && Yii::$app->user->can('familyMember.viewDeleted', ['model' => $model])
                                && Yii::$app->user->can('familyMember.restore', ['model' => $model]),
                            'update' => static fn ($model) => !(bool) $model->is_deleted && Yii::$app->user->can('familyMember.update', ['model' => $model]),
                            'delete' => static fn ($model) => !(bool) $model->is_deleted && Yii::$app->user->can('familyMember.delete', ['model' => $model]),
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
