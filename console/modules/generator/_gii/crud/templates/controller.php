<?php
/**
 * This is the template for generating a CRUD controller class file.
 */

use console\modules\generator\_gii\crud\Generator;
use yii\db\ActiveRecordInterface;
use yii\db\Schema;
use yii\helpers\StringHelper;


/**
 * @var yii\web\View $this
 * @var Generator $generator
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
$permissionPrefix = $generator->permissionPrefix();
$versioned = $generator->versionField !== null;
$versionField = var_export($generator->versionField, true);
$lockAttribute = var_export($generator->lockAttribute, true);
$formAttributes = $generator->getFormColumnNames();
$references = $generator->getReferences();
$lookup = $generator->getLookupReferences();
$gridRelations = $generator->getGridRelations();
$gridRelationList = implode(', ', array_map(static fn (string $name): string => var_export($name, true), $gridRelations));
$formReferences = $generator->getOptionsAttributes($formAttributes);
$formReferenceList = implode(', ', array_map(static fn (string $name): string => var_export($name, true), $formReferences));
$indexReferences = $generator->getIndexOptionAttributes();
$indexReferenceList = implode(', ', array_map(static fn (string $name): string => var_export($name, true), $indexReferences));
$viewRelations = array_unique([
    ...$generator->getReferenceRelations($generator->getDisplayColumnNames()),
    ...array_values($generator->getAuditRelations()),
]);
$viewRelationsList = implode(', ', array_map(static fn (string $name): string => var_export($name, true), $viewRelations));
$baseControllerClass = ltrim($generator->baseControllerClass, '\\');
$plainYiiController = $baseControllerClass === yii\web\Controller::class;

$tableSchema = $class::getTableSchema();
$phpTypeMap = [
    'integer' => 'int',
    'boolean' => 'bool',
    'double' => 'float',
    'string' => 'string',
];
$typedActionParams = $actionParams;
$numericStringKeys = [];

if ($actionParams !== '') {
    $actionParamList = array_map('trim', explode(',', $actionParams));

    foreach ($actionParamList as $index => $actionParam) {
        $pk = $pks[$index] ?? null;
        $column = $pk !== null ? ($tableSchema->columns[$pk] ?? null) : null;
        $phpType = $column !== null ? ($phpTypeMap[$column->phpType] ?? null) : null;

        if ($phpType !== null) {
            $actionParamList[$index] = $phpType . ' ' . $actionParam;
            if ($phpType === 'string' && $column->type === Schema::TYPE_BIGINT) {
                $numericStringKeys[] = $actionParam;
            }
        }
    }

    $typedActionParams = implode(', ', $actionParamList);
}

echo "<?php\n";
?>

namespace <?php echo StringHelper::dirname(ltrim($generator->controllerClass, '\\')) ?>;

use Yii;
use <?php echo ltrim($generator->modelClass, '\\') ?>;
use <?php echo ltrim($generator->searchModelClass, '\\') . (isset($searchModelAlias) ? " as $searchModelAlias" : "") ?>;
use <?php echo $baseControllerClass ?>;
use yii\db\Exception;
<?php if ($versioned): ?>
use yii\db\StaleObjectException;
<?php else: ?>
use yii\db\IntegrityException;
<?php endif; ?>
use yii\web\ConflictHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;
<?php if ($lookup !== [] || $numericStringKeys !== []): ?>
use yii\web\BadRequestHttpException;
<?php endif; ?>

/**
 * <?php echo $controllerClass ?> implements the CRUD actions for the <?php echo $modelClass ?> model.
 */
class <?php echo $controllerClass ?> extends <?= StringHelper::basename($baseControllerClass) . "\n" ?>
{
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
<?php if (!$versioned): ?>
                    'index' => ['get', 'head'],
                    'view' => ['get', 'head'],
                    'create' => ['get', 'head', 'post'],
                    'update' => ['get', 'head', 'post'],
<?php endif; ?>
<?php if (!$generator->disableDelete): ?>
                    'delete' => ['post'],
<?php endif; ?>
<?php if ($lookup !== []): ?>
                    'lookup' => ['get'],
<?php endif; ?>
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

        $searchModel = new <?= $searchModelAlias ?? $searchModelClass ?>();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
<?php if ($gridRelations !== []): ?>
        // Existing application-owned search models may predate the relation columns.
        $dataProvider->query->with([<?= $gridRelationList ?>]);
<?php endif; ?>

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
<?php if ($indexReferences !== []): ?>
            'options' => $this->referenceOptions($searchModel, [<?= $indexReferenceList ?>]),
<?php endif; ?>
        ]);
    }

