<?php

namespace backend\components;

use common\models\Resident;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use Yii;
use ZipArchive;

/** Read and validate a private uploaded workbook without persisting any resident. */
final class ResidentImportReader
{
    private const MAX_EXPANDED_BYTES = 20000000;
    private const MAX_ENTRIES = 256;
    private const MAX_WORKSHEET_ROW = 2000;
    private const CODE_FIELDS = [
        'sex_code', 'blood_type', 'religion_id', 'education_id',
        'occupation_id', 'income_id', 'nationality_id',
    ];

    /** @return array{rows: array, errors: array, total: int, valid: int, invalid: int} */
    public function validate(string $path): array
    {
        $db = Resident::getDb();
        $logging = $db->enableLogging;
        $profiling = $db->enableProfiling;
        $db->enableLogging = false;
        $db->enableProfiling = false;
        try {
            return $this->read($path);
        } finally {
            $db->enableLogging = $logging;
            $db->enableProfiling = $profiling;
        }
    }

    private function read(string $path): array
    {
        $rows = [];
        $errors = [];
        if (!$this->acceptableArchive($path)) {
            return $this->fileError('Invalid or oversized XLSX file.');
        }

        $reader = new Xlsx();
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly(ResidentImportTemplate::DATA_SHEET);
        try {
            if (!$reader->canRead($path)) {
                return $this->fileError('Invalid XLSX file.');
            }
            $names = $reader->listWorksheetNames($path);
            if (count($names) !== 3 || array_diff(['Residents', 'Instructions', 'References'], $names)) {
                return $this->fileError('The required template sheets are missing or have changed.');
            }
            foreach ($reader->listWorksheetInfo($path) as $info) {
                if ($info['worksheetName'] === ResidentImportTemplate::DATA_SHEET
                    && ($info['totalRows'] > self::MAX_WORKSHEET_ROW || $info['totalColumns'] > count(ResidentImportTemplate::headers()))) {
                    return $this->fileError('The Residents sheet exceeds the allowed worksheet dimensions.');
                }
            }
            $workbook = $reader->load($path);
        } catch (\Exception $exception) {
            return $this->fileError('The XLSX file could not be read.');
        }

        try {
            $sheet = $workbook->getSheetByName(ResidentImportTemplate::DATA_SHEET);
            $columns = ResidentImportTemplate::columns();
            if ($sheet === null || $sheet->getHighestDataRow() > self::MAX_WORKSHEET_ROW
                || Coordinate::columnIndexFromString($sheet->getHighestDataColumn()) > count(ResidentImportTemplate::headers())) {
                return $this->fileError('Invalid Residents sheet dimensions.');
            }
            foreach (ResidentImportTemplate::headers() as $index => $field) {
                $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($index + 1) . '1');
                if ($cell->getDataType() === DataType::TYPE_FORMULA || $cell->getValue() !== $field) {
                    return $this->fileError('The template column headers have changed.');
                }
            }

            $identities = [];
            $lastRow = $sheet->getHighestDataRow();
            for ($excelRow = 2; $excelRow <= $lastRow; $excelRow++) {
                $attributes = [];
                $rowErrors = [];
                $nonblank = false;
                foreach ($columns as $index => $field) {
                    $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($index + 2) . $excelRow);
                    $value = $cell->getValue();
                    if ($value instanceof RichText) {
                        $value = $value->getPlainText();
                    }
                    if ($cell->getDataType() === DataType::TYPE_FORMULA || $cell->getDataType() === DataType::TYPE_ERROR) {
                        $nonblank = true;
                        $rowErrors[$field][] = Yii::t('backend', 'Formulas and error cells are not allowed.');
                        continue;
                    }
                    if ($value === null || (is_string($value) && trim($value) === '')) {
                        $attributes[$field] = null;
                        continue;
                    }
                    $nonblank = true;
                    if (in_array($field, self::CODE_FIELDS, true)) {
                        if ((is_string($value) || is_int($value)) &&
                            preg_match('/\A([1-9][0-9]{0,9})(?: - .+)?\z/u', trim((string) $value), $match)
                            && (int) $match[1] <= 2147483647) {
                            $attributes[$field] = (int) $match[1];
                        } else {
                            $rowErrors[$field][] = Yii::t('backend', 'Enter a valid integer code or code - label.');
                        }
                    } elseif (!is_string($value) || $cell->getDataType() === DataType::TYPE_NUMERIC) {
                        $rowErrors[$field][] = Yii::t('backend', 'Enter this value as text.');
                    } else {
                        $attributes[$field] = trim($value);
                    }
                }
                if (!$nonblank) {
                    continue;
                }
                $number = count($rows) + 1;
                if ($number > ResidentImportTemplate::MAX_ROWS) {
                    return $this->fileError('A maximum of 500 residents is allowed.');
                }

                $resident = new Resident();
                $resident->setAttributes($attributes);
                $resident->validate();
                foreach ($resident->getErrors() as $field => $messages) {
                    if (!isset($rowErrors[$field])) {
                        // Keep reports actionable without echoing sensitive cell contents.
                        $rowErrors[$field][] = Yii::t('backend', match ($field) {
                            'identity_number' => 'Identity number must contain exactly 16 digits and must not already exist, including deleted residents.',
                            'resident_name' => 'Resident name is required and must not exceed 200 characters.',
                            'birth_date' => 'Enter a valid date in YYYY-MM-DD format, not in the future.',
                            'sex_code', 'blood_type' => 'Choose a valid code from References.',
                            'religion_id', 'education_id', 'occupation_id', 'income_id', 'nationality_id' => 'Choose an existing active reference.',
                            'birth_place' => 'Birth place must not exceed 100 characters.',
                            'passport_number', 'stay_permit_number' => 'This value must not exceed 50 characters.',
                            'father_name', 'mother_name' => 'This value must not exceed 150 characters.',
                            default => 'Invalid value.',
                        });
                    }
                }
                $nik = $attributes['identity_number'] ?? null;
                if (is_string($nik) && preg_match('/\A[0-9]{16}\z/', $nik)) {
                    $identities[$nik][] = ['number' => $number, 'excelRow' => $excelRow];
                }
                $rows[] = ['number' => $number, 'excelRow' => $excelRow, 'attributes' => $attributes];
                foreach ($rowErrors as $field => $messages) {
                    foreach ($messages as $message) {
                        $errors[] = ['number' => $number, 'excelRow' => $excelRow, 'field' => $field, 'message' => $message];
                    }
                }
            }
            if ($rows === []) {
                return $this->fileError('The workbook contains no residents.');
            }
            foreach ($identities as $duplicates) {
                if (count($duplicates) < 2) {
                    continue;
                }
                foreach ($duplicates as $row) {
                    $others = array_column(array_filter($duplicates, static fn ($other) => $other['number'] !== $row['number']), 'number');
                    $errors[] = $row + [
                        'field' => 'identity_number',
                        'message' => Yii::t('backend', 'Duplicate identity number in data row(s): {rows}.', ['rows' => implode(', ', $others)]),
                    ];
                }
            }
            $invalid = count(array_unique(array_column($errors, 'number')));
            return ['rows' => $rows, 'errors' => $errors, 'total' => count($rows), 'valid' => count($rows) - $invalid, 'invalid' => $invalid];
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    private function fileError(string $message): array
    {
        return ['rows' => [], 'errors' => [[
            'number' => null, 'excelRow' => null, 'field' => null,
            'message' => Yii::t('backend', $message),
        ]], 'total' => 0, 'valid' => 0, 'invalid' => 0];
    }

