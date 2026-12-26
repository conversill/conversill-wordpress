<?php
/**
 * Uninstall cleanup for Conversill Comments.
 *
 * @package Conversill_Comments
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'conversill_options' );
