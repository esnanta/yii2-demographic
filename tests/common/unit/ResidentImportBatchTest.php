<?php

namespace tests\common\unit;

use backend\components\ResidentImportBatch;
use backend\components\ResidentImportTemplate;
use Codeception\Test\Unit;
use common\models\Religion;
use common\models\Resident;
use common\models\User;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yii;
use yii\db\Connection;

class ResidentImportBatchTest extends Unit
{
    private string $root;
    private string $prefix;
    private Connection $original;
    private Connection $db;
    private Connection $other;
    private ?User $previousIdentity = null;
    private bool $setupVerified = false;
    private ?int $actorId = null;

    protected function _before(): void
    {
        $this->original = Resident::getDb();
        $test = (string) env('TEST_DB_DSN');
        $development = (string) env('DB_DSN');
        $this->assertSame($test, $this->original->dsn);
        $this->assertSame(1, preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', $test, $testMatch));
        $this->assertSame(1, preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', $development, $devMatch));
        $this->assertNotSame(strtolower($testMatch[1]), strtolower($devMatch[1]));
        $this->prefix = 'Import test ' . bin2hex(random_bytes(8));
        $this->root = sys_get_temp_dir() . '/resident-batch-test-' . bin2hex(random_bytes(16));
        $attributes = $this->original->attributes;
        // Persistent PDO connections can reuse the same server session in one process.
        $attributes[\PDO::ATTR_PERSISTENT] = false;
        $config = [
            'dsn' => $test, 'username' => $this->original->username,
            'password' => $this->original->password, 'charset' => $this->original->charset,
            'tablePrefix' => $this->original->tablePrefix, 'attributes' => $attributes,
            'enableQueryCache' => false,
        ];
        $this->db = new Connection($config);
        $this->other = new Connection($config);
        foreach ([$this->db, $this->other] as $connection) {
            $connection->open();
            $this->assertSame($testMatch[1], $connection->createCommand('SELECT DATABASE()')->queryScalar());
            $connection->createCommand('SET SESSION innodb_lock_wait_timeout = 1')->execute();
        }
        // Read session identity directly from PDO, bypassing command/query caching.
        $this->assertNotSame($this->db->pdo, $this->other->pdo, 'PDO objects must be independent.');
        $firstId = $this->db->pdo->query('SELECT CONNECTION_ID()')->fetchColumn();
        $secondId = $this->other->pdo->query('SELECT CONNECTION_ID()')->fetchColumn();
        $this->assertNotFalse($firstId);
        $this->assertNotFalse($secondId);
        $this->assertNotSame((string) $firstId, (string) $secondId, 'MySQL sessions must be independent.');
        foreach ([$this->db, $this->other] as $connection) {
            $this->assertFalse($connection->pdo->inTransaction(), 'Automatic test transactions must be disabled.');
            $this->assertNull($connection->getTransaction());
        }
        foreach ([Resident::class, Religion::class] as $class) {
            $engine = $this->db->createCommand(
                'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table',
                [':table' => $this->db->schema->getRawTableName($class::tableName())]
            )->queryScalar();
            $this->assertSame('innodb', strtolower((string) $engine));
        }
        $this->previousIdentity = Yii::$app->user->getIdentity();
        Yii::$app->set('db', $this->db);
        Yii::$app->user->setIdentity(null);
        $this->setupVerified = true;
    }

    protected function _after(): void
    {
        try {
            if (isset($this->other)) {
                $this->other->getTransaction()?->rollBack();
                $this->other->close();
            }
            if (isset($this->db)) {
                $this->db->getTransaction()?->rollBack();
                Yii::$app->set('db', $this->db);
                if ($this->setupVerified) {
                    Resident::deleteAll(['like', 'resident_name', $this->prefix . ' %', false]);
                    Religion::deleteAll(['title' => $this->prefix . ' religion']);
                    if ($this->actorId !== null) {
                        User::deleteAll(['id' => $this->actorId]);
                    }
                }
                $this->db->close();
            }
        } finally {
            if (isset($this->original)) {
                Yii::$app->set('db', $this->original);
                if ($this->setupVerified) {
                    Yii::$app->user->setIdentity($this->previousIdentity);
                }
            }
            if (isset($this->root) && is_dir($this->root)) {
                foreach (new \FilesystemIterator($this->root) as $dir) {
                    foreach (new \FilesystemIterator($dir->getPathname()) as $file) {
                        unlink($file->getPathname());
                    }
                    rmdir($dir->getPathname());
                }
                rmdir($this->root);
            }
        }
    }

    private function prepare(array $rows, int $owner = 1): array
    {
        $book = (new ResidentImportTemplate())->build([]);
        $file = tempnam(sys_get_temp_dir(), 'resident-batch-');
        $this->assertNotFalse($file);
        try {
            $sheet = $book->getActiveSheet();
            foreach ($rows as $index => $row) {
                $number = $index + 2;
                $sheet->setCellValueExplicit('B' . $number, $this->prefix . ' ' . $row[0], DataType::TYPE_STRING);
                if (isset($row[1])) {
                    $sheet->setCellValueExplicit('A' . $number, $row[1], DataType::TYPE_STRING);
                }
                if (isset($row[2])) {
                    $sheet->setCellValue('G' . $number, (string) $row[2]);
                }
            }
            (new Xlsx($book))->save($file);
            return (new ResidentImportBatch($this->root))->prepare($file, $owner);
        } finally {
            $book->disconnectWorksheets();
            unlink($file);
        }
    }

    private function countRows(?Connection $connection = null): int
    {
        return (int) Resident::find()->withDeleted()->andWhere(['like', 'resident_name', $this->prefix . ' %', false])->count('*', $connection);
    }

    public function testPrivateOwnershipTamperingExpiryAndSingleUse(): void
    {
        $store = new ResidentImportBatch($this->root);
        $prepared = $this->prepare([['valid']]);
        $token = $prepared['token'];
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        $dir = $this->root . '/' . $token;
        $this->assertSame(0700, fileperms($dir) & 0777);
        $this->assertSame(0600, fileperms($dir . '/data.xlsx') & 0777);
        $this->assertSame(0, $this->countRows());
        $this->assertFalse($store->confirm($token, 2)['success']);
        $this->assertFalse($store->cancel($token, 2));
        $this->assertFalse($store->confirm('../invalid', 1)['success']);
        $lock = fopen($dir . '/lock', 'r+b');
        $this->assertTrue(flock($lock, LOCK_EX | LOCK_NB));
        try {
            $this->assertFalse($store->confirm($token, 1)['success']);
            $this->assertSame(0, $this->countRows());
        } finally {
            fclose($lock);
        }
        $this->assertTrue($store->confirm($token, 1)['success']);
        $this->assertFalse($store->confirm($token, 1)['success']);
        $this->assertSame(1, $this->countRows($this->other));
        $this->assertDirectoryDoesNotExist($dir);

        $token = $this->prepare([['tampered']])['token'];
        file_put_contents($this->root . '/' . $token . '/data.xlsx', 'changed');
        $this->assertFalse($store->confirm($token, 1)['success']);
        $this->assertDirectoryDoesNotExist($this->root . '/' . $token);

        $token = $this->prepare([['expired']])['token'];
        $dir = $this->root . '/' . $token;
        $meta = json_decode(file_get_contents($dir . '/ready.json'), true);
        $meta['expires'] = time() - 1;
        file_put_contents($dir . '/ready.json', json_encode($meta));
        $this->assertFalse($store->confirm($token, 1)['success']);
        $this->assertDirectoryDoesNotExist($dir);
        $token = $this->prepare([['cancelled']])['token'];
        $this->assertTrue($store->cancel($token, 1));
        $this->assertFalse($store->confirm($token, 1)['success']);
        $this->assertSame(1, $this->countRows());
    }

    public function testSuccessfulMaximumBatchAuditAndVisibility(): void
    {
        // Insert a test-owned identity without signup notifications or unrelated fixtures.
        $username = 'import_' . bin2hex(random_bytes(8));
        $this->db->createCommand()->insert(User::tableName(), [
            'username' => $username,
            'email' => $username . '@example.invalid',
            'auth_key' => bin2hex(random_bytes(16)),
            'access_token' => bin2hex(random_bytes(20)),
            'password_hash' => Yii::$app->security->generatePasswordHash(bin2hex(random_bytes(16))),
            'status' => User::STATUS_ACTIVE,
            'created_at' => time(),
            'updated_at' => time(),
        ])->execute();
        $this->actorId = (int) $this->db->getLastInsertID();
        $actor = User::findIdentity($this->actorId);
        $this->assertNotNull($actor);
        $this->assertNotNull(User::find()->where(['id' => $this->actorId])->one($this->other));
        Yii::$app->user->setIdentity($actor);
        $owner = (int) $actor->id;
        $rows = [];
        for ($i = 1; $i <= 500; $i++) {
            $rows[] = ['maximum ' . $i];
        }
        $token = $this->prepare($rows, $owner)['token'];
        $this->assertSame(0, $this->countRows());
        $start = gmdate('Y-m-d H:i:s');
        $result = (new ResidentImportBatch($this->root))->confirm($token, $owner);
        $this->assertTrue($result['success'], json_encode($result['errors']));
        $this->assertSame(500, $result['imported']);
        $saved = Resident::find()->andWhere(['like', 'resident_name', $this->prefix . ' %', false])->all($this->other);
        $this->assertCount(500, $saved);
        $uuids = [];
        foreach ($saved as $record) {
            $this->assertSame($owner, (int) $record->created_by);
            $this->assertGreaterThanOrEqual($start, $record->created_at);
            $this->assertLessThanOrEqual(gmdate('Y-m-d H:i:s'), $record->created_at);
            $this->assertNull($record->updated_at);
            $this->assertSame(0, (int) $record->verlock);
            $this->assertSame(1, (int) $record->life_status);
            $this->assertNull($record->marital_status);
            $this->assertSame(0, (int) $record->is_deleted);
            $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $record->uuid);
            $uuids[] = $record->uuid;
        }
        $this->assertCount(500, array_unique($uuids));
    }

    public function testConcurrentDuplicateRollsBackEarlierRowAndIndependentBatchSucceeds(): void
    {
        $nik = '9' . str_pad((string) random_int(0, 999999999999999), 15, '0', STR_PAD_LEFT);
        $store = new ResidentImportBatch($this->root);
        $token = $this->prepare([['first'], ['conflict', $nik]])['token'];
        $otherToken = $this->prepare([['independent']], 2)['token'];
        $lock = $this->other->beginTransaction();
        try {
            Yii::$app->set('db', $this->other);
            try {
                $competitor = new Resident(['resident_name' => $this->prefix . ' competitor', 'identity_number' => $nik]);
                $this->assertTrue($competitor->saveSafely());
            } finally {
                Yii::$app->set('db', $this->db);
            }
            $result = $store->confirm($token, 1);
            $this->assertFalse($result['success']);
            $this->assertSame(0, $result['imported']);
            $this->assertSame(2, $result['errors'][0]['number']);
            $this->assertSame(3, $result['errors'][0]['excelRow']);
            $this->assertSame(0, $this->countRows());
            $this->assertNull($this->db->getTransaction());
            $this->assertTrue($store->confirm($otherToken, 2)['success']);
            $this->assertSame(1, $this->countRows());
            $lock->commit();
        } finally {
            if ($lock->getIsActive()) {
                $lock->rollBack();
            }
        }
        $this->assertSame(2, $this->countRows($this->other));
        $this->assertFalse($store->confirm($token, 1)['success']);
        $this->assertNull($this->prepare([['duplicate', $nik]])['token']);
    }

    public function testConcurrentReferenceRemovalAndRevalidation(): void
    {
        $religion = new Religion(['title' => $this->prefix . ' religion']);
        $this->assertTrue($religion->save());
        $store = new ResidentImportBatch($this->root);
        $token = $this->prepare([['first'], ['dependent', null, $religion->id]])['token'];
        $staleToken = $this->prepare([['stale', null, $religion->id]])['token'];
        $lock = $this->other->beginTransaction();
        try {
            Yii::$app->set('db', $this->other);
            try {
                $otherReligion = Religion::findOne($religion->id);
                $this->assertTrue($otherReligion->softDelete());
            } finally {
                Yii::$app->set('db', $this->db);
            }
            $result = $store->confirm($token, 1);
            $this->assertFalse($result['success']);
            $this->assertSame(0, $result['imported']);
            $this->assertNotEmpty($result['errors']);
            // Reference removal may lock dependent index gaps, blocking even the first insert.
            // The reported row must belong to the batch; rollback is required in either case.
            $this->assertContains($result['errors'][0]['number'], [1, 2]);
            $this->assertSame($result['errors'][0]['number'] + 1, $result['errors'][0]['excelRow']);
            $this->assertSame(0, $this->countRows());
            $this->assertSame(0, $this->countRows($this->other));
            $this->assertNull($this->db->getTransaction());
            $lock->commit();
        } finally {
            if ($lock->getIsActive()) {
                $lock->rollBack();
            }
        }
        $result = $store->confirm($staleToken, 1);
        $this->assertFalse($result['success']);
        $this->assertSame(0, $result['imported']);
        $this->assertContains('religion_id', array_column($result['errors'], 'field'));
        $this->assertSame(1, $result['errors'][0]['number']);
        $this->assertSame(2, $result['errors'][0]['excelRow']);
        $this->assertSame(0, $this->countRows($this->other));
    }
}
