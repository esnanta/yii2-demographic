<?php

namespace backend\components;

use Yii;

/** Private, single-use, operator-owned workbook batches on one shared filesystem. */
final class ResidentImportBatch
{
    public const TTL = 1800;
    private const CLEANUP_LIMIT = 50;
    private string $root;

    public function __construct(?string $root = null)
    {
        $this->root = $root ?? Yii::getAlias('@backend/runtime/resident-import');
    }

    /** Copy first, then validate that exact private copy. No token for invalid data. */
    public function prepare(string $source, int $owner): array
    {
        $this->ensureRoot();
        $this->cleanup();
        $token = bin2hex(random_bytes(32));
        $dir = $this->root . '/' . $token;
        if (!mkdir($dir, 0700)) {
            throw new \RuntimeException('Unable to allocate import batch.');
        }
        $lock = null;
        $keep = false;
        try {
            $lock = fopen($dir . '/lock', 'x+b');
            if ($lock === false || !flock($lock, LOCK_EX)) {
                throw new \RuntimeException('Unable to lock import batch.');
            }
            if (!chmod($dir . '/lock', 0600)) {
                throw new \RuntimeException('Unable to protect batch lock.');
            }
            $input = fopen($source, 'rb');
            if ($input === false) {
                throw new \RuntimeException('Unable to read upload.');
            }
            try {
                $output = fopen($dir . '/data.xlsx', 'xb');
                if ($output === false) {
                    throw new \RuntimeException('Unable to store upload.');
                }
                try {
                    if (!chmod($dir . '/data.xlsx', 0600)) {
                        throw new \RuntimeException('Unable to protect upload.');
                    }
                    $bytes = stream_copy_to_stream($input, $output, ResidentImportTemplate::MAX_FILE_BYTES + 1);
                    if ($bytes === false || $bytes > ResidentImportTemplate::MAX_FILE_BYTES) {
                        throw new \RuntimeException('Invalid upload size.');
                    }
                } finally {
                    fclose($output);
                }
            } finally {
                fclose($input);
            }
            $report = (new ResidentImportReader())->validate($dir . '/data.xlsx');
            if ($report['errors'] !== []) {
                return ['token' => null, 'report' => $report];
            }
            $hash = hash_file('sha256', $dir . '/data.xlsx');
            if ($hash === false) {
                throw new \RuntimeException('Unable to verify upload.');
            }
            $metadata = json_encode(['owner' => $owner, 'expires' => time() + self::TTL, 'sha256' => $hash], JSON_THROW_ON_ERROR);
            if (file_put_contents($dir . '/ready.json', $metadata) !== strlen($metadata)) {
                throw new \RuntimeException('Unable to store batch metadata.');
            }
            if (!chmod($dir . '/ready.json', 0600)) {
                throw new \RuntimeException('Unable to protect batch metadata.');
            }
            $keep = true;
            return ['token' => $token, 'report' => $report];
        } finally {
            if (!$keep) {
                $this->remove($dir);
            }
            if (is_resource($lock)) {
                fclose($lock);
            }
        }
    }

    /** Claim before persistence: a crash or uncertain commit cannot replay the same token. */
    public function confirm(string $token, int $owner): array
    {
        return $this->withBatch($token, $owner, function (string $dir, array $meta): array {
            $hash = hash_file('sha256', $dir . '/data.xlsx');
            if ($hash === false || !hash_equals($meta['sha256'], $hash)) {
                $this->remove($dir);
                return $this->unavailable();
            }
            // Remove the readiness marker before any DB work. Never restore it on failure.
            if (!unlink($dir . '/ready.json')) {
                return $this->unavailable();
            }
            try {
                return (new ResidentImportPersistence())->import($dir . '/data.xlsx');
            } finally {
                $this->remove($dir);
            }
        });
    }

    public function cancel(string $token, int $owner): bool
    {
        $result = $this->withBatch($token, $owner, function (string $dir): array {
            if (!unlink($dir . '/ready.json')) {
                return $this->unavailable();
            }
            $this->remove($dir);
            return ['success' => true];
        });
        return $result['success'];
    }