    private function acceptableArchive(string $path): bool
    {
        if (!is_file($path) || !is_readable($path) || filesize($path) > ResidentImportTemplate::MAX_FILE_BYTES) {
            return false;
        }
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            return false;
        }
        try {
            if ($zip->numFiles > self::MAX_ENTRIES || $zip->locateName('[Content_Types].xml') === false
                || $zip->locateName('xl/workbook.xml') === false) {
                return false;
            }
            $expanded = 0;
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if ($stat === false || ($stat['encryption_method'] ?? 0) !== 0
                    || $stat['size'] > self::MAX_EXPANDED_BYTES - $expanded) {
                    return false;
                }
                $name = $stat['name'];
                if (isset($names[$name]) || str_contains($name, '\\') || str_starts_with($name, '/')
                    || in_array('..', explode('/', $name), true)
                    || preg_match('~(?:^|/)(?:vbaProject\\.bin|externalLinks|embeddings|activeX)(?:/|$)~i', $name)) {
                    return false;
                }
                $names[$name] = true;
                $expanded += $stat['size'];
                if (str_ends_with($name, '/')) {
                    continue;
                }
                // Bound actual decompression as well as the advertised central-directory size.
                $stream = $zip->getStreamIndex($i);
                if ($stream === false) {
                    return false;
                }
                try {
                    $actual = 0;
                    while (!feof($stream)) {
                        $chunk = fread($stream, 8192);
                        if ($chunk === false || ($chunk === '' && !feof($stream))) {
                            return false;
                        }
                        $actual += strlen($chunk);
                        if ($actual > $stat['size']) {
                            return false;
                        }
                    }
                    if ($actual !== $stat['size']) {
                        return false;
                    }
                } finally {
                    fclose($stream);
                }
            }
            return true;
        } finally {
            $zip->close();
        }
    }
}
