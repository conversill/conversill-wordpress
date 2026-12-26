<?php
/**
 * Admin settings page and option handling for Conversill Comments.
 *
 * @package Conversill_Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles Conversill plugin settings, sanitization, and admin notices.
 */
class Conversill_Settings {

	/**
	 * WordPress option key.
	 *
	 * @var string
	 */
	const OPTION_KEY = 'conversill_options';

	/**
	 * Settings page slug under Settings menu.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'conversill-comments';

	/**
	 * Default Conversill EU-only embed base URL.
	 *
	 * @var string
	 */
	const DEFAULT_EMBED_URL = 'https://embed.conversill.com';

	/**
	 * Optional Conversill Global CDN (Cloudflare) embed base URL.
	 *
	 * @var string
	 */
	const GLOBAL_EMBED_URL = 'https://embed-global.conversill.com';

	/**
	 * Allowed delivery endpoint presets.
	 *
	 * @var string[]
	 */
	const ALLOWED_EMBED_ENDPOINTS = array( 'eu', 'global', 'custom' );

	/**
	 * Allowed thread mapping strategies.
	 *
	 * @var string[]
	 */
	const ALLOWED_MAPPINGS = array( 'pathname', 'post_id', 'canonical', 'url' );

	/**
	 * Allowed widget theme modes.
	 *
	 * @var string[]
	 */
	const ALLOWED_THEMES = array( 'auto', 'light', 'dark' );

	/**
	 * Register WordPress hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_notices', array( __CLASS__, 'maybe_render_setup_notice' ) );
	}

	/**
	 * Return default plugin options.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'site_id'                  => '',
			'auto_replace_comments'    => true,
			'disable_native_comments'  => true,
			'mapping'                  => 'pathname',
			'theme'                    => 'auto',
			'post_types'               => array( 'post' ),
			'respect_comments_open'    => true,
			'disable_comment_reply_js' => true,
			'replace_comment_counts'   => false,
			'embed_endpoint'           => 'eu',
			'embed_base_url'           => self::DEFAULT_EMBED_URL,
		);
	}

	/**
	 * Infer delivery endpoint preset from an embed base URL.
	 *
	 * @param string $embed_base_url Saved embed base URL.
	 * @return string One of 'eu', 'global', or 'custom'.
	 */
	public static function infer_embed_endpoint( $embed_base_url ) {
		$norm = untrailingslashit( trim( (string) $embed_base_url ) );
		if ( '' === $norm || untrailingslashit( self::DEFAULT_EMBED_URL ) === $norm ) {
			return 'eu';
		}
		if ( untrailingslashit( self::GLOBAL_EMBED_URL ) === $norm ) {
			return 'global';
		}
		return 'custom';
	}

	/**
	 * Resolve the active embed base URL from plugin options.
	 *
	 * @param array|null $opts Optional settings array.
	 * @return string Normalized embed base URL without trailing slash.
	 */
	public static function resolve_embed_base_url( $opts = null ) {
		if ( ! is_array( $opts ) ) {
			$opts = self::get_options();
		}

		$endpoint = isset( $opts['embed_endpoint'] ) ? (string) $opts['embed_endpoint'] : 'eu';
		if ( 'global' === $endpoint ) {
			return untrailingslashit( self::GLOBAL_EMBED_URL );
		}
		if ( 'custom' === $endpoint && ! empty( $opts['embed_base_url'] ) ) {
			return untrailingslashit( (string) $opts['embed_base_url'] );
		}
		return untrailingslashit( self::DEFAULT_EMBED_URL );
	}

