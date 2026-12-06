<?php

namespace tests\backend\unit;

use backend\models\ResidentImportForm;
use Codeception\Test\Unit;
use Symfony\Component\DomCrawler\Crawler;
use Yii;

class ResidentImportPreviewTest extends Unit
{
    public function testPreviewIsLimitedAndConfirmationPrecedesRows(): void
    {
        $rows = [];
        for ($number = 1; $number <= 30; $number++) {
            $rows[] = ['number' => $number, 'excelRow' => $number + 2, 'attributes' => [
                'identity_number' => str_pad((string) $number, 16, '0', STR_PAD_LEFT),
                'resident_name' => 'Synthetic preview ' . $number,
                'sex_code' => 1,
                'birth_date' => '2000-01-01',
                'notes' => 'Private note excluded from preview',
            ]];
        }
        $previous = Yii::$app->controller;
        $request = Yii::$app->request;
        $previousKey = $request->cookieValidationKey;
        $assetManager = Yii::$app->assetManager;
        $assetPath = sys_get_temp_dir() . '/resident-preview-assets-' . bin2hex(random_bytes(16));
        $this->assertTrue(mkdir($assetPath, 0700));
        $view = Yii::$app->view;
        $previousBundles = $view->assetBundles;
        try {
            Yii::$app->set('assetManager', new \yii\web\AssetManager([
                'basePath' => $assetPath,
                'baseUrl' => '/test-assets',
                'bundles' => $assetManager->bundles,
            ]));
            $view->setAssetManager(Yii::$app->assetManager);
            $view->assetBundles = [];
            $request->cookieValidationKey = bin2hex(random_bytes(32));
            Yii::$app->controller = new \backend\controllers\ResidentController('resident', Yii::$app);
            $html = Yii::$app->view->renderFile(Yii::getAlias('@backend/views/resident/import.php'), [
                'model' => new ResidentImportForm(),
                'report' => ['rows' => $rows, 'total' => 30, 'valid' => 30, 'invalid' => 0, 'errors' => []],
                'token' => str_repeat('a', 64),
                'result' => null,
            ]);
        } finally {
            Yii::$app->controller = $previous;
            $request->cookieValidationKey = $previousKey;
            Yii::$app->set('assetManager', $assetManager);
            $view->setAssetManager($assetManager);
            $view->assetBundles = $previousBundles;
            \yii\helpers\FileHelper::removeDirectory($assetPath);
        }
        $page = new Crawler($html);
        $table = $page->filter('.resident-import-preview');
        $this->assertCount(5, $table->filter('thead th'));
        $this->assertSame('No', $table->filter('thead th')->first()->text());
        $this->assertCount(10, $table->filter('tbody tr'));
        $this->assertSame('1', $table->filter('tbody tr')->first()->filter('td')->first()->text());
        $this->assertSame('10', $table->filter('tbody tr')->last()->filter('td')->first()->text());
        $this->assertStringNotContainsString('Synthetic preview 11', $html);
        $this->assertStringNotContainsString('Private note excluded from preview', $html);
        $this->assertStringContainsString('Showing 10 of 30 validated residents', $html);
        $this->assertLessThan(strpos($html, 'resident-import-preview'), strpos($html, 'Confirm Import'));
        $this->assertCount(2, $page->filter('input[name="token"]'));
        $this->assertCount(0, $page->filter('.resident-import-preview input'));
        $this->assertCount(1, $page->filter('#resident-import-confirm button[data-import-confirm]'));
        $this->assertCount(1, $page->filter('#resident-import-progress.d-none[role="status"]'));
        $this->assertCount(1, $page->filter('#resident-import-progress .progress-bar-animated'));
    }
}
