<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/**
 * @var yii\web\View $this
 * @var common\models\Birth $model
 */

$this->title = $model->id ?? (string) $model->getPrimaryKey();
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Births'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="birth-view">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center">
            <?php if (Yii::$app->user->can('birth.index')): ?>
                <?= Html::a(Yii::t('yii', 'Back'), ['index'], ['class' => 'btn btn-secondary mr-2 my-1']) ?>
            <?php endif; ?>
            <?php if (Yii::$app->user->can('birth.update', ['model' => $model])): ?>
                <?= Html::a(Yii::t('backend', 'Update'), ['update', 'id' => $model->id], [
                    'class' => 'btn btn-primary mr-2 my-1',
                ]) ?>
            <?php endif; ?>
        </div>
        <div class="card-body table-responsive">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-striped table-bordered detail-view'],
                'attributes' => [
                    'document_number',
                    'issued_date:date',
                    'family_id:integer',
                    'head_of_family_name',
                    'resident_id:integer',
                    'family_member_id:integer',
                    'birth_time:time',
                    'birth_type:integer',
                    [
                        'attribute' => 'birth_weight',
                        'format' => ['decimal', 2],
                    ],
                    [
                        'attribute' => 'birth_length',
                        'format' => ['decimal', 2],
                    ],
                    'birth_order:integer',
                    'mother_id:integer',
                    'mother_name',
                    'mother_identity_number',
                    'mother_birth_date:date',
                    'mother_occupation',
                    'mother_address:ntext',
                    'father_id:integer',
                    'father_name',
                    'father_identity_number',
                    'father_birth_date:date',
                    'father_occupation',
                    'father_address:ntext',
                    'informant_id:integer',
                    'informant_name',
                    'informant_identity_number',
                    'informant_birth_date:date',
                    'informant_occupation',
                    'informant_address:ntext',
                    'notes:ntext',
                ],
            ]) ?>
        </div>
    </div>
</div>
