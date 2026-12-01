=== Admin Post Navigation ===
Contributors: mitchie-NSKW
Tags: admin, navigation, post, edit, block editor, classic editor
Requires at least: 5.8
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

投稿編集画面の上部に前/次の投稿へのリンクとクイック移動セレクトボックスを表示します。クラシックエディタとブロックエディタの両方に対応。権限ごと、投稿タイプごとに設定が可能です。

Adds previous/next post navigation links and a quick-move select box to the post edit screen. Supports both the classic editor and the block editor. Settings can be configured per user role and per post type.

== Description ==

Admin Post Navigation は、投稿編集画面の上部にナビゲーションバーを追加し、投稿一覧に戻ることなく投稿間をすばやく移動できるようにします。

**機能**

* 前/次の投稿へのリンク
* 同じ投稿タイプの任意の投稿へジャンプできるクイック移動
* ←/→矢印キーでの投稿間移動（投稿タイプごとにオンオフ可能）
* クラシックエディタとブロックエディタの両方で動作
* 権限別設定: 各ユーザー権限ごとに、ナビゲーションを有効化する投稿タイプと対象とする公開状態を設定可能
* "Intuitive Custom Post Order" プラグインが有効な場合、手動の `menu_order` 並び順を尊重

---

Admin Post Navigation adds a navigation bar to the top of the post edit screen, allowing you to quickly move between posts without returning to the post list.

**Features**

* Previous/Next post links.
* Quick-move to jump to any post in the same post type.
* ←/→ arrow key navigation between posts (toggleable per post type).
* Works in both the Classic Editor and the Block Editor.
* Per-role settings: configure which post types and post statuses are navigable for each user role.
* Respects manual menu order when the "Intuitive Custom Post Order" plugin is active.

== Installation ==

1. `admin-post-navigation` フォルダを `/wp-content/plugins/` にアップロードします。
2. WordPress の **プラグイン** メニューから有効化します。
3. 初回有効化時、**設定 > Admin Post Navigation** にリダイレクトされます。
4. 各権限ごとに投稿タイプと公開状態を設定します。
5. 投稿編集画面を開くとナビゲーションバーが表示されます。

---

1. Upload the `admin-post-navigation` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. On first activation, you will be redirected to **Settings > Admin Post Navigation**.
4. Configure the post types and post statuses for each role.
5. Open any post edit screen to see the navigation bar.

== Frequently Asked Questions ==

= ブロックエディタ（Gutenberg）に対応していますか？ =

はい。ブロックエディタでは、公式の `PluginPostStatusInfo` スロットを使ってサイドバー（投稿パネル）上部にナビゲーションを表示します。公式APIのため WordPress の将来のバージョンでも安定して動作します。

= Intuitive Custom Post Order プラグインに対応していますか？ =

はい。Intuitive Custom Post Order プラグインが有効で手動の `menu_order` が設定されている場合、ナビゲーションは `menu_order` フィールドの並び順を尊重します。

= 権限ごとに異なる設定を行うことはできますか？ =

はい。設定ページには各権限のタブが用意されています。投稿タイプごとに有効/無効を切り替え、対象とする公開状態を選択できます。

---

= Does this work with the Block Editor (Gutenberg)? =

Yes. In the Block Editor, the navigation is displayed at the top of the sidebar (Post panel) via the official `PluginPostStatusInfo` slot, so it remains stable across future WordPress versions.

= Does this work with the Intuitive Custom Post Order plugin? =

Yes. When the Intuitive Custom Post Order plugin is active and manual menu order is set, the navigation respects the `menu_order` field for sorting.

= Can I configure different settings per user role? =

Yes. The settings page provides tabs for each role. You can enable/disable the navigation per post type and select which post statuses are included.

== Screenshots ==

1. クラシックエディタのナビゲーションバー / Navigation bar in the Classic Editor
2. ブロックエディタのナビゲーションバー / Navigation bar in the Block Editor
3. 権限タブ付き設定ページ / Settings page with role tabs

