<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Duplicate: a poll's question, answers and settings in a new draft under Poll → All Polls, with a new id and no votes.
// From the All Polls list (a row link) and the dashboard's Polls tab, for a poll in any post.
class Duplicate {

	const ACTION = 'alpl_duplicate';

	public function __construct() {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'duplicate' ) );
		add_filter( 'post_row_actions', array( $this, 'row_action' ), 10, 2 );
		add_filter( 'alpl_dashboard_config', array( $this, 'config' ) );
	}

	public static function url( $poll_id ) {
		return wp_nonce_url( add_query_arg( 'poll', $poll_id, admin_url( 'admin-post.php?action=' . self::ACTION ) ), self::ACTION );
	}

	// the Polls tab adds the poll's id to this
	public function config( $config ) {
		$config['duplicate'] = array(
			'url'    => admin_url( 'admin-post.php' ),
			'action' => self::ACTION,
			'nonce'  => wp_create_nonce( self::ACTION ),
		);
		return $config;
	}

	// "Duplicate" under a poll in Poll → All Polls
	public function row_action( $actions, $post ) {
		if ( Shortcode::TYPE !== $post->post_type || ! self::can_create() || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}
		$poll_id = self::first_poll( $post );
		if ( '' !== $poll_id ) {
			$actions['alpl_duplicate'] = '<a href="' . esc_url( self::url( $poll_id ) ) . '">' . esc_html__( 'Duplicate', 'softicon-poll' ) . '</a>';
		}
		return $actions;
	}

	private static function first_poll( $post ) {
		foreach ( parse_blocks( $post->post_content ) as $block ) {
			if ( Block::NAME === $block['blockName'] && isset( $block['attrs']['pollId'] ) ) {
				return Block::poll_id( $block['attrs']['pollId'] );
			}
		}
		return '';
	}

	private static function can_create() {
		$type = get_post_type_object( Shortcode::TYPE );
		return $type && current_user_can( $type->cap->create_posts );
	}

	// a new poll id in the editor's format (src/utils/functions.js newPollId)
	private static function new_id() {
		$chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
		do {
			$id = '';
			for ( $i = 0; $i < 12; $i++ ) {
				$id .= $chars[ wp_rand( 0, 35 ) ];
			}
		} while ( Block::owner( $id ) );
		return $id;
	}

	public function duplicate() {
		check_admin_referer( self::ACTION );
		$poll_id = isset( $_GET['poll'] ) ? Block::poll_id( sanitize_text_field( wp_unslash( $_GET['poll'] ) ) ) : '';
		$owner   = '' !== $poll_id ? Block::owner( $poll_id ) : 0;
		// the poll's own post: it is read from there, so only someone who can edit that post copies it
		if ( ! $owner || ! self::can_create() || ! current_user_can( 'edit_post', $owner ) ) {
			wp_die( esc_html__( 'You cannot duplicate this poll.', 'softicon-poll' ), '', array( 'response' => 403 ) );
		}
		$attributes = Block::find( $owner, $poll_id );
		if ( ! $attributes ) {
			wp_die( esc_html__( 'This poll could not be found.', 'softicon-poll' ), '', array( 'response' => 404 ) );
		}
		$attributes['pollId'] = self::new_id();

		$source = get_post( $owner );
		$name   = Shortcode::TYPE === $source->post_type ? get_the_title( $source ) : '';
		if ( '' === trim( $name ) ) {
			$name = wp_strip_all_tags( isset( $attributes['question'] ) ? (string) $attributes['question'] : '' );
		}
		$name = '' !== trim( $name ) ? $name : __( 'Poll', 'softicon-poll' );

		$block = array(
			'blockName'    => Block::NAME,
			'attrs'        => $attributes,
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		);
		$new   = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => Shortcode::TYPE,
					'post_status'  => 'draft',
					/* translators: %s: the name of the poll that was copied */
					'post_title'   => sprintf( __( '%s (copy)', 'softicon-poll' ), html_entity_decode( $name, ENT_QUOTES, 'UTF-8' ) ),
					'post_content' => serialize_block( $block ),
				)
			),
			true
		);
		if ( is_wp_error( $new ) ) {
			wp_die( esc_html( $new->get_error_message() ) );
		}
		wp_safe_redirect( get_edit_post_link( $new, 'raw' ) );
		exit;
	}
}
