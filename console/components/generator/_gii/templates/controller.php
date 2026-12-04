<?php
/**
 * This is the template for generating a CRUD controller class file.
 */

use yii\db\ActiveRecordInterface;
use yii\helpers\StringHelper;


/**
 * @var yii\web\View $this
 * @var yii\gii\generators\crud\Generator $generator
 */

$controllerClass = StringHelper::basename($generator->controllerClass);
$modelClass = StringHelper::basename($generator->modelClass);
$searchModelClass = StringHelper::basename($generator->searchModelClass);
if ($modelClass === $searchModelClass) {
    $searchModelAlias = $searchModelClass . 'Search';
}

/* @var $class ActiveRecordInterface */
$class = $generator->modelClass;
$pks = $class::primaryKey();
$urlParams = $generator->generateUrlParams();
$actionParams = $generator->generateActionParams();
$actionParamComments = $generator->generateActionParamComments();
$permissionPrefix = lcfirst($modelClass);
$optionsCode = $generator->referenceOptionsCode();
$baseControllerClass = ltrim((string) $generator->baseControllerClass, '\\');

if (
    $baseControllerClass === ''
    || $baseControllerClass === 'yii\\web\\Controller'
    || $baseControllerClass === 'Controller'
) {
    $baseControllerClass = 'common\\base\\BaseController';
}

$tableSchema = $class::getTableSchema();
$phpTypeMap = [
    'integer' => 'int',
    'boolean' => 'bool',
    'double' => 'float',
    'string' => 'string',
];
$typedActionParams = $actionParams;

if ($actionParams !== '') {
    $actionParamList = array_map('trim', explode(',', $actionParams));

    foreach ($actionParamList as $index => $actionParam) {
        $pk = $pks[$index] ?? null;
        $column = $pk !== null ? ($tableSchema->columns[$pk] ?? null) : null;
        $phpType = $column !== null ? ($phpTypeMap[$column->phpType] ?? null) : null;

        if ($phpType !== null) {
            $actionParamList[$index] = $phpType . ' ' . $actionParam;
        }
    }

    $typedActionParams = implode(', ', $actionParamList);
}

echo "<?php\n";
?>

namespace <?php echo StringHelper::dirname(ltrim($generator->controllerClass, '\\')) ?>;

use Yii;
use <?php echo ltrim($generator->modelClass, '\\') ?>;
<?php if (!empty($generator->searchModelClass)): ?>
use <?php echo ltrim($generator->searchModelClass, '\\') . (isset($searchModelAlias) ? " as $searchModelAlias" : "") ?>;
<?php else: ?>
use yii\data\ActiveDataProvider;
<?php endif; ?>
use <?php echo $baseControllerClass ?>;
use yii\db\Exception;
use yii\db\StaleObjectException;
use yii\validators\NumberValidator;
use yii\web\BadRequestHttpException;
use yii\web\ConflictHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * <?php echo $controllerClass ?> implements the CRUD actions for the <?php echo $modelClass ?> model.
 */
