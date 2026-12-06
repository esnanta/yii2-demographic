<?php

namespace backend\controllers;

use Yii;
use common\models\Family;
use backend\models\search\FamilySearch;
use common\base\BaseController;
use yii\db\Exception;
use yii\db\StaleObjectException;
use yii\web\ConflictHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * FamilyController implements the CRUD actions for the Family model.
 */
class FamilyController extends BaseController
{

    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'restore' => ['post'],
                    'reference-search' => ['get'],
                    'change-head' => ['get', 'head', 'post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Family models.
     * @return string
     * @throws ForbiddenHttpException
     */
    public function actionReferenceSearch(): array
    {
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
        return Family::searchReferences($term, (int) $page);
    }

    public function actionIndex(): string
    {
        $this->checkAccess('family.index');

        $visibility = Yii::$app->request->get('visibility', 'active');
        if (!in_array($visibility, ['active', 'deleted', 'all'], true)) {
            throw new \yii\web\BadRequestHttpException();
        }
        if ($visibility !== 'active') {
            $this->checkAccess('family.viewDeleted');
        }
        $searchModel = new FamilySearch();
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
     * Displays a single Family model.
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
            $this->checkAccess('family.viewDeleted');
            $model = $this->findDeletedModel($id);
            $this->checkAccess('family.viewDeleted', $model);
        } else {
            $model = $this->findModel($id);
        }
        $this->checkAccess('family.view', $model);

        $members = null;
        if (!(bool) $model->is_deleted && Yii::$app->user->can('familyMember.index')) {
            $search = new \backend\models\search\FamilyMemberSearch();
            $members = $search->search(['FamilyMemberSearch' => ['family_id' => $model->id]]);
        }
        return $this->render('view', [
            'model' => $model,
            'members' => $members,
        ]);
    }

