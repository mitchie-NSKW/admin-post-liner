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

        // ←→キーで前/次の投稿へ移動（入力要素にフォーカスがある場合は無効）
        if (typeof apnNavData !== 'undefined' && apnNavData.arrowNav) {
            $(document).on('keydown.apn', function (e) {
                var t = e.target;
                var tag = (t.tagName || '').toLowerCase();
                var inField = tag === 'input' || tag === 'textarea' || tag === 'select'
                    || t.isContentEditable || $(t).closest('[contenteditable="true"]').length > 0;
                if (inField || e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) {
                    return;
                }
                if (e.key === 'ArrowLeft' && apnNavData.prevUrl) {
                    window.location.href = apnNavData.prevUrl;
                } else if (e.key === 'ArrowRight' && apnNavData.nextUrl) {
                    window.location.href = apnNavData.nextUrl;
                }
            });
        }
    });
})(jQuery);
