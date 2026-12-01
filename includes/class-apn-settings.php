<?php

/**
 * Admin Post Navigation - 設定管理クラス
 *
 * オプション構造（apn_settings）:
 * [
 *   'role_slug' => [
 *     'post_type_slug' => [
 *       'enabled'  => bool,
 *       'statuses' => ['publish', 'draft', ...],
 *     ],
 *     ...
 *   ],
 *   ...
 * ]
 */

if (!defined('ABSPATH')) {
    exit;
}

class APN_Settings
{
    const OPTION_KEY = 'apn_settings';

    /**
     * 選択可能な公開状態
     *
     * @return array slug => label
     */
    public function get_available_statuses()
    {
        return [
            'publish'  => __('Published', 'admin-post-navigation'),
            'future'   => __('Scheduled', 'admin-post-navigation'),
            'draft'    => __('Draft', 'admin-post-navigation'),
            'pending'  => __('Pending Review', 'admin-post-navigation'),
            'private'  => __('Private', 'admin-post-navigation'),
        ];
    }

    /**
     * コンストラクタ
     */
    public function __construct()
    {
        add_action('admin_menu', [$this, 'add_settings_page']);
        add_action('admin_init', [$this, 'handle_save']);
        add_action('admin_init', [$this, 'maybe_migrate']);
    }

    /**
     * 旧構造（権限別でない）から新構造（権限別）へマイグレーション
     * 旧設定を administrator へ移行する
     */
    public function maybe_migrate()
    {
        $options = get_option(self::OPTION_KEY, []);
        if (!is_array($options) || empty($options)) {
            return;
        }

        // 既に新構造（最初の要素が role キー）なら何もしない
        $first_key = array_key_first($options);
        if ($first_key !== null && $this->is_role_key($first_key)) {
            return;
        }

        // 旧構造と判定 → administrator へ移行
        $migrated = ['administrator' => $options];
        update_option(self::OPTION_KEY, $migrated);
    }

    /**
     * 文字列が既存ロールのキーか判定
     *
     * @param string $key
     * @return bool
     */
    protected function is_role_key($key)
    {
        $roles = $this->get_available_roles();
        return isset($roles[$key]);
    }

    /**
     * 全設定を取得
     *
     * @return array
     */
    public function get_all_settings()
    {
        $options = get_option(self::OPTION_KEY, []);
        return is_array($options) ? $options : [];
    }

    /**
     * 指定ロール・投稿タイプの設定を取得
     * 未設定の場合はデフォルト（無効・publishのみ）を返す
     *
     * @param string $role
     * @param string $post_type
     * @return array {enabled: bool, statuses: string[]}
     */
    public function get_post_type_settings($role, $post_type)
    {
        $all = $this->get_all_settings();
        if (isset($all[$role][$post_type]) && is_array($all[$role][$post_type])) {
            $setting = $all[$role][$post_type];
            return [
                'enabled'   => !empty($setting['enabled']),
                'statuses'  => !empty($setting['statuses']) && is_array($setting['statuses'])
                    ? array_values($setting['statuses']) : ['publish'],
                'arrow_nav' => !empty($setting['arrow_nav']),
            ];
        }
        return ['enabled' => false, 'statuses' => ['publish'], 'arrow_nav' => false];
    }

    /**
     * 指定ロールの全投稿タイプ設定を取得
     *
     * @param string $role
     * @return array
     */
    public function get_role_settings($role)
    {
        $all = $this->get_all_settings();
        return isset($all[$role]) && is_array($all[$role]) ? $all[$role] : [];
    }

    /**
     * 指定ロールの設定を保存
     *
     * @param string $role
     * @param array  $settings
     */
    public function save_role_settings($role, $settings)
    {
        $all = $this->get_all_settings();
        $clean = [];

        foreach ($settings as $post_type => $setting) {
            if (!is_array($setting)) {
                continue;
            }
            $clean[$post_type] = [
                'enabled'   => !empty($setting['enabled']),
                'statuses'  => !empty($setting['statuses']) && is_array($setting['statuses'])
                    ? array_values(array_map('strval', $setting['statuses'])) : ['publish'],
                'arrow_nav' => !empty($setting['arrow_nav']),
            ];
        }

        $all[$role] = $clean;
        update_option(self::OPTION_KEY, $all);
    }

    /**
     * 設定ページをメニューに追加
     */
    public function add_settings_page()
    {
        add_options_page(
            __('Admin Post Navigation', 'admin-post-navigation'),
            __('Admin Post Navigation', 'admin-post-navigation'),
            'manage_options',
            'admin-post-navigation',
            [$this, 'render_settings_page']
        );
    }

