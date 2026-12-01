/**
 * Admin Post Navigation
 * クイック移動セレクトボックスの制御
 */
(function ($) {
    'use strict';

    $(function () {
        // 「移動」ボタンクリックで選択した投稿へ遷移
        $('#apn-post-go').on('click', function () {
            var url = $('#apn-post-select').val();
            if (url) {
                window.location.href = url;
            }
        });

        // セレクト変更で即時遷移（オプション）
        $('#apn-post-select').on('change', function () {
            var url = $(this).val();
            if (url) {
                window.location.href = url;
            }
        });
    });
})(jQuery);
