/**
 * Admin Post Navigation - ブロックエディタ用
 * 公式API（PluginPostStatusInfo slotFill）でサイドバー上部にナビを表示する
 * wp.element.createElement を使うためビルド不要
 */
(function () {
    'use strict';

    if (typeof apnBlockData === 'undefined' || typeof wp === 'undefined' || !wp.plugins || !wp.editPost) {
        return;
    }

    var el = wp.element.createElement;
    var registerPlugin = wp.plugins.registerPlugin;
    var PluginPostStatusInfo = wp.editPost.PluginPostStatusInfo;
    var data = apnBlockData;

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
            { className: 'admin-post-navigation apn-block-nav' },
            el(
                'div',
                { className: 'apn-navigation-links' },

                // 前
                data.prev
                    ? el(
                        'a',
                        { href: data.prev.url, className: 'apn-prev-post' },
                        el('span', { className: 'apn-arrow' }, '◀︎'),
                        el('span', { className: 'apn-title' }, data.prev.title)
                    )
                    : el('span', { className: 'apn-prev-post disabled' }, '❙❙◀︎'),

                // クイック移動
                posts.length > 1 &&
                    el(
                        'div',
                        { className: 'apn-navigation-form' },
                        el('label', { htmlFor: 'apn-post-select' }, labels.quickMove || 'Quick Move:'),
                        el(
                            'select',
                            {
                                id: 'apn-post-select',
                                defaultValue: currentUrl,
                                onChange: function (e) {
                                    goTo(e.target.value);
                                },
                            },
                            el('option', { disabled: true, value: '' }, labels.selectDestination || 'Select a destination'),
                            posts.map(function (p) {
                                return el('option', { key: p.id, value: p.url }, p.title);
                            })
                        ),
                        el(
                            'a',
                            {
                                id: 'apn-post-go',
                                className: 'apn-go-button',
                                onClick: function () {
                                    var sel = document.getElementById('apn-post-select');
                                    goTo(sel && sel.value);
                                },
                            },
                            labels.go || 'Go'
                        )
                    ),

                // 次
                data.next
                    ? el(
                        'a',
                        { href: data.next.url, className: 'apn-next-post' },
                        el('span', { className: 'apn-title' }, data.next.title),
                        el('span', { className: 'apn-arrow' }, '▶︎')
                    )
                    : el('span', { className: 'apn-next-post disabled' }, '▶︎❙❙')
            )
        );
    }

    registerPlugin('admin-post-navigation', { render: Navigation });
})();
