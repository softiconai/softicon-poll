<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The vote log on the dashboard's Polls tab: every vote of a poll, newest first, with its answers, the account of a
// logged-in voter, the written answer and the name and email the voter gave. One vote can be deleted (a fake or a
// test vote), and votes counted elsewhere (on paper, by a show of hands) can be added to an answer by hand.
// A visitor's IP address is never saved, so the log shows a short code for visitors who were not logged in.
class Vote_Log {

	const PER_PAGE = 50;

	public function __construct() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		$id = '(?P<id>[a-z0-9]{6,32})';
		register_rest_route(
			Rest::NS,
			'/dashboard/votes/' . $id,
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'list_votes' ),
					'permission_callback' => array( Contacts::class, 'admin' ),
					'args'                => array(
						'page' => array(
							'type'    => 'integer',
							'minimum' => 1,
							'default' => 1,
						),
					),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'add_votes' ),
					'permission_callback' => array( Contacts::class, 'admin' ),
					'args'                => array(
						'option' => array(
							'type'     => 'string',
							'required' => true,
							'pattern'  => '^[a-z0-9]{1,16}$',
						),
						'count'  => array(
							'type'     => 'integer',
							'required' => true,
							'minimum'  => 1,
							'maximum'  => Votes::MAX_BY_HAND,
						),
					),
				),
			)
		);
		register_rest_route(
			Rest::NS,
			'/dashboard/votes/' . $id . '/(?P<voter>[0-9a-fx]{32})',
			array(
				'methods'             => \WP_REST_Server::DELETABLE,
				'callback'            => array( __CLASS__, 'delete_vote' ),
				'permission_callback' => array( Contacts::class, 'admin' ),
			)
		);
	}

	public static function list_votes( \WP_REST_Request $request ) {
		$poll_id = $request['id'];
		$info    = Export::poll( $poll_id );
		$texts   = Export::answer_texts( $info );
		$log     = Votes::log( $poll_id, (int) $request['page'], self::PER_PAGE );
		$voters  = wp_list_pluck( $log, 'voter' );
		$written = Other::of( $poll_id, $voters );
		$details = Contacts::of( $poll_id, $voters );
		$results = Votes::results( $poll_id );
		// an add-on's own lines per voter, such as SoftIcon Poll Pro's reasons: voter => array( lines )
		$extra = (array) apply_filters( 'alpl_vote_log_extra', array(), $poll_id, $voters );

		$users = array();
		foreach ( array_unique( array_filter( wp_list_pluck( $log, 'user' ) ) ) as $user_id ) {
			$user              = get_userdata( $user_id );
			$users[ $user_id ] = $user ? array(
				'name' => $user->display_name,
				'edit' => current_user_can( 'edit_user', $user_id ) ? get_edit_user_link( $user_id ) : '',
			) : array(
				/* translators: %d: the id of a user account that was deleted */
				'name' => sprintf( __( 'Deleted user #%d', 'softicon-poll' ), $user_id ),
				'edit' => '',
			);
		}

		$votes = array();
		foreach ( $log as $vote ) {
			$by_hand = Votes::by_hand( $vote['voter'] );
			$votes[] = array(
				'voter'   => $vote['voter'],
				// a visitor without an account gets a short code, so two votes of the same visitor look alike
				'code'    => strtoupper( substr( $vote['voter'], 0, 6 ) ),
				'byHand'  => $by_hand,
				// for a vote added by hand, the admin who added it
				'user'    => $vote['user'] && isset( $users[ $vote['user'] ] ) ? $users[ $vote['user'] ] : null,
				'when'    => Export::when( $vote['created'] ),
				'answers' => array_map( fn( $id ) => isset( $texts[ $id ] ) ? $texts[ $id ] : __( '(removed answer)', 'softicon-poll' ), $vote['choices'] ),
				'written' => isset( $written[ $vote['voter'] ] ) ? $written[ $vote['voter'] ] : '',
				'name'    => isset( $details[ $vote['voter'] ] ) ? $details[ $vote['voter'] ]['name'] : '',
				'email'   => isset( $details[ $vote['voter'] ] ) ? $details[ $vote['voter'] ]['email'] : '',
				'fields'  => array_merge( isset( $details[ $vote['voter'] ] ) ? Contacts::field_lines( $details[ $vote['voter'] ]['fields'] ) : array(), isset( $extra[ $vote['voter'] ] ) ? (array) $extra[ $vote['voter'] ] : array() ),
			);
		}

		$options = array();
		foreach ( $texts as $id => $text ) {
			$options[] = array(
				'id'    => (string) $id,
				'text'  => $text,
				'count' => isset( $results['counts'][ $id ] ) ? $results['counts'][ $id ] : 0,
			);
		}

		return rest_ensure_response(
			array(
				'votes'   => $votes,
				'total'   => $results['voters'],
				'pages'   => max( 1, (int) ceil( $results['voters'] / self::PER_PAGE ) ),
				'options' => $options,
				'max'     => Votes::MAX_BY_HAND,
			)
		);
	}

	// the vote and everything saved with it go (the voter's browser may still remember that it voted)
	public static function delete_vote( \WP_REST_Request $request ) {
		$poll_id = $request['id'];
		$voter   = $request['voter'];
		if ( ! Votes::log_of( $poll_id, $voter ) ) {
			return new \WP_Error( 'alpl_not_found', __( 'This vote could not be found.', 'softicon-poll' ), array( 'status' => 404 ) );
		}
		Votes::forget( $poll_id, $voter );
		do_action( 'alpl_vote_deleted', $poll_id, $voter );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	public static function add_votes( \WP_REST_Request $request ) {
		$poll_id = $request['id'];
		$info    = Export::poll( $poll_id );
		if ( ! $info['settings'] ) {
			return new \WP_Error( 'alpl_not_found', __( 'This poll could not be found.', 'softicon-poll' ), array( 'status' => 404 ) );
		}
		if ( ! in_array( $request['option'], wp_list_pluck( $info['settings']['options'], 'id' ), true ) ) {
			return new \WP_Error( 'alpl_invalid', __( 'Please choose a valid answer.', 'softicon-poll' ), array( 'status' => 400 ) );
		}
		$added = Votes::add_by_hand( $poll_id, $request['option'], (int) $request['count'] );
		do_action( 'alpl_votes_added', $poll_id, $request['option'], $added );
		return rest_ensure_response( array( 'added' => $added ) );
	}
}