<?php if ($lookup !== []): ?>
    public function actionLookup(string $attribute, string $q = '', int $page = 1): Response
    {
        $this->checkAccess('<?= $permissionPrefix ?>.index');
        [$class, $value, $display, $permission, $scope] = match ($attribute) {
<?php foreach ($lookup as $name => $reference): ?>
            '<?= $name ?>' => [
                <?= '\\' . $reference['model'] ?>::class, '<?= $reference['value'] ?>', '<?= $reference['display'] ?>',
                <?= var_export($reference['permission'], true) ?>, <?= var_export($reference['where'] ?? null, true) ?>,
            ],
<?php endforeach; ?>
            default => throw new NotFoundHttpException(),
        };
        $this->checkAccess($permission);

        $q = trim($q);
        if ($page < 1 || $page > 100 || mb_strlen($q) > 100) {
            throw new BadRequestHttpException();
        }
        if (mb_strlen($q) < 2) {
            return $this->asJson(['results' => [], 'pagination' => ['more' => false]]);
        }

        $pageSize = 20;
        $rows = $class::find()
            ->select(['id' => $value, 'text' => $display])
            ->andWhere($scope ?? [])
            ->andWhere(['like', $display, $q])
            ->orderBy([$display => SORT_ASC, $value => SORT_ASC])
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize + 1)
            ->asArray()
            ->all();

        return $this->asJson([
            'results' => array_slice($rows, 0, $pageSize),
            'pagination' => ['more' => $page < 100 && count($rows) > $pageSize],
        ]);
    }

