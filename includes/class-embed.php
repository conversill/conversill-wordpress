<?php
/**
 * Frontend embed rendering, script loading, shortcode, and block integration.
 *
 * @package Conversill_Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Integrates the Conversill custom element and embed script with WordPress.
 */
class Conversill_Embed {

	/**
	 * Enqueued script handle.
	 *
	 * @var string
	 */
	const SCRIPT_HANDLE = 'conversill-embed';

	/**
	 * Tracks whether the Conversill widget has already been rendered in this request.
	 *
	 * @var bool
	 */
	private static $widget_rendered = false;

	/**
	 * Reset per-request render deduplication state.
	 */
	public static function reset_render_state() {
		self::$widget_rendered = false;
	}

	/**
	 * Register WordPress hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_shortcode_and_block' ) );
		add_filter( 'comments_template', array( __CLASS__, 'filter_comments_template' ), 20 );
		add_filter( 'pre_render_block', array( __CLASS__, 'filter_pre_render_block' ), 20, 3 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_assets' ), 20 );
		add_filter( 'script_loader_tag', array( __CLASS__, 'filter_script_loader_tag' ), 10, 3 );
		add_filter( 'comments_number', array( __CLASS__, 'filter_comments_number' ), 20, 2 );
	}

	/**
	 * Register [conversill_comments] shortcode and Gutenberg block.
	 */
	public static function register_shortcode_and_block() {
		add_shortcode( 'conversill_comments', array( __CLASS__, 'render_shortcode' ) );

		$block_dir = CONVERSILL_PLUGIN_DIR . 'blocks/comments';
		if ( function_exists( 'register_block_type' ) && file_exists( $block_dir . '/block.json' ) ) {
			register_block_type(
				$block_dir,
				array(
					'render_callback' => array( __CLASS__, 'render_block' ),
				)
			);
		}
	}

	/**
	 * Compute the Conversill thread slug for a WordPress post.
	 *
	 * @param int        $post_id WordPress post ID.
	 * @param array|null $opts    Optional settings array.
	 * @return string
	 */
	public static function get_post_slug( $post_id, $opts = null ) {
		if ( ! is_array( $opts ) ) {
			$opts = Conversill_Settings::get_options();
		}

		$post_id = absint( $post_id );
		$mapping = isset( $opts['mapping'] ) ? (string) $opts['mapping'] : 'pathname';

		if ( 'post_id' === $mapping ) {
			return 'wp-post-' . $post_id;
		}

		$permalink = get_permalink( $post_id );
		if ( ! $permalink ) {
			return '/';
		}

		$path = wp_parse_url( $permalink, PHP_URL_PATH );
		$norm = is_string( $path ) ? rtrim( $path, '/' ) : '';
		if ( '' === $norm ) {
			$norm = '/';
		}

		if ( 'url' === $mapping ) {
			$scheme = wp_parse_url( $permalink, PHP_URL_SCHEME );
			$host   = wp_parse_url( $permalink, PHP_URL_HOST );
			$port   = wp_parse_url( $permalink, PHP_URL_PORT );
			if ( is_string( $scheme ) && '' !== $scheme && is_string( $host ) && '' !== $host ) {
				return $scheme . '://' . $host . ( $port ? ':' . (int) $port : '' ) . $norm;
			}
		}

		return $norm;
	}

