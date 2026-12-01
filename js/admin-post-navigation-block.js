/**
 * Admin Post Navigation - ブロックエディタ用
 * editor-header__center の中身をナビゲーションで置換する
 */
(function () {
    'use strict';

    if (typeof apnBlockData === 'undefined') {
        return;
    }

    var data = apnBlockData;
    var injected = false;

    /**
     * ナビゲーションHTMLを構築
     */
    function buildNavHTML() {
        var html = '<div class="admin-post-navigation apn-block-nav">';

        // 前
        if (data.prev) {
            html += '<a href="' + escAttr(data.prev.url) + '" class="apn-prev-post">';
            html += '<span class="apn-arrow">◀︎</span>';
            html += '<span class="apn-title">' + escHTML(data.prev.title) + '</span>';
            html += '</a>';
        } else {
            html += '<span class="apn-prev-post disabled">❙❙◀︎</span>';
        }

        // クイック移動
        if (data.posts.length > 1) {
            html += '<div class="apn-navigation-form">';
            html += '<label for="apn-post-select">Quick Move:</label>';
            html += '<select id="apn-post-select">';
            html += '<option disabled selected value="">Select a destination</option>';
            for (var i = 0; i < data.posts.length; i++) {
                var p = data.posts[i];
                var sel = (p.id == data.currentId) ? ' selected' : '';
                html += '<option value="' + escAttr(p.url) + '"' + sel + '>'
                    + escHTML(p.title) + '</option>';
            }
            html += '</select>';
            html += '<a id="apn-post-go" class="apn-go-button">Go</a>';
            html += '</div>';
        }

        // 次
        if (data.next) {
            html += '<a href="' + escAttr(data.next.url) + '" class="apn-next-post">';
            html += '<span class="apn-title">' + escHTML(data.next.title) + '</span>';
            html += '<span class="apn-arrow">▶︎</span>';
            html += '</a>';
        } else {
            html += '<span class="apn-next-post disabled">▶︎❙❙</span>';
        }

        html += '</div>';
        return html;
    }

    function escHTML(s) {
        var d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }

    function escAttr(s) {
        return String(s).replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }

    /**
     * editor-header__center にナビを注入
     */
    function injectNav() {
        if (injected) {
            return;
        }

        var center = document.querySelector('.editor-header__center');
        if (!center) {
            return;
        }

        // 中身を置換
        center.innerHTML = buildNavHTML();
        injected = true;

        // イベントバインド
        bindEvents(center);
    }

    /**
     * セレクトとボタンのイベント
     */
    function bindEvents(container) {
        var select = container.querySelector('#apn-post-select');
        var goBtn = container.querySelector('#apn-post-go');

        if (goBtn) {
            goBtn.addEventListener('click', function () {
                if (select && select.value) {
                    window.location.href = select.value;
                }
            });
        }
        if (select) {
            select.addEventListener('change', function () {
                if (select.value) {
                    window.location.href = select.value;
                }
            });
        }
    }

    /**
     * Reactが再レンダーして中身が戻った場合に再注入する
     */
    function setupObserver() {
        var observer = new MutationObserver(function (mutations) {
            var center = document.querySelector('.editor-header__center');
            if (!center) {
                injected = false;
                return;
            }
            // 中身がナビでなければ再注入
            if (!center.querySelector('.apn-block-nav')) {
                injected = false;
                injectNav();
            }
        });

        // body全体を監視（editor-header__center は動的に生成されるため）
        observer.observe(document.body, {
            childList: true,
            subtree: true,
        });
    }

    /**
     * 初期化
     */
    function init() {
        // 即時試行 + 遅延試行
        injectNav();

        if (!injected) {
            // エディタのDOM構築を待つ
            var tries = 0;
            var timer = setInterval(function () {
                injectNav();
                if (injected || tries > 50) {
                    clearInterval(timer);
                }
                tries++;
            }, 100);
        }

        setupObserver();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