    /**
     * 設定保存処理
     */
    public function handle_save()
    {
        if (!isset($_POST['apn_settings_submit'])) {
            return;
        }

        if (!current_user_can('manage_options')) {
            return;
        }

        if (
            !isset($_POST['apn_settings_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['apn_settings_nonce'])), 'apn_save_settings')
        ) {
            return;
        }

        $role = isset($_POST['apn_active_role']) ? sanitize_key(wp_unslash($_POST['apn_active_role'])) : '';
        $valid_roles = $this->get_available_roles();

        if (!$role || !isset($valid_roles[$role])) {
            return;
        }

        $raw      = isset($_POST['apn_settings']) ? map_deep(wp_unslash($_POST['apn_settings']), 'sanitize_text_field') : [];
        $clean    = [];
        $valid_pt = $this->get_available_post_types();

        foreach ($raw as $post_type => $setting) {
            if (!isset($valid_pt[$post_type])) {
                continue;
            }
            $clean[$post_type] = [
                'enabled'   => !empty($setting['enabled']),
                'statuses'  => !empty($setting['statuses']) && is_array($setting['statuses'])
                    ? array_intersect(
                        array_map('strval', $setting['statuses']),
                        array_keys($this->get_available_statuses())
                    )
                    : ['publish'],
                'arrow_nav' => !empty($setting['arrow_nav']),
            ];
        }

        $this->save_role_settings($role, $clean);

        $referer = wp_get_referer();
        if (!$referer || false === strpos($referer, 'page=admin-post-navigation')) {
            $referer = admin_url('options-general.php?page=admin-post-navigation');
        }
        wp_safe_redirect(add_query_arg(['apn_saved' => '1', 'apn_role' => $role], $referer));
        exit;
    }

    /**
     * 設定ページに表示する投稿タイプ一覧を取得
     * 投稿・固定ページ＋自作カスタム投稿タイプ（public=true）のみ
     * プラグイン内部用の非公開投稿タイプは除外
     *
     * @return array slug => WP_Post_Type
     */
    public function get_available_post_types()
    {
        $types = get_post_types([
            'public'  => true,
            'show_ui' => true,
        ], 'objects');
        unset($types['attachment']);
        return $types;
    }

    /**
     * 編集権限を持つロール一覧を取得
     * edit_posts または edit_pages 権限を持つロールのみ
     *
     * @return array role_slug => WP_Role
     */
    public function get_available_roles()
    {
        $wp_roles = wp_roles();
        $roles = [];

        foreach ($wp_roles->roles as $slug => $role_data) {
            $caps = $role_data['capabilities'];
            if (!empty($caps['edit_posts']) || !empty($caps['edit_pages'])) {
                $roles[$slug] = $role_data;
            }
        }

        return $roles;
    }

    /**
     * 現在のアクティブタブ（ロール）を取得
     *
     * @param array $roles
     * @return string
     */
    protected function get_active_role($roles)
    {
        // GET パラメータを優先（タブ表示用・nonce不要）
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 表示用パラメータ
        $role_get = isset($_GET['apn_role']) ? sanitize_key(wp_unslash($_GET['apn_role'])) : '';
        if ($role_get && isset($roles[$role_get])) {
            return $role_get;
        }
        // POST から復元（タブ表示用・nonce不要）
        // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- 表示用パラメータ
        $role_post = isset($_POST['apn_active_role']) ? sanitize_key(wp_unslash($_POST['apn_active_role'])) : '';
        if ($role_post && isset($roles[$role_post])) {
            return $role_post;
        }
        // デフォルトは administrator
        if (isset($roles['administrator'])) {
            return 'administrator';
        }
        // なければ最初のロール
        return array_key_first($roles);
    }

    /**
     * 設定ページをレンダリング
     */
    public function render_settings_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $post_types = $this->get_available_post_types();
        $statuses   = $this->get_available_statuses();
        $roles      = $this->get_available_roles();
        $all_settings = $this->get_all_settings();
        $is_first   = empty($all_settings) && empty(get_option(self::OPTION_KEY));
        $active_role = $this->get_active_role($roles);
        $role_settings = $this->get_role_settings($active_role);
?>
        <div class="wrap apn-settings-wrap">
            <h1><?php esc_html_e('Admin Post Navigation Settings', 'admin-post-navigation'); ?></h1>

            <?php if ($is_first) : ?>
                <div class="apn-wizard-notice notice notice-info">
                    <p>
                        <strong><?php esc_html_e('Welcome to the initial setup.', 'admin-post-navigation'); ?></strong><br>
                        <?php esc_html_e('For each role, select the post types to enable navigation and the post statuses to include.', 'admin-post-navigation'); ?>
                    </p>
                </div>
            <?php endif; ?>

            <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 保存成功メッセージ表示用の表示パラメータ ?>
            <?php if (isset($_GET['apn_saved']) && sanitize_text_field(wp_unslash($_GET['apn_saved'])) === '1') : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('Settings saved.', 'admin-post-navigation'); ?></p>
                </div>
            <?php endif; ?>

            <h2 class="nav-tab-wrapper apn-role-tabs">
                <?php foreach ($roles as $slug => $role_data) : ?>
                    <a
                        href="<?php echo esc_url(add_query_arg('apn_role', $slug, admin_url('options-general.php?page=admin-post-navigation'))); ?>"
                        class="nav-tab <?php echo $active_role === $slug ? 'nav-tab-active' : ''; ?>"
                        data-role="<?php echo esc_attr($slug); ?>">
                        <?php echo esc_html(translate_user_role($role_data['name'])); ?>
                    </a>
                <?php endforeach; ?>
            </h2>

            <div id="poststuff" class="apn-layout">
                <div id="post-body" class="metabox-holder columns-2">
                    <div id="post-body-content">
                        <form method="post" action="">
                            <?php wp_nonce_field('apn_save_settings', 'apn_settings_nonce'); ?>
                            <input type="hidden" name="apn_active_role" value="<?php echo esc_attr($active_role); ?>">

                            <table class="widefat striped apn-post-types-table">
                                <thead>
                                    <tr>
                                        <th class="apn-col-enabled"><?php esc_html_e('Enabled', 'admin-post-navigation'); ?></th>
                                        <th class="apn-col-name"><?php esc_html_e('Post Type', 'admin-post-navigation'); ?></th>
                                        <th class="apn-col-slug"><?php esc_html_e('Slug', 'admin-post-navigation'); ?></th>
                                        <th class="apn-col-statuses"><?php esc_html_e('Post Statuses', 'admin-post-navigation'); ?></th>
                                        <th class="apn-col-arrow"><?php esc_html_e('Allow arrow keys', 'admin-post-navigation'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($post_types as $pt) :
                                        $setting = isset($role_settings[$pt->name]) && is_array($role_settings[$pt->name])
                                            ? [
                                                'enabled'   => !empty($role_settings[$pt->name]['enabled']),
                                                'statuses'  => !empty($role_settings[$pt->name]['statuses']) && is_array($role_settings[$pt->name]['statuses'])
                                                    ? array_values($role_settings[$pt->name]['statuses']) : ['publish'],
                                                'arrow_nav' => !empty($role_settings[$pt->name]['arrow_nav']),
                                            ]
                                            : ['enabled' => false, 'statuses' => ['publish'], 'arrow_nav' => false];
                                    ?>
                                        <tr>
                                            <td class="apn-col-enabled">
                                                <input
                                                    type="checkbox"
                                                    name="apn_settings[<?php echo esc_attr($pt->name); ?>][enabled]"
                                                    value="1"
                                                    <?php checked($setting['enabled']); ?>
                                                    class="apn-enabled-toggle">
                                            </td>
                                            <td class="apn-col-name">
                                                <span class="apn-menu-icon dashicons <?php echo esc_attr($pt->menu_icon ?: 'dashicons-admin-post'); ?>"></span>
                                                <strong><?php echo esc_html($pt->labels->name); ?></strong>
                                            </td>
                                            <td class="apn-col-slug">
                                                <code><?php echo esc_html($pt->name); ?></code>
                                            </td>
                                            <td class="apn-col-statuses">
                                                <?php foreach ($statuses as $status_slug => $status_label) : ?>
                                                    <label class="apn-status-label">
                                                        <input
                                                            type="checkbox"
                                                            name="apn_settings[<?php echo esc_attr($pt->name); ?>][statuses][]"
                                                            value="<?php echo esc_attr($status_slug); ?>"
                                                            <?php checked(in_array($status_slug, $setting['statuses'], true)); ?>>
                                                        <?php echo esc_html($status_label); ?>
                                                    </label>
                                                <?php endforeach; ?>
                                            </td>
                                            <td class="apn-col-arrow">
                                                <input
                                                    type="checkbox"
                                                    name="apn_settings[<?php echo esc_attr($pt->name); ?>][arrow_nav]"
                                                    value="1"
                                                    <?php checked($setting['arrow_nav']); ?>
                                                    title="<?php esc_attr_e('Move between posts with the ←/→ arrow keys', 'admin-post-navigation'); ?>">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>

                            <p class="submit">
                                <?php submit_button(
                                    __('Save Settings', 'admin-post-navigation'),
                                    'primary',
                                    'apn_settings_submit',
                                    false
                                ); ?>
                            </p>
                        </form>
                    </div>

                    <div id="postbox-container-1" class="postbox-container">
                        <div class="postbox apn-help-box">
                            <h2 class="hndle"><span><?php esc_html_e('Usage', 'admin-post-navigation'); ?></span></h2>
                            <div class="inside">
                                <ul>
                                    <li><?php esc_html_e('Use the tabs above to switch between roles and configure settings for each role.', 'admin-post-navigation'); ?></li>
                                    <li><?php esc_html_e('Navigation is displayed only on the edit screen of post types that have "Enabled" checked.', 'admin-post-navigation'); ?></li>
                                    <li><?php esc_html_e('Only posts with the selected "Post Statuses" will appear as candidates for previous/next/quick move.', 'admin-post-navigation'); ?></li>
                                    <li><?php esc_html_e('Sort order is determined by menu_order (manual ordering via Intuitive Custom Post Order, etc.) and then by post date.', 'admin-post-navigation'); ?></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
<?php
    }
}
