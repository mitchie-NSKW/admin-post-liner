<?php
/**
 * Uninstall handler for Admin Post Navigation.
 *
 * Removes all plugin options when the plugin is uninstalled.
 *
 * @package Admin_Post_Navigation
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// オプションを削除
delete_option('apn_settings');

// アクティベーションリダイレクト用トランジェントも削除
delete_transient('apn_activation_redirect');

// 投稿リストキャッシュのバージョン管理optionを全投稿タイプ分削除
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- apn_ は本プラグインのprefix
foreach (get_post_types() as $apn_post_type) {
    delete_option('apn_posts_version_' . $apn_post_type);
}

// 投稿リストキャッシュtransientを削除（個別キーが不明のため一括クエリ）
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
    "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_apn_posts_%' OR option_name LIKE '_transient_timeout_apn_posts_%'"
);
