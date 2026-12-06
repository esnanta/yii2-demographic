<?php

namespace tests\backend\unit;

use backend\components\ResidentImportBatch;
use Codeception\Test\Unit;

class ResidentImportCleanupTest extends Unit
{
    public function testExpiredAndOrphanBatchesAreRemovedButActiveAndLockedBatchesRemain(): void
    {
        $root = sys_get_temp_dir() . '/resident-cleanup-' . bin2hex(random_bytes(16));
        $this->assertTrue(mkdir($root, 0700));
        $lock = null;
        try {
            foreach (['a', 'b', 'c', 'd', 'e'] as $letter) {
                $dir = $root . '/' . str_repeat($letter, 64);
                $this->assertTrue(mkdir($dir, 0700));
                if ($letter !== 'e') {
                    file_put_contents($dir . '/lock', '');
                    file_put_contents($dir . '/data.xlsx', 'synthetic');
                    if ($letter !== 'd') {
                        file_put_contents($dir . '/ready.json', json_encode([
                            'owner' => 1, 'expires' => time() + ($letter === 'b' ? 900 : -60),
                            'sha256' => str_repeat('0', 64),
                        ]));
                    }
                }
                touch($dir, time() - ResidentImportBatch::TTL - 60);
            }
            $locked = $root . '/' . str_repeat('c', 64);
            $lock = fopen($locked . '/lock', 'r+b');
            $this->assertTrue(flock($lock, LOCK_EX | LOCK_NB));
            $store = new ResidentImportBatch($root);
            $this->assertSame(3, $store->cleanup());
            $this->assertDirectoryExists($locked);
            $this->assertDirectoryExists($root . '/' . str_repeat('b', 64));
            fclose($lock);
            $lock = null;
            $this->assertSame(1, $store->cleanup());
            $this->assertDirectoryDoesNotExist($locked);
        } finally {
            if (is_resource($lock)) {
                fclose($lock);
            }
            foreach (new \FilesystemIterator($root) as $dir) {
                foreach (new \FilesystemIterator($dir->getPathname()) as $file) {
                    unlink($file->getPathname());
                }
                rmdir($dir->getPathname());
            }
            rmdir($root);
        }
    }
}
