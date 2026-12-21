<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use console\modules\generator\components\GeneratedFiles;
use yii\helpers\FileHelper;

class GeneratorWritePlanTest extends Unit
{
    private string $root;

    protected function _before(): void
    {
        $this->root = sys_get_temp_dir() . '/generator-plan-' . bin2hex(random_bytes(12));
        FileHelper::createDirectory($this->root);
    }

    protected function _after(): void
    {
        FileHelper::removeDirectory($this->root);
    }

    public function testBaseReplacementRequiresGeneratedOwnership(): void
    {
        $generated = $this->root . '/Generated.php';
        $manual = $this->root . '/Manual.php';
        file_put_contents($generated, "<?php\n/**\n * Generated schema model for sample.\n */\n");
        file_put_contents($manual, '<?php // Application-owned');

        $plan = (new GeneratedFiles($this->root))->plan([
            $generated => '<?php // Updated generated content',
            $manual => '<?php // Must not replace',
        ], true);

        $this->assertSame('replace', $plan[$generated]['operation']);
        $this->assertSame('preserved', $plan[$manual]['operation']);
    }

    public function testCrudPlanPreservesCustomFilesAndSuppressesPartialCreation(): void
    {
        $controller = $this->root . '/SampleController.php';
        $view = $this->root . '/index.php';
        file_put_contents($view, '<?php // Custom view');
        $planner = new GeneratedFiles($this->root);

        $plan = $planner->planCrud([
            $controller => '<?php // Generated controller',
            $view => '<?php // Generated view',
        ], false);

        $this->assertSame('preserved', $plan[$controller]['operation']);
        $this->assertSame('preserved', $plan[$view]['operation']);
        $planner->write($plan);
        $this->assertFileDoesNotExist($controller);
        $this->assertSame('<?php // Custom view', file_get_contents($view));
    }
}
