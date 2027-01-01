<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// A poll on another site: ?alpl_embed=<poll id> is a page with only the poll, made to sit in an iframe, and code() is
// the iframe to paste there, with a few lines that let the frame grow with the poll. Votes still go to this site.
class Embed {

	const KEY = 'alpl_embed';

	public function __construct() {
		add_action( 'template_redirect', array( $this, 'page' ), 1 );
	}

	// the poll's attributes when anyone may vote on it: its own post is published and public (no password), or it is a
	// template, pattern or poll under All Polls that is published. The same rule as the REST routes, without drafts.
	public static function public_poll( $poll_id ) {
		$owner = '' !== $poll_id ? get_post( Block::owner( $poll_id ) ) : null;
		if ( ! $owner ) {
			return null;
		}
		$shared = in_array( $owner->post_type, Rest::SHARED, true ) && 'publish' === $owner->post_status;
		$public = is_post_publicly_viewable( $owner ) && ! post_password_required( $owner );
		return $shared || $public ? Block::find( $owner->ID, $poll_id ) : null;
	}

	public static function url( $poll_id ) {
		return add_query_arg( self::KEY, rawurlencode( $poll_id ), home_url( '/' ) );
	}

	// the code to paste on the other site
	public static function code( $poll_id ) {
		$url    = self::url( $poll_id );
		$origin = wp_parse_url( home_url(), PHP_URL_SCHEME ) . '://' . wp_parse_url( home_url(), PHP_URL_HOST ) . ( wp_parse_url( home_url(), PHP_URL_PORT ) ? ':' . wp_parse_url( home_url(), PHP_URL_PORT ) : '' );
		return '<iframe src="' . esc_url( $url ) . '" title="' . esc_attr__( 'Poll', 'softicon-poll' ) . '" data-alpl-embed style="width:100%;max-width:680px;border:0" height="420" loading="lazy"></iframe>'
			. '<script>window.addEventListener("message",function(e){if(e.origin!==' . wp_json_encode( $origin ) . '||!e.data||!e.data.alplEmbed){return;}document.querySelectorAll("iframe[data-alpl-embed]").forEach(function(f){if(f.contentWindow===e.source){f.height=Math.ceil(e.data.height);}});});</script>';
	}

	// is this request from an embedded poll (the poll's own requests carry the embed page as their referrer)
	public static function embedded() {
		$referer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
		return '' !== $referer && false !== strpos( $referer, self::KEY . '=' );
	}

	public function page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a public page read by its address, nothing is changed
		$poll_id = isset( $_GET[ self::KEY ] ) ? Block::poll_id( sanitize_key( wp_unslash( $_GET[ self::KEY ] ) ) ) : '';
		if ( '' === $poll_id ) {
			return;
		}
		$attributes = self::public_poll( $poll_id );
		if ( ! $attributes ) {
			status_header( 404 );
			nocache_headers();
			exit;
		}
		// only what the poll itself queues while it is drawn: no theme or other plugin parts (chat buttons, banners)
		// in someone else's page
		$scripts = wp_scripts()->queue;
		$styles  = wp_styles()->queue;
		$html    = render_block(
			array(
				'blockName'    => Block::NAME,
				'attrs'        => $attributes,
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
		$scripts = array_values( array_diff( wp_scripts()->queue, $scripts ) );
		$styles  = array_values( array_diff( wp_styles()->queue, $styles ) );
		status_header( 200 );
		?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<base target="_top">
	<title><?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
		<?php wp_print_styles( $styles ); ?>
	<style>html,body{margin:0;padding:0;background:transparent;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;font-size:16px;line-height:1.5}.alpl-embed-main{padding:2px}.alpl-embed-main>.wp-block-softicon-poll{margin:0;max-width:none}</style>
</head>
<body class="alpl-embed-page">
	<main class="alpl-embed-main">
		<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the block's own render.php escapes ?>
	</main>
		<?php wp_print_scripts( $scripts ); ?>
	<script>
	( function () {
		var last = 0, main = document.querySelector( '.alpl-embed-main' );
		var send = function () {
			var height = main.getBoundingClientRect().height + 4;
			if ( Math.abs( height - last ) > 1 && window.parent !== window ) {
				last = height;
				window.parent.postMessage( { alplEmbed: <?php echo wp_json_encode( $poll_id ); ?>, height: height }, '*' );
			}
		};
		if ( window.ResizeObserver ) {
			new ResizeObserver( send ).observe( main );
		}
		window.addEventListener( 'load', send );
		send();
	}() );
	</script>
</body>
</html>
		<?php
		exit;
	}
}