class <?php echo $controllerClass ?> extends <?php echo StringHelper::basename($baseControllerClass) . "\n" ?>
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
     * Lists all <?php echo $modelClass ?> models.
     * @return string
     * @throws ForbiddenHttpException
     */
    public function actionIndex(): string
    {
        $this->checkAccess('<?php echo $permissionPrefix ?>.index');

<?php if (!empty($generator->searchModelClass)): ?>
        $searchModel = new <?php echo isset($searchModelAlias) ? $searchModelAlias : $searchModelClass ?>();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        <?= $optionsCode . "\n" ?>
        return $this->render('index', [
            'options' => $options,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
<?php else: ?>
        $dataProvider = new ActiveDataProvider([
            'query' => <?php echo $modelClass ?>::find(),
        ]);

        <?= $optionsCode . "\n" ?>
        return $this->render('index', [
            'options' => $options,
            'dataProvider' => $dataProvider,
        ]);
<?php endif; ?>
    }

    /**
     * Displays a single <?php echo $modelClass ?> model.
     * <?php echo implode("\n     * ", $actionParamComments) . "\n" ?>
     * @return string
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionView(<?php echo $typedActionParams ?>): string
    {
        $model = $this->findModel(<?php echo $actionParams ?>);
        $this->checkAccess('<?php echo $permissionPrefix ?>.view', $model);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new <?php echo $modelClass ?> model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|Response
     * @throws ForbiddenHttpException
     * @throws Exception
     */
    public function actionCreate(): Response|string
    {
        $this->checkAccess('<?php echo $permissionPrefix ?>.create');

        $model = new <?php echo $modelClass ?>();

        if (
            Yii::$app->request->isPost &&
            $model->loadSafely(Yii::$app->request->post()) &&
            $model->saveSafely()
        ) {
            return $this->redirect(['view', <?php echo $urlParams ?>]);
        }

        <?= $optionsCode . "\n" ?>
        return $this->render('create', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing <?php echo $modelClass ?> model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * <?php echo implode("\n     * ", $actionParamComments) . "\n" ?>
     * @return Response|string
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     * @throws Exception
     */
    public function actionUpdate(<?php echo $typedActionParams ?>): Response|string
    {
        $model = $this->findModel(<?php echo $actionParams ?>);
        $this->checkAccess('<?php echo $permissionPrefix ?>.update', $model);

        if (Yii::$app->request->isPost) {
            $input = Yii::$app->request->post($model->formName());
            $version = $this->requireExpectedVersion($model, is_array($input) ? ($input['verlock'] ?? null) : null);
            try {
                if ($model->loadSafely(Yii::$app->request->post()) && $model->saveSafely()) {
                    // Native Yii may skip SQL for clean instances. Check the persisted version in that case.
                    if ((int) $model->verlock === $version &&
                        (string) $model::find()->byId($model->getPrimaryKey())->select('verlock')->scalar() !== (string) $version) {
                        throw new StaleObjectException();
                    }
                    return $this->redirect(['view', <?php echo $urlParams ?>]);
                }
            } catch (StaleObjectException $e) {
                throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
            }
        }

        <?= $optionsCode . "\n" ?>
        return $this->render('update', [
            'options' => $options,
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing <?php echo $modelClass ?> model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * <?php echo implode("\n     * ", $actionParamComments) . "\n" ?>
     * @return Response
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionDelete(<?php echo $typedActionParams ?>): Response
    {
        $model = $this->findModel(<?php echo $actionParams ?>);
        $this->checkAccess('<?php echo $permissionPrefix ?>.delete', $model);
        $this->requireExpectedVersion($model, Yii::$app->request->post('verlock'));
        try {
            $deleted = $model->deleteSafely();
        } catch (StaleObjectException $e) {
            throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
        }
        if (!$deleted) {
            $errors = $model->getFirstErrors();
            throw new \yii\web\ConflictHttpException(
                $errors === []
                    ? Yii::t('common', 'Unable to delete the record.')
                    : reset($errors)
            );
        }

        return $this->redirect(['index']);
    }


    /** Validate the submitted version before loading editable attributes or mutating state. */
    private function requireExpectedVersion(<?php echo $modelClass ?> $model, $value): int
    {
        $validator = new NumberValidator(['integerOnly' => true, 'min' => 0, 'max' => 2147483647]);
        if (!(is_int($value) || is_string($value)) || !$validator->validate($value)) {
            throw new BadRequestHttpException(Yii::t('common', 'Invalid record version. Reload the page.'));
        }
        if ((int) $value !== (int) $model->verlock) {
            throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
        }
        return (int) $value;
    }

    /**
     * Finds the <?php echo $modelClass ?> model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * <?php echo implode("\n     * ", $actionParamComments) . "\n" ?>
     * @return <?php echo $modelClass ?> the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel(<?php echo $typedActionParams ?>): <?php echo $modelClass ?>
    {
<?php
if (count($pks) === 1) {
    $condition = '$id';
} else {
    $condition = [];
    foreach ($pks as $pk) {
        $condition[] = "'$pk' => \$$pk";
    }
    $condition = '[' . implode(', ', $condition) . ']';
}
?>
        if (($model = <?php echo $modelClass ?>::findOne(<?php echo $condition ?>)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
