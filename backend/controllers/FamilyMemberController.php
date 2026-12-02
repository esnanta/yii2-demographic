<?php

namespace backend\controllers;

use Yii;
use common\models\FamilyMember;
use backend\models\search\FamilyMemberSearch;
use common\base\BaseController;
use yii\db\Exception;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * FamilyMemberController implements the CRUD actions for the FamilyMember model.
 */
class FamilyMemberController extends BaseController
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
     * Lists all FamilyMember models.
     * @return string
     * @throws ForbiddenHttpException
     */
    public function actionIndex(): string
    {
        $this->checkAccess('familyMember.index');

        $searchModel = new FamilyMemberSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $options = [];
        $options['family_id'] = \yii\helpers\ArrayHelper::map(\common\models\Family::find()->orderBy(['family_register_number' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'family_register_number');
        $options['resident_id'] = \yii\helpers\ArrayHelper::map(\common\models\Resident::find()->orderBy(['resident_name' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'resident_name');
        return $this->render('index', [
            'options' => $options,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single FamilyMember model.
     * @param int $id ID
     * @return string
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionView(int $id): string
    {
        $model = $this->findModel($id);
        $this->checkAccess('familyMember.view', $model);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new FamilyMember model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|Response
     * @throws ForbiddenHttpException
     * @throws Exception
     */
    public function actionCreate(): Response|string
    {
        $this->checkAccess('familyMember.create');

        $model = new FamilyMember();

        if (
            Yii::$app->request->isPost &&
            $model->loadSafely(Yii::$app->request->post()) &&
            $model->saveSafely()
        ) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $options = [];
        $options['family_id'] = \yii\helpers\ArrayHelper::map(\common\models\Family::find()->orderBy(['family_register_number' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'family_register_number');
        $options['resident_id'] = \yii\helpers\ArrayHelper::map(\common\models\Resident::find()->orderBy(['resident_name' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'resident_name');
        return $this->render('create', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing FamilyMember model.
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
        $this->checkAccess('familyMember.update', $model);

        if (
            Yii::$app->request->isPost &&
            $model->loadSafely(Yii::$app->request->post()) &&
            $model->saveSafely()
        ) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $options = [];
        $options['family_id'] = \yii\helpers\ArrayHelper::map(\common\models\Family::find()->orderBy(['family_register_number' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'family_register_number');
        $options['resident_id'] = \yii\helpers\ArrayHelper::map(\common\models\Resident::find()->orderBy(['resident_name' => SORT_ASC, 'id' => SORT_ASC])->all(), 'id', 'resident_name');
        return $this->render('update', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing FamilyMember model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return Response
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionDelete(int $id): Response
    {
        $model = $this->findModel($id);
        $this->checkAccess('familyMember.delete', $model);
        if (!$model->deleteSafely()) {
            throw new \yii\web\ConflictHttpException(Yii::t('common', 'Unable to delete the record.'));
        }

        return $this->redirect(['index']);
    }

    /**
     * Finds the FamilyMember model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return FamilyMember the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel(int $id): FamilyMember    {
        if (($model = FamilyMember::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