<?php endif; ?>
    /**
     * Displays a single <?php echo $modelClass ?> model.
     * <?php echo implode("\n     * ", $actionParamComments) . "\n" ?>
     * @return string
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionView(<?php echo $typedActionParams ?>): string
    {
        $this->checkAccess('<?php echo $permissionPrefix ?>.view');
        $model = $this->findModel(<?= $actionParams . ($viewRelations === [] ? '' : ", [$viewRelationsList]") ?>);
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

        if (Yii::$app->request->isPost && <?= $versioned ? '$model->load(Yii::$app->request->post())' : '$this->loadForm($model)' ?>) {
            $saved = $model->save();
            if ($saved) {
                $this->flashSuccess(Yii::t('backend', 'Data saved successfully.'));
                return $this->redirect(['view', <?php echo $urlParams ?>]);
            }
        }

        return $this->render('create', [
            'model' => $model,
<?php if ($formReferences !== []): ?>
            'options' => $this->referenceOptions($model, [<?= $formReferenceList ?>]),
<?php endif; ?>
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
        $this->checkAccess('<?php echo $permissionPrefix ?>.update');
        $model = $this->findModel(<?= $actionParams ?>);
        $this->checkAccess('<?php echo $permissionPrefix ?>.update', $model);

<?php if ($versioned): ?>
        if (Yii::$app->request->isPost) {
            $version = $this->requireExpectedVersion($model, Yii::$app->request->post(<?= $versionField ?>));
            try {
                if (
                    $model->load(Yii::$app->request->post())
                    && $model->save()
                ) {
                    // Native Yii may skip SQL for clean instances. Check the persisted version in that case.
                    if ((int) $model->getAttribute(<?= $lockAttribute ?>) === $version &&
                        (string) $model::find()->andWhere($model->getPrimaryKey(true))->select(<?= $lockAttribute ?>)->scalar() !== (string) $version) {
                        throw new StaleObjectException('The record version has changed.');
                    }
                    if ((int) $model->getAttribute(<?= $lockAttribute ?>) !== $version) {
                        $this->flashSuccess(Yii::t('backend', 'Data updated successfully.'));
                    }
                    return $this->redirect(['view', <?php echo $urlParams ?>]);
                }
                // A domain save may report a stale locked source by returning false.
                if ((string) $model::find()->andWhere($model->getPrimaryKey(true))->select(<?= $lockAttribute ?>)->scalar() !== (string) $version) {
                    throw new StaleObjectException('The record version has changed.');
                }
            } catch (StaleObjectException) {
                throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
            }
        }
<?php else: ?>
        if (Yii::$app->request->isPost && $this->loadForm($model) && $model->save()) {
            $this->flashSuccess(Yii::t('backend', 'Data updated successfully.'));
            return $this->redirect(['view', <?= $urlParams ?>]);
        }
<?php endif; ?>

        return $this->render('update', [
            'model' => $model,
<?php if ($formReferences !== []): ?>
            'options' => $this->referenceOptions($model, [<?= $formReferenceList ?>]),
<?php endif; ?>
        ]);
    }

<?php if (!$generator->disableDelete): ?>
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
        $this->checkAccess('<?php echo $permissionPrefix ?>.delete');
        $model = $this->findModel(<?php echo $actionParams ?>);
        $this->checkAccess('<?php echo $permissionPrefix ?>.delete', $model);
<?php if ($versioned): ?>
        $this->requireExpectedVersion($model, Yii::$app->request->post(<?= $versionField ?>));
<?php endif; ?>
        try {
            $deleted = $model->delete() === 1;
<?php if ($versioned): ?>
        } catch (StaleObjectException) {
            throw new ConflictHttpException(Yii::t('common', 'The record has changed. Reload it before trying again.'));
<?php else: ?>
        } catch (IntegrityException) {
            throw new ConflictHttpException(Yii::t('yii', 'Unable to delete the record.'));
<?php endif; ?>
        }
        if (!$deleted) {
            $errors = $model->getFirstErrors();
            throw new ConflictHttpException(
                $errors === []
                    ? Yii::t('common', 'Unable to delete the record.')
                    : reset($errors)
            );
        }

        $this->flashSuccess(Yii::t('backend', 'Data deleted successfully.'));
        return $this->redirect(['index']);
    }

<?php endif; ?>
    /**
     * Finds the <?php echo $modelClass ?> model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * <?php echo implode("\n     * ", $actionParamComments) . "\n" ?>
     * @return <?php echo $modelClass ?> the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel(<?= $typedActionParams ?><?= $viewRelations !== [] ? ', array $relations = []' : '' ?>): <?= $modelClass . "\n" ?>
    {
<?php foreach ($numericStringKeys as $key): ?>
        if (!preg_match('/^-?[0-9]+$/D', <?= $key ?>)) {
            throw new BadRequestHttpException(Yii::t('yii', 'Invalid primary key.'));
        }
<?php endforeach; ?>
<?php
$parts = [];
foreach ($pks as $pk) {
    $parts[] = "'$pk' => \$$pk";
}
$condition = '[' . implode(', ', $parts) . ']';
?>
        $model = <?= $modelClass ?>::find()->andWhere(<?= $condition ?>)<?= $viewRelations !== [] ? '->with($relations)' : '' ?>->one();
        if ($model !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
<?php if ($references !== []): ?>

    private function referenceOptions(<?= $modelClass ?> $model, array $attributes): array
    {
        $options = [];
        foreach ($attributes as $attribute) {
            $options[$attribute] = match ($attribute) {
<?php foreach ($references as $name => $reference): ?>
<?php if ($reference['mode'] === 'ajax'): ?>
                '<?= $name ?>' => is_scalar($model-><?= $name ?>) && $model-><?= $name ?> !== ''
                    && Yii::$app->user->can('<?= $permissionPrefix ?>.index')
                    && Yii::$app->user->can(<?= var_export($reference['permission'], true) ?>)
                    ? <?= $generator->referenceOptionsCode($name, $reference) . "\n" ?>
                    : [],
<?php else: ?>
<?php if (!$versioned): ?>
                '<?= $name ?>' => Yii::$app->user->can(<?= var_export($reference['permission'], true) ?>)
                    ? <?= $generator->referenceOptionsCode($name, $reference) . "\n" ?>
                    : [],
<?php else: ?>
                '<?= $name ?>' => <?= $generator->referenceOptionsCode($name, $reference) ?>,
<?php endif; ?>
<?php endif; ?>
<?php endforeach; ?>
            };
        }

        return $options;
    }
<?php endif; ?>
<?php if ($plainYiiController): ?>

    protected function checkAccess(string $permission, ?<?= $modelClass ?> $model = null): void
    {
        if (Yii::$app->user->isGuest || !Yii::$app->user->can($permission, $model === null ? [] : ['model' => $model])) {
            throw new ForbiddenHttpException(Yii::t('yii', 'You are not allowed to perform this action.'));
        }
    }
<?php endif; ?>
<?php if (!$versioned): ?>

    private function loadForm(<?= $modelClass ?> $model): bool
    {
        $attributes = [
<?php foreach ($formAttributes as $attribute): ?>
            <?= var_export($attribute, true) ?>,
<?php endforeach; ?>
        ];
        if (!$model->getIsNewRecord()) {
            $attributes = array_diff($attributes, $model::primaryKey());
        }
        if ($attributes === []) {
            return $model->getIsNewRecord();
        }

        $formName = $model->formName();
        $form = $formName === '' ? Yii::$app->request->post() : Yii::$app->request->post($formName);
        if (!is_array($form)) {
            return false;
        }
<?php foreach (array_intersect_key($references, array_flip($formAttributes)) as $attribute => $reference): ?>
        if (!Yii::$app->user->can(<?= var_export($reference['permission'], true) ?>)) {
            unset($form[<?= var_export($attribute, true) ?>]);
        }
<?php endforeach; ?>
        $values = array_intersect_key($form, array_fill_keys($attributes, true));
        if ($values === []) {
            return false;
        }
        $model->setAttributes($values);
        return true;
    }
<?php endif; ?>
<?php if ($plainYiiController): ?>

    protected function flashSuccess(string $message): void
    {
        Yii::$app->session->setFlash('success', $message);
    }
<?php endif; ?>
}
