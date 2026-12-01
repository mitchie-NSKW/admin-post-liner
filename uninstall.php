<?php
/**
 * Uninstall handler for Admin Post Liner.
 *
 * Removes all plugin options when the plugin is uninstalled.
 *
 * @package Admin_Post_Liner
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// オプションを削除
delete_option('apl_settings');

// アクティベーションリダイレクト用トランジェントも削除
delete_transient('apl_activation_redirect');

// 投稿リストキャッシュのバージョン管理optionを全投稿タイプ分削除
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- apl_ は本プラグインのprefix
foreach (get_post_types() as $apl_post_type) {
    delete_option('apl_posts_version_' . $apl_post_type);
}

// 投稿リストキャッシュtransientを削除（個別キーが不明のため一括クエリ）
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
    "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_apl_posts_%' OR option_name LIKE '_transient_timeout_apl_posts_%'"
);