    /**
     * Creates a new Family model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|Response
     * @throws ForbiddenHttpException
     * @throws Exception
     */
    public function actionCreate(): Response|string
    {
        $this->checkAccess('family.create');

        $model = new Family();

        if (
            Yii::$app->request->isPost &&
            $model->loadSafely(Yii::$app->request->post()) &&
            $this->saveFamily($model)
        ) {
            $this->flashSuccess(Yii::t('backend', 'Data saved successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $options = $this->referenceOptions($model, true);
        return $this->render('create', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Family model.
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
        $this->checkAccess('family.update', $model);

        if (Yii::$app->request->isPost) {
            $input = Yii::$app->request->post($model->formName());
            $version = $this->requireExpectedVersion($model, is_array($input) ? ($input['verlock'] ?? null) : null);
            try {
                if ($model->loadSafely(Yii::$app->request->post()) && $this->saveFamily($model)) {
                    if ((int) $model->verlock === $version
                        && (string) Family::find()->byId($id)->select('verlock')->scalar() !== (string) $version) {
                        throw new StaleObjectException();
                    }
                    $this->flashSuccess(Yii::t('backend', 'Data updated successfully.'));
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (StaleObjectException $exception) {
                throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
            }
        }

        $options = $this->referenceOptions($model, true);
        return $this->render('update', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    public function actionChangeHead(int $id): Response|string
    {
        $model = $this->findModel($id);
        $this->checkAccess('family.update', $model);
        $this->checkAccess('family.view', $model);
        $this->checkAccess('familyMember.create');
        $this->checkAccess('familyMember.update');
        $this->checkAccess('resident.index');

        if (Yii::$app->request->isPost) {
            $input = Yii::$app->request->post('DynamicModel');
            $this->requireExpectedVersion($model, is_array($input) ? ($input['verlock'] ?? null) : null);
        }

        $form = new \yii\base\DynamicModel(['head_id' => $model->head_id, 'expected_head_id' => (int) $model->head_id]);
        $form->addRule('expected_head_id', 'required');
        $form->addRule('expected_head_id', 'integer', ['min' => 0]);
        $form->addRule('head_id', 'integer', ['min' => 1]);
        $form->addRule('head_id', 'default', ['value' => null]);
        if (Yii::$app->request->isPost) {
            $form->expected_head_id = null;
        }
        if (Yii::$app->request->isPost && $form->load(Yii::$app->request->post()) && $form->validate()) {
            if ((int) $form->expected_head_id !== (int) $model->head_id) {
                throw new \yii\web\ConflictHttpException(Yii::t('common', 'The family head has changed. Reload the record.'));
            }
            try {
                if ($model->changeHead($form->head_id === null ? null : (int) $form->head_id)) {
                    $this->flashSuccess(Yii::t('common', 'Family head changed.'));
                    return $this->redirect(['view', 'id' => $model->id]);
                }
                // Domain workflows return false on stale locked sources; preserve HTTP conflict semantics.
                if ((string) Family::find()->byId($id)->select('verlock')->scalar() !== (string) $model->verlock) {
                    throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
                }
                $form->addError('head_id', $model->getFirstError('head_id') ?? Yii::t('common', 'Unable to change the head membership.'));
            } catch (StaleObjectException $exception) {
                throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
            } catch (Exception $exception) {
                if (!in_array((int) ($exception->errorInfo[1] ?? 0), [1205, 1213], true)) {
                    throw $exception;
                }
                Yii::warning('Family head succession lock conflict.', __METHOD__);
                $form->addError('head_id', Yii::t('common', 'Unable to change the head membership.'));
            }
        }
        return $this->render('change-head', [
            'model' => $model,
            'formModel' => $form,
            'options' => \common\models\Resident::selectedReferenceOptions($form->head_id),
            'currentHead' => $model->head?->resident_name,
        ]);
    }

    /**
     * Deletes an existing Family model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return Response
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionDelete(int $id): Response
    {
        $model = $this->findModel($id);
        $this->checkAccess('family.delete', $model);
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

    private function saveFamily(Family $model): bool
    {
        // Header changes on existing families must use the dedicated succession action.
        if (!$model->getIsNewRecord() && (string) $model->head_id !== (string) $model->getOldAttribute('head_id')) {
            $model->head_id = $model->getOldAttribute('head_id');
            $model->addError('head_id', Yii::t('common', 'Use the change head action to replace the family head.'));
            return false;
        }
        // Header writes can create or close membership periods.
        $oldHead = $model->getOldAttribute('head_id');
        $newHead = $model->head_id;
        if ((string) $oldHead !== (string) $newHead) {
            if ($newHead !== null && $newHead !== '') {
                $this->checkAccess('familyMember.create');
            }
            if ($oldHead !== null || !$model->getIsNewRecord()) {
                $this->checkAccess('familyMember.update');
                $this->checkAccess('familyMember.create');
            }
        }
        return $model->saveSafely();
    }

    public function actionRestore(int $id): Response
    {
        $this->checkAccess('family.viewDeleted');
        $this->checkAccess('family.restore');
        $model = $this->findDeletedModel($id);
        $this->checkAccess('family.viewDeleted', $model);
        $this->checkAccess('family.restore', $model);
        $this->requireExpectedVersion($model, Yii::$app->request->post('verlock'));
        if (!$model->restore()) {
            throw new ConflictHttpException(array_values($model->getFirstErrors())[0]
                ?? Yii::t('common', 'Unable to restore the record. Reload and try again.'));
        }

        $this->flashSuccess(Yii::t('backend', 'Data restored successfully.'));
        return $this->redirect(['index', 'visibility' => 'deleted']);
    }

    private function findDeletedModel(int $id): Family
    {
        $model = Family::find()->deleted()->byId($id)->one();
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
        }
        return $model;
    }

    private function referenceOptions(Family $model, bool $dependent = false): array
    {
        $options = [];
        $options['head_id'] = (Yii::$app->user->can('resident.index') ? \common\models\Resident::selectedReferenceOptions($model->head_id) : []);
        $options['province_id'] = \common\models\Province::referenceOptions();
        $options['regency_id'] = $dependent
            ? \common\models\Regency::referenceOptionsByProvince($model->province_id)
            : \common\models\Regency::referenceOptions();
        $options['district_id'] = $dependent
            ? \common\models\District::referenceOptionsByRegency($model->regency_id)
            : \common\models\District::referenceOptions();
        $options['village_id'] = $dependent
            ? \common\models\Village::referenceOptionsByDistrict($model->district_id)
            : \common\models\Village::referenceOptions();
        $options['dependent_geography'] = $dependent;
        if ($dependent) {
            // Preserve incomplete or inconsistent existing/submitted geography for explicit correction.
            foreach (['regency_id', 'district_id', 'village_id'] as $attribute) {
                $id = $model->$attribute;
                if ($id !== null && $id !== '' && (!is_scalar($id) || !array_key_exists((string) $id, $options[$attribute]))) {
                    $options['dependent_geography'] = false;
                    $options['regency_id'] = \common\models\Regency::referenceOptions();
                    $options['district_id'] = \common\models\District::referenceOptions();
                    $options['village_id'] = \common\models\Village::referenceOptions();
                    break;
                }
            }
        }
        return $options;
    }

    /**
     * Finds the Family model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Family the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel(int $id): Family    {
        if (($model = Family::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
