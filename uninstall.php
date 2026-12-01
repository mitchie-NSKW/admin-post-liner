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
