<?php
/**
 * Uninstall handler for WP Admin Post Liner.
 *
 * Removes all plugin options when the plugin is uninstalled.
 *
 * @package WP_Admin_Post_Liner
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// オプションを削除
delete_option('wapl_settings');

// アクティベーションリダイレクト用トランジェントも削除
delete_transient('wapl_activation_redirect');

// 投稿リストキャッシュのバージョン管理optionを全投稿タイプ分削除
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- wapl_ は本プラグインのprefix
foreach (get_post_types() as $wapl_post_type) {
    delete_option('wapl_posts_version_' . $wapl_post_type);
}

// 投稿リストキャッシュtransientを削除（個別キーが不明のため一括クエリ）
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
    "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_wapl_posts_%' OR option_name LIKE '_transient_timeout_wapl_posts_%'"
);
