<?php
echo "<?php\n";
?>

namespace <?= $modelNamespace ?>;

use <?= $modelNamespace ?>\base\<?= $className ?> as Base<?= $className ?>;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class <?= $className ?> extends Base<?= $className . "\n" ?>
{
}
