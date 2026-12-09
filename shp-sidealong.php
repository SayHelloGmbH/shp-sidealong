<?php
/*
 * Plugin Name:       Say Hello: Sidealong
 * Plugin URI:        https://github.com/SayHelloGmbH/shp-sidealong
 * Description:       Adds Sidealong functionality to the website.
 * Author:            Say Hello GmbH
 * Author URI:        https://sayhello.ch/
 * Version:           1.12.0
 * Requires PHP:      8.0
 * Text Domain:       shp-sidealong
 * Domain Path:       /languages
 * Update URI:        https://github.com/SayHelloGmbH/shp-sidealong
 */

declare(strict_types=1);

namespace SayHello\Sidealong;

defined('ABSPATH') || exit;

if (!defined('WP_AUTO_UPDATE_CORE')) {
	define('WP_AUTO_UPDATE_CORE', false);
}

if (!defined('DISALLOW_FILE_EDIT')) {
	define('DISALLOW_FILE_EDIT', true);
}

if (!class_exists(Sidealong::class)) {
	class Sidealong
	{
		private const AUTOUPDATE_USER_META_KEY = 'shp_show_autoupdate_controls';
		private const AUTOUPDATE_NONCE_ACTION = 'shp_save_autoupdate_controls';
		private const AUTOUPDATE_NONCE_NAME = 'shp_autoupdate_controls_nonce';

		/**
		 * Registers all hooks used by the plugin.
		 *
		 * @return void
		 */
		public function run(): void
		{
			add_action('init', [$this, 'loadTextdomain']);

			add_action('show_user_profile', [$this, 'renderField']);
			add_action('edit_user_profile', [$this, 'renderField']);
			add_action('personal_options_update', [$this, 'saveField']);
			add_action('edit_user_profile_update', [$this, 'saveField']);

			add_filter('plugins_auto_update_enabled', [$this, 'filterAutoUpdateUi']);
			add_filter('themes_auto_update_enabled', [$this, 'filterAutoUpdateUi']);

			add_action('admin_head-update-core.php', [$this, 'hideCoreAutoUpdateControls']);
			add_action('admin_init', [$this, 'blockCoreAutoUpdateActions']);
			add_action('wp_ajax_toggle_auto_updates', [$this, 'blockAjaxToggleRequest'], 0);

			add_filter('block_editor_settings_all', [$this, 'disableResponsiveEditing']);
			add_filter('wp_enable_random_content_redirect', '__return_false');

			add_action('admin_init', [$this, 'hideUpdateNag']);
			add_action('admin_bar_menu', [$this, 'hideAdminBarElements'], 999);

			add_filter('manage_media_columns', [$this, 'addAltTextColumn']);
			add_action('manage_media_custom_column', [$this, 'renderAltTextColumn'], 10, 2);

			add_filter('wp_client_side_media_processing_enabled', '__return_false');
		}

		/**
		 * Loads the plugin translations from the languages folder.
		 *
		 * @return void
		 */
		public function loadTextdomain(): void
		{
			load_plugin_textdomain('shp-sidealong', false, basename(__DIR__) . '/languages');
		}

		/**
		 * Renders the automatic update controls opt-in field on the user profile screen.
		 *
		 * @param \WP_User $user The user whose profile is being edited.
		 * @return void
		 */
		public function renderField(\WP_User $user): void
		{
			if (!current_user_can('edit_user', $user->ID)) {
				return;
			}

			wp_nonce_field(self::AUTOUPDATE_NONCE_ACTION, self::AUTOUPDATE_NONCE_NAME);
			?>
			<h2><?php esc_html_e('Automatic update controls', 'shp-sidealong'); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<?php esc_html_e('Show automatic update controls', 'shp-sidealong'); ?>
					</th>
					<td>
						<label for="<?php echo esc_attr(self::AUTOUPDATE_USER_META_KEY); ?>">
							<input
								name="<?php echo esc_attr(self::AUTOUPDATE_USER_META_KEY); ?>"
								type="checkbox"
								id="<?php echo esc_attr(self::AUTOUPDATE_USER_META_KEY); ?>"
								value="1"
								<?php checked($this->userShowsControls($user->ID)); ?> />
							<?php esc_html_e('Allow this user to see and use automatic update controls in WordPress admin.', 'shp-sidealong'); ?>
						</label>
					</td>
				</tr>
			</table>
			<?php
		}

		/**
		 * Saves the automatic update controls opt-in when a user profile is updated.
		 *
		 * @param int $user_id The ID of the user being saved.
		 * @return void
		 */
		public function saveField(int $user_id): void
		{
			if (!current_user_can('edit_user', $user_id)) {
				return;
			}

			$nonce = $_POST[self::AUTOUPDATE_NONCE_NAME] ?? '';
			if (!is_string($nonce) || !wp_verify_nonce(sanitize_text_field(wp_unslash($nonce)), self::AUTOUPDATE_NONCE_ACTION)) {
				return;
			}

			update_user_meta($user_id, self::AUTOUPDATE_USER_META_KEY, !empty($_POST[self::AUTOUPDATE_USER_META_KEY]) ? '1' : '0');
		}

		/**
		 * Checks whether the current user may see and use the automatic update controls.
		 * The user must be logged in, have at least one update capability and have
		 * opted in on their profile.
		 *
		 * Don't turn this into a WP Abilities API ability checked via wp_get_ability():
		 * looking an ability up on admin_init and the auto-update filters initialises the
		 * Abilities API before rest_api_init, so the MCP adapter bundled with Elementor
		 * misses wp_abilities_api_init and logs "ability not found" notices.
		 *
		 * @return bool
		 */
		private function currentUserCanManageAutomaticUpdateControls(): bool
		{
			if (!is_user_logged_in()) {
				return false;
			}

			if (!current_user_can('update_core')
				&& !current_user_can('update_plugins')
				&& !current_user_can('update_themes')
			) {
				return false;
			}

			return $this->userShowsControls(get_current_user_id());
		}

		/**
		 * Hides the plugin and theme auto-update toggles from users who may not use them.
		 *
		 * @param bool $enabled Whether the auto-update UI is enabled.
		 * @return bool
		 */
		public function filterAutoUpdateUi(bool $enabled): bool
		{
			return $enabled && $this->currentUserCanManageAutomaticUpdateControls();
		}

		/**
		 * Hides the core auto-update status on the Updates screen from users who may not use it.
		 *
		 * @return void
		 */
		public function hideCoreAutoUpdateControls(): void
		{
			if ($this->currentUserCanManageAutomaticUpdateControls()) {
				return;
			}

			echo '<style>.auto-update-status{display:none !important;}</style>';
		}

		/**
		 * Blocks changes to the core major auto-update setting by users who may not use it.
		 *
		 * @return void
		 */
		public function blockCoreAutoUpdateActions(): void
		{
			if ($this->currentUserCanManageAutomaticUpdateControls()) {
				return;
			}

			$action = isset($_GET['action']) && is_string($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
			if ('core-major-auto-updates-settings' !== $action) {
				return;
			}

			wp_die(esc_html__('Sorry, you are not allowed to manage automatic update controls.', 'shp-sidealong'), 403);
		}

		/**
		 * Rejects AJAX requests to toggle plugin or theme auto-updates by users who may not use them.
		 * Runs before the core handler, which is never reached when the request is rejected.
		 *
		 * @return void
		 */
		public function blockAjaxToggleRequest(): void
		{
			if ($this->currentUserCanManageAutomaticUpdateControls()) {
				return;
			}

			wp_send_json_error(
				['error' => __('Sorry, you are not allowed to manage automatic updates.', 'shp-sidealong')],
				403
			);
		}

		/**
		 * Checks whether a user has opted in to see the automatic update controls.
		 *
		 * @param int $user_id The user ID.
		 * @return bool
		 */
		private function userShowsControls(int $user_id): bool
		{
			return '1' === get_user_meta($user_id, self::AUTOUPDATE_USER_META_KEY, true);
		}

		/**
		 * Disables responsive editing (WordPress 7.1)
		 *
		 * @param array<string, mixed> $settings The unmodified settings
		 * @return array<string, mixed>
		 */
		public function disableResponsiveEditing(array $settings): array
		{
			$settings['responsiveEditingEnabled'] = false;
			return $settings;
		}

		/**
		 * Removes the WordPress update notice from the admin screens.
		 *
		 * @return void
		 */
		public function hideUpdateNag(): void
		{
			remove_action('admin_notices', 'update_nag', 3);
			remove_action('network_admin_notices', 'update_nag', 3);
		}

		/**
		 * Removes the Updates, WordPress logo and "Edit site" (Site Editor) items
		 * from the admin bar.
		 *
		 * @param \WP_Admin_Bar $wp_admin_bar The admin bar instance.
		 * @return void
		 */
		public function hideAdminBarElements(\WP_Admin_Bar $wp_admin_bar): void
		{
			$wp_admin_bar->remove_node('updates');
			$wp_admin_bar->remove_node('wp-logo');
			$wp_admin_bar->remove_node('site-editor');
		}

		/**
		 * Adds an Alt text column to the media library list view, after the File column.
		 *
		 * @param array<string, string> $columns The list table columns.
		 * @return array<string, string>
		 */
		public function addAltTextColumn(array $columns): array
		{
			$label = __('Alt text', 'shp-sidealong');
			$result = [];

			foreach ($columns as $key => $title) {
				$result[$key] = $title;
				if ('title' === $key) {
					$result['shp_alt_text'] = $label;
				}
			}

			if (!isset($result['shp_alt_text'])) {
				$result['shp_alt_text'] = $label;
			}

			return $result;
		}

		/**
		 * Renders the alt text of an attachment in the media library list view.
		 * Shows a dash for images without alt text and leaves the cell empty for other file types.
		 *
		 * @param string $column_name The name of the column being rendered.
		 * @param int    $post_id     The attachment ID.
		 * @return void
		 */
		public function renderAltTextColumn(string $column_name, int $post_id): void
		{
			if ('shp_alt_text' !== $column_name || !wp_attachment_is_image($post_id)) {
				return;
			}

			$alt = get_post_meta($post_id, '_wp_attachment_image_alt', true);

			if (!is_string($alt) || '' === trim($alt)) {
				echo '<span aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__('No alt text', 'shp-sidealong') . '</span>';
				return;
			}

			echo esc_html($alt);
		}
	}

	require_once __DIR__ . '/src/Comments.php';
	require_once __DIR__ . '/src/Updater.php';

	(new Sidealong())->run();
	(new Comments())->run();

	if (is_admin() || wp_doing_cron() || (defined('WP_CLI') && WP_CLI)) {
		(new Updater(__FILE__))->run();
	}
}
