<?php

/**
 * Plugin Name: Admin Post Navigation
 * Plugin URI: https://github.com/mitchie-NSKW/admin-post-navigation
 * Description: Adds previous/next post navigation links and a quick-move select box to the post edit screen. Supports per-post-type enable/disable and post status filtering. Respects manual menu order from the Intuitive Custom Post Order plugin.
 * Version: 1.2.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: 茄子川導彦
 * Author URI: https://x.com/nskw_g
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: admin-post-navigation
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('APN_VERSION', '1.2.0');
define('APN_FILE', __FILE__);
define('APN_DIR', plugin_dir_path(__FILE__));
define('APN_URL', plugin_dir_url(__FILE__));
define('APN_OPTION_KEY', 'apn_settings');

require_once APN_DIR . 'includes/class-apn-settings.php';

/**
 * 言語ファイルの読み込み
 */
add_action('init', function () {
    // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- GitHub配布時の翻訳読み込みに必要
    load_plugin_textdomain('admin-post-navigation', false, dirname(plugin_basename(APN_FILE)) . '/languages');
});

/**
 * メインプラグインクラス
 */
class Admin_Post_Navigation
{
    /**
     * 設定インスタンス
     *
     * @var APN_Settings
     */
    protected $settings;

    /**
     * コンストラクタ
     */
    public function __construct()
    {
        $this->settings = new APN_Settings();

        add_action('edit_form_top', [$this, 'render_navigation']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('enqueue_block_editor_assets', [$this, 'enqueue_block_assets']);

        // キャッシュ無効化（投稿の保存・削除・ゴミ箱移動でバージョンを上げる）
        add_action('save_post', [$this, 'invalidate_posts_cache']);
        add_action('deleted_post', [$this, 'invalidate_posts_cache']);
        add_action('trashed_post', [$this, 'invalidate_posts_cache']);
    }

    /**
     * CSS / JS を登録
     */
    public function enqueue_assets($hook)
    {
        $base = APN_URL;

        if (in_array($hook, ['post.php', 'post-new.php'], true)) {
            $css_path = APN_DIR . 'css/admin-post-navigation.css';
            $js_path  = APN_DIR . 'js/admin-post-navigation.js';
            $css_ver  = file_exists($css_path) ? filemtime($css_path) : APN_VERSION;
            $js_ver   = file_exists($js_path) ? filemtime($js_path) : APN_VERSION;

            wp_enqueue_style(
                'admin-post-navigation',
                $base . 'css/admin-post-navigation.css',
                [],
                $css_ver
            );
            wp_enqueue_script(
                'admin-post-navigation',
                $base . 'js/admin-post-navigation.js',
                ['jquery'],
                $js_ver,
                true
            );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- アセット読み込み判定用の表示パラメータ
        $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';
        if ($page === 'admin-post-navigation') {
            $settings_css_path = APN_DIR . 'css/admin-settings.css';
            $settings_ver      = file_exists($settings_css_path) ? filemtime($settings_css_path) : APN_VERSION;

            wp_enqueue_style('dashicons');
            wp_enqueue_style(
                'apn-settings',
                $base . 'css/admin-settings.css',
                [],
                $settings_ver
            );
        }
    }

    /**
     * 現在のユーザーのロール一覧を取得（複数ロール対応）
     *
     * @return string[] role slug の配列
     */
    protected function get_current_user_roles()
    {
        $user = wp_get_current_user();
        if (!$user || !$user->ID) {
            return [];
        }
        return (array) $user->roles;
    }

    /**
     * 現在のユーザーのプライマリロールを取得（後方互換用）
     *
     * @return string
     */
    protected function get_current_user_role()
    {
        $roles = $this->get_current_user_roles();
        return !empty($roles) ? $roles[0] : '';
    }

    /**
     * 全ロールの設定をマージした有効設定を取得
     * いずれかのロールで enabled=true なら有効、statuses は和集合
     *
     * @param string $post_type
     * @return array {enabled: bool, statuses: string[]}
     */
    protected function get_effective_settings($post_type)
    {
        $roles    = $this->get_current_user_roles();
        $enabled  = false;
        $statuses = [];

        $arrow_nav = false;
        foreach ($roles as $role) {
            $s = $this->settings->get_post_type_settings($role, $post_type);
            if (!empty($s['enabled'])) {
                $enabled  = true;
                $statuses = array_merge($statuses, (array) $s['statuses']);
            }
            if (!empty($s['arrow_nav'])) {
                $arrow_nav = true;
            }
        }

        return [
            'enabled'   => $enabled,
            'statuses'  => !empty($statuses) ? array_values(array_unique($statuses)) : ['publish'],
            'arrow_nav' => $arrow_nav,
        ];
    }

    /**
     * 投稿リストキャッシュのバージョンを取得
     *
     * @param string $post_type
     * @return int
     */
    protected function get_posts_version($post_type)
    {
        return (int) get_option('apn_posts_version_' . $post_type, 0);
    }

    /**
     * 投稿保存・削除時にその投稿タイプのキャッシュを全て無効化
     * バージョン番号を上げることで既存キャッシュキーを参照させなくする
     *
     * @param int $post_id
     */
    public function invalidate_posts_cache($post_id)
    {
        $post_type = get_post_type($post_id);
        if (!$post_type) {
            return;
        }
        update_option('apn_posts_version_' . $post_type, $this->get_posts_version($post_type) + 1);
    }

    /**
     * ブロックエディタ用アセットを読み込み、ナビデータをJSに渡す
     */
    public function enqueue_block_assets()
    {
        $screen = get_current_screen();
        if (!$screen || !$screen->is_block_editor) {
            return;
        }

        $post = get_post();
        if (!$post) {
            return;
        }

        // 設定で無効化されている投稿タイプは読み込まない
        $settings = $this->get_effective_settings($post->post_type);
        if (!$settings['enabled']) {
            return;
        }

        $posts = $this->get_all_posts($post);
        if (empty($posts)) {
            return;
        }

        $adjacent = $this->find_adjacent($posts, $post->ID);

        // 新規投稿（auto-draft）時は現在投稿がリストに無いので
        // 最後の投稿を「前」として扱う
        if ($post->post_status === 'auto-draft' && !empty($posts)) {
            $adjacent['prev'] = end($posts);
            $adjacent['next'] = null;
        }

        // JSに渡すデータを構築
        $nav_data = [
            'prev'      => null,
            'next'      => null,
            'currentId' => $post->ID,
            'posts'     => [],
            'arrowNav'  => !empty($settings['arrow_nav']),
            'labels'    => [
                'quickMove'         => __('Quick Move:', 'admin-post-navigation'),
                'selectDestination' => __('Select a destination', 'admin-post-navigation'),
            ],
        ];

        if ($adjacent['prev']) {
            $nav_data['prev'] = [
                'title' => $this->truncate_title($adjacent['prev']->post_title, 20),
                'url'   => get_edit_post_link($adjacent['prev']->ID, 'raw'),
            ];
        }
        if ($adjacent['next']) {
            $nav_data['next'] = [
                'title' => $this->truncate_title($adjacent['next']->post_title, 20),
                'url'   => get_edit_post_link($adjacent['next']->ID, 'raw'),
            ];
        }
        foreach ($posts as $p) {
            $nav_data['posts'][] = [
                'id'    => $p->ID,
                'title' => $this->truncate_title($p->post_title, 30),
                'url'   => get_edit_post_link($p->ID, 'raw'),
            ];
        }

        $base     = APN_URL;
        $css_path = APN_DIR . 'css/admin-post-navigation.css';
        $js_path  = APN_DIR . 'js/admin-post-navigation-block.js';
        $css_ver  = file_exists($css_path) ? filemtime($css_path) : APN_VERSION;
        $js_ver   = file_exists($js_path) ? filemtime($js_path) : APN_VERSION;

        wp_enqueue_style(
            'apn-block',
            $base . 'css/admin-post-navigation.css',
            [],
            $css_ver
        );

        wp_enqueue_script(
            'apn-block',
            $base . 'js/admin-post-navigation-block.js',
            ['wp-plugins', 'wp-edit-post', 'wp-element', 'wp-i18n', 'wp-components'],
            $js_ver,
            true
        );

        wp_localize_script('apn-block', 'apnBlockData', $nav_data);
    }

    /**
     * 現在の編集画面に表示する全投稿を取得
     * 結果は transient キャッシュ（投稿更新・削除でバージョン無効化）
     *
     * @param WP_Post $post 現在の投稿
     * @return WP_Post[] 投稿の配列
     */
    protected function get_all_posts($post)
    {
        $settings = $this->get_effective_settings($post->post_type);

        if (!$settings['enabled']) {
            return [];
        }

        $args = [
            'post_type'      => $post->post_type,
            'post_status'    => !empty($settings['statuses']) ? $settings['statuses'] : ['publish'],
            'posts_per_page' => -1,
            'orderby'        => ['menu_order' => 'ASC', 'date' => 'DESC'],
            'nopaging'       => true,
        ];

        /**
         * 取得条件を上書き可能にするフィルター
         */
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- apn_ は本プラグインのprefix
        $args = apply_filters('apn_query_args', $args, $post);

        // キャッシュキー（クエリ条件・ロール・バージョンを含める）
        $version   = $this->get_posts_version($post->post_type);
        $cache_key = 'apn_posts_' . $post->post_type . '_' . md5(
            wp_json_encode($args) . '|' . implode(',', $this->get_current_user_roles()) . '|' . $version
        );

        $cached = get_transient($cache_key);
        if (is_array($cached)) {
            return $cached;
        }

        $posts = get_posts($args);
        set_transient($cache_key, $posts, 10 * MINUTE_IN_SECONDS);

        return $posts;
    }

    /**
     * タイトルを指定文字数で切り詰める
     *
     * @param string $title 元タイトル（esc_html 済みを想定）
     * @param int    $max   最大文字数
     * @return string
     */
    protected function truncate_title($title, $max = 20)
    {
        if (mb_strlen($title, 'UTF-8') > $max) {
            return mb_substr($title, 0, $max, 'UTF-8') . '...';
        }
        return $title;
    }

    /**
     * 前/次の投稿を特定
     *
     * @param WP_Post[] $posts
     * @param int       $current_id
     * @return array {prev: WP_Post|null, next: WP_Post|null}
     */
    protected function find_adjacent($posts, $current_id)
    {
        $prev = null;
        $next = null;
        $index = false;

        foreach ($posts as $i => $p) {
            if ($p->ID == $current_id) {
                $index = $i;
                break;
            }
        }

        if ($index === false) {
            return ['prev' => null, 'next' => null];
        }

        if ($index > 0) {
            $prev = $posts[$index - 1];
        }
        if ($index < count($posts) - 1) {
            $next = $posts[$index + 1];
        }

        return ['prev' => $prev, 'next' => $next];
    }

    /**
     * ナビゲーションHTMLを出力
     *
     * @param WP_Post $post
     */
    public function render_navigation($post)
    {
        if (!$post || $post->post_status === 'auto-draft') {
            return;
        }

        // 設定で無効化されている投稿タイプは表示しない
        $settings = $this->get_effective_settings($post->post_type);
        if (!$settings['enabled']) {
            return;
        }

        $posts = $this->get_all_posts($post);

        if (empty($posts)) {
            return;
        }

        $adjacent   = $this->find_adjacent($posts, $post->ID);
        $prev_post  = $adjacent['prev'];
        $next_post  = $adjacent['next'];
        $has_select = count($posts) > 1;

        // ←→キー移動用のデータをクラシックJSへ渡す
        wp_localize_script('admin-post-navigation', 'apnNavData', [
            'arrowNav' => !empty($settings['arrow_nav']),
            'prevUrl'  => $prev_post ? get_edit_post_link($prev_post->ID, 'raw') : '',
            'nextUrl'  => $next_post ? get_edit_post_link($next_post->ID, 'raw') : '',
        ]);
?>
        <div class="admin-post-navigation">
            <div class="apn-navigation-links">
                <?php if ($prev_post) : ?>
                    <?php
                    $prev_title = $this->truncate_title(esc_html($prev_post->post_title), 20);
                    $prev_link  = get_edit_post_link($prev_post->ID, 'raw');
                    ?>
                    <a href="<?php echo esc_url($prev_link); ?>" class="apn-prev-post">
                        <span class="apn-arrow">◀︎</span>
                        <span class="apn-title"><?php echo esc_html($prev_title); ?></span>
                    </a>
                <?php else : ?>
                    <span class="apn-prev-post disabled">❙❙◀︎</span>
                <?php endif; ?>

                <?php if ($has_select) : ?>
                    <div class="apn-navigation-form">
                        <label for="apn-post-select"><?php esc_html_e('Quick Move:', 'admin-post-navigation'); ?></label>
                        <select id="apn-post-select">
                            <option disabled selected value=""><?php esc_html_e('Select a destination', 'admin-post-navigation'); ?></option>
                            <?php foreach ($posts as $p) :
                                $opt_title = $this->truncate_title(esc_html($p->post_title), 30);
                                $opt_link  = get_edit_post_link($p->ID, 'raw');
                                $is_current = ($p->ID == $post->ID);
                            ?>
                                <option value="<?php echo esc_url($opt_link); ?>" <?php selected($is_current); ?>>
                                    <?php echo esc_html($opt_title); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <?php if ($next_post) : ?>
                    <?php
                    $next_title = $this->truncate_title(esc_html($next_post->post_title), 20);
                    $next_link  = get_edit_post_link($next_post->ID, 'raw');
                    ?>
                    <a href="<?php echo esc_url($next_link); ?>" class="apn-next-post">
                        <span class="apn-title"><?php echo esc_html($next_title); ?></span>
                        <span class="apn-arrow">▶︎</span>
                    </a>
                <?php else : ?>
                    <span class="apn-next-post disabled">▶︎❙❙</span>
                <?php endif; ?>
            </div>
        </div>
<?php
    }
}

/**
 * プラグイン有効化時の処理
 * 初回設定ウィザードのためのリダイレクトフラグをセット
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- apn_ は本プラグインのprefix
function apn_activate()
{
    if (false === get_option(APN_OPTION_KEY)) {
        set_transient('apn_activation_redirect', true, 30);
    }
}
register_activation_hook(__FILE__, 'apn_activate');

/**
 * 有効化後のリダイレクト
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- apn_ は本プラグインのprefix
function apn_activation_redirect()
{
    if (get_transient('apn_activation_redirect')) {
        delete_transient('apn_activation_redirect');
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- リダイレクト判定用の表示パラメータ
        if (isset($_GET['page']) && sanitize_text_field(wp_unslash($_GET['page'])) === 'admin-post-navigation') {
            return;
        }
        wp_safe_redirect(admin_url('options-general.php?page=admin-post-navigation'));
        exit;
    }
}
add_action('admin_init', 'apn_activation_redirect');

new Admin_Post_Navigation();
