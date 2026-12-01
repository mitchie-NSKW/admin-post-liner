# Admin Post Navigation

A WordPress plugin that adds previous/next post navigation links and a quick-move select box to the post edit screen. Navigate between posts without returning to the post list.

投稿編集画面に前/次の投稿へのリンクとクイック移動セレクトボックスを表示するWordPressプラグイン。投稿一覧に戻ることなく投稿間をすばやく移動できます。

## Features

- Previous/Next post links
- Quick-move dropdown to jump to any post in the same post type
- **←/→ arrow key navigation** between posts (toggleable per post type)
- Works in both the Classic Editor and the Block Editor
- Per-role settings: configure which post types and post statuses are navigable for each user role
- Respects manual menu order when the "Intuitive Custom Post Order" plugin is active
- English and Japanese translations included

## Screenshots

- Classic Editor: navigation bar above the post title
- Block Editor: navigation at the top of the sidebar (via official `PluginPostStatusInfo` slot)
- Settings page with role tabs

## Installation

1. Upload the `admin-post-navigation` folder to `/wp-content/plugins/`
2. Activate the plugin through the **Plugins** menu in WordPress
3. On first activation, you will be redirected to **Settings > Admin Post Navigation**
4. Configure post types, post statuses, and arrow key navigation for each role
5. Open any post edit screen to see the navigation bar

## Requirements

- WordPress 5.8+
- PHP 7.4+

## Block Editor support

The Block Editor integration uses the official `PluginPostStatusInfo` slotFill API, rendering the navigation at the top of the Post sidebar panel. No DOM manipulation — stable across future WordPress versions.

## Author

**茄子川導彦 (Michihiko Nasukawa)**

- X: [@nskw_g](https://x.com/nskw_g)
- GitHub: [@mitchie-NSKW](https://github.com/mitchie-NSKW)

## License

GPLv2 or later — see [LICENSE](LICENSE)

## Disclaimer

This plugin is provided "as is", without warranty of any kind. The developer will not be liable for any damages or issues arising from the use of this plugin. Please use it at your own risk and take a backup before installation.

本プラグインは完全無料で提供されるものであり、ご利用に伴ういかなる不具合や損害についても開発者は一切の責任を負いかねます。必ず事前にバックアップをお取りの上、ご自身の責任においてご使用ください。