    private function withBatch(string $token, int $owner, callable $action): array
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return $this->unavailable();
        }
        $dir = $this->root . '/' . $token;
        if (is_link($this->root) || is_link($dir) || !is_dir($dir) || !is_file($dir . '/lock') || is_link($dir . '/lock')) {
            return $this->unavailable();
        }
        $lock = @fopen($dir . '/lock', 'r+b');
        if ($lock === false) {
            return $this->unavailable();
        }
        try {
            if (!flock($lock, LOCK_EX | LOCK_NB)) {
                return $this->unavailable();
            }
            $meta = $this->metadata($dir);
            if ($meta === null || $meta['owner'] !== $owner) {
                return $this->unavailable();
            }
            if ($meta['expires'] <= time()) {
                $this->remove($dir);
                return $this->unavailable();
            }
            if (!is_file($dir . '/data.xlsx') || is_link($dir . '/data.xlsx')) {
                $this->remove($dir);
                return $this->unavailable();
            }
            return $action($dir, $meta);
        } finally {
            fclose($lock);
        }
    }

    /** Bounded opportunistic cleanup; never remove a batch being processed. */
    public function cleanup(): int
    {
        if (!is_dir($this->root) || is_link($this->root)) {
            return 0;
        }
        $seen = 0;
        $removed = 0;
        foreach (new \FilesystemIterator($this->root, \FilesystemIterator::SKIP_DOTS) as $entry) {
            if (!$entry->isDir() || $entry->isLink() || !preg_match('/\A[a-f0-9]{64}\z/', $entry->getFilename())) {
                continue;
            }
            $dir = $entry->getPathname();
            if ($entry->getMTime() > time() - self::TTL) {
                continue;
            }
            if ($seen++ >= self::CLEANUP_LIMIT) {
                break;
            }
            $lockPath = $dir . '/lock';
            if (is_link($lockPath)) {
                continue;
            }
            $lock = @fopen($lockPath, 'r+b');
            if ($lock === false) {
                // Crash before lock creation: no ready batch can exist.
                if (!file_exists($lockPath) && !file_exists($dir . '/ready.json')) {
                    $this->remove($dir);
                    $removed += (int) !is_dir($dir);
                }
                continue;
            }
            try {
                if (flock($lock, LOCK_EX | LOCK_NB)) {
                    $meta = $this->metadata($dir);
                    if ($meta === null || $meta['expires'] <= time()) {
                        $this->remove($dir);
                        $removed += (int) !is_dir($dir);
                    }
                }
            } finally {
                fclose($lock);
            }
        }
        return $removed;
    }

    private function metadata(string $dir): ?array
    {
        $file = $dir . '/ready.json';
        if (!is_file($file) || is_link($file)) {
            return null;
        }
        $raw = @file_get_contents($file, false, null, 0, 1024);
        $meta = $raw === false ? null : json_decode($raw, true);
        return is_array($meta) && is_int($meta['owner'] ?? null) && is_int($meta['expires'] ?? null)
            && is_string($meta['sha256'] ?? null) && preg_match('/\A[a-f0-9]{64}\z/', $meta['sha256']) ? $meta : null;
    }

    private function ensureRoot(): void
    {
        if (!is_dir($this->root) && !@mkdir($this->root, 0700, true) && !is_dir($this->root)) {
            throw new \RuntimeException('Unable to create private import storage.');
        }
        if (is_link($this->root) || !chmod($this->root, 0700)) {
            throw new \RuntimeException('Invalid private import storage.');
        }
    }

    private function remove(string $dir): void
    {
        foreach (['ready.json', 'data.xlsx', 'lock'] as $file) {
            if (is_file($dir . '/' . $file) || is_link($dir . '/' . $file)) {
                @unlink($dir . '/' . $file);
            }
        }
        @rmdir($dir);
    }

    private function unavailable(): array
    {
        return ['success' => false, 'imported' => 0, 'errors' => [[
            'number' => null, 'excelRow' => null, 'field' => null,
            'message' => Yii::t('backend', 'The import batch is unavailable, expired, changed or already used. Validate a new file.'),
        ]]];
    }
}
