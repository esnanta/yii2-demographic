<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use console\modules\generator\components\GeneratedFiles;
use console\modules\generator\components\ReferenceCrudGenerator;
use console\modules\generator\controllers\GeneratorController;
use ReflectionMethod;
use Yii;
use yii\console\ExitCode;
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
        $protected = $this->root . '/Protected.php';
        file_put_contents($generated, "<?php\n/**\n * Generated schema model for sample.\n */\n");
        file_put_contents($manual, '<?php // Application-owned');

        $protectedContent = "<?php\n/**\n * Generated schema model for sample.\n * @generator-preserve\n */\n";
        file_put_contents($protected, $protectedContent);

        $planner = new GeneratedFiles($this->root);
        $files = [
            $generated => "<?php\n/**\n * Generated schema model for sample.\n */\n// Updated generated content\n",
            $manual => '<?php // Must not replace',
            $protected => '<?php // Must preserve marker',
        ];
        $plan = $planner->plan($files, true);

        $this->assertSame('replace', $plan[$generated]['operation']);
        $this->assertSame('preserved', $plan[$manual]['operation']);
        $forcePlan = $planner->plan($files, true, true);
        $this->assertSame($plan, $forcePlan);
        $planner->write($forcePlan);
        $this->assertSame($protectedContent, file_get_contents($protected));
        $this->assertSame($files[$generated], file_get_contents($generated));
        $this->assertSame('<?php // Application-owned', file_get_contents($manual));
        $this->assertSame('unchanged', $planner->plan($files, true)[$generated]['operation']);
    }

    public function testApplicationOwnedFilesArePreservedDuringPartialGeneration(): void
    {
        $existing = [
            'models/Sample.php',
            'models/query/SampleQuery.php',
            'search/SampleSearch.php',
            'controllers/SampleController.php',
            'views/sample/_form.php',
            'views/sample/index.php',
        ];
        $missing = ['views/sample/_search.php', 'views/sample/update.php'];
        $files = [];
        $custom = "<?php\n/**\n * Generated schema model for sample.\n */\n// Customized\n";
        foreach ($existing as $name) {
            $path = $this->root . '/' . $name;
            FileHelper::createDirectory(dirname($path));
            file_put_contents($path, $custom);
            $files[$path] = '<?php // Generated ' . $name;
        }
        foreach ($missing as $name) {
            $files[$this->root . '/' . $name] = '<?php // Generated ' . $name;
        }

        $planner = new GeneratedFiles($this->root);
        $plan = $planner->plan($files, false);
        foreach ($existing as $name) {
            $path = $this->root . '/' . $name;
            $this->assertSame('preserved', $plan[$path]['operation']);
            $this->assertSame($custom, file_get_contents($path));
        }
        foreach ($missing as $name) {
            $path = $this->root . '/' . $name;
            $this->assertSame('create', $plan[$path]['operation']);
            $this->assertFileDoesNotExist($path);
        }

        $planner->write($plan);
        foreach ($existing as $name) {
            $this->assertSame($custom, file_get_contents($this->root . '/' . $name));
        }
        $nextPlan = $planner->plan($files, false);
        foreach ($missing as $name) {
            $path = $this->root . '/' . $name;
            $this->assertSame($files[$path], file_get_contents($path));
            $this->assertSame('unchanged', $nextPlan[$path]['operation']);
        }
        $this->assertNotContains('create', array_column($nextPlan, 'operation'));
        $this->assertNotContains('replace', array_column($nextPlan, 'operation'));

        $residual = $this->root . '/views/sample/custom.php';
        file_put_contents($residual, $custom);
        $create = $this->root . '/views/sample/create.php';
        $files[$create] = '<?php // Generated create view';
        $forcePlan = $planner->plan($files, false, true);
        foreach ($existing as $name) {
            $this->assertSame('overwrite', $forcePlan[$this->root . '/' . $name]['operation']);
        }
        $this->assertSame('create', $forcePlan[$create]['operation']);
        $planner->write($forcePlan);
        foreach ($files as $path => $content) {
            $this->assertSame($content, file_get_contents($path));
        }
        $this->assertSame($custom, file_get_contents($residual));
        $repeat = $planner->plan($files, false, true);
        $this->assertSame(['unchanged'], array_values(array_unique(array_column($repeat, 'operation'))));
    }

    public function testCrudDryRunReportsMissingViewAlongsideCustomForm(): void
    {
        $form = $this->root . '/_form.php';
        $update = $this->root . '/update.php';
        $custom = '<?php // Custom form';
        file_put_contents($form, $custom);
        $controller = new class ('generator', Yii::$app) extends GeneratorController {
            public string $output = '';
            public string $diagnostics = '';

            public function stdout($string)
            {
                $this->output .= $string;
                return strlen($string);
            }

            public function stderr($string)
            {
                $this->diagnostics .= $string;
                return strlen($string);
            }
        };
        $controller->dryRun = true;
        $controller->showCode = true;

        // Exercise the command planner without requiring a database or rendering application files.
        $generate = new ReflectionMethod(GeneratorController::class, 'generate');
        $previousRoot = Yii::getAlias('@base');
        Yii::setAlias('@base', $this->root);
        try {
            $groups = static fn (): array => [
                ReferenceCrudGenerator::RESOURCE_PREFIX . 'Sample' => [
                    $form => '<?php // Generated form',
                    $update => '<?php // Generated update',
                ],
                'Search support' => [dirname($form) . '/DateRange.php' => '<?php // Generated helper'],
            ];
            $support = $this->root . '/DateRange.php';
            file_put_contents($support, '<?php // Custom helper');

            $this->assertSame(ExitCode::OK, $generate->invoke($controller, $groups));
            $this->assertStringContainsString('[SKIP] _form.php', $controller->output);
            $this->assertStringContainsString('[CREATE] update.php', $controller->output);
            $this->assertStringContainsString('<?php // Generated update', $controller->output);
            $this->assertStringContainsString('_form.php', $controller->diagnostics);

            $controller->force = true;
            $controller->output = '';
            $controller->diagnostics = '';
            $this->assertSame(ExitCode::OK, $generate->invoke($controller, $groups));
            $this->assertStringContainsString('[OVERWRITE] _form.php', $controller->output);
            $this->assertStringContainsString('[CREATE] update.php', $controller->output);
            $this->assertStringContainsString('[SKIP] DateRange.php', $controller->output);
            $this->assertStringContainsString('<?php // Generated form', $controller->output);
            $this->assertStringContainsString('Existing customizations will be lost.', $controller->diagnostics);
        } finally {
            Yii::setAlias('@base', $previousRoot);
        }

        $this->assertFileDoesNotExist($update);
        $this->assertSame($custom, file_get_contents($form));
        $this->assertSame('<?php // Custom helper', file_get_contents($support));
    }

    public function testFileCreatedAfterPreviewIsPreserved(): void
    {
        $view = $this->root . '/index.php';
        $planner = new GeneratedFiles($this->root);
        $plan = $planner->plan([$view => '<?php // Generated view'], false);
        file_put_contents($view, '<?php // New application view');

        try {
            $planner->write($plan);
            $this->fail('Expected a changed-target error.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Generator target changed after preview: index.php', $exception->getMessage());
        }

        $this->assertSame('<?php // New application view', file_get_contents($view));
    }
}
