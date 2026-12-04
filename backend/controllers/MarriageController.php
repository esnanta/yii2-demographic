<?php

namespace backend\controllers;

use Yii;
use common\models\Marriage;
use backend\models\search\MarriageSearch;
use backend\models\MarriageDivorceForm;
use common\base\BaseController;
use yii\db\Exception;
use yii\db\StaleObjectException;
use yii\web\ConflictHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * MarriageController implements the CRUD actions for the Marriage model.
 */
class MarriageController extends BaseController
{

    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'divorce' => ['get', 'head', 'post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Marriage models.
     * @return string
     * @throws ForbiddenHttpException
     */
    public function actionIndex(): string
    {
        $this->checkAccess('marriage.index');

        $searchModel = new MarriageSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $options = $this->referenceOptions($searchModel);
        return $this->render('index', [
            'options' => $options,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Marriage model.
     * @param int $id ID
     * @return string
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionView(int $id): string
    {
        $model = $this->findModel($id);
        $this->checkAccess('marriage.view', $model);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new Marriage model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|Response
     * @throws ForbiddenHttpException
     * @throws Exception
     */
    public function actionCreate(): Response|string
    {
        $this->checkAccess('marriage.create');

        $model = new Marriage();

        if (
            Yii::$app->request->isPost &&
            $model->loadSafely(Yii::$app->request->post()) &&
            $this->saveMarriage($model)
        ) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $options = $this->referenceOptions($model);
        return $this->render('create', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Marriage model.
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
        $this->checkAccess('marriage.update', $model);

        if (Yii::$app->request->isPost) {
            $input = Yii::$app->request->post($model->formName());
            $version = $this->requireExpectedVersion($model, is_array($input) ? ($input['verlock'] ?? null) : null);
            try {
                if ($model->loadSafely(Yii::$app->request->post()) && $this->saveMarriage($model)) {
                    if ((int) $model->verlock === $version
                        && (string) Marriage::find()->byId($id)->select('verlock')->scalar() !== (string) $version) {
                        throw new StaleObjectException();
                    }
                    return $this->redirect(['view', 'id' => $model->id]);
                }
                // Marriage also reports stale locked sources through its existing boolean contract.
                if ((string) Marriage::find()->byId($id)->select('verlock')->scalar() !== (string) $version) {
                    throw new StaleObjectException();
                }
            } catch (StaleObjectException $exception) {
                throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
            }
        }

        // Keep the validation messages, but render protected fields from the loaded history.
        foreach (array_diff($model->safeAttributes(), $model->editableHistoryAttributes()) as $attribute) {
            $model->setAttribute($attribute, $model->getOldAttribute($attribute));
        }
        // ActiveField and reference selectors must not render malformed array values.
        foreach ($model->editableHistoryAttributes() as $attribute) {
            $value = $model->getAttribute($attribute);
            if ($value !== null && !is_string($value) && !is_int($value)) {
                $model->setAttribute($attribute, $model->getOldAttribute($attribute));
            }
        }

        $options = $this->referenceOptions($model);
        return $this->render('update', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /** Record a divorce through the dedicated domain operation. */
    public function actionDivorce(int $id): Response|string
    {
        $model = $this->findModel($id);
        $this->checkAccess('marriage.update', $model);
        $this->checkAccess('marriage.view', $model);

        if (Yii::$app->request->isPost) {
            $input = Yii::$app->request->post('MarriageDivorceForm');
            $this->requireExpectedVersion($model, is_array($input) ? ($input['verlock'] ?? null) : null);
        }

        if (!$model->canDivorce()) {
            throw new \yii\web\ConflictHttpException(Yii::t('common', 'Only a confirmed marriage without a recorded divorce can be divorced.'));
        }

        $form = new MarriageDivorceForm(['divorce_date' => date('Y-m-d')]);
        if (Yii::$app->request->isPost) {
            // Do not accept the GET default when the POST omits the date.
            $form->divorce_date = null;
            $form->load(Yii::$app->request->post());
            if ($form->validate()) {
                try {
                    if ($model->divorce($form->divorce_date)) {
                        Yii::$app->session->setFlash('success', Yii::t('common', 'Divorce successfully recorded.'));
                        return $this->redirect(['view', 'id' => $model->id]);
                    }
                    if ((string) Marriage::find()->byId($id)->select('verlock')->scalar() !== (string) $model->verlock) {
                        throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
                    }
                    foreach ($model->getFirstErrors() as $message) {
                        $form->addError('divorce_date', $message);
                    }
                    if (!$form->hasErrors()) {
                        $form->addError('divorce_date', Yii::t('common', 'Unable to record the divorce. Reload and try again.'));
                    }
                } catch (StaleObjectException $exception) {
                    throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
                } catch (Exception $exception) {
                    if (!in_array((int) ($exception->errorInfo[1] ?? 0), [1205, 1213], true)) {
                        throw $exception;
                    }
                    Yii::warning('Marriage divorce lock conflict.', __METHOD__);
                    $form->addError('divorce_date', Yii::t('common', 'The record is being changed by another operation. Reload and try again.'));
                }
            }
        }

        return $this->render('divorce', [
            'model' => $model,
            'formModel' => $form,
        ]);
    }

    /**
     * Deletes an existing Marriage model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return Response
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionDelete(int $id): Response
    {
        $model = $this->findModel($id);
        $this->checkAccess('marriage.delete', $model);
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

        return $this->redirect(['index']);
    }

    private function saveMarriage(Marriage $model): bool
    {
        try {
            if ($model->saveSafely()) {
                return true;
            }
            if (!$model->hasErrors()) {
                $model->addError('marriage_date', Yii::t('common', 'Unable to save the marriage record. Reload and try again.'));
            }
            return false;
        } catch (\yii\db\Exception $exception) {
            // Only handle transient database concurrency errors; other failures remain visible.
            if (!in_array((int) ($exception->errorInfo[1] ?? 0), [1205, 1213], true)) {
                throw $exception;
            }
            Yii::warning($exception::class . ': marriage write concurrency conflict', __METHOD__);
            $model->addError('marriage_date', Yii::t('common', 'The record is being changed by another operation. Reload and try again.'));
            return false;
        }
    }

    private function referenceOptions(Marriage $model): array
    {
        return [
            'groom_id' => Yii::$app->user->can('resident.index') ? \common\models\Resident::selectedReferenceOptions($model->groom_id) : [],
            'bride_id' => Yii::$app->user->can('resident.index') ? \common\models\Resident::selectedReferenceOptions($model->bride_id) : [],
        ];
    }

    /**
     * Finds the Marriage model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Marriage the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel(int $id): Marriage    {
        if (($model = Marriage::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
