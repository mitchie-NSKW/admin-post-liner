/**
 * WP Admin Post Liner
 * クイック移動セレクトボックスの制御
 */
(function ($) {
    'use strict';

    $(function () {
        // セレクト変更で即時遷移
        $('#wapl-post-select').on('change', function () {
            var url = $(this).val();
            if (url) {
                window.location.href = url;
            }
        });

        // ←→キーで前/次の投稿へ移動（入力要素にフォーカスがある場合は無効）
        if (typeof waplNavData !== 'undefined' && waplNavData.arrowNav) {
            $(document).on('keydown.wapl', function (e) {
                var t = e.target;
                var tag = (t.tagName || '').toLowerCase();
                var inField = tag === 'input' || tag === 'textarea' || tag === 'select'
                    || t.isContentEditable || $(t).closest('[contenteditable="true"]').length > 0;
                if (inField || e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) {
                    return;
                }
                if (e.key === 'ArrowLeft' && waplNavData.prevUrl) {
                    window.location.href = waplNavData.prevUrl;
                } else if (e.key === 'ArrowRight' && waplNavData.nextUrl) {
                    window.location.href = waplNavData.nextUrl;
                }
            });
        }
    });
})(jQuery);
