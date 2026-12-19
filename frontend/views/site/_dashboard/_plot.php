<?php

/** @var yii\web\View $this */

use common\assets\Flot;

Flot::register($this);
$this->registerJs(<<<'JS'
(function () {
    window.demographicDashboardPlot = function (container, series, options) {
        var element = container[0];
        var fallback = container.closest('.card-body').find('details');
        if (typeof $.plot !== 'function') {
            container.hide();
            fallback.prop('open', true);
            return false;
        }
        var plot;
        try {
            plot = $.plot(container, series, options);
        } catch (error) {
            container.hide();
            fallback.prop('open', true);
            console.error('Dashboard chart rendering failed', error);
            return false;
        }
        var width = element.clientWidth;
        var height = element.clientHeight;
        function redraw() {
            if (!element.clientWidth || !element.clientHeight ||
                (width === element.clientWidth && height === element.clientHeight)) {
                return;
            }
            width = element.clientWidth;
            height = element.clientHeight;
            plot.resize();
            plot.setupGrid();
            plot.draw();
        }
        if (typeof ResizeObserver === 'function') {
            var observer = new ResizeObserver(redraw);
            observer.observe(element);
        } else {
            $(window).on('resize', redraw);
            $(document).on('collapsed.lte.pushmenu shown.lte.pushmenu', function () {
                window.setTimeout(redraw, 350);
            });
        }
        return true;
    };
}());
JS);
