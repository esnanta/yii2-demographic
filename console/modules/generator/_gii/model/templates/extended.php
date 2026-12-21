<?php
echo "<?php\n";
?>

namespace common\models;

use common\models\base\<?= $className ?> as Base<?= $className ?>;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class <?= $className ?> extends Base<?= $className . "\n" ?>
{
}