	/**
	 * Return merged plugin options.
	 *
	 * @return array
	 */
	public static function get_options() {
		$defaults = self::get_defaults();
		$saved    = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$merged = array_merge( $defaults, $saved );

		if ( ! in_array( $merged['mapping'], self::ALLOWED_MAPPINGS, true ) ) {
			$merged['mapping'] = $defaults['mapping'];
		}

		if ( ! in_array( $merged['theme'], self::ALLOWED_THEMES, true ) ) {
			$merged['theme'] = $defaults['theme'];
		}

		if ( ! is_array( $merged['post_types'] ) ) {
			$merged['post_types'] = $defaults['post_types'];
		}

		$merged['auto_replace_comments']    = (bool) $merged['auto_replace_comments'];
		$merged['disable_native_comments']  = (bool) $merged['disable_native_comments'];
		$merged['respect_comments_open']    = (bool) $merged['respect_comments_open'];
		$merged['disable_comment_reply_js'] = (bool) $merged['disable_comment_reply_js'];
		$merged['replace_comment_counts']   = (bool) $merged['replace_comment_counts'];
		$merged['embed_base_url']           = ! empty( $merged['embed_base_url'] )
			? untrailingslashit( (string) $merged['embed_base_url'] )
			: self::DEFAULT_EMBED_URL;

		if ( ! array_key_exists( 'embed_endpoint', $saved ) ) {
			$merged['embed_endpoint'] = self::infer_embed_endpoint( $merged['embed_base_url'] );
		} elseif ( ! in_array( $merged['embed_endpoint'], self::ALLOWED_EMBED_ENDPOINTS, true ) ) {
			$merged['embed_endpoint'] = 'eu';
		}

		$merged['embed_base_url'] = self::resolve_embed_base_url( $merged );

		return $merged;
	}

