<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use console\components\generator\BaseGenerator;
use console\controllers\GeneratorController;
use Yii;
use yii\console\ExitCode;
use yii\helpers\FileHelper;

class FoundationGeneratorTest extends Unit
{
    public function testCleanTargetGenerationAndCustomBaseCompatibility(): void
    {
        $process = new \Symfony\Component\Process\Process([
            PHP_BINARY,
            Yii::getAlias('@tests/common/_support/cleanGeneratorTarget.php'),
        ], YII_APP_BASE_PATH);
        $process->setTimeout(120);
        $process->run();
        $this->assertSame(0, $process->getExitCode(), $process->getOutput() . $process->getErrorOutput());
        $this->assertStringContainsString('Clean target generation, preservation and custom base compatibility passed.', $process->getOutput());
    }

    public function testTemplatesMatchCurrentFoundation(): void
    {
        $files = (new BaseGenerator())->preview();
        $this->assertCount(5, $files);
        foreach ($files as $file) {
            $this->assertSame(file_get_contents($file->path), $file->content, $file->path);
            $this->assertNotEmpty(token_get_all($file->content, TOKEN_PARSE));
        }
    }

    public function testModelGenerationStopsWhenFoundationIsMissingOrDeclined(): void
    {
        $old = Yii::getAlias('@common');
        $root = sys_get_temp_dir() . '/gii-model-foundation-' . bin2hex(random_bytes(12));
        $this->assertTrue(mkdir($root, 0700));
        Yii::setAlias('@common', $root);
        try {
            $controller = new class('generator', Yii::$app) extends GeneratorController {
                public int $prompts = 0;
                public function confirm($message, $default = false)
                {
                    ++$this->prompts;
                    return false;
                }
            };
            $controller->dryRun = true;
            $this->assertSame(ExitCode::OK, $controller->actionModel('religion'));
            $this->assertSame([], glob($root . '/*'));
            $this->assertSame(0, $controller->prompts);
            $controller->dryRun = false;
            $this->assertSame(ExitCode::UNSPECIFIED_ERROR, $controller->actionModel('religion'));
            $this->assertSame([], glob($root . '/*'));
            $this->assertSame(1, $controller->prompts);
        } finally {
            Yii::setAlias('@common', $old);
            FileHelper::removeDirectory($root);
        }
    }

    public function testCreateOnlyAndUnsafeTargets(): void
    {
        $old = Yii::getAlias('@common');
        $root = sys_get_temp_dir() . '/gii-foundation-' . bin2hex(random_bytes(12));
        $this->assertTrue(mkdir($root, 0700));
        Yii::setAlias('@common', $root);
        try {
            $controller = new class('generator', Yii::$app) extends GeneratorController {
                public bool $approved = false;
                public int $prompts = 0;
                public function confirm($message, $default = false)
                {
                    ++$this->prompts;
                    return $this->approved;
                }
            };
            $controller->dryRun = true;
            $this->assertSame(ExitCode::OK, $controller->actionBase());
            $this->assertSame([], glob($root . '/*'));
            $this->assertSame(0, $controller->prompts);
            $controller->dryRun = false;
            $controller->interactive = false;
            $this->assertSame(ExitCode::UNSPECIFIED_ERROR, $controller->actionBase());
            $this->assertSame([], glob($root . '/*'));
            $controller->interactive = true;
            $this->assertSame(ExitCode::OK, $controller->actionBase());
            $this->assertSame([], glob($root . '/*'));
            $controller->approved = true;
            $this->assertSame(ExitCode::OK, $controller->actionBase());
            $files = (new BaseGenerator())->preview();
            foreach ($files as $file) {
                $this->assertSame($file->content, file_get_contents($file->path));
            }
            $custom = $root . '/base/BaseController.php';
            file_put_contents($custom, '<?php // Custom controller');
            $controller->overwrite = true;
            $prompts = $controller->prompts;
            $this->assertSame(ExitCode::OK, $controller->actionBase());
            $this->assertSame('<?php // Custom controller', file_get_contents($custom));
            $this->assertSame($prompts, $controller->prompts);

            $path = $root . '/base/BaseQuery.php';
            unlink($path);
            mkdir($path);
            $this->assertSame(ExitCode::UNSPECIFIED_ERROR, $controller->actionBase());
            rmdir($path);
            $this->assertTrue(symlink($custom, $path));
            $this->assertSame(ExitCode::UNSPECIFIED_ERROR, $controller->actionBase());
            $this->assertTrue(is_link($path));
            unlink($path);
            FileHelper::removeDirectory($root . '/base');
            $this->assertTrue(symlink($root . '/behaviors', $root . '/base'));
            $this->assertSame(ExitCode::UNSPECIFIED_ERROR, $controller->actionBase());
            $this->assertFileDoesNotExist($root . '/behaviors/BaseQuery.php');
            unlink($root . '/base');
        } finally {
            Yii::setAlias('@common', $old);
            if (is_link($root . '/base')) {
                unlink($root . '/base');
            }
            FileHelper::removeDirectory($root);
        }
    }
}
