<?php

namespace backend\controllers;

use Yii;
use common\models\Birth;
use backend\models\search\BirthSearch;
use common\base\BaseController;
use yii\db\Exception;
use yii\db\StaleObjectException;
use yii\web\ConflictHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * BirthController implements the CRUD actions for the Birth model.
 */
class BirthController extends BaseController
{
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                ],
            ],
        ];
    }

    /**
     * Lists all Birth models.
     * @return string
     * @throws ForbiddenHttpException
     */
    public function actionIndex(): string
    {
        $this->checkAccess('birth.index');

        $searchModel = new BirthSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        $dataProvider->query->with(['family', 'familyMember.resident', 'familyMember.family', 'resident', 'mother', 'father', 'informant']);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'options' => $this->referenceOptions($searchModel),
        ]);
    }

    /**
     * Displays a single Birth model.
     * @param int $id ID
     * @return string
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionView(int $id): string
    {
        $this->checkAccess('birth.view');
        $model = $this->findModel($id);
        $this->checkAccess('birth.view', $model);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new Birth model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|Response
     * @throws ForbiddenHttpException
     * @throws Exception
     */
    public function actionCreate(): Response|string
    {
        $this->checkAccess('birth.create');

        $model = new Birth();

        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post())) {
            $saved = $model->save();
            if ($saved) {
                $this->flashSuccess(Yii::t('backend', 'Data saved successfully.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'options' => $this->referenceOptions($model),
        ]);
    }

    /**
     * Updates an existing Birth model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return Response|string
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     * @throws Exception
     */
    public function actionUpdate(int $id): Response|string
    {
        $this->checkAccess('birth.update');
        $model = $this->findModel($id);
        $this->checkAccess('birth.update', $model);

        if (Yii::$app->request->isPost) {
            $version = $this->requireExpectedVersion($model, Yii::$app->request->post('verlock'));
            try {
                if (
                    $model->load(Yii::$app->request->post())
                    && $model->save()
                ) {
                    // Native Yii may skip SQL for clean instances. Check the persisted version in that case.
                    if ((int) $model->verlock === $version &&
                        (string) $model::find()->byId($model->getPrimaryKey())->select('verlock')->scalar() !== (string) $version) {
                        throw new StaleObjectException('The record version has changed.');
                    }
                    if ((int) $model->verlock !== $version) {
                        $this->flashSuccess(Yii::t('backend', 'Data updated successfully.'));
                    }
                    return $this->redirect(['view', 'id' => $model->id]);
                }
                // A domain save may report a stale locked source by returning false.
                if ((string) $model::find()->byId($model->getPrimaryKey())->select('verlock')->scalar() !== (string) $version) {
                    throw new StaleObjectException('The record version has changed.');
                }
            } catch (StaleObjectException) {
                throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
            }
        }

        return $this->render('update', [
            'model' => $model,
            'options' => $this->referenceOptions($model),
        ]);
    }

    private function referenceOptions(Birth $model): array
    {
        $options = [];
        foreach (['resident_id', 'mother_id', 'father_id', 'informant_id'] as $attribute) {
            $options[$attribute] = \backend\components\SelectedReferenceOptions::forAttribute(
                $model, $attribute, Yii::$app->user->can('resident.index'),
                [\common\models\Resident::class, 'selectedReferenceOptions']
            );
        }
        $options['family_id'] = \backend\components\SelectedReferenceOptions::forAttribute(
            $model, 'family_id', Yii::$app->user->can('family.index'),
            [\common\models\Family::class, 'selectedReferenceOptions']
        );
        $options['family_member_id'] = \backend\components\SelectedReferenceOptions::forAttribute(
            $model, 'family_member_id',
            Yii::$app->user->can('familyMember.index') && Yii::$app->user->can('resident.index') && Yii::$app->user->can('family.index'),
            [\common\models\FamilyMember::class, 'selectedReferenceOptions']
        );
        return $options;
    }

    /**
     * Finds the Birth model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Birth the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel(int $id): Birth
    {
        $model = Birth::find()->andWhere(['id' => $id])
            ->with(['family', 'familyMember.resident', 'familyMember.family', 'resident', 'mother', 'father', 'informant'])->one();
        if ($model !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
