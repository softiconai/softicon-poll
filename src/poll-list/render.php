<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

// the polls of Poll → All Polls, drawn by includes/class-poll-list.php (the [softicon_poll show="…"] shortcode too)
$alpl_list = ALPL_Poll\Poll_List::render(
	array(
		'show'        => $attributes['show'] ?? 'list',
		'count'       => $attributes['count'] ?? 5,
		'hide_closed' => ! empty( $attributes['hideClosed'] ),
		'titles'      => ! empty( $attributes['showTitles'] ),
		'categories'  => $attributes['categories'] ?? array(),
		'results'     => ! empty( $attributes['resultsOnly'] ),
	)
);
if ( '' === $alpl_list['html'] ) {
	return;
}
?>
<div <?php echo get_block_wrapper_attributes( $alpl_list['attributes'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() escapes ?>>
	<?php echo $alpl_list['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the polls' own block output, escaped where it is made ?>
</div>