	/**
	 * Register Settings -> Conversill page.
	 */
	public static function register_menu() {
		add_options_page(
			__( 'Conversill Comments', 'conversill-comments' ),
			__( 'Conversill', 'conversill-comments' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Register option group and fields with the Settings API.
	 */
	public static function register_settings() {
		register_setting(
			'conversill_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_options' ),
				'default'           => self::get_defaults(),
			)
		);

		add_settings_section(
			'conversill_general_section',
			__( 'Connection & Display', 'conversill-comments' ),
			array( __CLASS__, 'render_general_section_intro' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'conversill_site_id',
			__( 'Site ID', 'conversill-comments' ),
			array( __CLASS__, 'render_site_id_field' ),
			self::PAGE_SLUG,
			'conversill_general_section',
			array( 'label_for' => 'conversill_site_id' )
		);

		add_settings_field(
			'conversill_replacement',
			__( 'Native Comments', 'conversill-comments' ),
			array( __CLASS__, 'render_replacement_field' ),
			self::PAGE_SLUG,
			'conversill_general_section'
		);

		add_settings_field(
			'conversill_mapping',
			__( 'Thread Mapping', 'conversill-comments' ),
			array( __CLASS__, 'render_mapping_field' ),
			self::PAGE_SLUG,
			'conversill_general_section',
			array( 'label_for' => 'conversill_mapping' )
		);

		add_settings_field(
			'conversill_theme',
			__( 'Theme', 'conversill-comments' ),
			array( __CLASS__, 'render_theme_field' ),
			self::PAGE_SLUG,
			'conversill_general_section',
			array( 'label_for' => 'conversill_theme' )
		);

		add_settings_field(
			'conversill_post_types',
			__( 'Enabled Post Types', 'conversill-comments' ),
			array( __CLASS__, 'render_post_types_field' ),
			self::PAGE_SLUG,
			'conversill_general_section'
		);

		add_settings_field(
			'conversill_behavior',
			__( 'Behavior', 'conversill-comments' ),
			array( __CLASS__, 'render_behavior_field' ),
			self::PAGE_SLUG,
			'conversill_general_section'
		);

		add_settings_section(
			'conversill_advanced_section',
			__( 'Delivery & Advanced', 'conversill-comments' ),
			array( __CLASS__, 'render_advanced_section_intro' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'conversill_embed_endpoint',
			__( 'Delivery Endpoint', 'conversill-comments' ),
			array( __CLASS__, 'render_embed_endpoint_field' ),
			self::PAGE_SLUG,
			'conversill_advanced_section'
		);

		add_settings_field(
			'conversill_embed_base_url',
			__( 'Custom Embed Base URL', 'conversill-comments' ),
			array( __CLASS__, 'render_embed_base_url_field' ),
			self::PAGE_SLUG,
			'conversill_advanced_section',
			array( 'label_for' => 'conversill_embed_base_url' )
		);
	}

	/**
	 * Strictly sanitize plugin options before saving.
	 *
	 * @param mixed $input Raw options input.
	 * @return array Sanitized options.
	 */
	public static function sanitize_options( $input ) {
		$defaults = self::get_defaults();

		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$site_id = '';
		if ( isset( $input['site_id'] ) && is_scalar( $input['site_id'] ) ) {
			$site_id = sanitize_text_field( trim( (string) $input['site_id'] ) );
			$site_id = preg_replace( '/\s+/', '', $site_id );
		}

		$mapping = $defaults['mapping'];
		if ( isset( $input['mapping'] ) && is_scalar( $input['mapping'] ) ) {
			$candidate_mapping = sanitize_key( (string) $input['mapping'] );
			if ( in_array( $candidate_mapping, self::ALLOWED_MAPPINGS, true ) ) {
				$mapping = $candidate_mapping;
			}
		}

		$theme = $defaults['theme'];
		if ( isset( $input['theme'] ) && is_scalar( $input['theme'] ) ) {
			$candidate_theme = sanitize_key( (string) $input['theme'] );
			if ( in_array( $candidate_theme, self::ALLOWED_THEMES, true ) ) {
				$theme = $candidate_theme;
			}
		}

		$post_types = array();
		if ( isset( $input['post_types'] ) && is_array( $input['post_types'] ) ) {
			$public_types = null;
			if ( function_exists( 'get_post_types' ) ) {
				$public_types = get_post_types( array( 'public' => true ), 'names' );
			}

			foreach ( $input['post_types'] as $raw_type ) {
				if ( ! is_scalar( $raw_type ) ) {
					continue;
				}
				$type = sanitize_key( (string) $raw_type );
				if ( '' === $type ) {
					continue;
				}
				if ( is_array( $public_types ) && ! empty( $public_types ) && ! in_array( $type, $public_types, true ) ) {
					continue;
				}
				$post_types[] = $type;
			}
			$post_types = array_values( array_unique( $post_types ) );
		}

		$embed_endpoint = null;
		if ( isset( $input['embed_endpoint'] ) && is_scalar( $input['embed_endpoint'] ) ) {
			$candidate_endpoint = sanitize_key( (string) $input['embed_endpoint'] );
			if ( in_array( $candidate_endpoint, self::ALLOWED_EMBED_ENDPOINTS, true ) ) {
				$embed_endpoint = $candidate_endpoint;
			}
		}

		$raw_custom_url = '';
		if ( isset( $input['embed_base_url'] ) && is_scalar( $input['embed_base_url'] ) ) {
			$raw_custom_url = trim( (string) $input['embed_base_url'] );
		}

		if ( null === $embed_endpoint ) {
			$embed_endpoint = self::infer_embed_endpoint( $raw_custom_url );
		}

		$embed_base_url = self::DEFAULT_EMBED_URL;
		if ( 'global' === $embed_endpoint ) {
			$embed_base_url = self::GLOBAL_EMBED_URL;
		} elseif ( 'custom' === $embed_endpoint ) {
			$clean_url = esc_url_raw( $raw_custom_url, array( 'https', 'http' ) );
			$parsed    = '' !== $clean_url ? wp_parse_url( $clean_url ) : false;
			if ( is_array( $parsed ) && ! empty( $parsed['scheme'] ) && ! empty( $parsed['host'] ) ) {
				$embed_base_url = untrailingslashit( $clean_url );
			} else {
				$embed_endpoint = 'eu';
				$embed_base_url = self::DEFAULT_EMBED_URL;
			}
		}

		return array(
			'site_id'                  => $site_id,
			'auto_replace_comments'    => ! empty( $input['auto_replace_comments'] ),
			'disable_native_comments'  => ! empty( $input['disable_native_comments'] ),
			'mapping'                  => $mapping,
			'theme'                    => $theme,
			'post_types'               => $post_types,
			'respect_comments_open'    => ! empty( $input['respect_comments_open'] ),
			'disable_comment_reply_js' => ! empty( $input['disable_comment_reply_js'] ),
			'replace_comment_counts'   => ! empty( $input['replace_comment_counts'] ),
			'embed_endpoint'           => $embed_endpoint,
			'embed_base_url'           => $embed_base_url,
		);
	}

	/**
	 * Display an admin notice until a Site ID is configured.
	 */
	public static function maybe_render_setup_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$opts = self::get_options();
		if ( ! empty( $opts['site_id'] ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'settings_page_' . self::PAGE_SLUG === $screen->id ) {
			return;
		}

		$settings_url = admin_url( 'options-general.php?page=' . self::PAGE_SLUG );
		?>
		<div class="notice notice-warning is-dismissible">
			<p>
				<strong><?php esc_html_e( 'Conversill Comments is not active yet.', 'conversill-comments' ); ?></strong>
				<?php esc_html_e( 'Native WordPress comments remain untouched until you configure a valid Site ID.', 'conversill-comments' ); ?>
				<a href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Configure Conversill', 'conversill-comments' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Render intro text for the general settings section.
	 */
	public static function render_general_section_intro() {
		echo '<p>' . esc_html__( 'Connect your WordPress site to Conversill. Native comments will not be replaced until a Site ID is saved.', 'conversill-comments' ) . '</p>';
	}

	/**
	 * Render intro text for the advanced settings section.
	 */
	public static function render_advanced_section_intro() {
		echo '<p>' . esc_html__( 'Choose between the default 100% EU endpoint, the opt-in Global Cloudflare CDN, or a custom reverse proxy URL. All endpoints share the exact same Hetzner EU origin and data.', 'conversill-comments' ) . '</p>';
	}

	/**
	 * Render Site ID text input.
	 */
	public static function render_site_id_field() {
		$opts = self::get_options();
		?>
		<input
			type="text"
			id="conversill_site_id"
			name="<?php echo esc_attr( self::OPTION_KEY ); ?>[site_id]"
			value="<?php echo esc_attr( $opts['site_id'] ); ?>"
			class="regular-text"
			placeholder="e.g. site_abc123"
			autocomplete="off"
		/>
		<p class="description">
			<?php esc_html_e( 'Find your Site ID in the Conversill dashboard under Site Settings. Leave blank to keep native WordPress comments active.', 'conversill-comments' ); ?>
		</p>
		<?php
	}

	/**
	 * Render one-click Native Comments replacement and disable checkboxes.
	 */
	public static function render_replacement_field() {
		$opts = self::get_options();
		?>
		<fieldset>
			<label style="display:block; margin-bottom:8px;">
				<input
					type="checkbox"
					name="<?php echo esc_attr( self::OPTION_KEY ); ?>[auto_replace_comments]"
					value="1"
					<?php checked( $opts['auto_replace_comments'] ); ?>
				/>
				<strong><?php esc_html_e( 'Automatically replace theme comments (Classic & Block/FSE themes)', 'conversill-comments' ); ?></strong>
				<span class="description" style="display:block; margin-left:24px;">
					<?php esc_html_e( 'Once a Site ID is saved, automatically replaces comments_template and core/comments blocks on enabled post types — no manual Site Editor edits required. Uncheck to place only the Conversill block or [conversill_comments] shortcode manually.', 'conversill-comments' ); ?>
				</span>
			</label>
			<label style="display:block;">
				<input
					type="checkbox"
					name="<?php echo esc_attr( self::OPTION_KEY ); ?>[disable_native_comments]"
					value="1"
					<?php checked( $opts['disable_native_comments'] ); ?>
				/>
				<strong><?php esc_html_e( 'Disable native WordPress comments (non-destructive, recommended)', 'conversill-comments' ); ?></strong>
				<span class="description" style="display:block; margin-left:24px;">
					<?php esc_html_e( 'Blocks native form (wp-comments-post.php), REST API, and Pingback/Trackback submissions, disables comment RSS feeds, and hides the wp-admin Comments menu, Admin Bar icon, and Recent Comments widget. Keeps per-post "Allow comments" toggles and existing comments untouched for WXR export or instant rollback.', 'conversill-comments' ); ?>
				</span>
			</label>
		</fieldset>
		<?php
	}

	/**
	 * Render Thread Mapping dropdown.
	 */
	public static function render_mapping_field() {
		$opts    = self::get_options();
		$choices = array(
			'pathname'  => __( 'URL pathname (recommended — matches static/migrated paths)', 'conversill-comments' ),
			'post_id'   => __( 'WordPress Post ID (wp-post-ID — survives permalink changes)', 'conversill-comments' ),
			'canonical' => __( 'Canonical URL pathname (<link rel="canonical">)', 'conversill-comments' ),
			'url'       => __( 'Full URL (origin + pathname)', 'conversill-comments' ),
		);
		?>
		<select id="conversill_mapping" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[mapping]">
			<?php foreach ( $choices as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $opts['mapping'], $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description">
			<?php esc_html_e( 'Determines how each post maps to a Conversill discussion thread.', 'conversill-comments' ); ?>
		</p>
		<?php
	}

	/**
	 * Render Theme dropdown.
	 */
	public static function render_theme_field() {
		$opts    = self::get_options();
		$choices = array(
			'auto'  => __( 'Auto (follow visitor system & site theme)', 'conversill-comments' ),
			'light' => __( 'Light', 'conversill-comments' ),
			'dark'  => __( 'Dark', 'conversill-comments' ),
		);
		?>
		<select id="conversill_theme" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[theme]">
			<?php foreach ( $choices as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $opts['theme'], $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Render Enabled Post Types checkboxes.
	 */
	public static function render_post_types_field() {
		$opts       = self::get_options();
		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $post_types['attachment'] );

		if ( empty( $post_types ) ) {
			echo '<p class="description">' . esc_html__( 'No public post types found.', 'conversill-comments' ) . '</p>';
			return;
		}
		?>
		<fieldset>
			<?php foreach ( $post_types as $post_type_slug => $post_type_obj ) : ?>
				<label style="display:block; margin-bottom:4px;">
					<input
						type="checkbox"
						name="<?php echo esc_attr( self::OPTION_KEY ); ?>[post_types][]"
						value="<?php echo esc_attr( $post_type_slug ); ?>"
						<?php checked( in_array( $post_type_slug, $opts['post_types'], true ) ); ?>
					/>
					<?php echo esc_html( $post_type_obj->labels->name ); ?>
					<code><?php echo esc_html( $post_type_slug ); ?></code>
				</label>
			<?php endforeach; ?>
		</fieldset>
		<p class="description">
			<?php esc_html_e( 'Select which post types automatically swap native comments for Conversill on Classic and Block (FSE) themes.', 'conversill-comments' ); ?>
		</p>
		<?php
	}

	/**
	 * Render Behavior checkboxes.
	 */
	public static function render_behavior_field() {
		$opts = self::get_options();
		?>
		<fieldset>
			<label style="display:block; margin-bottom:6px;">
				<input
					type="checkbox"
					name="<?php echo esc_attr( self::OPTION_KEY ); ?>[respect_comments_open]"
					value="1"
					<?php checked( $opts['respect_comments_open'] ); ?>
				/>
				<?php esc_html_e( 'Respect per-post "Allow comments" setting', 'conversill-comments' ); ?>
			</label>
			<label style="display:block; margin-bottom:6px;">
				<input
					type="checkbox"
					name="<?php echo esc_attr( self::OPTION_KEY ); ?>[disable_comment_reply_js]"
					value="1"
					<?php checked( $opts['disable_comment_reply_js'] ); ?>
				/>
				<?php esc_html_e( 'Dequeue WordPress comment-reply.js on posts using Conversill', 'conversill-comments' ); ?>
			</label>
			<label style="display:block;">
				<input
					type="checkbox"
					name="<?php echo esc_attr( self::OPTION_KEY ); ?>[replace_comment_counts]"
					value="1"
					<?php checked( $opts['replace_comment_counts'] ); ?>
				/>
				<?php esc_html_e( 'Replace theme comment count labels with live Conversill counts', 'conversill-comments' ); ?>
			</label>
		</fieldset>
		<p class="description">
			<?php esc_html_e( 'Enabling live comment counts adds data-site to embed.js so archive pages without the widget can still hydrate counts.', 'conversill-comments' ); ?>
		</p>
		<?php
	}

	/**
	 * Render Delivery Endpoint radio selector.
	 */
	public static function render_embed_endpoint_field() {
		$opts     = self::get_options();
		$endpoint = isset( $opts['embed_endpoint'] ) ? (string) $opts['embed_endpoint'] : 'eu';
		?>
		<fieldset>
			<label style="display:block; margin-bottom:8px;">
				<input
					type="radio"
					name="<?php echo esc_attr( self::OPTION_KEY ); ?>[embed_endpoint]"
					value="eu"
					<?php checked( $endpoint, 'eu' ); ?>
				/>
				<strong><?php esc_html_e( 'EU-Only (Default)', 'conversill-comments' ); ?></strong>
				— <code><?php echo esc_html( self::DEFAULT_EMBED_URL ); ?></code>
				<span class="description" style="display:block; margin-left:24px;">
					<?php esc_html_e( 'BunnyCDN EU → Hetzner EU. 100% EU visitor path with no Cloudflare proxy on comment readers.', 'conversill-comments' ); ?>
				</span>
			</label>
			<label style="display:block; margin-bottom:8px;">
				<input
					type="radio"
					name="<?php echo esc_attr( self::OPTION_KEY ); ?>[embed_endpoint]"
					value="global"
					<?php checked( $endpoint, 'global' ); ?>
				/>
				<strong><?php esc_html_e( 'Global CDN (Cloudflare)', 'conversill-comments' ); ?></strong>
				— <code><?php echo esc_html( self::GLOBAL_EMBED_URL ); ?></code>
				<span class="description" style="display:block; margin-left:24px;">
					<?php esc_html_e( 'Cloudflare global edge (300+ PoPs) → Hetzner EU. Lower latency for North America & APAC.', 'conversill-comments' ); ?>
				</span>
			</label>
			<label style="display:block;">
				<input
					type="radio"
					name="<?php echo esc_attr( self::OPTION_KEY ); ?>[embed_endpoint]"
					value="custom"
					<?php checked( $endpoint, 'custom' ); ?>
				/>
				<strong><?php esc_html_e( 'Custom / Reverse Proxy', 'conversill-comments' ); ?></strong>
				<span class="description" style="display:block; margin-left:24px;">
					<?php esc_html_e( 'Use the custom Embed Base URL specified below (for self-hosted or first-party reverse proxies).', 'conversill-comments' ); ?>
				</span>
			</label>
		</fieldset>
		<?php
	}

	/**
	 * Render Custom Embed Base URL text input.
	 */
	public static function render_embed_base_url_field() {
		$opts      = self::get_options();
		$is_custom = isset( $opts['embed_endpoint'] ) && 'custom' === $opts['embed_endpoint'];
		$value     = $is_custom ? $opts['embed_base_url'] : '';
		?>
		<input
			type="url"
			id="conversill_embed_base_url"
			name="<?php echo esc_attr( self::OPTION_KEY ); ?>[embed_base_url]"
			value="<?php echo esc_attr( $value ); ?>"
			class="regular-text code"
			placeholder="https://comments.example.com"
			<?php disabled( ! $is_custom ); ?>
		/>
		<p class="description">
			<?php esc_html_e( 'Only used when "Custom / Reverse Proxy" is selected above. Invalid or empty values fall back to EU-Only.', 'conversill-comments' ); ?>
		</p>
		<?php
	}

	/**
	 * Render the Settings -> Conversill admin screen.
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$opts          = self::get_options();
		$export_url    = admin_url( 'export.php' );
		$converter_url = 'https://conversill.com/tools/wordpress-converter';
		?>
		<div class="wrap conversill-settings-wrap">
			<style>
				.conversill-settings-grid {
					display: grid;
					grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr);
					gap: 24px;
					align-items: start;
					margin-top: 16px;
				}
				.conversill-card {
					background: #fff;
					border: 1px solid #c3c4c7;
					border-radius: 4px;
					padding: 16px 20px;
					margin-bottom: 16px;
					box-shadow: 0 1px 1px rgba(0, 0, 0, 0.04);
				}
				.conversill-card h2 {
					margin: 0 0 8px;
					font-size: 14px;
				}
				.conversill-card p {
					margin: 0 0 10px;
				}
				.conversill-card pre {
					background: #f6f7f7;
					border: 1px solid #dcdcde;
					padding: 8px 10px;
					overflow-x: auto;
					font-size: 12px;
					margin: 6px 0 10px;
				}
				.conversill-status-badge {
					display: inline-block;
					padding: 2px 8px;
					border-radius: 3px;
					font-size: 12px;
					font-weight: 600;
					margin-left: 8px;
					vertical-align: middle;
				}
				.conversill-status-active {
					background: #e7f6ec;
					color: #155724;
				}
				.conversill-status-inactive {
					background: #fcf0d5;
					color: #6b4e00;
				}
				@media (max-width: 960px) {
					.conversill-settings-grid {
						grid-template-columns: 1fr;
					}
				}
			</style>

			<h1>
				<?php esc_html_e( 'Conversill Comments', 'conversill-comments' ); ?>
				<?php if ( ! empty( $opts['site_id'] ) ) : ?>
					<span class="conversill-status-badge conversill-status-active"><?php esc_html_e( 'Active', 'conversill-comments' ); ?></span>
				<?php else : ?>
					<span class="conversill-status-badge conversill-status-inactive"><?php esc_html_e( 'Waiting for Site ID', 'conversill-comments' ); ?></span>
				<?php endif; ?>
			</h1>

			<?php if ( empty( $opts['site_id'] ) ) : ?>
				<div class="notice notice-warning inline" style="margin: 12px 0;">
					<p>
						<?php esc_html_e( 'Native WordPress comments are NOT replaced until you enter and save a valid Site ID below.', 'conversill-comments' ); ?>
					</p>
				</div>
			<?php endif; ?>

			<div class="conversill-settings-grid">
				<div>
					<form method="post" action="options.php">
						<?php
						settings_fields( 'conversill_settings_group' );
						do_settings_sections( self::PAGE_SLUG );
						submit_button( __( 'Save Settings', 'conversill-comments' ) );
						?>
					</form>
				</div>

				<aside>
					<div class="conversill-card">
						<h2><?php esc_html_e( 'Migrating from WordPress comments?', 'conversill-comments' ); ?></h2>
						<p><?php esc_html_e( 'Export your existing WordPress comments as a WXR XML file and convert them for import into Conversill.', 'conversill-comments' ); ?></p>
						<p>
							<a class="button button-secondary" href="<?php echo esc_url( $export_url ); ?>">
								<?php esc_html_e( 'Open Tools → Export', 'conversill-comments' ); ?>
							</a>
						</p>
						<p>
							<a href="<?php echo esc_url( $converter_url ); ?>" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'Open Conversill WordPress Converter', 'conversill-comments' ); ?>
							</a>
						</p>
					</div>

					<div class="conversill-card">
						<h2><?php esc_html_e( 'Shortcode & Block Usage', 'conversill-comments' ); ?></h2>
						<p><?php esc_html_e( 'With auto-replace enabled, both Classic and Block (FSE) themes swap native comments for Conversill automatically once a Site ID is saved.', 'conversill-comments' ); ?></p>
						<p><strong><?php esc_html_e( 'Shortcode', 'conversill-comments' ); ?></strong></p>
						<pre>[conversill_comments]</pre>
						<p><strong><?php esc_html_e( 'Optional overrides', 'conversill-comments' ); ?></strong></p>
						<pre>[conversill_comments slug="custom-thread" theme="dark" mapping="specific"]</pre>
						<p class="description">
							<?php esc_html_e( 'Use the Conversill Comments Gutenberg block or shortcode for custom layouts or per-post overrides. Duplicate renders on the same page are automatically suppressed.', 'conversill-comments' ); ?>
						</p>
					</div>
				</aside>
			</div>
		</div>
		<script>
			(function () {
				var input = document.getElementById('conversill_embed_base_url');
				if (!input) return;
				var radios = document.querySelectorAll('input[name="<?php echo esc_js( self::OPTION_KEY ); ?>[embed_endpoint]"]');
				function sync() {
					var selected = document.querySelector('input[name="<?php echo esc_js( self::OPTION_KEY ); ?>[embed_endpoint]"]:checked');
					var isCustom = selected && selected.value === 'custom';
					input.disabled = !isCustom;
				}
				radios.forEach(function (r) { r.addEventListener('change', sync); });
				sync();
			})();
		</script>
		<?php
	}
}
