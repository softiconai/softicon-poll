<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

$alpl = ALPL_Poll\Block::settings( $attributes );
// settings changed by another filter, or a half-finished update, still render
$alpl['type'] = $alpl['type'] ?? 'choice';

// the editor gives every poll an id; a poll of answers needs two, a typed one (rating, Like, an add-on's) has its own
if ( '' === $alpl['id'] || count( $alpl['options'] ) < ( 'choice' === $alpl['type'] ? 2 : 1 ) ) {
	return;
}

// colors become css variables so the stylesheet keeps the fallbacks
$alpl_style = '';
foreach ( array(
	'bgColor'         => '--alpl-bg',
	'textColor'       => '--alpl-text',
	'accentColor'     => '--alpl-accent',
	'barBgColor'      => '--alpl-bar-bg',
	'borderColor'     => '--alpl-border',
	'buttonColor'     => '--alpl-button',
	'buttonTextColor' => '--alpl-button-text',
) as $alpl_attr => $alpl_var ) {
	$alpl_color = ALPL_Poll\Block::color( $attributes[ $alpl_attr ] ?? '' );
	if ( $alpl_color ) {
		$alpl_style .= $alpl_var . ':' . $alpl_color . ';';
	}
}

$alpl_config = array(
	'id'          => $alpl['id'],
	'api'         => rest_url( ALPL_Poll\Rest::NS . '/' ),
	// only logged-in visitors get a nonce, page caches skip their pages
	'nonce'       => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
	// view.js adds the page the visitor is on, the poll may be in a template shown on many pages
	'login'       => wp_login_url(),
	'multiple'    => $alpl['multiple'],
	'max'         => $alpl['max'],
	'showResults' => $alpl['showResults'],
	// "The results will be shown on …" after voting
	'resultsOn'   => 'date' === $alpl['showResults'] && $alpl['resultsDate'] ? ALPL_Poll\Block::date_text( $alpl['resultsDate'] ) : '',
	'format'      => $alpl['format'],
	'showTotal'   => $alpl['showTotal'],
	// view.js puts these in with textContent, never as HTML
	// the order of the results: as written (''), most or fewest votes first, or A–Z (answers you write);
	// polls saved before 1.6.0 have only "Most votes first" (sortResults)
	'order'       => ALPL_Poll\Block::results_order( $attributes, $alpl['type'] ),
	'vote'        => (string) ( $attributes['voteText'] ?? '' ),
	'thanks'      => (string) ( $attributes['thanksText'] ?? '' ),
	'shuffle'     => ! empty( $attributes['shuffle'] ) && 'choice' === $alpl['type'],
	// a rating or Like / Dislike: one click votes (voting.js), a rating shows its average
	'type'        => $alpl['type'],
	'scale'       => isset( $alpl['scale'] ) ? $alpl['scale'] : 0,
	// the countdown needs the closing time; the open/closed state still comes from the server
	'end'         => ! empty( $attributes['countdown'] ) && $alpl['endDate'] && ( ALPL_Poll\Block::is_open( $alpl ) || ALPL_Poll\Block::upcoming( $alpl ) ) ? $alpl['endDate']->getTimestamp() : 0,
);
// a poll that opens later asks the server again at that time, and then shows its end date (the page may be cached)
if ( ALPL_Poll\Block::upcoming( $alpl ) ) {
	$alpl_config['start']     = $alpl['startDate']->getTimestamp();
	$alpl_config['countdown'] = ! empty( $attributes['countdown'] );
	$alpl_config['ends']      = $alpl['endDate'] ? ALPL_Poll\Block::date_text( $alpl['endDate'] ) : '';
}
// after voting: a message for each answer, and a link as a button or a page the voter is sent to
$alpl_messages = array();
foreach ( $alpl['options'] as $alpl_option ) {
	$alpl_text = isset( $attributes['answerMessages'][ $alpl_option['id'] ] ) && is_string( $attributes['answerMessages'][ $alpl_option['id'] ] ) ? sanitize_textarea_field( $attributes['answerMessages'][ $alpl_option['id'] ] ) : '';
	if ( '' !== trim( $alpl_text ) ) {
		$alpl_messages[ $alpl_option['id'] ] = $alpl_text;
	}
}
if ( $alpl_messages ) {
	$alpl_config['messages'] = $alpl_messages;
}
$alpl_after = ALPL_Poll\Block::after_url( $attributes['afterUrl'] ?? '' );
if ( '' !== $alpl_after ) {
	$alpl_config['after'] = array(
		'url'      => $alpl_after,
		'text'     => sanitize_text_field( (string) ( $attributes['afterText'] ?? '' ) ),
		// sent on by itself only to a page of this site; a link to another site stays a button
		'redirect' => ! empty( $attributes['afterRedirect'] ) && wp_validate_redirect( $alpl_after, '' ) === $alpl_after,
	);
}

