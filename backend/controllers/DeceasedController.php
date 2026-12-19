<?php

namespace backend\controllers;

use Yii;
use common\models\Deceased;
use backend\models\search\DeceasedSearch;
use common\base\BaseController;
use yii\db\Exception;
use yii\db\StaleObjectException;
use yii\web\ConflictHttpException;
use yii\web\BadRequestHttpException;
use yii\db\IntegrityException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * DeceasedController implements the CRUD actions for the Deceased model.
 */
class DeceasedController extends BaseController
{

    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'restore' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Deceased models.
     * @return string
     * @throws ForbiddenHttpException
     */
    public function actionIndex(): string
    {
        $this->checkAccess('deceased.index');

        $visibility = Yii::$app->request->get('visibility', 'active');
        if (!in_array($visibility, ['active', 'deleted', 'all'], true)) {
            throw new BadRequestHttpException();
        }
        if ($visibility !== 'active') {
            $this->checkAccess('deceased.viewDeleted');
        }
        $searchModel = new DeceasedSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $visibility);

        $options = $this->referenceOptions($searchModel);
        return $this->render('index', [
            'options' => $options,
            'visibility' => $visibility,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Deceased model.
     * @param int $id ID
     * @return string
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionView(int $id): string
    {
        $visibility = Yii::$app->request->get('visibility', 'active');
        if (!in_array($visibility, ['active', 'deleted'], true)) {
            throw new BadRequestHttpException();
        }
        if ($visibility === 'deleted') {
            $this->checkAccess('deceased.viewDeleted');
            $model = $this->findDeletedModel($id);
            $this->checkAccess('deceased.viewDeleted', $model);
        } else {
            $model = $this->findModel($id);
        }
        $this->checkAccess('deceased.view', $model);

        return $this->render('view', [
            'model' => $model,
            'options' => $this->referenceOptions($model),
        ]);
    }

    /**
     * Creates a new Deceased model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|Response
     * @throws ForbiddenHttpException
     * @throws Exception
     */
    public function actionCreate(): Response|string
    {
        $this->checkAccess('deceased.create');

        $model = new Deceased();

        if (Yii::$app->request->isPost) {
            $this->requireDeathInput($model);
        }
        if (Yii::$app->request->isPost && $model->loadSafely(Yii::$app->request->post())) {
            $deleted = $model->findDeletedRecord();
            if ($deleted !== null) {
                $this->checkAccess('deceased.update', $deleted);
                if ($this->persistDeath($deleted, true)) {
                    $this->flashSuccess(Yii::t('common', 'The previous death record has been restored. Review its original details before making corrections.'));
                    return $this->redirect(['view', 'id' => $deleted->id]);
                }
                $model->addErrors($deleted->getErrors());
                if (!$model->hasErrors()) {
                    $model->addError('resident_id', Yii::t('common', 'Unable to restore the record. Reload and try again.'));
                }
            } else {
                if ($this->persistDeath($model)) {
                    $this->flashSuccess(Yii::t('backend', 'Data saved successfully.'));
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            }
        }

        $options = $this->referenceOptions($model);
        return $this->render('create', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Deceased model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return Response|string
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     * @throws Exception
     */
    public function actionUpdate(int $id): Response|string
    {
        $model = $this->findModel($id);
        $this->checkAccess('deceased.update', $model);

        if (Yii::$app->request->isPost) {
            $input = Yii::$app->request->post($model->formName());
            $version = $this->requireExpectedVersion($model, is_array($input) ? ($input['verlock'] ?? null) : null);
            $this->requireDeathInput($model);
            try {
                if ($model->loadSafely(Yii::$app->request->post()) && $this->persistDeath($model)) {
                    // Native Yii may skip SQL for a clean instance; check its persisted version.
                    if ((int) $model->verlock === $version
                        && (string) Deceased::find()->byId($id)->select('verlock')->scalar() !== (string) $version) {
                        throw new StaleObjectException();
                    }
                    $this->flashSuccess(Yii::t('backend', 'Data updated successfully.'));
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (StaleObjectException $exception) {
                throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
            }
        }

        // Keep the original resident visible after rejecting a forged identity change.
        $model->resident_id = $model->getOldAttribute('resident_id');
        $options = $this->referenceOptions($model);
        return $this->render('update', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Deceased model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return Response
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionDelete(int $id): Response
    {
        $model = $this->findModel($id);
        $this->checkAccess('deceased.delete', $model);
        $this->requireExpectedVersion($model, Yii::$app->request->post('verlock'));
        try {
            $deleted = $model->deleteSafely();
        } catch (StaleObjectException $exception) {
            throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
        }
        if (!$deleted) {
            $errors = $model->getFirstErrors();
            throw new \yii\web\ConflictHttpException($errors === [] ? Yii::t('common', 'Unable to delete the record.') : reset($errors));
        }

        $this->flashSuccess(Yii::t('backend', 'Data deleted successfully.'));
        return $this->redirect(['index']);
    }

    public function actionRestore(int $id): Response
    {
        $this->checkAccess('deceased.viewDeleted');
        $this->checkAccess('deceased.restore');
        $model = $this->findDeletedModel($id);
        $this->checkAccess('deceased.viewDeleted', $model);
        $this->checkAccess('deceased.restore', $model);
        $this->requireExpectedVersion($model, Yii::$app->request->post('verlock'));
        try {
            $restored = $this->persistDeath($model, true);
        } catch (StaleObjectException $exception) {
            throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
        }
        if (!$restored) {
            throw new ConflictHttpException(array_values($model->getFirstErrors())[0]
                ?? Yii::t('common', 'Unable to restore the record. Reload and try again.'));
        }

        $this->flashSuccess(Yii::t('backend', 'Data restored successfully.'));
        return $this->redirect(['index', 'visibility' => 'deleted']);
    }

    private function findDeletedModel(int $id): Deceased
    {
        $model = Deceased::find()->deleted()->byId($id)->one();
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
        }
        return $model;
    }

    /** Reject non-form payloads before loading attributes or resolving an implicit restore. */
    private function requireDeathInput(Deceased $model): void
    {
        $input = Yii::$app->request->post($model->formName());
        if (!is_array($input) || $input === []) {
            throw new BadRequestHttpException();
        }
        $fields = [
            'document_number', 'issued_date', 'family_member_id', 'death_date', 'death_time',
            'death_place', 'death_cause', 'burial_date', 'burial_place', 'informant_id',
            'informant_name', 'informant_identity_number', 'informant_relationship', 'informant_address', 'notes',
        ];
        if ($model->getIsNewRecord()) {
            $fields[] = 'resident_id';
        }
        // Existing identities are checked by the locked domain guard, including forged arrays.
        foreach ($fields as $field) {
            if (array_key_exists($field, $input) && $input[$field] !== null
                && !is_scalar($input[$field])) {
                throw new BadRequestHttpException();
            }
        }

        foreach ([
            'family_member_id' => Yii::$app->user->can('familyMember.index')
                && Yii::$app->user->can('family.index') && Yii::$app->user->can('resident.index'),
            'informant_id' => Yii::$app->user->can('resident.index'),
        ] as $field => $allowed) {
            if (!$allowed && array_key_exists($field, $input)) {
                $value = $input[$field] === '' ? null : $input[$field];
                $old = $model->getIsNewRecord() ? null : $model->getOldAttribute($field);
                if (($value === null) !== ($old === null) || (string) $value !== (string) $old) {
                    throw new ForbiddenHttpException();
                }
            }
        }
    }

    private function persistDeath(Deceased $model, bool $restore = false): bool
    {
        try {
            if ($restore ? $model->restore() : $model->saveSafely()) {
                return true;
            }
            if (!$model->hasErrors()) {
                $model->addError('resident_id', Yii::t('common', $restore
                    ? 'Unable to restore the record. Reload and try again.'
                    : 'Unable to save the death record. Reload and try again.'));
            }
            return false;
        } catch (Exception $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);
            if (in_array($code, [1205, 1213], true)) {
                Yii::warning($exception::class . ': death record concurrency conflict', __METHOD__);
                $model->addError('resident_id', Yii::t('common', 'The record is being changed by another operation. Reload and try again.'));
                return false;
            }
            if (!$restore && $exception instanceof IntegrityException && $code === 1062) {
                $query = Deceased::find()->withDeleted()->byResident((int) $model->resident_id);
                if (!$model->getIsNewRecord()) {
                    $query->andWhere(['<>', 'id', $model->getOldPrimaryKey()]);
                }
                if ($query->exists()) {
                    $model->addError('resident_id', Yii::t('common', 'A death record already exists for this resident.'));
                    return false;
                }
            }
            throw $exception;
        }
    }

    private function referenceOptions(Deceased $model): array
    {
        $residentAllowed = Yii::$app->user->can('resident.index');
        return [
            'resident_id' => $residentAllowed ? \common\models\Resident::selectedReferenceOptions($model->resident_id) : [],
            'informant_id' => \backend\components\SelectedReferenceOptions::forAttribute(
                $model, 'informant_id', $residentAllowed, [\common\models\Resident::class, 'selectedReferenceOptions']
            ),
            'family_member_id' => \backend\components\SelectedReferenceOptions::forAttribute(
                $model, 'family_member_id',
                $residentAllowed && Yii::$app->user->can('family.index') && Yii::$app->user->can('familyMember.index'),
                [\common\models\FamilyMember::class, 'selectedReferenceOptions']
            ),
        ];
    }

    /**
     * Finds the Deceased model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Deceased the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel(int $id): Deceased    {
        if (($model = Deceased::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
