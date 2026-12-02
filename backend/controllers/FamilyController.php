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
                ],
            ],
        ];
    }

    /**
     * Lists all Family models.
     * @return string
     * @throws ForbiddenHttpException
     */
    public function actionIndex(): string
    {
        $this->checkAccess('family.index');

        $searchModel = new FamilySearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $options = [];
        $options['head_id'] = \yii\helpers\ArrayHelper::map(\common\models\Resident::find()->orderBy(['resident_name' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'resident_name');
        $options['province_id'] = \yii\helpers\ArrayHelper::map(\common\models\Province::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['regency_id'] = \yii\helpers\ArrayHelper::map(\common\models\Regency::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['district_id'] = \yii\helpers\ArrayHelper::map(\common\models\District::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['village_id'] = \yii\helpers\ArrayHelper::map(\common\models\Village::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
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

        return $this->render('view', [
            'model' => $model,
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
            $model->saveSafely()
        ) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $options = [];
        $options['head_id'] = \yii\helpers\ArrayHelper::map(\common\models\Resident::find()->orderBy(['resident_name' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'resident_name');
        $options['province_id'] = \yii\helpers\ArrayHelper::map(\common\models\Province::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['regency_id'] = \yii\helpers\ArrayHelper::map(\common\models\Regency::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['district_id'] = \yii\helpers\ArrayHelper::map(\common\models\District::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['village_id'] = \yii\helpers\ArrayHelper::map(\common\models\Village::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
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
            $model->saveSafely()
        ) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $options = [];
        $options['head_id'] = \yii\helpers\ArrayHelper::map(\common\models\Resident::find()->orderBy(['resident_name' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'resident_name');
        $options['province_id'] = \yii\helpers\ArrayHelper::map(\common\models\Province::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['regency_id'] = \yii\helpers\ArrayHelper::map(\common\models\Regency::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['district_id'] = \yii\helpers\ArrayHelper::map(\common\models\District::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['village_id'] = \yii\helpers\ArrayHelper::map(\common\models\Village::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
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
            throw new \yii\web\ConflictHttpException(Yii::t('common', 'Unable to delete the record.'));
        }

        return $this->redirect(['index']);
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
