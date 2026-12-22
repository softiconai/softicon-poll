<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// the Freemius opt-in: WordPress runs this file instead of fs-lite's uninstall hook, so it is called here. It tells
// Freemius about the uninstall only if the admin opted in, or chose a reason when deactivating, then removes its option.
require_once __DIR__ . '/includes/freemius.php';

// SoftIcon Poll Pro uses the same table and polls; while it is installed, the data stays for it
$alpl_keep_data = file_exists( WP_PLUGIN_DIR . '/softicon-poll-pro/softicon-poll.php' );

// each site of a network has its own votes, opt-in and cache
$alpl_sites = is_multisite() ? get_sites(
	array(
		'fields' => 'ids',
		'number' => 0,
	)
) : array( 0 );
foreach ( $alpl_sites as $alpl_site ) {
	if ( $alpl_site ) {
		switch_to_blog( $alpl_site );
	}
	SofticonPoll\fs_lite::uninstall();
	// the plans read from Freemius and the dashboard's review request
	delete_transient( 'alpl_freemius' );
	delete_option( 'alpl_review' );

	if ( ! $alpl_keep_data ) {
		// the votes table goes with the plugin; the polls themselves stay in the posts
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'alpl_votes' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- removes this plugin's own table on uninstall
		delete_option( 'alpl_db_version' );
		// which post each poll belongs to
		delete_post_meta_by_key( '_alpl_poll' );
		// the written "Other" answers and the CAPTCHA keys
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'alpl_answers' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- removes this plugin's own table on uninstall
		delete_option( 'alpl_pro' );
		delete_option( 'alpl_pro_db' );
		// the voters' names and emails, the Mailchimp key and where poll emails go
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'alpl_contacts' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- removes this plugin's own table on uninstall
		delete_option( 'alpl_contacts_db' );
		delete_option( 'alpl_mailchimp' );
		delete_option( 'alpl_mailchimp_error' );
		delete_option( 'alpl_email' );
		// the blocked voters
		delete_option( 'alpl_ban' );
		// which polls came from another poll plugin, for their old shortcodes
		delete_option( 'alpl_imported' );
		// the poll categories (the polls themselves stay); the taxonomy is not registered while uninstalling
		register_taxonomy( 'alpl_poll_category', 'alpl_poll' );
		foreach ( (array) get_terms(
			array(
				'taxonomy'   => 'alpl_poll_category',
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		) as $alpl_term ) {
			wp_delete_term( $alpl_term, 'alpl_poll_category' );
		}
		// left by SoftIcon Poll Pro, if it was used before: its reasons, countries, points, webhook, apps, FluentCRM and email notes
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'alpl_reasons' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- removes this plugin's own table on uninstall
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'alpl_countries' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- removes this plugin's own table on uninstall
		delete_option( 'alpl_countries_db' );
		delete_option( 'alpl_rewards' );
		foreach ( array( 'alpl_reasons_db', 'alpl_webhook', 'alpl_apps', 'alpl_fluentcrm', 'alpl_milestones', 'alpl_closed_polls' ) as $alpl_option ) {
			delete_option( $alpl_option );
		}
	}
	// emails, contacts and webhooks still waiting to be sent
	foreach ( array( 'alpl_vote_email', 'alpl_send_contact', 'alpl_webhook_send', 'alpl_apps_send', 'alpl_milestone_email', 'alpl_weekly_email', 'alpl_closed_check' ) as $alpl_hook ) {
		wp_unschedule_hook( $alpl_hook );
	}

	if ( $alpl_site ) {
		restore_current_blog();
	}
}
