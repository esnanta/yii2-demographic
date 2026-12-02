<?php

namespace backend\controllers;

use Yii;
use common\models\Resident;
use backend\models\search\ResidentSearch;
use common\base\BaseController;
use yii\db\Exception;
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
                ],
            ],
        ];
    }

    /**
     * Lists all Resident models.
     * @return string
     * @throws ForbiddenHttpException
     */
    public function actionIndex(): string
    {
        $this->checkAccess('resident.index');

        $searchModel = new ResidentSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $options = [];
        $options['religion_id'] = \yii\helpers\ArrayHelper::map(\common\models\Religion::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['education_id'] = \yii\helpers\ArrayHelper::map(\common\models\Education::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['occupation_id'] = \yii\helpers\ArrayHelper::map(\common\models\Occupation::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['nationality_id'] = \yii\helpers\ArrayHelper::map(\common\models\Nationality::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        return $this->render('index', [
            'options' => $options,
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
        $model = $this->findModel($id);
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
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $options = [];
        $options['religion_id'] = \yii\helpers\ArrayHelper::map(\common\models\Religion::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['education_id'] = \yii\helpers\ArrayHelper::map(\common\models\Education::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['occupation_id'] = \yii\helpers\ArrayHelper::map(\common\models\Occupation::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['nationality_id'] = \yii\helpers\ArrayHelper::map(\common\models\Nationality::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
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

        if (
            Yii::$app->request->isPost &&
            $model->loadSafely(Yii::$app->request->post()) &&
            $model->saveSafely()
        ) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $options = [];
        $options['religion_id'] = \yii\helpers\ArrayHelper::map(\common\models\Religion::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['education_id'] = \yii\helpers\ArrayHelper::map(\common\models\Education::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['occupation_id'] = \yii\helpers\ArrayHelper::map(\common\models\Occupation::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
        $options['nationality_id'] = \yii\helpers\ArrayHelper::map(\common\models\Nationality::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'title');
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
        if (!$model->deleteSafely()) {
            throw new \yii\web\ConflictHttpException(Yii::t('common', 'Unable to delete the record.'));
        }

        return $this->redirect(['index']);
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