	/**
	 * Check whether Conversill should replace native comments for a post.
	 *
	 * @param int        $post_id WordPress post ID.
	 * @param array|null $opts    Optional settings array.
	 * @return bool
	 */
	public static function is_active_for_post( $post_id = 0, $opts = null ) {
		if ( ! is_array( $opts ) ) {
			$opts = Conversill_Settings::get_options();
		}

		if ( empty( $opts['site_id'] ) ) {
			return false;
		}

		$post_id = $post_id ? absint( $post_id ) : absint( get_the_ID() );
		if ( ! $post_id ) {
			return false;
		}

		$post_type     = function_exists( 'get_post_type' ) ? get_post_type( $post_id ) : '';
		$enabled_types = isset( $opts['post_types'] ) && is_array( $opts['post_types'] ) ? $opts['post_types'] : array( 'post' );

		if ( ! $post_type || ! in_array( $post_type, $enabled_types, true ) ) {
			return false;
		}

		if ( ! empty( $opts['respect_comments_open'] ) && function_exists( 'comments_open' ) && ! comments_open( $post_id ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Render the Conversill comments custom element markup.
	 *
	 * @param array $args Optional overrides: slug, theme, mapping, post_id.
	 * @return string Escaped HTML markup, or empty string if Site ID is unset.
	 */
	public static function render_widget( $args = array() ) {
		$opts = Conversill_Settings::get_options();
		if ( empty( $opts['site_id'] ) ) {
			return '';
		}

		if ( ! is_array( $args ) ) {
			$args = array();
		}

		$post_id = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : 0;
		if ( ! $post_id && function_exists( 'get_the_ID' ) ) {
			$post_id = absint( get_the_ID() );
		}

		$mapping = $opts['mapping'];
		if ( isset( $args['mapping'] ) && is_scalar( $args['mapping'] ) && '' !== (string) $args['mapping'] ) {
			$candidate_mapping = sanitize_key( (string) $args['mapping'] );
			$allowed_override  = array_merge( Conversill_Settings::ALLOWED_MAPPINGS, array( 'specific' ) );
			if ( in_array( $candidate_mapping, $allowed_override, true ) ) {
				$mapping = $candidate_mapping;
			}
		}

		$theme = $opts['theme'];
		if ( isset( $args['theme'] ) && is_scalar( $args['theme'] ) && '' !== (string) $args['theme'] ) {
			$candidate_theme = sanitize_key( (string) $args['theme'] );
			if ( in_array( $candidate_theme, Conversill_Settings::ALLOWED_THEMES, true ) ) {
				$theme = $candidate_theme;
			}
		}

		$explicit_slug = '';
		if ( isset( $args['slug'] ) && is_scalar( $args['slug'] ) ) {
			$explicit_slug = trim( sanitize_text_field( (string) $args['slug'] ) );
		}

		$data_mapping = $mapping;
		$data_slug    = '';

		if ( '' !== $explicit_slug ) {
			$data_mapping = 'specific';
			$data_slug    = $explicit_slug;
		} elseif ( 'post_id' === $mapping ) {
			$data_mapping = 'specific';
			$data_slug    = self::get_post_slug(
				$post_id,
				array_merge( $opts, array( 'mapping' => 'post_id' ) )
			);
		}

		$attrs = array(
			'data-site="' . esc_attr( $opts['site_id'] ) . '"',
			'data-mapping="' . esc_attr( $data_mapping ) . '"',
		);

		if ( '' !== $data_slug ) {
			$attrs[] = 'data-slug="' . esc_attr( $data_slug ) . '"';
		}

		$attrs[] = 'data-theme="' . esc_attr( $theme ) . '"';

		$default_base = untrailingslashit( Conversill_Settings::DEFAULT_EMBED_URL );
		$embed_base   = Conversill_Settings::resolve_embed_base_url( $opts );
		if ( '' !== $embed_base && $embed_base !== $default_base ) {
			$attrs[] = 'data-api="' . esc_url( $embed_base ) . '"';
		}

		self::enqueue_script( $opts );
		self::$widget_rendered = true;

		return '<div id="conversill-comments"><conversill-comments ' . implode( ' ', $attrs ) . '></conversill-comments></div>';
	}

	/**
	 * Enqueue the Conversill embed script on the front end.
	 *
	 * @param array|null $opts Optional settings array.
	 */
	public static function enqueue_script( $opts = null ) {
		if ( is_admin() ) {
			return;
		}

		if ( ! is_array( $opts ) ) {
			$opts = Conversill_Settings::get_options();
		}

		if ( empty( $opts['site_id'] ) ) {
			return;
		}

		$embed_base = Conversill_Settings::resolve_embed_base_url( $opts );
		$src        = $embed_base . '/v1/embed.js';
		$wp_version = isset( $GLOBALS['wp_version'] ) ? (string) $GLOBALS['wp_version'] : '6.0';

		if ( version_compare( $wp_version, '6.3', '>=' ) ) {
			wp_enqueue_script(
				self::SCRIPT_HANDLE,
				$src,
				array(),
				CONVERSILL_VERSION,
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		} else {
			wp_enqueue_script(
				self::SCRIPT_HANDLE,
				$src,
				array(),
				CONVERSILL_VERSION,
				true
			);
		}
	}

	/**
	 * Add defer (for WP 6.0-6.2) and optional data-site/data-api attributes.
	 *
	 * @param string $tag    Script HTML tag.
	 * @param string $handle Script handle.
	 * @param string $src    Script source URL.
	 * @return string
	 */
	public static function filter_script_loader_tag( $tag, $handle, $src ) {
		if ( self::SCRIPT_HANDLE !== $handle ) {
			return $tag;
		}

		$extra = '';
		if ( false === strpos( $tag, ' defer' ) ) {
			$extra .= ' defer';
		}

		$opts = Conversill_Settings::get_options();
		if ( ! empty( $opts['replace_comment_counts'] ) && ! empty( $opts['site_id'] ) ) {
			if ( false === strpos( $tag, 'data-site=' ) ) {
				$extra .= ' data-site="' . esc_attr( $opts['site_id'] ) . '"';
			}

			$default_base = untrailingslashit( Conversill_Settings::DEFAULT_EMBED_URL );
			$embed_base   = Conversill_Settings::resolve_embed_base_url( $opts );
			if ( '' !== $embed_base && $embed_base !== $default_base && false === strpos( $tag, 'data-api=' ) ) {
				$extra .= ' data-api="' . esc_url( $embed_base ) . '"';
			}
		}

		if ( '' !== $extra ) {
			$updated = preg_replace( '/^<script\b/i', '<script' . $extra, $tag, 1 );
			if ( is_string( $updated ) ) {
				return $updated;
			}
		}

		return $tag;
	}

	/**
	 * Replace the Classic theme comments template when Conversill is active.
	 *
	 * @param string $template Path to the active comments template.
	 * @return string
	 */
	public static function filter_comments_template( $template ) {
		if ( is_admin() || ! is_singular() ) {
			return $template;
		}

		$opts = Conversill_Settings::get_options();
		if ( empty( $opts['auto_replace_comments'] ) ) {
			return $template;
		}

		if ( ! self::is_active_for_post( get_the_ID(), $opts ) ) {
			return $template;
		}

		return CONVERSILL_PLUGIN_DIR . 'templates/comments-template.php';
	}

	/**
	 * Replace core comments blocks in Block (FSE) themes before inner blocks render.
	 *
	 * @param string|null   $pre_render   Short-circuit return value.
	 * @param array         $parsed_block Parsed block array.
	 * @param WP_Block|null $parent_block Optional parent block instance.
	 * @return string|null
	 */
	public static function filter_pre_render_block( $pre_render, $parsed_block, $parent_block = null ) {
		if ( null !== $pre_render ) {
			return $pre_render;
		}

		if ( is_admin() || ! is_singular() || ! is_array( $parsed_block ) ) {
			return $pre_render;
		}

		$block_name = isset( $parsed_block['blockName'] ) ? (string) $parsed_block['blockName'] : '';
		if ( ! in_array( $block_name, array( 'core/comments', 'core/post-comments', 'core/post-comments-form' ), true ) ) {
			return $pre_render;
		}

		$opts = Conversill_Settings::get_options();
		if ( empty( $opts['site_id'] ) || empty( $opts['auto_replace_comments'] ) ) {
			return $pre_render;
		}

		$post_id = function_exists( 'get_the_ID' ) ? absint( get_the_ID() ) : 0;
		if ( ! self::is_active_for_post( $post_id, $opts ) ) {
			$post_type     = ( $post_id && function_exists( 'get_post_type' ) ) ? get_post_type( $post_id ) : '';
			$enabled_types = isset( $opts['post_types'] ) && is_array( $opts['post_types'] ) ? $opts['post_types'] : array( 'post' );
			if ( ! empty( $opts['disable_native_comments'] ) && $post_type && in_array( $post_type, $enabled_types, true ) ) {
				return '';
			}
			return $pre_render;
		}

		if ( function_exists( 'post_password_required' ) && post_password_required( $post_id ) ) {
			return '';
		}

		if ( self::$widget_rendered ) {
			return '';
		}

		$widget = self::render_widget( array( 'post_id' => $post_id ) );
		if ( '' === $widget ) {
			return '';
		}

		return '<section id="comments" class="wp-block-comments comments-area conversill-comments-area">' . $widget . '</section>';
	}

	/**
	 * Enqueue Conversill assets and optionally dequeue core comment-reply.js.
	 */
	public static function maybe_enqueue_assets() {
		if ( is_admin() ) {
			return;
		}

		$opts = Conversill_Settings::get_options();
		if ( empty( $opts['site_id'] ) ) {
			return;
		}

		if ( ! empty( $opts['auto_replace_comments'] ) && is_singular() && self::is_active_for_post( get_the_ID(), $opts ) ) {
			self::enqueue_script( $opts );

			if ( ( Conversill_Native_Comments::is_enabled( $opts ) || ! empty( $opts['disable_comment_reply_js'] ) ) && function_exists( 'wp_dequeue_script' ) ) {
				wp_dequeue_script( 'comment-reply' );
			}
		} elseif ( ! empty( $opts['replace_comment_counts'] ) ) {
			self::enqueue_script( $opts );
		}
	}

	/**
	 * Replace front-end comment count text with a Conversill count placeholder.
	 *
	 * @param string $output Formatted comment count string.
	 * @param int    $number Native comment count number.
	 * @return string
	 */
	public static function filter_comments_number( $output, $number ) {
		if ( is_admin() ) {
			return $output;
		}

		$opts = Conversill_Settings::get_options();
		if ( empty( $opts['site_id'] ) || empty( $opts['replace_comment_counts'] ) ) {
			return $output;
		}

		$post_id = function_exists( 'get_the_ID' ) ? absint( get_the_ID() ) : 0;
		if ( ! $post_id ) {
			return $output;
		}

		$post_type     = function_exists( 'get_post_type' ) ? get_post_type( $post_id ) : '';
		$enabled_types = isset( $opts['post_types'] ) && is_array( $opts['post_types'] ) ? $opts['post_types'] : array( 'post' );

		if ( ! $post_type || ! in_array( $post_type, $enabled_types, true ) ) {
			return $output;
		}

		$slug = self::get_post_slug( $post_id, $opts );
		self::enqueue_script( $opts );

		return '<span data-conversill-count="' . esc_attr( $slug ) . '">0</span>';
	}

	/**
	 * Render the [conversill_comments] shortcode.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts ) {
		$parsed = shortcode_atts(
			array(
				'slug'    => '',
				'theme'   => '',
				'mapping' => '',
				'post_id' => 0,
			),
			is_array( $atts ) ? $atts : array(),
			'conversill_comments'
		);

		return self::render_widget( $parsed );
	}

	/**
	 * Render the conversill/comments Gutenberg block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$args = array();
		if ( is_array( $attributes ) ) {
			if ( isset( $attributes['slug'] ) ) {
				$args['slug'] = (string) $attributes['slug'];
			}
			if ( isset( $attributes['theme'] ) ) {
				$args['theme'] = (string) $attributes['theme'];
			}
		}

		return self::render_widget( $args );
	}
}
