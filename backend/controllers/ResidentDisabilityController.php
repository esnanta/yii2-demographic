<?php

namespace backend\controllers;

use Yii;
use common\models\ResidentDisability;
use backend\models\search\ResidentDisabilitySearch;
use common\base\BaseController;
use yii\db\Exception;
use yii\db\StaleObjectException;
use yii\web\ConflictHttpException;
use yii\db\IntegrityException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * ResidentDisabilityController implements the CRUD actions for the ResidentDisability model.
 */
class ResidentDisabilityController extends BaseController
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
     * Lists all ResidentDisability models.
     * @return string
     * @throws ForbiddenHttpException
     */
    public function actionIndex(): string
    {
        $this->checkAccess('residentDisability.index');

        $visibility = Yii::$app->request->get('visibility', 'active');
        if (!in_array($visibility, ['active', 'deleted', 'all'], true)) {
            throw new \yii\web\BadRequestHttpException();
        }
        if ($visibility !== 'active') {
            $this->checkAccess('residentDisability.viewDeleted');
        }
        $searchModel = new ResidentDisabilitySearch();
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
     * Displays a single ResidentDisability model.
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
            $this->checkAccess('residentDisability.viewDeleted');
            $model = $this->findDeletedModel($id);
            $this->checkAccess('residentDisability.viewDeleted', $model);
        } else {
            $model = $this->findModel($id);
        }
        $this->checkAccess('residentDisability.view', $model);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new ResidentDisability model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|Response
     * @throws ForbiddenHttpException
     * @throws Exception
     */
    public function actionCreate(): Response|string
    {
        $this->checkAccess('residentDisability.create');

        $model = new ResidentDisability();

        if (Yii::$app->request->isPost && $model->loadSafely(Yii::$app->request->post())) {
            $deleted = $model->findDeletedPair();
            if ($deleted !== null) {
                // Restoring an existing record also requires update permission.
                $this->checkAccess('residentDisability.update', $deleted);
                if ($deleted->restore()) {
                    $this->flashSuccess(Yii::t('common', 'The existing disability record has been restored. Its original notes were retained.'));
                    return $this->redirect(['view', 'id' => $deleted->id]);
                }
                foreach ($deleted->getErrors() as $attribute => $errors) {
                    $model->addErrors([$attribute => $errors]);
                }
                if (!$model->hasErrors()) {
                    $model->addError('disability_id', Yii::t('common', 'Unable to restore the record. Reload and try again.'));
                }
            } else {
                if ($this->savePair($model)) {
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
     * Updates an existing ResidentDisability model.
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
        $this->checkAccess('residentDisability.update', $model);

        if (Yii::$app->request->isPost) {
            $input = Yii::$app->request->post($model->formName());
            $version = $this->requireExpectedVersion($model, is_array($input) ? ($input['verlock'] ?? null) : null);
            try {
                if ($model->loadSafely(Yii::$app->request->post()) && $this->savePair($model)) {
                    // Native Yii may skip SQL for a clean instance; check its persisted version.
                    if ((int) $model->verlock === $version
                        && (string) ResidentDisability::find()->byId($id)->select('verlock')->scalar() !== (string) $version) {
                        throw new StaleObjectException();
                    }
                    $this->flashSuccess(Yii::t('backend', 'Data updated successfully.'));
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (StaleObjectException $exception) {
                throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
            }
        }

        $options = $this->referenceOptions($model);
        return $this->render('update', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing ResidentDisability model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return Response
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionDelete(int $id): Response
    {
        $model = $this->findModel($id);
        $this->checkAccess('residentDisability.delete', $model);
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
        $this->checkAccess('residentDisability.viewDeleted');
        $this->checkAccess('residentDisability.restore');
        $model = $this->findDeletedModel($id);
        $this->checkAccess('residentDisability.viewDeleted', $model);
        $this->checkAccess('residentDisability.restore', $model);
        $this->requireExpectedVersion($model, Yii::$app->request->post('verlock'));
        if (!$model->restore()) {
            throw new ConflictHttpException(array_values($model->getFirstErrors())[0]
                ?? Yii::t('common', 'Unable to restore the record. Reload and try again.'));
        }

        $this->flashSuccess(Yii::t('backend', 'Data restored successfully.'));
        return $this->redirect(['index', 'visibility' => 'deleted']);
    }

    private function findDeletedModel(int $id): ResidentDisability
    {
        $model = ResidentDisability::find()->deleted()->byId($id)->one();
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
        }
        return $model;
    }

    private function savePair(ResidentDisability $model): bool
    {
        try {
            return $model->saveSafely();
        } catch (IntegrityException $exception) {
            // Only convert a confirmed collision with another pair into a form error.
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }
            $query = ResidentDisability::find()->withDeleted()
                ->byResident((int) $model->resident_id)
                ->byDisability((int) $model->disability_id);
            if (!$model->getIsNewRecord()) {
                $query->andWhere(['<>', 'id', $model->getOldPrimaryKey()]);
            }
            if (!$query->exists()) {
                throw $exception;
            }
            $model->addError('disability_id', Yii::t('common', 'The disability record already exists. Reload and try again.'));
            return false;
        }
    }

    private function referenceOptions(ResidentDisability $model): array
    {
        return [
            'resident_id' => (Yii::$app->user->can('resident.index') ? \common\models\Resident::selectedReferenceOptions($model->resident_id) : []),
            'disability_id' => \common\models\Disability::referenceOptions(),
        ];
    }

    /**
     * Finds the ResidentDisability model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return ResidentDisability the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel(int $id): ResidentDisability    {
        if (($model = ResidentDisability::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
