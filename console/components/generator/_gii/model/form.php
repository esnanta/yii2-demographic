<?php

/** @var yii\widgets\ActiveForm $form */
/** @var console\components\generator\_gii\model\Generator $generator */

echo $form->field($generator, 'tableName')->textInput([
    'placeholder' => $generator->getTablePrefix() . 'religion',
    'autocomplete' => 'off',
])->hint('Use the physical table name, including the configured prefix. Generate one demographic table at a time.');
