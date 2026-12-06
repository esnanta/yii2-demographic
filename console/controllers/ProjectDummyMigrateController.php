<?php

namespace console\controllers;

use Yii;
use yii\console\controllers\MigrateController;
use yii\console\ExitCode;
use yii\db\Connection;
use yii\db\Query;

/** Manages dummy migrations and resets demographic transactions in disposable databases. */
class ProjectDummyMigrateController extends MigrateController
{
    private const TABLES = [
        'deceased', 'marriage', 'resident_disability', 'family_member', 'family', 'resident',
    ];
    private const HISTORY = '{{%system_project_dummy_migration}}';

    public function actionReset(): int
    {
        if ((!YII_ENV_DEV && !YII_ENV_TEST) || !$this->interactive) {
            $this->stderr("Reset requires a development/test environment and interactive confirmation.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $db = Yii::$app->db;
        try {
            if ($this->db !== $db || $this->migrationTable !== self::HISTORY) {
                throw new \RuntimeException('Reset requires the configured dummy migration stream.');
            }
            $database = $this->verifyTarget($db);
            $tables = $this->resetTables($db);
            $this->stdout("Database: {$database}\n");
            $this->stdout("All active and deleted demographic transaction records will be permanently removed.\n");
            foreach ($tables as $table) {
                $count = (new Query())->from($table)->count('*', $db);
                $this->stdout($db->schema->getRawTableName($table) . ": {$count}\n");
            }
            $this->stdout("Stop application writes and back up the disposable database before continuing.\n");
            if ($this->prompt('Type RESET ' . $database . ' to confirm') !== 'RESET ' . $database) {
                $this->stdout("Reset cancelled.\n");
                return ExitCode::OK;
            }

            $db->transaction(function (Connection $db) use ($tables): void {
                foreach ($tables as $table) {
                    $condition = $table === self::HISTORY ? ['<>', 'version', 'm000000_000000_base'] : '';
                    $db->createCommand()->delete($table, $condition)->execute();
                }
            });
            $this->stdout("Demographic data reset completed. Dummy migrations can be applied again.\n");
            return ExitCode::OK;
        } catch (\Throwable $exception) {
            $this->stderr("Reset failed or its outcome is uncertain. Inspect the database before retrying.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    private function verifyTarget(Connection $db): string
    {
        $expected = (string) env(YII_ENV_TEST ? 'TEST_DB_DSN' : 'DB_DSN');
        if ($expected === '' || $db->dsn !== $expected || $db->driverName !== 'mysql'
            || !preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', $expected, $matches)) {
            throw new \RuntimeException('Unexpected database connection.');
        }
        if (YII_ENV_TEST && (!preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', (string) env('DB_DSN'), $development)
            || strcasecmp($matches[1], $development[1]) === 0)) {
            throw new \RuntimeException('Test database must be separate.');
        }
        $actual = $db->createCommand('SELECT DATABASE()')->queryScalar();
        if ($actual !== $matches[1] || $db->getTransaction() !== null) {
            throw new \RuntimeException('Unexpected database or transaction.');
        }
        return $actual;
    }

    private function resetTables(Connection $db): array
    {
        $tables = array_map(static fn (string $name): string => '{{%' . $name . '}}', self::TABLES);
        if ($db->schema->getTableSchema(self::HISTORY, true) !== null) {
            $tables[] = self::HISTORY;
        }
        foreach ($tables as $table) {
            $engine = $db->createCommand(
                'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table',
                [':table' => $db->schema->getRawTableName($table)]
            )->queryScalar();
            if (strtolower((string) $engine) !== 'innodb') {
                throw new \RuntimeException('All reset tables must be InnoDB.');
            }
        }
        return $tables;
    }
}
