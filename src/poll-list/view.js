// "A random poll": the page has a few polls in <template>s (render.php), so a cached page still shows each visitor
// a different one; the picked one goes in and the Poll block's script starts it (its alpl:boot event)
const pick = ( list ) => {
	const choices = [ ...list.querySelectorAll( ':scope > template.alpl_poll_choice' ) ];
	if ( ! choices.length ) {
		return;
	}
	const chosen = choices[ Math.floor( Math.random() * choices.length ) ];
	chosen.replaceWith( chosen.content.cloneNode( true ) );
	choices.filter( ( choice ) => choice !== chosen ).forEach( ( choice ) => choice.remove() );
};

const run = () => {
	const lists = [ ...document.querySelectorAll( '.alpl_poll_list.is-random' ) ];
	lists.forEach( pick );
	if ( lists.length ) {
		window.dispatchEvent( new Event( 'alpl:boot' ) );
	}
};

if ( 'loading' === document.readyState ) {
	document.addEventListener( 'DOMContentLoaded', run );
} else {
	run();
}