== Changelog ==

= 1.2.0 =
* 日本語翻訳を追加（英語・日本語対応）。
* ←/→矢印キーで前/次の投稿へ移動する機能を追加（設定画面で投稿タイプごとにオンオフ可能）。
* ブロックエディタを公式API（PluginPostStatusInfo）に移行し、サイドバー上部に表示。
* 投稿リストをキャッシュ化して大規模サイトでの負荷を軽減。
* 複数権限グループを持つユーザーの設定をマージするよう改善。
* クイック移動のGoボタンを削除（セレクト選択で即時遷移のため）。

---

* Added Japanese translation (English/Japanese support).
* Added ←/→ arrow key navigation between posts (toggleable per post type in settings).
* Migrated the Block Editor integration to the official PluginPostStatusInfo API, displayed at the top of the sidebar.
* Cached the post list to reduce load on large sites.
* Improved handling for users with multiple roles (settings are merged).
* Removed the quick-move Go button (redundant since selection navigates immediately).

= 1.1.0 =
* ブロックエディタ（Gutenberg）サポートを追加。
* 権限別設定とタブUIを追加。
* 設定ページに投稿タイプアイコンを追加。
* 有効化時に設定ページへリダイレクトする機能を追加。

---

* Added Block Editor (Gutenberg) support.
* Added per-role settings with tab UI.
* Added post type icons in the settings page.
* Added activation redirect to the settings page.

= 1.0.0 =
* 初回リリース。
* 前/次の投稿リンクとクイック移動セレクトボックス。
* 投稿タイプごとの有効/無効と公開状態のフィルタリング。
* Intuitive Custom Post Order の `menu_order` を尊重。

---

* Initial release.
* Previous/next post links and quick-move select box.
* Per-post-type enable/disable and post status filtering.
* Respects Intuitive Custom Post Order menu_order.

== Upgrade Notice ==

= 1.2.0 =
日本語対応・矢印キー移動・ブロックエディタ公式API化・キャッシュ・複数権限対応を追加しました。設定画面で「矢印キー（←/→）での移動を許可」を有効にしてください。

Adds Japanese support, arrow key navigation, official Block Editor API, caching, and multi-role support. Enable "Allow arrow keys" in the settings page.

= 1.1.0 =
ブロックエディタサポートと権限別設定を追加しました。アップグレード後、設定 > Admin Post Navigation で設定を行ってください。

Added Block Editor support and per-role settings. After upgrading, visit Settings > Admin Post Navigation to configure.

== Disclaimer ==

本プラグインは完全無料で提供されるものであり、ご利用に伴ういかなる不具合や損害（サイトの表示崩れやデータ損失など）についても、開発者は一切の責任を負いかねます。

**動作保証について**
お使いのWordPress本体のバージョン、サーバー環境、テーマ、あるいは同時に使用している他のプラグインとの競合により、正しく動作しない場合があります。すべての環境での完全な動作は保証いたしかねます。必ず事前にバックアップをお取りの上、ご自身の責任において導入・ご使用ください。

**将来の対応について**
WordPress本体の将来のアップデートに伴う、永続的な動作対応や機能修正をお約束するものではありません。

**サポートについて**
無料公開のプラグインであるため、個別のカスタマイズ要望や不具合への即時対応、導入サポートはいたしかねます。

---

This plugin is provided "as is", without warranty of any kind. The developer will not be liable for any damages or issues arising from the use of this plugin. Please use it at your own risk.

**Compatibility**
Depending on your WordPress version, server environment, theme, or conflicts with other plugins, this plugin may not work correctly. Full compatibility with all environments is not guaranteed. Always take a backup before installation and use it at your own risk.

**Future Updates**
There is no commitment to permanent compatibility or feature fixes for future WordPress core updates.

**Support**
As a free plugin, individual customization requests, immediate bug fixes, and installation support are not provided.
