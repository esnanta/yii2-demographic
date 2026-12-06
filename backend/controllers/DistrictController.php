<?php

namespace backend\controllers;

use Yii;
use common\models\District;
use backend\models\search\DistrictSearch;
use common\base\BaseController;
use yii\db\Exception;
use yii\db\StaleObjectException;
use yii\web\ConflictHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * DistrictController implements the CRUD actions for the District model.
 */
class DistrictController extends BaseController
{

    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'restore' => ['post'],
                    'reference-options' => ['post'],
                ],
            ],
        ];
    }

    /** Returns active child options in the DepDrop response format. */
    public function actionReferenceOptions(): array
    {
        $this->checkAccess('district.index');
        $this->checkAccess('regency.index');
        Yii::$app->response->format = Response::FORMAT_JSON;
        Yii::$app->response->headers->set('Cache-Control', 'no-store');

        $parents = Yii::$app->request->post('depdrop_parents', []);
        if (!is_array($parents) || count($parents) !== 1 || !array_key_exists(0, $parents)) {
            throw new \yii\web\BadRequestHttpException();
        }
        $id = $parents[0];
        if ($id === '' || $id === null) {
            return ['output' => [], 'selected' => ''];
        }
        if ((!is_string($id) && !is_int($id))
            || filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            throw new \yii\web\BadRequestHttpException();
        }

        $output = [];
        foreach (District::referenceOptionsByRegency($id) as $key => $label) {
            $output[] = ['id' => (string) $key, 'name' => $label];
        }

        return ['output' => $output, 'selected' => ''];
    }

    /**
     * Lists all District models.
     * @return string
     * @throws ForbiddenHttpException
     */
    public function actionIndex(): string
    {
        $this->checkAccess('district.index');

        $visibility = Yii::$app->request->get('visibility', 'active');
        if (!in_array($visibility, ['active', 'deleted', 'all'], true)) {
            throw new \yii\web\BadRequestHttpException();
        }
        if ($visibility !== 'active') {
            $this->checkAccess('district.viewDeleted');
        }
        $searchModel = new DistrictSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $visibility);

        $options = [];
        $options['regency_id'] = \common\models\Regency::referenceOptions();
        return $this->render('index', [
            'options' => $options,
            'visibility' => $visibility,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single District model.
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
            $this->checkAccess('district.viewDeleted');
            $model = $this->findDeletedModel($id);
            $this->checkAccess('district.viewDeleted', $model);
        } else {
            $model = $this->findModel($id);
        }
        $this->checkAccess('district.view', $model);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new District model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|Response
     * @throws ForbiddenHttpException
     * @throws Exception
     */
    public function actionCreate(): Response|string
    {
        $this->checkAccess('district.create');

        $model = new District();

        if (
            Yii::$app->request->isPost &&
            $model->loadSafely(Yii::$app->request->post()) &&
            $model->saveSafely()
        ) {
            $this->flashSuccess(Yii::t('backend', 'Data saved successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $options = [];
        $options['regency_id'] = \common\models\Regency::referenceOptions();
        return $this->render('create', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing District model.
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
        $this->checkAccess('district.update', $model);

        if (Yii::$app->request->isPost) {
            $input = Yii::$app->request->post($model->formName());
            $version = $this->requireExpectedVersion($model, is_array($input) ? ($input['verlock'] ?? null) : null);
            try {
                if ($model->loadSafely(Yii::$app->request->post()) && $model->saveSafely()) {
                    // Native Yii may skip SQL for a clean instance; check its persisted version.
                    if ((int) $model->verlock === $version
                        && (string) District::find()->byId($id)->select('verlock')->scalar() !== (string) $version) {
                        throw new StaleObjectException();
                    }
                    $this->flashSuccess(Yii::t('backend', 'Data updated successfully.'));
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (StaleObjectException $exception) {
                throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
            }
        }

        $options = [];
        $options['regency_id'] = \common\models\Regency::referenceOptions();
        return $this->render('update', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing District model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return Response
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionDelete(int $id): Response
    {
        $model = $this->findModel($id);
        $this->checkAccess('district.delete', $model);
        $this->requireExpectedVersion($model, Yii::$app->request->post('verlock'));
        try {
            $deleted = $model->deleteSafely();
        } catch (StaleObjectException $exception) {
            throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
        }
        if (!$deleted) {
            throw new \yii\web\ConflictHttpException(
                $model->getFirstError('title') ?? Yii::t('common', 'Unable to delete the record.')
            );
        }

        $this->flashSuccess(Yii::t('backend', 'Data deleted successfully.'));
        return $this->redirect(['index']);
    }

    public function actionRestore(int $id): Response
    {
        $this->checkAccess('district.viewDeleted');
        $this->checkAccess('district.restore');
        $model = $this->findDeletedModel($id);
        $this->checkAccess('district.viewDeleted', $model);
        $this->checkAccess('district.restore', $model);
        $this->requireExpectedVersion($model, Yii::$app->request->post('verlock'));
        if (!$model->restore()) {
            throw new ConflictHttpException(array_values($model->getFirstErrors())[0]
                ?? Yii::t('common', 'Unable to restore the record. Reload and try again.'));
        }

        $this->flashSuccess(Yii::t('backend', 'Data restored successfully.'));
        return $this->redirect(['index', 'visibility' => 'deleted']);
    }

    private function findDeletedModel(int $id): District
    {
        $model = District::find()->deleted()->byId($id)->one();
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
        }
        return $model;
    }

    /**
     * Finds the District model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return District the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel(int $id): District    {
        if (($model = District::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
