<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

// the Poll blocks inside, and what view.js needs to step through them; it adds the buttons
if ( '' === trim( $content ) ) {
	return;
}
$alpl_survey = array(
	'oneByOne' => ! isset( $attributes['oneByOne'] ) || (bool) $attributes['oneByOne'],
	'progress' => ! isset( $attributes['progress'] ) || (bool) $attributes['progress'],
	'submit'   => sanitize_text_field( $attributes['submitText'] ?? '' ),
	'thanks'   => sanitize_text_field( $attributes['thanks'] ?? '' ),
);
$alpl_wrapper = get_block_wrapper_attributes(
	array(
		'class'            => 'alpl_survey',
		'data-alpl-survey' => wp_json_encode( $alpl_survey ),
	)
);
?>
<div <?php echo $alpl_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() escapes ?>>
	<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Poll blocks' own output, escaped where it is made ?>
</div>
