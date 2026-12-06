<?php

namespace backend\controllers;

use Yii;
use common\models\Regency;
use backend\models\search\RegencySearch;
use common\base\BaseController;
use yii\db\Exception;
use yii\db\StaleObjectException;
use yii\web\ConflictHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * RegencyController implements the CRUD actions for the Regency model.
 */
class RegencyController extends BaseController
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
        $this->checkAccess('regency.index');
        $this->checkAccess('province.index');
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
        foreach (Regency::referenceOptionsByProvince($id) as $key => $label) {
            $output[] = ['id' => (string) $key, 'name' => $label];
        }

        return ['output' => $output, 'selected' => ''];
    }

    /**
     * Lists all Regency models.
     * @return string
     * @throws ForbiddenHttpException
     */
    public function actionIndex(): string
    {
        $this->checkAccess('regency.index');

        $visibility = Yii::$app->request->get('visibility', 'active');
        if (!in_array($visibility, ['active', 'deleted', 'all'], true)) {
            throw new \yii\web\BadRequestHttpException();
        }
        if ($visibility !== 'active') {
            $this->checkAccess('regency.viewDeleted');
        }
        $searchModel = new RegencySearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $visibility);

        $options = [];
        $options['province_id'] = \common\models\Province::referenceOptions();
        return $this->render('index', [
            'options' => $options,
            'visibility' => $visibility,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Regency model.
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
            $this->checkAccess('regency.viewDeleted');
            $model = $this->findDeletedModel($id);
            $this->checkAccess('regency.viewDeleted', $model);
        } else {
            $model = $this->findModel($id);
        }
        $this->checkAccess('regency.view', $model);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new Regency model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|Response
     * @throws ForbiddenHttpException
     * @throws Exception
     */
    public function actionCreate(): Response|string
    {
        $this->checkAccess('regency.create');

        $model = new Regency();

        if (
            Yii::$app->request->isPost &&
            $model->loadSafely(Yii::$app->request->post()) &&
            $model->saveSafely()
        ) {
            $this->flashSuccess(Yii::t('backend', 'Data saved successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $options = [];
        $options['province_id'] = \common\models\Province::referenceOptions();
        return $this->render('create', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Regency model.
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
        $this->checkAccess('regency.update', $model);

        if (Yii::$app->request->isPost) {
            $input = Yii::$app->request->post($model->formName());
            $version = $this->requireExpectedVersion($model, is_array($input) ? ($input['verlock'] ?? null) : null);
            try {
                if ($model->loadSafely(Yii::$app->request->post()) && $model->saveSafely()) {
                    // Native Yii may skip SQL for a clean instance; check its persisted version.
                    if ((int) $model->verlock === $version
                        && (string) Regency::find()->byId($id)->select('verlock')->scalar() !== (string) $version) {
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
        $options['province_id'] = \common\models\Province::referenceOptions();
        return $this->render('update', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Regency model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return Response
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionDelete(int $id): Response
    {
        $model = $this->findModel($id);
        $this->checkAccess('regency.delete', $model);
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
        $this->checkAccess('regency.viewDeleted');
        $this->checkAccess('regency.restore');
        $model = $this->findDeletedModel($id);
        $this->checkAccess('regency.viewDeleted', $model);
        $this->checkAccess('regency.restore', $model);
        $this->requireExpectedVersion($model, Yii::$app->request->post('verlock'));
        if (!$model->restore()) {
            throw new ConflictHttpException(array_values($model->getFirstErrors())[0]
                ?? Yii::t('common', 'Unable to restore the record. Reload and try again.'));
        }

        $this->flashSuccess(Yii::t('backend', 'Data restored successfully.'));
        return $this->redirect(['index', 'visibility' => 'deleted']);
    }

    private function findDeletedModel(int $id): Regency
    {
        $model = Regency::find()->deleted()->byId($id)->one();
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
        }
        return $model;
    }

    /**
     * Finds the Regency model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Regency the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel(int $id): Regency    {
        if (($model = Regency::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
