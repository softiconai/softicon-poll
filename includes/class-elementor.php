<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// A Poll widget for Elementor, for the polls of Poll → All Polls (includes/class-elementor-widget.php). The widget's
// class extends Elementor's own, so it is loaded only when Elementor registers its widgets.
class Elementor {

	public function __construct() {
		add_action( 'elementor/widgets/register', array( $this, 'register' ) );
	}

	public function register( $widgets ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}
		require_once ALPL_PLUGIN_PATH . 'includes/class-elementor-widget.php';
		$widgets->register( new Elementor_Widget() );
	}
}
