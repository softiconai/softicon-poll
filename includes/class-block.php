<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Block {

	const NAME = 'softicon/poll';
	const META = '_alpl_poll';

	public function __construct() {
		add_action( 'init', array( $this, 'register' ) );
		add_filter( 'block_editor_settings_all', array( $this, 'no_inspector_tabs' ) );
		add_action( 'save_post', array( $this, 'record_ids' ), 10, 2 );
		add_action( 'before_delete_post', array( $this, 'forget_ids' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_info' ) );
	}

	// only in the block editor: whether Pro is active, where its Pricing page is (for the Pro notices), the user roles
	// for "Only these roles vote", and whether a CAPTCHA service and a Mailchimp audience are set up
	public function editor_info() {
		// the dashboard is for admins; other editors see the notices without a link
		$admin = current_user_can( 'manage_options' );
		$roles = array();
		foreach ( wp_roles()->get_names() as $key => $name ) {
			$roles[] = array(
				'value' => $key,
				'label' => translate_user_role( $name ),
			);
		}
		$editor = 'window.alplEditor = ' . wp_json_encode(
			array(
				'pro'       => Dashboard::is_pro(),
				'locked'    => Dashboard::locked(),
				'pricing'   => $admin ? Dashboard::url( 'pricing' ) : '',
				'compare'   => $admin ? Dashboard::url( 'compare' ) : '',
				'roles'     => $roles,
				'captcha'   => '' !== Captcha::provider(),
				// a Mailchimp audience is set up under Manage → Settings
				'mailchimp' => '' !== Contacts::mailchimp_options()['list'],
				// where "Email me each vote" writes to
				// admins only: other editors see "the site's admin email"
				'emailTo'   => $admin ? implode( ', ', Notify::recipients() ) : '',
				'settings'  => $admin ? Dashboard::url( 'settings' ) : '',
				// the iframe code for another site, ALPLID for the poll's id
				'embed'     => Embed::code( 'ALPLID' ),
			)
		) . ';';
		wp_add_inline_script( generate_block_asset_handle( self::NAME, 'editorScript' ), $editor, 'before' );
	}

	// One meta row per poll in the post. The oldest row of an id marks the poll's owner, the post it was made in:
	// its settings are the ones votes are checked against, and the editor gives a copy pasted elsewhere a new id.
	public function record_ids( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		self::$owners = array();

		$ids = array();
		if ( false !== strpos( $post->post_content, '<!-- wp:' . self::NAME . ' ' ) ) {
			self::collect_ids( parse_blocks( $post->post_content ), $ids );
		}

		// rows are kept, not rewritten, or the original would lose its place to a newer copy
		$saved = array_map( 'strval', get_post_meta( $post_id, self::META, false ) );
		foreach ( array_diff( $ids, $saved ) as $id ) {
			add_post_meta( $post_id, self::META, $id );
		}
		foreach ( array_diff( $saved, $ids ) as $id ) {
			self::release( $post_id, $id, false );
		}
	}

	// a deleted post takes its polls' votes along
	public function forget_ids( $post_id ) {
		self::$owners = array();
		foreach ( array_map( 'strval', get_post_meta( $post_id, self::META, false ) ) as $id ) {
			self::release( $post_id, $id, true );
		}
	}

	// when the owner lets go of a poll, a copy saved in another post must not become the owner of its votes
	private static function release( $post_id, $poll_id, $drop_votes ) {
		if ( self::owner( $poll_id ) === (int) $post_id ) {
			delete_metadata( 'post', 0, self::META, $poll_id, true );
			if ( $drop_votes ) {
				Votes::reset( $poll_id );
			}
			return;
		}
		delete_post_meta( $post_id, self::META, $poll_id );
	}

	// only the post's own polls, not those of synced patterns it uses (the pattern records its own)
	private static function collect_ids( $blocks, &$ids ) {
		foreach ( $blocks as $block ) {
			if ( self::NAME === $block['blockName'] && isset( $block['attrs']['pollId'] ) ) {
				$id = self::poll_id( $block['attrs']['pollId'] );
				if ( '' !== $id && ! in_array( $id, $ids, true ) ) {
					$ids[] = $id;
				}
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				self::collect_ids( $block['innerBlocks'], $ids );
			}
		}
	}

	// owners looked up together by owners(), for this request only
	private static $owners = array();

	// the post the poll id was first saved in, 0 when none has it
	public static function owner( $poll_id ) {
		if ( isset( self::$owners[ $poll_id ] ) ) {
			return self::$owners[ $poll_id ];
		}
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s ORDER BY meta_id ASC LIMIT 1", self::META, $poll_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- asked once when a poll opens in the editor
	}

	// the owners of many polls in one query, for the polls of one page; owner() answers from them after
	public static function owners( $poll_ids ) {
		global $wpdb;
		$poll_ids = array_values( array_unique( array_map( 'strval', (array) $poll_ids ) ) );
		if ( ! $poll_ids ) {
			return;
		}
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value IN (" . implode( ', ', array_fill( 0, count( $poll_ids ), '%s' ) ) . ') ORDER BY meta_id ASC', self::META, ...$poll_ids ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- per visitor request; one %s per poll id, passed spread

		$found = array_fill_keys( $poll_ids, 0 );
		foreach ( (array) $rows as $row ) {
			// the oldest row is the owner
			if ( isset( $found[ $row->meta_value ] ) && ! $found[ $row->meta_value ] ) {
				$found[ $row->meta_value ] = (int) $row->post_id;
			}
		}
		// + keeps ids made of digits as they are, array_merge() would renumber them
		self::$owners = $found + self::$owners;
	}

	// the block has its own General and Style tabs; without this WordPress adds its Settings/Styles tabs above them
	public function no_inspector_tabs( $settings ) {
		$tabs                           = isset( $settings['blockInspectorTabs'] ) && is_array( $settings['blockInspectorTabs'] ) ? $settings['blockInspectorTabs'] : array();
		$tabs[ self::NAME ]             = false;
		$settings['blockInspectorTabs'] = $tabs;
		return $settings;
	}

	public function register() {
		register_block_type( ALPL_PLUGIN_PATH . 'build' );
		// the block's scripts also read the translations kept in languages/
		// the Poll Survey block: several Poll blocks sent with one button (src/survey)
		register_block_type( ALPL_PLUGIN_PATH . 'build/survey' );
		foreach ( array( 'editorScript', 'viewScript' ) as $script ) {
			wp_set_script_translations( generate_block_asset_handle( self::NAME, $script ), 'softicon-poll', ALPL_PLUGIN_PATH . 'languages' );
			wp_set_script_translations( generate_block_asset_handle( 'softicon/poll-survey', $script ), 'softicon-poll', ALPL_PLUGIN_PATH . 'languages' );
		}
	}

	// the HTML an answer may keep, the editor only offers bold and italic
	public static function option_text( $text ) {
		return trim(
			wp_kses(
				(string) $text,
				array(
					'strong' => array(),
					'em'     => array(),
					'b'      => array(),
					'i'      => array(),
				)
			)
		);
	}

	// every setting with its default filled in and checked, the same for render.php and the REST routes
	// '' (as written), 'votes', 'fewest' or 'az' (only for answers you write); polls saved before 1.6.0 have
	// only "Most votes first" (sortResults)
	public static function results_order( $attributes, $type = 'choice' ) {
		$order = isset( $attributes['resultsOrder'] ) && in_array( $attributes['resultsOrder'], array( 'votes', 'fewest', 'az' ), true ) ? $attributes['resultsOrder'] : '';
		if ( '' === $order && ! empty( $attributes['sortResults'] ) ) {
			$order = 'votes';
		}
		return 'az' === $order && 'choice' !== $type ? '' : $order;
	}

	public static function settings( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();

		$options = array();
		$seen    = array();
		$items   = isset( $attributes['options'] ) && is_array( $attributes['options'] ) ? $attributes['options'] : self::default_options();
		foreach ( $items as $item ) {
			$id = isset( $item['id'] ) ? self::option_id( $item['id'] ) : '';
			if ( '' === $id || isset( $seen[ $id ] ) ) {
				continue;
			}
			$text  = isset( $item['text'] ) ? self::option_text( $item['text'] ) : '';
			$image = isset( $item['image'] ) && is_array( $item['image'] ) ? $item['image'] : array();
			$media = isset( $item['media'] ) ? Media::clean( $item['media'] ) : null;
			// an empty answer without an image or a video is a row the author left blank
			if ( '' === wp_strip_all_tags( $text ) && empty( $image['id'] ) && empty( $image['url'] ) && ! $media ) {
				continue;
			}
			$seen[ $id ] = true;
			$options[]   = array(
				'id'    => $id,
				'text'  => $text,
				'image' => $image,
				// a page about the answer, opened from a small link beside it, and the answer's own bar color
				'link'  => isset( $item['link'] ) ? self::after_url( $item['link'] ) : '',
				'color' => isset( $item['color'] ) ? self::color( $item['color'] ) : '',
				'media' => $media,
			);
		}

		$multiple = ! empty( $attributes['multiple'] );
		$max      = isset( $attributes['maxChoices'] ) ? absint( $attributes['maxChoices'] ) : 0;

		$settings = array(
			'id'          => isset( $attributes['pollId'] ) ? self::poll_id( $attributes['pollId'] ) : '',
			'question'    => isset( $attributes['question'] ) ? (string) $attributes['question'] : '',
			'options'     => $options,
			'multiple'    => $multiple,
			// 0 means any number of answers
			'max'         => $multiple ? ( $max && $max < count( $options ) ? $max : count( $options ) ) : 1,
			'showResults' => self::pick( $attributes, 'showResults', array( 'after', 'always', 'closed', 'never', 'date' ) ),
			// with "On a date": from then on everyone sees them
			'resultsDate' => isset( $attributes['resultsDate'] ) ? self::end_date( $attributes['resultsDate'] ) : null,
			'format'      => self::pick( $attributes, 'resultsFormat', array( 'both', 'percent', 'count' ) ),
			'showTotal'   => ! isset( $attributes['showTotal'] ) || (bool) $attributes['showTotal'],
			'animate'     => ! isset( $attributes['animateBars'] ) || (bool) $attributes['animateBars'],
			'closed'      => ! empty( $attributes['closed'] ),
			'startDate'   => isset( $attributes['startDate'] ) ? self::end_date( $attributes['startDate'] ) : null,
			'endDate'     => isset( $attributes['endDate'] ) ? self::end_date( $attributes['endDate'] ) : null,
			'loginOnly'   => ! empty( $attributes['loginOnly'] ),
		);

		return self::unhandled( apply_filters( 'alpl_settings', $settings, $attributes ), $attributes );
	}

	// A SoftIcon Poll Pro setting kept in a poll after Pro is gone or has no license: a password, or a written-answer
	// poll. The poll stays closed and private, never open to everyone or turned into a different poll.
	private static function unhandled( $settings, $attributes ) {
		$password = ! empty( $attributes['pollPassword'] ) && ! isset( $settings['password'] );
		$text     = isset( $attributes['pollType'] ) && 'text' === $attributes['pollType'] && 'text' !== ( $settings['type'] ?? '' );
		if ( $text ) {
			$settings['type']        = 'text';
			$settings['multiple']    = false;
			$settings['max']         = 1;
			$settings['showResults'] = 'never';
			$settings['options']     = array(
				array(
					'id'    => Other::ID,
					'text'  => esc_html__( 'Written answer', 'softicon-poll' ),
					'image' => array(),
					'link'  => '',
					'color' => '',
					'media' => null,
				),
			);
		}
		// a members-only poll keeps its results to itself too
		if ( $password || $text ) {
			$settings['closed']      = true;
			$settings['showResults'] = 'never';
		}
		return $settings;
	}

	public static function default_options() {
		return array(
			array(
				'id'   => 'o1',
				'text' => '',
			),
			array(
				'id'   => 'o2',
				'text' => '',
			),
		);
	}

	// the first allowed value is the default
	private static function pick( $attributes, $key, $allowed ) {
		return isset( $attributes[ $key ] ) && in_array( $attributes[ $key ], $allowed, true ) ? $attributes[ $key ] : $allowed[0];
	}

	public static function poll_id( $value ) {
		$value = is_string( $value ) ? strtolower( $value ) : '';
		return preg_match( '/^[a-z0-9]{6,32}$/', $value ) ? $value : '';
	}

	public static function option_id( $value ) {
		$value = is_scalar( $value ) ? strtolower( (string) $value ) : '';
		return preg_match( '/^[a-z0-9]{1,16}$/', $value ) ? $value : '';
	}

	// the editor saves the site's local time without a zone, e.g. 2026-11-01T18:00:00 (the start date too)
	public static function end_date( $value ) {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return null;
		}
		$date = date_create( $value, wp_timezone() );
		return $date ? $date : null;
	}

	// closed by hand, not started yet or past the end date; an add-on may close it for its own reasons (alpl_is_open)
	public static function is_open( $settings ) {
		$open = ! $settings['closed'] && ! self::upcoming( $settings ) && ( ! $settings['endDate'] || $settings['endDate']->getTimestamp() > time() );
		return (bool) apply_filters( 'alpl_is_open', $open, $settings );
	}

	// it opens by itself at its start date: until then nobody votes and nobody sees results (it has none)
	public static function upcoming( $settings ) {
		return ! $settings['closed'] && ! empty( $settings['startDate'] ) && $settings['startDate']->getTimestamp() > time();
	}

	// the link after voting: a web address or a path on this site, never javascript: or data:
	public static function after_url( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		return '' === $value ? '' : esc_url_raw( $value, array( 'http', 'https' ) );
	}

	// "Voting opens on 1 December 2026 at 10:00" in the site's date and time format
	public static function date_text( $date ) {
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $date->getTimestamp() );
	}

	// hex or a preset var(); WordPress drops rgb() from a block's style attribute, so rgb(a) becomes hex.
	// src/utils/functions.js safeColor() does the same for the editor. Anything else is dropped.
	public static function color( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( preg_match( '/^(#[0-9a-f]{3,8}|var\(--[a-z0-9-]+\))$/i', $value ) ) {
			return $value;
		}
		if ( preg_match( '/^rgba?\(\s*(\d{1,3})[\s,]+(\d{1,3})[\s,]+(\d{1,3})(?:\s*[,\/]\s*([0-9.]+)(%?))?\s*\)$/i', $value, $m ) ) {
			$hex = sprintf( '#%02x%02x%02x', min( 255, (int) $m[1] ), min( 255, (int) $m[2] ), min( 255, (int) $m[3] ) );
			if ( isset( $m[4] ) && '' !== $m[4] ) {
				$hex .= sprintf( '%02x', (int) round( min( 1, (float) $m[4] / ( '%' === $m[5] ? 100 : 1 ) ) * 255 ) );
			}
			return $hex;
		}
		return '';
	}

	public static function image( $image, $size = 'medium' ) {
		$id = isset( $image['id'] ) ? absint( $image['id'] ) : 0;
		if ( $id && wp_attachment_is_image( $id ) ) {
			$src = wp_get_attachment_image_src( $id, $size );
			if ( $src ) {
				return array(
					'url' => $src[0],
					'alt' => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
				);
			}
		}
		if ( ! empty( $image['url'] ) ) {
			return array(
				'url' => esc_url_raw( $image['url'] ),
				'alt' => isset( $image['alt'] ) ? sanitize_text_field( $image['alt'] ) : '',
			);
		}
		return null;
	}

	// the poll's saved attributes in its own post, so a vote is checked against the current answers
	public static function find( $post_id, $poll_id ) {
		static $parsed = array();
		$post          = get_post( $post_id );
		if ( ! $post || '' === $poll_id ) {
			return null;
		}
		// many polls of one post are looked up in one request: the post is parsed once, again only if it changed;
		// the last 10 posts are kept, so many large posts don't fill the memory
		$hash = md5( $post->post_content );
		if ( ! isset( $parsed[ $post->ID ] ) || $hash !== $parsed[ $post->ID ]['hash'] ) {
			unset( $parsed[ $post->ID ] );
			if ( count( $parsed ) >= 10 ) {
				unset( $parsed[ array_key_first( $parsed ) ] );
			}
			$parsed[ $post->ID ] = array(
				'hash'   => $hash,
				'blocks' => parse_blocks( $post->post_content ),
			);
		}
		return self::find_in( $parsed[ $post->ID ]['blocks'], $poll_id );
	}

	private static function find_in( $blocks, $poll_id ) {
		foreach ( $blocks as $block ) {
			if ( self::NAME === $block['blockName'] && isset( $block['attrs']['pollId'] ) && $poll_id === $block['attrs']['pollId'] ) {
				return $block['attrs'];
			}
			$found = empty( $block['innerBlocks'] ) ? null : self::find_in( $block['innerBlocks'], $poll_id );
			if ( $found ) {
				return $found;
			}
		}
		return null;
	}
}
