<?php

namespace backend\models;

use backend\components\ResidentImportTemplate;
use yii\base\Model;
use yii\web\UploadedFile;

/** Validate the transport before handing a private upload to the workbook reader. */
final class ResidentImportForm extends Model
{
    public ?UploadedFile $file = null;

    public function rules(): array
    {
        return [
            ['file', 'file', 'skipOnEmpty' => false, 'extensions' => ['xlsx'],
                'mimeTypes' => [
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'application/zip',
                ],
                'checkExtensionByMimeType' => false,
                'maxSize' => ResidentImportTemplate::MAX_FILE_BYTES],
        ];
    }
}
