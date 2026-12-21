<?php
echo "<?php\n";
?>

namespace <?= $modelNamespace ?>\query;

use <?= $queryBaseClass ?>;

/**
 * Query scopes for the <?= $className ?> model.
 */
class <?= $queryClassName ?> extends <?= \yii\helpers\StringHelper::basename($queryBaseClass) . "\n" ?>
{
}
