<?php

namespace backend\controllers;

use Yii;
use common\models\FamilyMember;
use backend\models\search\FamilyMemberSearch;
use common\base\BaseController;
use yii\db\Exception;
use yii\db\StaleObjectException;
use yii\web\ConflictHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * FamilyMemberController implements the CRUD actions for the FamilyMember model.
 */
class FamilyMemberController extends BaseController
{

    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'restore' => ['post'],
                    'transfer' => ['get', 'head', 'post'],
                    'reference-search' => ['get'],
                ],
            ],
        ];
    }

    /**
     * Lists all FamilyMember models.
     * @return string
     * @throws ForbiddenHttpException
     */
    public function actionReferenceSearch(): array
    {
        $this->checkAccess('familyMember.index');
        $this->checkAccess('resident.index');
        $this->checkAccess('family.index');
        Yii::$app->response->format = Response::FORMAT_JSON;
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        $term = Yii::$app->request->get('q', '');
        $page = Yii::$app->request->get('page', '1');
        if (!is_string($term) || (!is_string($page) && !is_int($page))
            || filter_var($page, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]) === false
            || mb_strlen($term) > 100) {
            throw new \yii\web\BadRequestHttpException();
        }
        return FamilyMember::searchReferences($term, (int) $page);
    }

    public function actionIndex(): string
    {
        $this->checkAccess('familyMember.index');

        $visibility = Yii::$app->request->get('visibility', 'active');
        if (!in_array($visibility, ['active', 'deleted', 'all'], true)) {
            throw new \yii\web\BadRequestHttpException();
        }
        if ($visibility !== 'active') {
            $this->checkAccess('familyMember.viewDeleted');
        }
        $searchModel = new FamilyMemberSearch();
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
     * Displays a single FamilyMember model.
     * @param int $id ID
     * @return string
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionView(int $id): string
    {
        $visibility = Yii::$app->request->get('visibility', 'active');
        if (!in_array($visibility, ['active', 'deleted'], true)) {
            throw new \yii\web\BadRequestHttpException();
        }
        if ($visibility === 'deleted') {
            $this->checkAccess('familyMember.viewDeleted');
            $model = $this->findDeletedModel($id);
            $this->checkAccess('familyMember.viewDeleted', $model);
        } else {
            $model = $this->findModel($id);
        }
        $this->checkAccess('familyMember.view', $model);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new FamilyMember model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|Response
     * @throws ForbiddenHttpException
     * @throws Exception
     */
    public function actionCreate(?int $familyId = null): Response|string
    {
        $this->checkAccess('familyMember.create');

        $model = new FamilyMember();
        if ($familyId !== null && Yii::$app->request->isGet) {
            $model->family_id = $familyId;
        }

        if (
            Yii::$app->request->isPost &&
            $model->loadSafely(Yii::$app->request->post()) &&
            $model->saveSafely()
        ) {
            $this->flashSuccess(Yii::t('backend', 'Data saved successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $options = $this->referenceOptions($model);
        return $this->render('create', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing FamilyMember model.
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
        $this->checkAccess('familyMember.update', $model);

        if (Yii::$app->request->isPost) {
            $input = Yii::$app->request->post($model->formName());
            $version = $this->requireExpectedVersion($model, is_array($input) ? ($input['verlock'] ?? null) : null);
            try {
                if ($model->loadSafely(Yii::$app->request->post()) && $model->saveSafely()) {
                    if ((int) $model->verlock === $version
                        && (string) FamilyMember::find()->byId($id)->select('verlock')->scalar() !== (string) $version) {
                        throw new StaleObjectException();
                    }
                    $this->flashSuccess(Yii::t('backend', 'Data updated successfully.'));
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (StaleObjectException $exception) {
                throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
            }
        }

        foreach (['family_id', 'resident_id', 'family_relationship', 'start_date', 'end_date'] as $attribute) {
            $model->setAttribute($attribute, $model->getOldAttribute($attribute));
        }
        $options = $this->referenceOptions($model);
        return $this->render('update', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    public function actionTransfer(int $id): Response|string
    {
        $model = $this->findModel($id);
        $this->checkAccess('familyMember.update', $model);
        $this->checkAccess('familyMember.create');
        $this->checkAccess('familyMember.view', $model);
        $this->checkAccess('family.index');

        if (Yii::$app->request->isPost) {
            $input = Yii::$app->request->post('FamilyMemberTransferForm');
            $this->requireExpectedVersion($model, is_array($input) ? ($input['verlock'] ?? null) : null);
        }

        if (!$model->canTransfer()) {
            throw new \yii\web\ConflictHttpException(Yii::t('common', 'Only an open ordinary membership can be transferred to another family.'));
        }

        $form = new \backend\models\FamilyMemberTransferForm(['transfer_date' => date('Y-m-d')]);
        if (Yii::$app->request->isPost && $form->load(Yii::$app->request->post()) && $form->validate()) {
            try {
                if ($model->transferTo((int) $form->family_id, $form->transfer_date,
                    $form->family_relationship === null || $form->family_relationship === '' ? null : (int) $form->family_relationship)) {
                    $this->flashSuccess(Yii::t('common', 'Family membership transferred.'));
                    return $this->redirect(['view', 'id' => $model->id]);
                }
                // Domain workflows return false on stale locked sources; preserve HTTP conflict semantics.
                if ((string) FamilyMember::find()->byId($id)->select('verlock')->scalar() !== (string) $model->verlock) {
                    throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
                }
                foreach ($model->getFirstErrors() as $attribute => $message) {
                    $form->addError($attribute === 'end_date' ? 'transfer_date' : 'family_id', $message);
                }
                if (!$form->hasErrors()) {
                    $form->addError('family_id', Yii::t('common', 'Unable to transfer family membership.'));
                }
            } catch (StaleObjectException $exception) {
                throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
            } catch (Exception $exception) {
                if (!in_array((int) ($exception->errorInfo[1] ?? 0), [1205, 1213], true)) {
                    throw $exception;
                }
                Yii::warning('Family membership transfer lock conflict.', __METHOD__);
                $form->addError('family_id', Yii::t('common', 'Unable to transfer family membership.'));
            }
        }

        return $this->render('transfer', [
            'model' => $model,
            'formModel' => $form,
            'options' => \common\models\Family::selectedReferenceOptions($form->family_id),
            'sourceLabel' => $model->family?->family_register_number ?: '#' . $model->family_id,
            'residentLabel' => $model->resident?->resident_name,
        ]);
    }

    /**
     * Deletes an existing FamilyMember model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return Response
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionDelete(int $id): Response
    {
        $model = $this->findModel($id);
        $this->checkAccess('familyMember.delete', $model);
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
        $this->checkAccess('familyMember.viewDeleted');
        $this->checkAccess('familyMember.restore');
        $model = $this->findDeletedModel($id);
        $this->checkAccess('familyMember.viewDeleted', $model);
        $this->checkAccess('familyMember.restore', $model);
        $this->requireExpectedVersion($model, Yii::$app->request->post('verlock'));
        if (!$model->restore()) {
            throw new ConflictHttpException(array_values($model->getFirstErrors())[0]
                ?? Yii::t('common', 'Unable to restore the record. Reload and try again.'));
        }

        $this->flashSuccess(Yii::t('backend', 'Data restored successfully.'));
        return $this->redirect(['index', 'visibility' => 'deleted']);
    }

    private function findDeletedModel(int $id): FamilyMember
    {
        $model = FamilyMember::find()->deleted()->byId($id)->one();
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
        }
        return $model;
    }

    private function referenceOptions(FamilyMember $model): array
    {
        $options = [];
        $options['family_id'] = (Yii::$app->user->can('family.index') ? \common\models\Family::selectedReferenceOptions($model->family_id) : []);
        $options['resident_id'] = (Yii::$app->user->can('resident.index') ? \common\models\Resident::selectedReferenceOptions($model->resident_id) : []);
        return $options;
    }

    /**
     * Finds the FamilyMember model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return FamilyMember the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel(int $id): FamilyMember    {
        if (($model = FamilyMember::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
