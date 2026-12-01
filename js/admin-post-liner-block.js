/**
 * Admin Post Liner - ブロックエディタ用
 * 公式API（PluginPostStatusInfo slotFill）でサイドバー上部にナビを表示する
 * wp.element.createElement を使うためビルド不要
 */
(function () {
    'use strict';

    if (typeof aplBlockData === 'undefined' || typeof wp === 'undefined' || !wp.plugins || !wp.editPost) {
        return;
    }

    var el = wp.element.createElement;
    var registerPlugin = wp.plugins.registerPlugin;
    var PluginPostStatusInfo = wp.editPost.PluginPostStatusInfo;
    var data = aplBlockData;

    /**
     * セレクト変更・Goボタンで選択投稿へ遷移
     */
    function goTo(url) {
        if (url) {
            window.location.href = url;
        }
    }

    /**
     * ナビゲーションコンポーネント
     */
    function Navigation() {
        var labels = data.labels || {};
        var posts = data.posts || [];

        // 現在投稿のURLをselectの初期値に
        var currentUrl = '';
        posts.forEach(function (p) {
            if (p.id === data.currentId) {
                currentUrl = p.url;
            }
        });

        return el(
            PluginPostStatusInfo,
            { className: 'admin-post-liner apl-block-nav' },
            el(
                'div',
                { className: 'apl-navigation-links' },

                // 前
                data.prev
                    ? el(
                        'a',
                        { href: data.prev.url, className: 'apl-prev-post' },
                        el('span', { className: 'apl-arrow' }, '◀︎'),
                        el('span', { className: 'apl-title' }, data.prev.title)
                    )
                    : el('span', { className: 'apl-prev-post disabled' }, '❙❙◀︎'),

                // クイック移動
                posts.length > 1 &&
                    el(
                        'div',
                        { className: 'apl-navigation-form' },
                        el('label', { htmlFor: 'apl-post-select' }, labels.quickMove || 'Quick Move:'),
                        el(
                            'select',
                            {
                                id: 'apl-post-select',
                                defaultValue: currentUrl,
                                onChange: function (e) {
                                    goTo(e.target.value);
                                },
                            },
                            el('option', { disabled: true, value: '' }, labels.selectDestination || 'Select a destination'),
                            posts.map(function (p) {
                                return el('option', { key: p.id, value: p.url }, p.title);
                            })
                        )
                    ),

                // 次
                data.next
                    ? el(
                        'a',
                        { href: data.next.url, className: 'apl-next-post' },
                        el('span', { className: 'apl-title' }, data.next.title),
                        el('span', { className: 'apl-arrow' }, '▶︎')
                    )
                    : el('span', { className: 'apl-next-post disabled' }, '▶︎❙❙')
            )
        );
    }

    registerPlugin('admin-post-liner', { render: Navigation });

    // ←→キーで前/次の投稿へ移動（入力要素にフォーカスがある場合は無効）
    if (data.arrowNav) {
        document.addEventListener('keydown', function (e) {
            var t = e.target;
            var tag = (t.tagName || '').toLowerCase();
            var inField = tag === 'input' || tag === 'textarea' || tag === 'select'
                || t.isContentEditable || (t.closest && t.closest('[contenteditable="true"]'));
            if (inField || e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) {
                return;
            }
            if (e.key === 'ArrowLeft' && data.prev) {
                window.location.href = data.prev.url;
            } else if (e.key === 'ArrowRight' && data.next) {
                window.location.href = data.next.url;
            }
        });
    }
})();
