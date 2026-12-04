<?php

namespace backend\widgets;

use kartik\select2\Select2;
use Yii;
use yii\helpers\Url;
use yii\web\JsExpression;

/** Presentation-only selector for an explicitly configured reference endpoint. */
class ReferenceSelect extends Select2
{
    public $route;
    public function init()
    {
        $this->theme = self::THEME_KRAJEE_BS4;
        $this->options = array_merge(['placeholder' => Yii::t('backend', 'Search')], $this->options);
        $this->pluginOptions = array_merge([
            'allowClear' => true,
            'minimumInputLength' => 2,
            'ajax' => [
                'url' => Url::to($this->route),
                'dataType' => 'json',
                'delay' => 300,
                'data' => new JsExpression('function(params) { return {q: params.term || "", page: params.page || 1}; }'),
            ],
        ], $this->pluginOptions);
        parent::init();
    }
}
