import 'bootstrap';
import 'selectize';
import 'timeago';

(function ($) {
    function initSelectize() {
        $('select').selectize();
        $('.selectizable').selectize();
    }

    function initTooltips() {
        $('[data-bs-toggle="tooltip"]').tooltip();
    }

    function initTimeago() {
        $.timeago.settings.allowFuture = true;
        $("time.timeago, abbr.timeago").timeago();
    }

    $(function () {
        initTooltips();
        initTimeago();
    });
})(jQuery);
