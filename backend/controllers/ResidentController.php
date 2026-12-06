<?php

namespace backend\controllers;

use Yii;
use backend\components\ResidentImportTemplate;
use backend\components\ResidentExport;
use backend\models\ResidentExportForm;
use backend\components\ResidentImportBatch;
use backend\models\ResidentImportForm;
use yii\web\UploadedFile;
use yii\web\BadRequestHttpException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use common\models\Resident;
use backend\models\search\ResidentSearch;
use common\base\BaseController;
use yii\db\Exception;
use yii\db\StaleObjectException;
use yii\web\ConflictHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * ResidentController implements the CRUD actions for the Resident model.
 */
class ResidentController extends BaseController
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
                    'download-template' => ['get'],
                    'import' => ['get'],
                    'export' => ['get'],
                    'preview-export' => ['post'],
                    'download-export' => ['post'],
                    'validate-import' => ['post'],
                    'confirm-import' => ['post'],
                    'cancel-import' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Resident models.
     * @return string
     * @throws ForbiddenHttpException
     */
    public function actionReferenceSearch(): array
    {
        $this->checkAccess('resident.index');
        Yii::$app->response->format = Response::FORMAT_JSON;
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        $term = Yii::$app->request->get('q', '');
        $page = Yii::$app->request->get('page', '1');
        if (!is_string($term) || (!is_string($page) && !is_int($page))
            || filter_var($page, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]) === false
            || mb_strlen($term) > 100) {
            throw new \yii\web\BadRequestHttpException();
        }
        return Resident::searchReferences($term, (int) $page);
    }

    public function actionDownloadTemplate(): Response
    {
        $this->checkAccess('resident.create');
        $workbook = (new ResidentImportTemplate())->build($this->referenceOptions());
        $stream = fopen('php://temp', 'w+b');
        if ($stream === false) {
            $workbook->disconnectWorksheets();
            throw new \RuntimeException('Unable to create template stream.');
        }
        try {
            (new Xlsx($workbook))->save($stream);
            rewind($stream);
            Yii::$app->response->headers->set('Cache-Control', 'no-store');
            return Yii::$app->response->sendStreamAsFile($stream, 'resident-template.xlsx', [
                'mimeType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        } catch (\Throwable $exception) {
            fclose($stream);
            throw $exception;
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    public function actionExport(): string
    {
        $this->checkAccess('resident.export');
        return $this->renderExport(new ResidentExportForm());
    }

    public function actionPreviewExport(): string
    {
        $this->checkAccess('resident.export');
        $model = new ResidentExportForm();
        if (!$model->load(Yii::$app->request->post()) || !$model->validate()) {
            return $this->renderExport($model);
        }
        return $this->renderExport($model, $model->preview());
    }

    public function actionDownloadExport(): string|Response
    {
        $this->checkAccess('resident.export');
        $model = new ResidentExportForm();
        if (!$model->load(Yii::$app->request->post()) || !$model->validate()) {
            return $this->renderExport($model);
        }
        try {
            $workbook = (new ResidentExport())->build($model);
        } catch (\DomainException $exception) {
            $model->addError('selectedColumns', Yii::t('backend', 'No residents found or export limit exceeded. Check the filters again.'));
            return $this->renderExport($model);
        }

        $stream = null;
        try {
            $stream = fopen('php://temp', 'w+b');
            if ($stream === false) {
                throw new \RuntimeException('Unable to create export stream.');
            }
            (new Xlsx($workbook))->save($stream);
            rewind($stream);
            $this->exportHeaders();
            return Yii::$app->response->sendStreamAsFile($stream, 'residents-' . date('Ymd-His') . '.xlsx', [
                'mimeType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        } catch (\Throwable $exception) {
            if (is_resource($stream)) {
                fclose($stream);
            }
            throw $exception;
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    private function exportHeaders(): void
    {
        Yii::$app->response->headers->set('Cache-Control', 'no-store, private');
        Yii::$app->response->headers->set('Referrer-Policy', 'no-referrer');
    }

    private function renderExport(ResidentExportForm $model, ?array $preview = null): string
    {
        $this->exportHeaders();
        $model->sanitizeForDisplay();
        return $this->render('export', [
            'model' => $model,
            'preview' => $preview,
            'options' => $this->referenceOptions(),
            'limits' => $model->limits(),
        ]);
    }

    public function actionImport(): string
    {
        $this->checkAccess('resident.create');
        return $this->renderImport(new ResidentImportForm());
    }

    public function actionValidateImport(): string
    {
        $this->checkAccess('resident.create');
        $model = new ResidentImportForm();
        $model->file = UploadedFile::getInstance($model, 'file');
        if (!$model->validate()) {
            return $this->renderImport($model);
        }
        try {
            $prepared = (new ResidentImportBatch())->prepare($model->file->tempName, (int) Yii::$app->user->id);
        } catch (\Throwable $exception) {
            $model->addError('file', Yii::t('backend', 'Unable to validate the upload. Select a new file and try again.'));
            return $this->renderImport($model);
        }
        return $this->renderImport($model, $prepared['report'], $prepared['token']);
    }

    public function actionConfirmImport(): string|Response
    {
        $this->checkAccess('resident.create');
        $token = $this->importToken();
        try {
            $result = (new ResidentImportBatch())->confirm($token, (int) Yii::$app->user->id);
        } catch (\Throwable $exception) {
            $result = ['success' => false, 'imported' => null, 'outcomeUnknown' => true, 'errors' => []];
        }
        if ($result['success']) {
            $this->flashSuccess(Yii::t('backend', '{count} residents imported successfully.', [
                'count' => $result['imported'],
            ]));
            return $this->redirect(Yii::$app->user->can('resident.index') ? ['index'] : ['import']);
        }
        Yii::$app->response->statusCode = 409;
        return $this->renderImport(new ResidentImportForm(), null, null, $result);
    }

    public function actionCancelImport(): Response
    {
        $this->checkAccess('resident.create');
        $cancelled = (new ResidentImportBatch())->cancel($this->importToken(), (int) Yii::$app->user->id);
        if ($cancelled) {
            $this->flashSuccess(Yii::t('backend', 'Import cancelled.'));
        } else {
            Yii::$app->session->setFlash('alert', [
                'body' => \yii\helpers\Html::encode(Yii::t('backend', 'The import batch is unavailable or already used.')),
                'options' => ['class' => 'alert-warning'],
            ]);
        }
        return $this->redirect(['import']);
    }

    private function importToken(): string
    {
        $token = Yii::$app->request->post('token');
        if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            throw new BadRequestHttpException(Yii::t('backend', 'Invalid import token.'));
        }
        return $token;
    }

    private function renderImport(ResidentImportForm $model, ?array $report = null, ?string $token = null, ?array $result = null): string
    {
        Yii::$app->response->headers->set('Cache-Control', 'no-store, private');
        Yii::$app->response->headers->set('Referrer-Policy', 'no-referrer');
        return $this->render('import', [
            'model' => $model,
            'report' => $report,
            'token' => $token,
            'result' => $result,
        ]);
    }

    public function actionIndex(): string
    {
        $this->checkAccess('resident.index');

        $visibility = Yii::$app->request->get('visibility', 'active');
        if (!in_array($visibility, ['active', 'deleted', 'all'], true)) {
            throw new \yii\web\BadRequestHttpException();
        }
        if ($visibility !== 'active') {
            $this->checkAccess('resident.viewDeleted');
        }
        $searchModel = new ResidentSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $visibility);

        $options = $this->referenceOptions();
        return $this->render('index', [
            'options' => $options,
            'visibility' => $visibility,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Resident model.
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
            $this->checkAccess('resident.viewDeleted');
            $model = $this->findDeletedModel($id);
            $this->checkAccess('resident.viewDeleted', $model);
        } else {
            $model = $this->findModel($id);
        }
        $this->checkAccess('resident.view', $model);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new Resident model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|Response
     * @throws ForbiddenHttpException
     * @throws Exception
     */
    public function actionCreate(): Response|string
    {
        $this->checkAccess('resident.create');

        $model = new Resident();

        if (
            Yii::$app->request->isPost &&
            $model->loadSafely(Yii::$app->request->post()) &&
            $model->saveSafely()
        ) {
            $this->flashSuccess(Yii::t('backend', 'Data saved successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $options = $this->referenceOptions();
        return $this->render('create', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Resident model.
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
        $this->checkAccess('resident.update', $model);

        if (Yii::$app->request->isPost) {
            $input = Yii::$app->request->post($model->formName());
            $version = $this->requireExpectedVersion($model, is_array($input) ? ($input['verlock'] ?? null) : null);
            try {
                if ($model->loadSafely(Yii::$app->request->post()) && $model->saveSafely()) {
                    // Native Yii may skip SQL for a clean instance; check its persisted version.
                    if ((int) $model->verlock === $version
                        && (string) Resident::find()->byId($id)->select('verlock')->scalar() !== (string) $version) {
                        throw new StaleObjectException();
                    }
                    $this->flashSuccess(Yii::t('backend', 'Data updated successfully.'));
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (StaleObjectException $exception) {
                throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
            }
        }

        $options = $this->referenceOptions();
        return $this->render('update', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Resident model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return Response
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionDelete(int $id): Response
    {
        $model = $this->findModel($id);
        $this->checkAccess('resident.delete', $model);
        $this->requireExpectedVersion($model, Yii::$app->request->post('verlock'));
        try {
            $deleted = $model->deleteSafely();
        } catch (StaleObjectException $exception) {
            throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
        }
        if (!$deleted) {
            throw new \yii\web\ConflictHttpException($model->getFirstError('resident_name') ?? Yii::t('common', 'Unable to delete the record.'));
        }

        $this->flashSuccess(Yii::t('backend', 'Data deleted successfully.'));
        return $this->redirect(['index']);
    }

    public function actionRestore(int $id): Response
    {
        $this->checkAccess('resident.viewDeleted');
        $this->checkAccess('resident.restore');
        $model = $this->findDeletedModel($id);
        $this->checkAccess('resident.viewDeleted', $model);
        $this->checkAccess('resident.restore', $model);
        $this->requireExpectedVersion($model, Yii::$app->request->post('verlock'));
        if (!$model->restore()) {
            throw new ConflictHttpException(array_values($model->getFirstErrors())[0]
                ?? Yii::t('common', 'Unable to restore the record. Reload and try again.'));
        }

        $this->flashSuccess(Yii::t('backend', 'Data restored successfully.'));
        return $this->redirect(['index', 'visibility' => 'deleted']);
    }

    private function findDeletedModel(int $id): Resident
    {
        $model = Resident::find()->deleted()->byId($id)->one();
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
        }
        return $model;
    }

    private function referenceOptions(): array
    {
        $options = [];
        $options['religion_id'] = \common\models\Religion::referenceOptions();
        $options['education_id'] = \common\models\Education::referenceOptions();
        $options['occupation_id'] = \common\models\Occupation::referenceOptions();
        $options['income_id'] = \common\models\Income::referenceOptions();
        $options['nationality_id'] = \common\models\Nationality::referenceOptions();
        return $options;
    }

    /**
     * Finds the Resident model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Resident the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel(int $id): Resident    {
        if (($model = Resident::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
