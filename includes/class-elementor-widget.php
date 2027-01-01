<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

// The Poll widget: a poll of Poll → All Polls, or only its results, the same as [softicon_poll id="…" view="results"].
// Every other setting is the poll's own, set in its block.
class Elementor_Widget extends Widget_Base {

	public function get_name() {
		return 'softicon_poll';
	}

	// the brand name, so it stands out among other poll widgets in Elementor's list
	public function get_title() {
		return 'SoftIcon Poll';
	}

	public function get_icon() {
		return 'eicon-skill-bar';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_keywords() {
		return array( 'poll', 'vote', 'survey', 'rating', 'softicon' );
	}

	// the poll's script and styles in Elementor's preview too, which draws the widget without the page
	public function get_script_depends() {
		return array( generate_block_asset_handle( Block::NAME, 'viewScript' ) );
	}

	public function get_style_depends() {
		return array( generate_block_asset_handle( Block::NAME, 'style' ) );
	}

	// id => title, newest first; the search box finds a poll by its title
	private static function polls() {
		$polls = array();
		$posts = get_posts(
			array(
				'post_type'      => Shortcode::TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		foreach ( $posts as $post ) {
			/* translators: %d: the poll's id */
			$polls[ (string) $post->ID ] = '' !== $post->post_title ? $post->post_title : sprintf( __( 'Poll %d', 'softicon-poll' ), $post->ID );
		}
		return $polls;
	}

	protected function register_controls() {
		$this->start_controls_section( 'poll_section', array( 'label' => __( 'Poll', 'softicon-poll' ) ) );
		$this->add_control(
			'poll',
			array(
				'label'          => __( 'Poll', 'softicon-poll' ),
				'type'           => Controls_Manager::SELECT2,
				'options'        => self::polls(),
				'default'        => '',
				'select2options' => array( 'placeholder' => __( 'Choose a poll', 'softicon-poll' ) ),
				'description'    => sprintf(
					/* translators: %s: link to Poll → All Polls */
					__( 'Polls are made under %s, in the block editor. Their settings and colors are set there.', 'softicon-poll' ),
					'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . Shortcode::TYPE ) ) . '" target="_blank">' . esc_html__( 'Poll → All Polls', 'softicon-poll' ) . '</a>'
				),
			)
		);
		$this->add_control(
			'view',
			array(
				'label'   => __( 'Show', 'softicon-poll' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					''        => __( 'The poll', 'softicon-poll' ),
					'results' => __( 'Only the results', 'softicon-poll' ),
				),
				'default' => '',
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$id       = isset( $settings['poll'] ) ? absint( $settings['poll'] ) : 0;
		$poll     = $id ? get_post( $id ) : null;
		if ( ! $poll || Shortcode::TYPE !== $poll->post_type || 'publish' !== $poll->post_status ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p style="padding:24px;border:1px dashed currentColor;text-align:center">' . esc_html__( 'Choose a poll in the widget settings.', 'softicon-poll' ) . '</p>';
			}
			return;
		}
		echo Shortcode::render_poll( $poll, isset( $settings['view'] ) && 'results' === $settings['view'] ? 'results' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the poll block's own output, escaped where it is made
	}
}
