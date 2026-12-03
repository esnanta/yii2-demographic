<?php

namespace backend\controllers;

use Yii;
use common\models\Family;
use backend\models\search\FamilySearch;
use common\base\BaseController;
use yii\db\Exception;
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
                    'reference-search' => ['get'],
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

        $searchModel = new FamilySearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $options = $this->referenceOptions($searchModel);
        return $this->render('index', [
            'options' => $options,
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
        $model = $this->findModel($id);
        $this->checkAccess('family.view', $model);

        $members = null;
        if (Yii::$app->user->can('familyMember.index')) {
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

        if (
            Yii::$app->request->isPost &&
            $model->loadSafely(Yii::$app->request->post()) &&
            $this->saveFamily($model)
        ) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $options = $this->referenceOptions($model, true);
        return $this->render('update', [
            'options' => $options,
            'model' => $model,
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
        if (!$model->deleteSafely()) {
            $errors = $model->getFirstErrors();
            throw new \yii\web\ConflictHttpException($errors === [] ? Yii::t('common', 'Unable to delete the record.') : reset($errors));
        }

        return $this->redirect(['index']);
    }

    private function saveFamily(Family $model): bool
    {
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
