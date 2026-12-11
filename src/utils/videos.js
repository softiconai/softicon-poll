import { __, sprintf } from '@wordpress/i18n';

// the video about a setting, linked right where the setting is: the block's panels, the vote log and Settings
// (the full list is in includes/class-dashboard.php videos())
export const videos = {
	leads: { url: 'https://www.youtube.com/watch?v=Mrano8spLEA', length: '0:47' },
	clean: { url: 'https://www.youtube.com/watch?v=FnhJpwEjiB4', length: '0:41' },
	autopilot: { url: 'https://www.youtube.com/watch?v=SFusD0psGSQ', length: '0:45' },
	overview: { url: 'https://www.youtube.com/watch?v=YZKtAIQkh1w', length: '1:01' },
	switch: { url: 'https://www.youtube.com/watch?v=UfmlXpc6I8U', length: '0:39' },
	weekly: { url: 'https://www.youtube.com/watch?v=LVVPLs3vbHo', length: '0:37' },
	why: { url: 'https://www.youtube.com/watch?v=W1OU5OPvQic', length: '0:32' },
};

/* translators: %s: how long a video is, like 0:47 */
export const watchText = ( video ) => sprintf( __( 'Watch how it works (%s)', 'softicon-poll' ), video.length );
