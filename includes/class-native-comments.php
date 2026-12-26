<?php
/**
 * Non-destructive disabling of native WordPress comment endpoints and admin UI.
 *
 * @package Conversill_Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Blocks native comment submissions and hides native admin comment clutter
 * without modifying wp_posts.comment_status, comments_open(), or historical wp_comments rows.
 */
class Conversill_Native_Comments {

	/**
	 * Check whether non-destructive native comment disabling is active.
	 *
	 * Always returns false until a Site ID is saved.
	 *
	 * @param array|null $opts Optional settings array.
	 * @return bool
	 */
	public static function is_enabled( $opts = null ) {
		if ( ! is_array( $opts ) ) {
			$opts = Conversill_Settings::get_options();
		}

		return ! empty( $opts['site_id'] ) && ! empty( $opts['disable_native_comments'] );
	}

	/**
	 * Register WordPress hooks.
	 */
	public static function init() {
		add_action( 'pre_comment_on_post', array( __CLASS__, 'block_comment_submission' ), 1 );
		add_filter( 'rest_pre_insert_comment', array( __CLASS__, 'block_rest_comment_insert' ), 10, 2 );
		add_filter( 'pings_open', array( __CLASS__, 'filter_pings_open' ), 20, 2 );
		add_filter( 'xmlrpc_methods', array( __CLASS__, 'filter_xmlrpc_methods' ), 20 );
		add_filter( 'wp_headers', array( __CLASS__, 'filter_wp_headers' ), 20 );
		add_filter( 'feed_links_show_comments_feed', array( __CLASS__, 'filter_show_comments_feed' ), 20 );
		add_action( 'template_redirect', array( __CLASS__, 'block_comments_feed' ), 9 );
		add_action( 'admin_menu', array( __CLASS__, 'remove_admin_menu' ), 99 );
		add_action( 'wp_before_admin_bar_render', array( __CLASS__, 'remove_admin_bar_node' ), 99 );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'remove_dashboard_widget' ), 99 );
	}

	/**
	 * Block direct POST submissions to wp-comments-post.php.
	 */
	public static function block_comment_submission() {
		if ( ! self::is_enabled() ) {
			return;
		}

		wp_die(
			esc_html__( 'Native WordPress comments are disabled. Please use the Conversill comment widget.', 'conversill-comments' ),
			esc_html__( 'Comments Disabled', 'conversill-comments' ),
			array( 'response' => 403 )
		);
	}

	/**
	 * Block comment creation via the WordPress REST API.
	 *
	 * @param mixed $prepared_comment Prepared comment object or array.
	 * @param mixed $request          REST request object.
	 * @return mixed WP_Error when disabled, otherwise original prepared comment.
	 */
	public static function block_rest_comment_insert( $prepared_comment, $request = null ) {
		if ( ! self::is_enabled() ) {
			return $prepared_comment;
		}

		return new WP_Error(
			'conversill_native_comments_disabled',
			__( 'Native WordPress comments are disabled. Please use the Conversill comment widget.', 'conversill-comments' ),
			array( 'status' => 403 )
		);
	}

	/**
	 * Close pingbacks and trackbacks without altering comments_open().
	 *
	 * @param bool $open    Current pings_open state.
	 * @param int  $post_id Post ID.
	 * @return bool
	 */
	public static function filter_pings_open( $open, $post_id = 0 ) {
		if ( ! self::is_enabled() ) {
			return $open;
		}

		return false;
	}

	/**
	 * Remove XML-RPC pingback methods.
	 *
	 * @param array $methods Registered XML-RPC methods.
	 * @return array
	 */
	public static function filter_xmlrpc_methods( $methods ) {
		if ( ! self::is_enabled() || ! is_array( $methods ) ) {
			return $methods;
		}

		unset( $methods['pingback.ping'] );
		unset( $methods['pingback.extensions.getPingbacks'] );

		return $methods;
	}

	/**
	 * Remove the X-Pingback HTTP response header.
	 *
	 * @param array $headers HTTP response headers.
	 * @return array
	 */
	public static function filter_wp_headers( $headers ) {
		if ( ! self::is_enabled() || ! is_array( $headers ) ) {
			return $headers;
		}

		unset( $headers['X-Pingback'] );

		return $headers;
	}

	/**
	 * Suppress native comments RSS feed links in document head.
	 *
	 * @param bool $show Whether to display comments feed links.
	 * @return bool
	 */
	public static function filter_show_comments_feed( $show ) {
		if ( ! self::is_enabled() ) {
			return $show;
		}

		return false;
	}

	/**
	 * Block direct access to native comments RSS feeds.
	 */
	public static function block_comments_feed() {
		if ( ! self::is_enabled() ) {
			return;
		}

		if ( function_exists( 'is_comment_feed' ) && is_comment_feed() ) {
			wp_die(
				esc_html__( 'Native WordPress comment feeds are disabled.', 'conversill-comments' ),
				esc_html__( 'Comments Feed Disabled', 'conversill-comments' ),
				array( 'response' => 403 )
			);
		}
	}

	/**
	 * Hide the Comments sidebar menu entry in wp-admin.
	 */
	public static function remove_admin_menu() {
		if ( ! self::is_enabled() ) {
			return;
		}

		remove_menu_page( 'edit-comments.php' );
	}

	/**
	 * Hide the Comments icon from the WordPress Admin Bar.
	 */
	public static function remove_admin_bar_node() {
		if ( ! self::is_enabled() ) {
			return;
		}

		global $wp_admin_bar;
		if ( is_object( $wp_admin_bar ) ) {
			$wp_admin_bar->remove_node( 'comments' );
		}
	}

	/**
	 * Remove the Recent Comments widget from the wp-admin Dashboard.
	 */
	public static function remove_dashboard_widget() {
		if ( ! self::is_enabled() ) {
			return;
		}

		remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
	}
}
