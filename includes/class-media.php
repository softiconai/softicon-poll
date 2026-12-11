<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// A video or a sound on an answer: a file from the media library or a link to one, or a YouTube or Vimeo video. Files
// play in the browser's own player; YouTube and Vimeo show a picture with a play button and load their player only when
// it is clicked (view.js), so a page with many answers stays fast and the video sites set no cookies before that.
class Media {

	const VIDEO = array( 'mp4', 'm4v', 'webm', 'ogv', 'mov' );
	const AUDIO = array( 'mp3', 'm4a', 'ogg', 'oga', 'wav', 'aac', 'flac' );

	// what the editor saved, checked: array( type, url[, provider, video] ) or null.
	// type is video, audio or embed (provider youtube or vimeo, video its id)
	public static function clean( $media ) {
		if ( ! is_array( $media ) ) {
			return null;
		}
		$id = isset( $media['id'] ) ? absint( $media['id'] ) : 0;
		if ( $id && 'attachment' === get_post_type( $id ) ) {
			$mime = (string) get_post_mime_type( $id );
			$url  = wp_get_attachment_url( $id );
			$type = 0 === strpos( $mime, 'video/' ) ? 'video' : ( 0 === strpos( $mime, 'audio/' ) ? 'audio' : '' );
			if ( $url && $type ) {
				return array(
					'type' => $type,
					'url'  => $url,
				);
			}
		}
		$url = isset( $media['url'] ) && is_string( $media['url'] ) ? esc_url_raw( trim( $media['url'] ), array( 'http', 'https' ) ) : '';
		return '' === $url ? null : self::from_url( $url );
	}

	public static function from_url( $url ) {
		$embed = self::embed( $url );
		if ( $embed ) {
			return $embed;
		}
		$ext = strtolower( pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
		if ( in_array( $ext, self::VIDEO, true ) ) {
			return array(
				'type' => 'video',
				'url'  => $url,
			);
		}
		if ( in_array( $ext, self::AUDIO, true ) ) {
			return array(
				'type' => 'audio',
				'url'  => $url,
			);
		}
		return null;
	}

	// youtube.com/watch?v=, youtu.be/, youtube.com/shorts/ and vimeo.com/123
	public static function embed( $url ) {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$host = preg_replace( '/^(www\.|m\.)/', '', $host );
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$id   = '';
		if ( 'youtu.be' === $host ) {
			$id = trim( $path, '/' );
		} elseif ( in_array( $host, array( 'youtube.com', 'youtube-nocookie.com', 'music.youtube.com' ), true ) ) {
			wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
			if ( ! empty( $query['v'] ) && is_string( $query['v'] ) ) {
				$id = $query['v'];
			} elseif ( preg_match( '#^/(?:shorts|embed|live)/([^/?]+)#', $path, $m ) ) {
				$id = $m[1];
			}
		}
		if ( $id ) {
			return preg_match( '/^[A-Za-z0-9_-]{6,20}$/', $id ) ? array(
				'type'     => 'embed',
				'url'      => $url,
				'provider' => 'youtube',
				'video'    => $id,
			) : null;
		}
		if ( in_array( $host, array( 'vimeo.com', 'player.vimeo.com' ), true ) && preg_match( '#/(\d{4,12})(?:/|$)#', $path, $m ) ) {
			return array(
				'type'     => 'embed',
				'url'      => $url,
				'provider' => 'vimeo',
				'video'    => $m[1],
			);
		}
		return null;
	}

	// the player's address, loaded when the visitor clicks play; YouTube's privacy-enhanced mode, Vimeo's "do not track"
	public static function player( $media ) {
		if ( 'youtube' === $media['provider'] ) {
			return 'https://www.youtube-nocookie.com/embed/' . rawurlencode( $media['video'] ) . '?autoplay=1&rel=0';
		}
		return 'https://player.vimeo.com/video/' . rawurlencode( $media['video'] ) . '?autoplay=1&dnt=1';
	}

	// the picture shown before playing: YouTube's own, Vimeo's from its oEmbed answer (kept for a week)
	public static function thumbnail( $media ) {
		if ( 'youtube' === $media['provider'] ) {
			return 'https://i.ytimg.com/vi/' . rawurlencode( $media['video'] ) . '/hqdefault.jpg';
		}
		$key   = 'alpl_thumb_' . md5( $media['video'] );
		$thumb = get_transient( $key );
		if ( false === $thumb ) {
			$data  = _wp_oembed_get_object()->get_data( 'https://vimeo.com/' . $media['video'], array( 'width' => 640 ) );
			$thumb = $data && ! empty( $data->thumbnail_url ) ? esc_url_raw( $data->thumbnail_url ) : '';
			// an empty answer is kept for an hour, so a broken link doesn't ask Vimeo on every page view
			set_transient( $key, $thumb, $thumb ? WEEK_IN_SECONDS : HOUR_IN_SECONDS );
		}
		return $thumb;
	}

	// the player or the play button, inside the answer
	public static function html( $media, $name ) {
		if ( ! $media ) {
			return '';
		}
		if ( 'audio' === $media['type'] ) {
			return '<audio class="alpl_media alpl_audio" controls preload="none" src="' . esc_url( $media['url'] ) . '" aria-label="' . esc_attr( $name ) . '"></audio>';
		}
		if ( 'video' === $media['type'] ) {
			return '<video class="alpl_media alpl_video" controls playsinline preload="metadata" src="' . esc_url( $media['url'] ) . '" aria-label="' . esc_attr( $name ) . '"></video>';
		}
		$thumb = self::thumbnail( $media );
		/* translators: %s: the answer's text */
		$label = sprintf( __( 'Play video: %s', 'softicon-poll' ), $name );
		return '<span class="alpl_media alpl_embed">'
			. '<button type="button" class="alpl_play" data-src="' . esc_url( self::player( $media ) ) . '" aria-label="' . esc_attr( $label ) . '">'
			. ( $thumb ? '<img src="' . esc_url( $thumb ) . '" alt="" loading="lazy" decoding="async">' : '' )
			. '<span class="alpl_play_icon" aria-hidden="true"></span>'
			. '</button></span>';
	}
}
