<?php

namespace console\modules\generator\components;

use RuntimeException;
use yii\helpers\FileHelper;

/** Plans changes inside a checkout and keeps application-owned files create-only. */
final class GeneratedFiles
{
    private string $root;

    public function __construct(string $root)
    {
        $resolved = realpath($root);
        if ($resolved === false || !is_dir($resolved)) {
            throw new RuntimeException('Invalid generator root directory.');
        }
        $this->root = $resolved . DIRECTORY_SEPARATOR;
    }

    public function plan(array $files, bool $allowReplacement): array
    {
        $planned = [];
        foreach ($files as $path => $content) {
            $before = $this->read($path);
            $operation = match (true) {
                $before === null => 'create',
                $content === $before => 'unchanged',
                $allowReplacement && !str_contains($before, '@generator-preserve') => 'replace',
                default => 'preserved',
            };
            $planned[$path] = ['operation' => $operation, 'before' => $before, 'content' => $content];
        }
        return $planned;
    }

    /** Plan one transaction resource together so protected actions never get incompatible forms. */
    public function planTransaction(
        array $files,
        bool $overwrite,
        bool $viewsOnly,
        bool $preserve,
        ?string $reviewedHash
    ): array {
        $plan = $this->plan($files, false);
        if ($preserve) {
            return array_map(static fn (array $item) => ['operation' => 'preserved'] + $item, $plan);
        }

        $targets = [];
        $blocked = false;
        foreach ($plan as $path => $item) {
            $relative = $this->relative($path);
            $view = str_starts_with($relative, 'backend/views/');
            if (!$view && !str_starts_with($relative, 'backend/controllers/')) {
                continue;
            }
            $targets[$path] = $item['before'];
            if ($item['operation'] !== 'preserved') {
                continue;
            }
            if (str_contains($item['before'], '@generator-preserve') || !$view && !$overwrite) {
                $blocked = true;
            }
        }

        // Only the exact reviewed legacy bundle can relinquish its original preserve markers.
        if ($blocked && $overwrite && $reviewedHash !== null && !in_array(null, $targets, true)) {
            ksort($targets);
            $digest = hash_init('sha256');
            foreach ($targets as $before) {
                hash_update($digest, hash('sha256', $before, true));
            }
            $blocked = !hash_equals($reviewedHash, hash_final($digest));
        }

        foreach (array_keys($targets) as $path) {
            if ($plan[$path]['operation'] === 'unchanged') {
                continue;
            }
            if ($blocked) {
                $plan[$path]['operation'] = 'preserved';
            } elseif ($overwrite || ($viewsOnly && str_starts_with($this->relative($path), 'backend/views/'))) {
                $plan[$path]['operation'] = $targets[$path] === null ? 'create' : 'replace';
            }
        }
        return $plan;
    }

    public function relative(string $path): string
    {
        return substr($path, strlen($this->root));
    }

    /** Write only the reviewed changes if the file group still matches the preview. */
    public function write(array $planned): void
    {
        $changes = array_filter($planned, static fn (array $item): bool => in_array($item['operation'], ['create', 'replace'], true));
        foreach ($changes as $path => $item) {
            if ($this->read($path) !== $item['before']) {
                throw new RuntimeException('Generator target changed after preview: ' . $this->relative($path));
            }
        }
        foreach ($changes as $path => $item) {
            FileHelper::createDirectory(dirname($path));
            $this->writeFile($path, $item);
        }
    }

    private function writeFile(string $path, array $item): void
    {
        $relative = $this->relative($path);
        $temp = tempnam(dirname($path), '.generator-');
        if ($temp === false) {
            throw new RuntimeException("Cannot prepare $relative.");
        }
        try {
            $content = $item['content'];
            if (file_put_contents($temp, $content) !== strlen($content)) {
                throw new RuntimeException("Cannot prepare $relative.");
            }
            if ($this->read($path) !== $item['before']) {
                throw new RuntimeException("Generator target changed after preview: $relative");
            }
            $create = $item['operation'] === 'create';
            $mode = $create ? (0666 & ~umask()) : (fileperms($path) & 0777);
            // A hard link publishes a fully written file and fails if the target already exists.
            if (!chmod($temp, $mode) || !($create ? link($temp, $path) : rename($temp, $path))) {
                throw new RuntimeException("Cannot write $relative.");
            }
        } finally {
            if (is_file($temp)) {
                unlink($temp);
            }
        }
    }

    private function read(string $path): ?string
    {
        if (!str_starts_with($path, $this->root)) {
            throw new RuntimeException('Generator path is outside the checkout.');
        }
        $parts = explode(DIRECTORY_SEPARATOR, $this->relative($path));
        $current = rtrim($this->root, DIRECTORY_SEPARATOR);
        foreach ($parts as $index => $part) {
            if (!preg_match('/^[a-zA-Z0-9_-]+(?:\.php)?$/D', $part)) {
                throw new RuntimeException('Invalid generator target path.');
            }
            $current .= DIRECTORY_SEPARATOR . $part;
            clearstatcache(true, $current);
            if (is_link($current) || (file_exists($current)
                && ($index === count($parts) - 1 ? !is_file($current) : !is_dir($current)))) {
                throw new RuntimeException('Unsafe generator target: ' . $this->relative($path));
            }
        }
        if (!is_file($path)) {
            return null;
        }
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Cannot read ' . $this->relative($path));
        }
        return $contents;
    }
}
