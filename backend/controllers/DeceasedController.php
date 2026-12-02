<?php

namespace backend\controllers;

use Yii;
use common\models\Deceased;
use backend\models\search\DeceasedSearch;
use common\base\BaseController;
use yii\db\Exception;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * DeceasedController implements the CRUD actions for the Deceased model.
 */
class DeceasedController extends BaseController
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
     * Lists all Deceased models.
     * @return string
     * @throws ForbiddenHttpException
     */
    public function actionIndex(): string
    {
        $this->checkAccess('deceased.index');

        $searchModel = new DeceasedSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $options = [];
        $options['resident_id'] = \yii\helpers\ArrayHelper::map(\common\models\Resident::find()->orderBy(['resident_name' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'resident_name');
        return $this->render('index', [
            'options' => $options,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Deceased model.
     * @param int $id ID
     * @return string
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionView(int $id): string
    {
        $model = $this->findModel($id);
        $this->checkAccess('deceased.view', $model);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new Deceased model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|Response
     * @throws ForbiddenHttpException
     * @throws Exception
     */
    public function actionCreate(): Response|string
    {
        $this->checkAccess('deceased.create');

        $model = new Deceased();

        if (
            $model->loadSafely(Yii::$app->request->post()) &&
            $model->saveSafely()
        ) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $options = [];
        $options['resident_id'] = \yii\helpers\ArrayHelper::map(\common\models\Resident::find()->orderBy(['resident_name' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'resident_name');
        return $this->render('create', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Deceased model.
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
        $this->checkAccess('deceased.update', $model);

        if (
            $model->loadSafely(Yii::$app->request->post()) &&
            $model->saveSafely()
        ) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $options = [];
        $options['resident_id'] = \yii\helpers\ArrayHelper::map(\common\models\Resident::find()->orderBy(['resident_name' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'resident_name');
        return $this->render('update', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Deceased model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return Response
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionDelete(int $id): Response
    {
        $model = $this->findModel($id);
        $this->checkAccess('deceased.delete', $model);
        if (!$model->deleteSafely()) {
            throw new \yii\web\ConflictHttpException(Yii::t('common', 'Unable to delete the record.'));
        }

        return $this->redirect(['index']);
    }

    /**
     * Finds the Deceased model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Deceased the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel(int $id): Deceased    {
        if (($model = Deceased::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
