<?php

namespace backend\components;

use common\models\Resident;
use Yii;
use yii\db\Exception as DbException;

/** Own the outer transaction; never report a nested savepoint as a committed import. */
final class ResidentImportPersistence
{
    public function import(string $path): array
    {
        $db = Resident::getDb();
        if ($db->getTransaction() !== null) {
            throw new \LogicException('Resident import requires its own outer transaction.');
        }
        $report = (new ResidentImportReader())->validate($path);
        if ($report['errors'] !== []) {
            return ['success' => false, 'imported' => 0, 'errors' => $report['errors']];
        }

        $row = null;
        $transaction = $db->beginTransaction();
        try {
            foreach ($report['rows'] as $row) {
                $resident = new Resident();
                $resident->setAttributes($row['attributes']);
                if (!$resident->saveSafely()) {
                    $fields = array_keys($resident->getErrors());
                    $transaction->rollBack();
                    return $this->failure($row, $fields ?: [null], 'The value is invalid or conflicts with current database data.');
                }
            }
            $row = null;
            $transaction->commit();
            return ['success' => true, 'imported' => $report['total'], 'errors' => []];
        } catch (\Throwable $exception) {
            if ($transaction->getIsActive()) {
                // MySQL can abort the whole transaction on deadlock, including savepoints.
                if ($db->pdo->inTransaction()) {
                    $transaction->rollBack();
                } else {
                    $db->close();
                }
            }
            $code = $exception instanceof DbException ? (int) ($exception->errorInfo[1] ?? 0) : 0;
            if ($row === null) {
                return $this->failure(null, [null], 'Commit outcome could not be confirmed. Check resident records before uploading again.');
            }
            $message = match ($code) {
                1062 => 'Duplicate value conflicts with an existing resident.',
                1205, 1213 => 'Concurrent database change. Validate a new batch before trying again.',
                1452 => 'A referenced record is no longer available.',
                default => 'Unable to save this resident. The import was not completed.',
            };
            // Do not log raw SQL, exceptions or resident data.
            return $this->failure($row, [null], $message);
        }
    }

    private function failure(?array $row, array $fields, string $message): array
    {
        return ['success' => false, 'imported' => 0, 'errors' => array_map(
            static fn ($field) => [
                'number' => $row['number'] ?? null,
                'excelRow' => $row['excelRow'] ?? null,
                'field' => $field,
                'message' => Yii::t('backend', $message),
            ], $fields
        )];
    }
}
