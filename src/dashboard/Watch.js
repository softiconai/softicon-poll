// "Watch how it works (0:47)" beside a setting: the video plays in the dashboard's popup
import VideoLink from './VideoLink';
import { watchText } from '../utils/videos';

const Watch = ( { video, title, play, text } ) => <VideoLink className="alpl-watch" url={ video.url } title={ title } play={ play }>
	<span className="dashicons dashicons-video-alt3" aria-hidden="true" />{ text || watchText( video ) }
</VideoLink>;

export default Watch;
