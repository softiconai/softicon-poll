<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The Poll List block (src/poll-list) and [softicon_poll show="list|latest|random" count="5" category="news"]: the published
// polls of Poll → All Polls, newest first, only of some categories if the author picked them. A random poll is picked in the
// browser from a few in <template>s, so a cached page still gives each visitor another one.
class Poll_List {

	const MAX = 20;

	// the most polls looked at to find enough open ones
	const SCAN = 100;

	public function __construct() {
		add_action( 'init', array( $this, 'register' ) );
	}

	public function register() {
		register_block_type( ALPL_PLUGIN_PATH . 'build/poll-list' );
		foreach ( array( 'editorScript', 'viewScript' ) as $script ) {
			wp_set_script_translations( generate_block_asset_handle( 'softicon/poll-list', $script ), 'softicon-poll', ALPL_PLUGIN_PATH . 'languages' );
		}
	}

	// the first Poll block of an All Polls post, with its settings
	private static function settings( $post ) {
		foreach ( parse_blocks( $post->post_content ) as $block ) {
			if ( Block::NAME === $block['blockName'] ) {
				return Block::settings( $block['attrs'] );
			}
		}
		return null;
	}

	// array( 'html' => …, 'attributes' => wrapper attributes ); empty html when there is no poll to show
	public static function render( $args ) {
		$show        = isset( $args['show'] ) && in_array( $args['show'], array( 'list', 'latest', 'random' ), true ) ? $args['show'] : 'list';
		$count       = 'latest' === $show ? 1 : max( 1, min( self::MAX, absint( isset( $args['count'] ) ? $args['count'] : 5 ) ) );
		$hide_closed = ! empty( $args['hide_closed'] );
		$titles      = ! empty( $args['titles'] );
		$view        = ! empty( $args['results'] ) ? 'results' : '';
		// the editor's preview has no script to pick a random one: it shows the newest
		$random = 'random' === $show && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST );

		// only the polls of these categories (term ids from the block, slugs from the shortcode)
		$categories = array_filter( array_map( 'absint', is_array( $args['categories'] ?? null ) ? $args['categories'] : array() ) );
		$tax_query  = $categories ? array(
			array(
				'taxonomy' => Shortcode::CATEGORY,
				'field'    => 'term_id',
				'terms'    => $categories,
			),
		) : array();

		$query = new \WP_Query(
			array(
				'post_type'              => Shortcode::TYPE,
				'post_status'            => 'publish',
				// a poll behind a password stays where it is shown with its shortcode
				'has_password'           => false,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'posts_per_page'         => $hide_closed ? self::SCAN : $count,
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_term_cache' => false,
				'tax_query'              => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- only when the author picked categories
			)
		);

		$items = array();
		foreach ( $query->posts as $post ) {
			$settings = self::settings( $post );
			if ( ! $settings || '' === $settings['id'] || count( $settings['options'] ) < ( 'choice' === ( $settings['type'] ?? 'choice' ) ? 2 : 1 ) ) {
				continue;
			}
			// a poll that opens later is not closed
			if ( $hide_closed && ! Block::is_open( $settings ) && ! Block::upcoming( $settings ) ) {
				continue;
			}
			$poll = Shortcode::render_poll( $post, $view );
			if ( '' === $poll ) {
				continue;
			}
			$title   = $titles ? '<h3 class="alpl_poll_list_title">' . esc_html( get_the_title( $post ) ) . '</h3>' : '';
			$items[] = '<div class="alpl_poll_list_item">' . $title . $poll . '</div>';
			if ( count( $items ) >= $count ) {
				break;
			}
		}

		if ( ! $items ) {
			return array(
				'html'       => '',
				'attributes' => array(),
			);
		}
		if ( 'random' === $show && ! $random ) {
			$items = array_slice( $items, 0, 1 );
		}

		$html = '';
		foreach ( $items as $item ) {
			$html .= $random ? '<template class="alpl_poll_choice">' . $item . '</template>' : $item;
		}
		return array(
			'html'       => $html,
			'attributes' => array( 'class' => 'alpl_poll_list' . ( $random ? ' is-random' : '' ) ),
		);
	}

	// category="news, events": the ids of those category slugs; a slug that does not exist matches no poll
	private static function category_ids( $value ) {
		$ids = array();
		foreach ( array_filter( array_map( 'sanitize_title', explode( ',', (string) $value ) ) ) as $slug ) {
			$term  = get_term_by( 'slug', $slug, Shortcode::CATEGORY );
			$ids[] = $term ? (int) $term->term_id : PHP_INT_MAX;
		}
		return $ids;
	}

	// the shortcode's version: the same polls in a plain wrapper
	public static function shortcode( $atts ) {
		$list = self::render(
			array(
				'show'        => isset( $atts['show'] ) ? sanitize_key( $atts['show'] ) : 'list',
				'count'       => isset( $atts['count'] ) ? $atts['count'] : 5,
				'hide_closed' => isset( $atts['hide_closed'] ) && in_array( strtolower( (string) $atts['hide_closed'] ), array( '1', 'yes', 'true' ), true ),
				'titles'      => isset( $atts['titles'] ) && in_array( strtolower( (string) $atts['titles'] ), array( '1', 'yes', 'true' ), true ),
				'categories'  => isset( $atts['category'] ) ? self::category_ids( $atts['category'] ) : array(),
				'results'     => isset( $atts['view'] ) && 'results' === $atts['view'],
			)
		);
		if ( '' === $list['html'] ) {
			return '';
		}
		// the block's own style and the random pick
		wp_enqueue_style( generate_block_asset_handle( 'softicon/poll-list', 'style' ) );
		if ( false !== strpos( $list['attributes']['class'], 'is-random' ) ) {
			wp_enqueue_script( generate_block_asset_handle( 'softicon/poll-list', 'viewScript' ) );
		}
		return '<div class="' . esc_attr( $list['attributes']['class'] ) . '">' . $list['html'] . '</div>';
	}
}
