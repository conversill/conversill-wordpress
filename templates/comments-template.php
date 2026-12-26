<?php
/**
 * Replacement comments template for Classic WordPress themes.
 *
 * @package Conversill_Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="comments-area conversill-comments-area">
	<?php
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped inside Conversill_Embed::render_widget().
	echo Conversill_Embed::render_widget();
	?>
</section>
