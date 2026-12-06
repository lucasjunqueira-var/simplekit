/**
 * Simple Kit Redirect - admin notice handler.
 */
(function ($) {
    'use strict';

    $(function () {
        $(document).on('click', '#simplekitredirect-donation-notice .notice-dismiss', function () {
            var data = window.simplekitredirectAdmin || {};

            if (!data.ajaxUrl) {
                return;
            }

            $.post(data.ajaxUrl, {
                action: 'simplekitredirect_dismiss_donation',
                _ajax_nonce: data.nonce || ''
            });
        });
    });
}(window.jQuery));
