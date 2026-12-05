<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/**
 * @var yii\data\ActiveDataProvider|null $members
 * @var yii\web\View $this
 * @var common\models\Family $model
 */

$this->title = $model->family_register_number ?: '#'.$model->id;
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Families'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="family-view">
    <div class="card">
        <div class="card-header">
            <?php if (!(bool) $model->is_deleted && Yii::$app->user->can('family.update', ['model' => $model])
                && Yii::$app->user->can('familyMember.create')
                && Yii::$app->user->can('familyMember.update')
                && Yii::$app->user->can('resident.index')): ?>
                <?= Html::a(Yii::t('common', 'Change family head'), ['change-head', 'id' => $model->id], ['class' => 'btn btn-warning']) ?>
            <?php endif; ?>
            <?php if (Yii::$app->user->can('family.index')): ?>
                <?= Html::a(Yii::t('yii', 'Back'), ['index'], ['class' => 'btn btn-secondary']) ?>
            <?php endif; ?>
            <?php if (!(bool) $model->is_deleted && Yii::$app->user->can('family.update', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?php endif; ?>            <?php if (!(bool) $model->is_deleted && Yii::$app->user->can('family.delete', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Delete'), ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger',
                'data' => [
                    'confirm' => Yii::t('backend', 'Are you sure you want to delete this item?'),
                    'method' => 'post',
                    'params' => ['verlock' => $model->verlock],
                ],
            ]) ?>
            <?php endif; ?>        </div>
        <?php if ((bool) $model->is_deleted): ?>
            <div class="card-header">
                <?= Html::encode(Yii::t('common', 'Deleted records')) ?>
                <?php if (Yii::$app->user->can('family.viewDeleted', ['model' => $model])
                    && Yii::$app->user->can('family.restore', ['model' => $model])): ?>
                    <?= Html::a(Yii::t('common', 'Restore'), ['restore', 'id' => $model->id], [
                        'class' => 'btn btn-success',
                        'data-method' => 'post',
                        'data-confirm' => Yii::t('common', 'Restore this record?'),
                        'data-params' => ['verlock' => $model->verlock],
                    ]) ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="card-body">
            <?php echo DetailView::widget([
                'model' => $model,
                'options' => [
                    'class' => 'table table-striped table-bordered detail-view',
                    'style' => 'width: 100%; table-layout: fixed; white-space: normal; overflow-wrap: anywhere;',
                ],
                'attributes' => [
                    ['attribute' => 'head_id', 'value' => $model->head?->resident_name],
                    'family_register_number',
                    'address:ntext',
                    'rt',
                    'rw',
                    ['attribute' => 'province_id', 'value' => $model->province?->title],
                    ['attribute' => 'regency_id', 'value' => $model->regency?->title],
                    ['attribute' => 'district_id', 'value' => $model->district?->title],
                    ['attribute' => 'village_id', 'value' => $model->village?->title],
                    'postal_code',
                    'issued_date',
                    'notes:ntext',
                    
                ],
            ]) ?>
        </div>
    </div>
    <?php if ($members !== null): ?>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?php echo Html::encode(Yii::t('common', 'Family membership history')) ?></h3>
                <div class="card-tools">
                    <?php if (!(bool) $model->is_deleted && Yii::$app->user->can('familyMember.create')): ?>
                        <?php echo Html::a(Yii::t('backend', 'Add New {modelClass}', ['modelClass' => Yii::t('backend', 'Family Member')]), ['/family-member/create', 'familyId' => $model->id], ['class' => 'btn btn-success btn-sm']) ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body table-responsive">
                <?php echo \yii\grid\GridView::widget([
                    'dataProvider' => $members,
                    'columns' => [
                        ['attribute' => 'resident_id', 'value' => static fn ($row) => $row->resident?->resident_name],
                        ['attribute' => 'family_relationship', 'value' => static fn ($row) => $row->family_relationship === null ? null : \common\helpers\FamilyRelationshipHelper::getLabel((int) $row->family_relationship)],
                        'start_date',
                        'end_date',
                        ['label' => Yii::t('common', 'Membership status'), 'value' => static function ($row) {
                            $today = date('Y-m-d');
                            $status = $row->end_date !== null && $row->end_date <= $today ? 'ended' : ($row->start_date !== null && $row->start_date > $today ? 'future' : 'current');
                            return \backend\models\search\FamilyMemberSearch::membershipStatuses()[$status];
                        }],
                        ['class' => \yii\grid\ActionColumn::class, 'controller' => 'family-member', 'template' => '{view} {update}', 'visibleButtons' => [
                            'view' => static fn ($row) => Yii::$app->user->can('familyMember.view', ['model' => $row]),
                            'update' => static fn ($row) => Yii::$app->user->can('familyMember.update', ['model' => $row]),
                        ]],
                    ],
                ]) ?>
            </div>
        </div>
    <?php endif; ?>
</div>
