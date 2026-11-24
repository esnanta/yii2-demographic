<?php

namespace console\controllers;

use yii\console\Controller;
use yii\console\ExitCode;
use yii\db\Connection;
use yii\helpers\Console;

class DbController extends Controller
{
    /**
     * Create a database from the configured DSN.
     *
     * @param string $target demographic|test
     * @return int
     */
    public function actionCreate($target = 'demographic')
    {
        try {
            $config = $this->resolveTarget($target);
            $dbName = $this->extractDatabaseName($config['dsn']);

            if ($dbName === null) {
                Console::error('Database name was not found in the configured DSN.');
                return ExitCode::CONFIG;
            }

            $connection = $this->buildAdminConnection($config);

            try {
                $exists = (bool) $connection->createCommand(
                    'SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = :name',
                    [':name' => $dbName]
                )->queryScalar();

                if ($exists) {
                    $this->stdout("Database already exists [{$dbName}]" . PHP_EOL, Console::FG_YELLOW);
                    return ExitCode::OK;
                }

                $this->assertSafeIdentifier($dbName);

                $sql = sprintf(
                    'CREATE DATABASE %s CHARACTER SET %s',
                    $connection->quoteTableName($dbName),
                    $config['charset']
                );

                $connection->createCommand($sql)->execute();
                $this->stdout("Database created [{$dbName}]" . PHP_EOL, Console::FG_GREEN);
            } finally {
                $connection->close();
            }
        } catch (\Throwable $e) {
            Console::error('Failed to create database: ' . $e->getMessage());
            return ExitCode::UNSPECIFIED_ERROR;
        }

        return ExitCode::OK;
    }

    /**
     * @param string $target
     * @return array{dsn:string,username:?string,password:?string,charset:string}
     */
    private function resolveTarget($target)
    {
        $target = strtolower((string) $target);

        if ($target === 'demographic') {
            return [
                'dsn' => (string) env('DB_DSN'),
                'username' => env('DB_USERNAME'),
                'password' => env('DB_PASSWORD'),
                'charset' => (string) env('DB_CHARSET', 'utf8mb4'),
            ];
        }

        if ($target === 'test') {
            return [
                'dsn' => (string) env('TEST_DB_DSN'),
                'username' => env('TEST_DB_USERNAME', env('DB_USERNAME')),
                'password' => env('TEST_DB_PASSWORD', env('DB_PASSWORD')),
                'charset' => (string) env('DB_CHARSET', 'utf8mb4'),
            ];
        }

        throw new \InvalidArgumentException('Invalid target. Allowed values: demographic, test.');
    }

    /**
     * @param array{dsn:string,username:?string,password:?string,charset:string} $config
     */
    private function buildAdminConnection(array $config)
    {
        if (stripos($config['dsn'], 'mysql:') !== 0) {
            throw new \RuntimeException('This command currently supports MySQL DSNs only.');
        }

        return new Connection([
            'dsn' => $this->removeDatabaseNameFromDsn($config['dsn']),
            'username' => $config['username'],
            'password' => $config['password'],
            'charset' => $config['charset'],
        ]);
    }

    /**
     * @param string $dsn
     * @return string|null
     */
    private function extractDatabaseName($dsn)
    {
        if (preg_match('/(?:^|;)dbname=([^;]+)/', $dsn, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }

    /**
     * @param string $dsn
     * @return string
     */
    private function removeDatabaseNameFromDsn($dsn)
    {
        $dsn = preg_replace('/(^|;)dbname=[^;]+;?/', '$1', $dsn);
        $dsn = preg_replace('/;;+/', ';', (string) $dsn);

        return rtrim((string) $dsn, ';');
    }

    /**
     * @param string $name
     */
    private function assertSafeIdentifier($name)
    {
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $name)) {
            throw new \InvalidArgumentException("Unsafe database name: {$name}");
        }
    }
}
