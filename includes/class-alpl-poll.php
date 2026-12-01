<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ALPL_Poll {

	public static $instance;

	private function __construct() {
		$this->load_classes();
	}

	public static function get_instance() {
		if ( self::$instance ) {
			return self::$instance;
		}

		self::$instance = new self();
		return self::$instance;
	}

	public function load_classes() {

		require_once ALPL_PLUGIN_PATH . 'includes/class-block.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-votes.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-rest.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-shortcode.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-dashboard.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-rules.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-captcha.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-other.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-export.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-duplicate.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-poll-list.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-contacts.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-notify.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-vote-log.php';

		new ALPL_Poll\Block();
		new ALPL_Poll\Votes();
		new ALPL_Poll\Rest();
		new ALPL_Poll\Shortcode();
		new ALPL_Poll\Poll_List();
		// voting again, changing the vote, voting by role, CAPTCHA and the "Other" answer
		new ALPL_Poll\Rules();
		new ALPL_Poll\Captcha();
		new ALPL_Poll\Other();
		// the voter's name and email (and Mailchimp), an email per vote, and the vote log on the dashboard
		new ALPL_Poll\Contacts();
		new ALPL_Poll\Notify();
		new ALPL_Poll\Vote_Log();
		add_action( 'rest_api_init', array( 'ALPL_Poll\Dashboard', 'routes' ) );
		if ( is_admin() ) {
			new ALPL_Poll\Dashboard();
			new ALPL_Poll\Export();
			new ALPL_Poll\Duplicate();
		}

		// add-ons such as SoftIcon Poll Pro hook in here
		do_action( 'alpl_loaded' );
	}
}
