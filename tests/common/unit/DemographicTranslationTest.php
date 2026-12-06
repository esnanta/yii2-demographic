<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use Yii;

class DemographicTranslationTest extends Unit
{
    public function testDemographicLabelsAndViewMessagesAreTranslated(): void
    {
        $models = [
            'Religion', 'Education', 'Occupation', 'Nationality', 'Income', 'Disability',
            'Province', 'Regency', 'District', 'Village', 'Resident', 'Family',
            'FamilyMember', 'ResidentDisability', 'Marriage', 'Deceased',
        ];
        $catalogues = [];
        foreach (['common', 'backend'] as $category) {
            $catalogues[$category] = require Yii::getAlias('@common/messages/id/' . $category . '.php');
        }

        $paths = [];
        foreach ($models as $model) {
            $paths[] = Yii::getAlias('@common/models/base/' . $model . '.php');
            $paths[] = Yii::getAlias('@common/models/' . $model . '.php');
            $paths[] = Yii::getAlias('@backend/controllers/' . $model . 'Controller.php');
            $paths[] = Yii::getAlias('@backend/models/search/' . $model . 'Search.php');
            $directory = Yii::getAlias('@backend/views/' . \yii\helpers\Inflector::camel2id($model));
            foreach (glob($directory . '/*.php') as $path) {
                $paths[] = $path;
            }
        }

        // Check literal project messages; dynamic keys and framework messages are separate contracts.
        foreach ($paths as $path) {
            $this->assertFileExists($path);
            preg_match_all("/Yii::t\\(\\s*'(common|backend)'\\s*,\\s*'([^'\\\\\\\\]+)'/", file_get_contents($path), $matches, PREG_SET_ORDER);
            foreach ($matches as [, $category, $message]) {
                $this->assertNotEmpty($catalogues[$category][$message] ?? null, $path . ': ' . $message);
            }
        }
    }

    public function testCrudSuccessMessages(): void
    {
        foreach ([
            'Data saved successfully.' => 'Data berhasil disimpan.',
            'Data updated successfully.' => 'Data berhasil diubah.',
            'Data deleted successfully.' => 'Data berhasil dihapus.',
            'Data restored successfully.' => 'Data berhasil dipulihkan.',
        ] as $message => $expected) {
            $this->assertSame($expected, Yii::t('backend', $message, [], 'id'));
            $this->assertSame($message, Yii::t('backend', $message, [], 'en-US'));
        }
    }

    public function testBackendNavigationLabels(): void
    {
        foreach ([
            'Family Group' => 'Famili',
            'Family Heads' => 'Kepala Keluarga',
            'Family Members' => 'Anggota Keluarga',
            'Back to Frontend' => 'Kembali ke Frontend',
            'Families' => 'Keluarga',
        ] as $message => $expected) {
            $this->assertSame($expected, Yii::t('backend', $message, [], 'id'));
            $this->assertSame($message, Yii::t('backend', $message, [], 'en-US'));
        }
    }

    public function testBusinessTerminologyAndActionFormatting(): void
    {
        $this->assertSame('Kematian', Yii::t('backend', 'Deceased', [], 'id'));
        $this->assertSame('Meninggal', Yii::t('common', 'Deceased', [], 'id'));
        $this->assertSame('Perkawinan', Yii::t('backend', 'Marriage', [], 'id'));
        $this->assertSame('Status Perkawinan', Yii::t('common', 'Marital Status', [], 'id'));
        $this->assertSame('NIK', Yii::t('common', 'Identity Number', [], 'id'));
        $this->assertSame('Ubah', Yii::t('backend', 'Update', [], 'id'));
        $this->assertSame('Ubah', Yii::t('frontend', 'Update', [], 'id'));
        $this->assertSame('Ubah Penduduk:', Yii::t('backend', 'Update {modelClass}: ', ['modelClass' => 'Penduduk'], 'id'));
        $this->assertSame('Nomor Kartu Keluarga', Yii::t('common', 'Family Register Number', [], 'id'));
        foreach (['id' => 'Tambah Penduduk', 'en-US' => 'Create Resident'] as $language => $expected) {
            $this->assertSame($expected, Yii::t('backend', 'Create {modelClass}', [
                'modelClass' => Yii::t('backend', 'Resident', [], $language),
            ], $language));
        }
    }
}