// share buttons for people who voted, with the question as the text
if ( ! empty( $attributes['shareButtons'] ) ) {
	$alpl_config['share'] = trim( html_entity_decode( wp_strip_all_tags( $alpl['question'] ), ENT_QUOTES, 'UTF-8' ) );
}

// add-ons such as SoftIcon Poll Pro add their own settings for view.js
// [softicon_poll id="…" view="results"] and the Poll List's "Results only": the results without the form
if ( 'results' === ALPL_Poll\Shortcode::$view ) {
	$alpl_config['view'] = 'results';
}
$alpl_config = apply_filters( 'alpl_view_config', $alpl_config, $alpl, $attributes );

// answers with images as cards, 2 to 4 per row
$alpl_columns = 'choice' === $alpl['type'] ? min( 4, absint( $attributes['columns'] ?? 0 ) ) : 0;
if ( $alpl_columns > 1 ) {
	$alpl_style .= '--alpl-columns:' . $alpl_columns . ';';
}

$alpl_class = 'alpl_poll alpl_type_' . $alpl['type'] . ( isset( $attributes['ratingIcon'] ) && 'emoji' === $attributes['ratingIcon'] ? ' alpl_faces' : '' ) . ( empty( $alpl['hearts'] ) ? '' : ' alpl_hearts' ) . ( $alpl['animate'] ? ' alpl_animate' : '' ) . ( ALPL_Poll\Block::color( $attributes['accentColor'] ?? '' ) ? ' alpl_has_accent' : '' ) . ( $alpl_columns > 1 ? ' alpl_grid' : '' ) . ( 'results' === ALPL_Poll\Shortcode::$view ? ' alpl_results_view' : '' );
$alpl_qid   = wp_unique_id( 'alpl_q_' );
$alpl_hid   = wp_unique_id( 'alpl_h_' );
$alpl_has_q = '' !== trim( wp_strip_all_tags( $alpl['question'] ) );

if ( $alpl['multiple'] ) {
	$alpl_hint = $alpl['max'] < count( $alpl['options'] )
		/* translators: %d: how many answers a visitor may pick */
		? sprintf( _n( 'Choose up to %d answer.', 'Choose up to %d answers.', $alpl['max'], 'softicon-poll' ), $alpl['max'] )
		: __( 'Choose one or more answers.', 'softicon-poll' );
}

$alpl_meta = '';
if ( ALPL_Poll\Block::upcoming( $alpl ) ) {
	/* translators: %s: the date and time the poll opens */
	$alpl_meta = sprintf( __( 'Voting opens on %s.', 'softicon-poll' ), ALPL_Poll\Block::date_text( $alpl['startDate'] ) );
} elseif ( ! ALPL_Poll\Block::is_open( $alpl ) ) {
	$alpl_meta = __( 'This poll is closed.', 'softicon-poll' );
} elseif ( $alpl['endDate'] ) {
	/* translators: %s: the date and time the poll closes */
	$alpl_meta = sprintf( __( 'Voting ends on %s.', 'softicon-poll' ), ALPL_Poll\Block::date_text( $alpl['endDate'] ) );
}

$alpl_wrapper = get_block_wrapper_attributes(
	array(
		'class'     => $alpl_class,
		'style'     => $alpl_style,
		// hex flags keep quotes and ampersands from breaking the attribute or JSON.parse
		'data-alpl' => wp_json_encode( $alpl_config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ),
	)
);

