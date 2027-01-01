<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ALPL_Poll {

	public static $instance;

	private function __construct() {
		// the translations kept in languages/; a WordPress.org language pack in wp-content/languages still comes first
		add_action( 'init', array( $this, 'load_textdomain' ), 0 );
		$this->load_classes();
	}

	public function load_textdomain() {
		$locale = determine_locale();
		$pack   = WP_LANG_DIR . '/plugins/softicon-poll-' . $locale;
		// a language pack from translate.wordpress.org: WordPress loads it by itself when it is needed
		if ( file_exists( $pack . '.mo' ) || file_exists( $pack . '.l10n.php' ) ) {
			return;
		}
		load_textdomain( 'softicon-poll', ALPL_PLUGIN_PATH . 'languages/softicon-poll-' . $locale . '.mo', $locale );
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
		require_once ALPL_PLUGIN_PATH . 'includes/class-media.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-types.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-votes.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-rest.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-shortcode.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-dashboard.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-rules.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-captcha.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-ban.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-other.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-export.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-duplicate.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-poll-list.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-contacts.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-notify.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-vote-log.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-import.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-elementor.php';
		require_once ALPL_PLUGIN_PATH . 'includes/class-embed.php';

		new ALPL_Poll\Block();
		new ALPL_Poll\Votes();
		new ALPL_Poll\Rest();
		new ALPL_Poll\Shortcode();
		new ALPL_Poll\Poll_List();
		// rating and Like / Dislike polls
		new ALPL_Poll\Types();
		// voting again, changing the vote, voting by role, CAPTCHA and the "Other" answer
		new ALPL_Poll\Rules();
		new ALPL_Poll\Captcha();
		new ALPL_Poll\Ban();
		new ALPL_Poll\Other();
		// the voter's name and email (and Mailchimp), an email per vote, and the vote log on the dashboard
		new ALPL_Poll\Contacts();
		new ALPL_Poll\Notify();
		new ALPL_Poll\Vote_Log();
		// polls from WP-Polls, YOP Poll and Democracy Poll, and their old shortcodes
		new ALPL_Poll\Import();
		// a Poll widget for Elementor
		new ALPL_Poll\Elementor();
		// a poll on another site, in an iframe
		new ALPL_Poll\Embed();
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