// the answer's picture, text, video or sound (on the form only) and its link
$alpl_label = function ( $option, $index, $form = true ) {
	// a rating's star or face, a thumb: the icon, the words for screen readers (and in the results the number)
	if ( isset( $option['icon'] ) && '' !== (string) $option['icon'] ) {
		echo '<span class="alpl_icon" aria-hidden="true">' . esc_html( $option['icon'] ) . '</span>';
		if ( ! $form && ! empty( $option['short'] ) ) {
			echo '<span class="alpl_short" aria-hidden="true">' . esc_html( $option['short'] ) . '</span>';
		}
		// a rating's words are read out on the form; in the results a face keeps its word, a star shows its number
		$hide = isset( $option['short'] ) && ( $form || '' !== $option['short'] );
		echo '<span class="alpl_text' . ( $hide ? ' screen-reader-text' : '' ) . '">' . esc_html( wp_strip_all_tags( $option['text'] ) ) . '</span>';
		return;
	}
	$image = ALPL_Poll\Block::image( $option['image'] );
	if ( $image ) {
		echo '<img class="alpl_image" src="' . esc_url( $image['url'] ) . '" alt="' . esc_attr( $image['alt'] ) . '" loading="lazy" decoding="async">';
	}
	/* translators: %d: the answer's position, like 1 */
	$fallback = sprintf( __( 'Answer %d', 'softicon-poll' ), $index + 1 );
	$name     = trim( wp_strip_all_tags( $option['text'] ) );
	// an image without text or alt still gives screen readers a name for the answer
	if ( '' === $name && ( ! $image || '' === $image['alt'] ) ) {
		echo '<span class="alpl_text"><span class="screen-reader-text">' . esc_html( $fallback ) . '</span></span>';
	} else {
		echo '<span class="alpl_text">' . wp_kses(
			$option['text'],
			array(
				'strong' => array(),
				'em'     => array(),
				'b'      => array(),
				'i'      => array(),
			)
		) . '</span>';
	}
	// the link first: it sits next to the text, the player takes its own row
	if ( ! empty( $option['link'] ) ) {
		/* translators: %s: the answer's text */
		$more = sprintf( __( 'More about %s (opens in a new tab)', 'softicon-poll' ), '' !== $name ? $name : $fallback );
		echo '<a class="alpl_answer_link" href="' . esc_url( $option['link'] ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $more ) . '" title="' . esc_attr( $more ) . '"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M14 4h6v6h-1.5V6.56l-7.47 7.47-1.06-1.06 7.47-7.47H14zM5.5 6.5H11V8H5.5v10.5H16V13h1.5v5.5A1.5 1.5 0 0 1 16 20H5.5A1.5 1.5 0 0 1 4 18.5V8a1.5 1.5 0 0 1 1.5-1.5"/></svg></a>';
	}
	if ( $form && ! empty( $option['media'] ) ) {
		echo ALPL_Poll\Media::html( $option['media'], '' !== $name ? $name : $fallback ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Media::html() escapes every value
	}
};

// the answer's own color, for its bar
$alpl_row_style = function ( $option ) {
	return empty( $option['color'] ) ? '' : ' style="' . esc_attr( '--alpl-row-color:' . $option['color'] ) . '"';
};
?>
<div <?php echo $alpl_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() escapes ?>>
	<?php if ( $alpl_has_q ) : ?>
		<div class="alpl_question" id="<?php echo esc_attr( $alpl_qid ); ?>"><?php echo wp_kses_post( $alpl['question'] ); ?></div>
	<?php endif; ?>

	<form class="alpl_form">
		<fieldset class="alpl_fieldset" <?php echo $alpl_has_q ? 'aria-labelledby="' . esc_attr( $alpl_qid ) . '"' : 'aria-label="' . esc_attr__( 'Poll', 'softicon-poll' ) . '"'; ?><?php echo $alpl['multiple'] ? ' aria-describedby="' . esc_attr( $alpl_hid ) . '"' : ''; ?>>
			<?php if ( $alpl['multiple'] ) : ?>
				<p class="alpl_hint" id="<?php echo esc_attr( $alpl_hid ); ?>"><?php echo esc_html( $alpl_hint ); ?></p>
			<?php endif; ?>
			<div class="alpl_options">
				<?php foreach ( $alpl['options'] as $alpl_index => $alpl_option ) : ?>
					<label class="alpl_option<?php echo empty( $alpl_option['media'] ) ? '' : ' alpl_has_media'; ?>"<?php echo $alpl_row_style( $alpl_option ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside ?>>
						<input class="alpl_input" type="<?php echo $alpl['multiple'] ? 'checkbox' : 'radio'; ?>" name="alpl_choice" value="<?php echo esc_attr( $alpl_option['id'] ); ?>" disabled>
						<?php $alpl_label( $alpl_option, $alpl_index ); ?>
					</label>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<?php if ( ! empty( $alpl['info'] ) ) : ?>
			<?php $alpl_req = $alpl['info']['required'] ? ' required' : ''; ?>
			<div class="alpl_info">
				<?php if ( $alpl['info']['name'] ) : ?>
					<label class="alpl_info_field"><span><?php esc_html_e( 'Name', 'softicon-poll' ); ?></span><input type="text" name="alpl_name" maxlength="100" autocomplete="name"<?php echo esc_attr( $alpl_req ); ?>></label>
				<?php endif; ?>
				<?php if ( $alpl['info']['email'] ) : ?>
					<label class="alpl_info_field"><span><?php esc_html_e( 'Email', 'softicon-poll' ); ?></span><input type="email" name="alpl_email" maxlength="100" autocomplete="email"<?php echo esc_attr( $alpl_req ); ?>></label>
				<?php endif; ?>
				<?php foreach ( $alpl['info']['fields'] ?? array() as $alpl_field ) : ?>
					<?php
					$alpl_fname = 'alpl_field_' . $alpl_field['id'];
					$alpl_freq  = $alpl_field['required'] ? ' required' : '';
					?>
					<?php if ( 'checkbox' === $alpl_field['type'] ) : ?>
						<label class="alpl_info_consent"><input type="checkbox" name="<?php echo esc_attr( $alpl_fname ); ?>" value="1"<?php echo esc_attr( $alpl_freq ); ?>> <span><?php echo esc_html( $alpl_field['label'] ); ?></span></label>
					<?php else : ?>
						<label class="alpl_info_field<?php echo 'textarea' === $alpl_field['type'] ? ' alpl_info_wide' : ''; ?>"><span><?php echo esc_html( $alpl_field['label'] ); ?></span>
						<?php if ( 'select' === $alpl_field['type'] ) : ?>
							<select name="<?php echo esc_attr( $alpl_fname ); ?>"<?php echo esc_attr( $alpl_freq ); ?>>
								<option value=""><?php esc_html_e( 'Choose…', 'softicon-poll' ); ?></option>
								<?php foreach ( $alpl_field['choices'] as $alpl_choice ) : ?>
									<option value="<?php echo esc_attr( $alpl_choice ); ?>"><?php echo esc_html( $alpl_choice ); ?></option>
								<?php endforeach; ?>
							</select>
						<?php elseif ( 'textarea' === $alpl_field['type'] ) : ?>
							<textarea name="<?php echo esc_attr( $alpl_fname ); ?>" rows="3" maxlength="1000"<?php echo esc_attr( $alpl_freq ); ?>></textarea>
						<?php else : ?>
							<input type="<?php echo esc_attr( $alpl_field['type'] ); ?>" name="<?php echo esc_attr( $alpl_fname ); ?>" maxlength="200"<?php echo 'tel' === $alpl_field['type'] ? ' autocomplete="tel"' : ''; ?><?php echo esc_attr( $alpl_freq ); ?>>
						<?php endif; ?>
						</label>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php if ( '' !== $alpl['info']['consent'] ) : ?>
					<label class="alpl_info_consent"><input type="checkbox" name="alpl_consent" value="1"<?php echo esc_attr( $alpl_req ); ?>> <span><?php echo esc_html( $alpl['info']['consent'] ); ?></span></label>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<div class="alpl_actions">
			<button type="submit" class="alpl_vote wp-element-button" disabled><?php esc_html_e( 'Vote', 'softicon-poll' ); ?></button>
			<?php if ( 'always' === $alpl['showResults'] ) : ?>
				<button type="button" class="alpl_link alpl_show" hidden><?php esc_html_e( 'View results', 'softicon-poll' ); ?></button>
			<?php endif; ?>
		</div>
	</form>

	<div class="alpl_results" hidden>
		<ul class="alpl_rows"<?php echo $alpl_has_q ? ' aria-labelledby="' . esc_attr( $alpl_qid ) . '"' : ''; ?>>
			<?php foreach ( ( 'rating' === $alpl['type'] ? array_reverse( $alpl['options'], true ) : $alpl['options'] ) as $alpl_index => $alpl_option ) : ?>
				<li class="alpl_row" data-option="<?php echo esc_attr( $alpl_option['id'] ); ?>"<?php echo $alpl_row_style( $alpl_option ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside ?>>
					<span class="alpl_row_head">
						<span class="alpl_row_label"><?php $alpl_label( $alpl_option, $alpl_index, false ); ?></span>
						<span class="alpl_row_value"></span>
					</span>
					<span class="alpl_bar"><span class="alpl_bar_fill"></span></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<div class="alpl_results_foot">
			<span class="alpl_total"></span>
			<button type="button" class="alpl_link alpl_back" hidden><?php esc_html_e( 'Back to vote', 'softicon-poll' ); ?></button>
		</div>
	</div>

	<p class="alpl_message" role="status"></p>
	<?php if ( $alpl_meta ) : ?>
		<p class="alpl_meta"><?php echo esc_html( $alpl_meta ); ?></p>
	<?php endif; ?>
	<noscript><p class="alpl_meta"><?php esc_html_e( 'Please turn on JavaScript to vote.', 'softicon-poll' ); ?></p></noscript>
</div>
