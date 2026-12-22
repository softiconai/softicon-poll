// The Settings tab: the CAPTCHA service and its keys (includes/class-captcha.php), where poll emails go
// (class-notify.php) and the Mailchimp audience (class-contacts.php). Secret keys are sent only when typed in, and
// never come back from the server. Add-ons such as SoftIcon Poll Pro add their cards (alpl.dashboard.settingsCards).
import apiFetch from '@wordpress/api-fetch';
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { applyFilters } from '@wordpress/hooks';
import Status from './Status';
import Watch from './Watch';
import Import from './Import';
import { videos } from '../utils/videos';

const PROVIDERS = [
	{ value: '', label: __( 'None', 'softicon-poll' ) },
	{ value: 'turnstile', label: 'Cloudflare Turnstile', keys: 'https://dash.cloudflare.com/?to=/:account/turnstile', note: __( 'Free, and usually no puzzle for visitors.', 'softicon-poll' ) },
	{ value: 'hcaptcha', label: 'hCaptcha', keys: 'https://dashboard.hcaptcha.com/sites', note: __( 'Free plan; visitors may get a picture puzzle.', 'softicon-poll' ) },
	{ value: 'recaptcha', label: 'Google reCAPTCHA v3', keys: 'https://www.google.com/recaptcha/admin/create', note: __( 'No box to tick; Google scores each vote. Choose "Score based (v3)" when you make the keys.', 'softicon-poll' ) },
];

const Captcha = () => {
	const [ state, setState ] = useState( { loading: true } );
	const [ form, setForm ] = useState( { provider: '', siteKey: '', secret: '' } );
	const [ saving, setSaving ] = useState( false );
	const [ notice, setNotice ] = useState( null );

	useEffect( () => {
		apiFetch( { path: '/softicon-poll/v1/dashboard/settings' } ).then( ( data ) => {
			setState( { data } );
			setForm( { provider: data.provider, siteKey: data.siteKey, secret: '' } );
		}, ( error ) => setState( { error: error.message } ) );
	}, [] );

	if ( state.loading || state.error ) {
		return <Status error={ state.error } />;
	}

	const saved = state.data;
	const provider = PROVIDERS.find( ( item ) => item.value === form.provider ) || PROVIDERS[ 0 ];
	// a new service needs its own secret
	const needsSecret = form.provider && ( ! saved.hasSecret || saved.provider !== form.provider );
	const canSave = ! saving && ( ! form.provider || ( form.siteKey.trim() && ( form.secret.trim() || ! needsSecret ) ) );

	const save = ( event ) => {
		event.preventDefault();
		setSaving( true );
		setNotice( null );
		apiFetch( { path: '/softicon-poll/v1/dashboard/settings', method: 'POST', data: form } ).then( ( data ) => {
			setState( { data } );
			setForm( { provider: data.provider, siteKey: data.siteKey, secret: '' } );
			setNotice( { ok: true, text: __( 'Settings saved.', 'softicon-poll' ) } );
		}, ( error ) => setNotice( { ok: false, text: error.message } ) ).finally( () => setSaving( false ) );
	};

	return <form className="alpl-card alpl-settings-card" onSubmit={ save }>
		<h2 className="alpl-card-title">{ __( 'CAPTCHA', 'softicon-poll' ) }</h2>
		<p className="alpl-card-note">{ __( 'Stops robots from voting. Pick a service and paste its two keys here once; then turn on CAPTCHA in a poll\'s Voting panel. Its script loads only on pages with such a poll.', 'softicon-poll' ) }</p>

		<fieldset className="alpl-providers">
			<legend className="screen-reader-text">{ __( 'Service', 'softicon-poll' ) }</legend>
			{ PROVIDERS.map( ( item ) => <label key={ item.value } htmlFor={ 'alpl-provider-' + ( item.value || 'none' ) } className={ 'alpl-provider' + ( item.value === form.provider ? ' is-active' : '' ) }>
				<input id={ 'alpl-provider-' + ( item.value || 'none' ) } type="radio" name="alpl-provider" value={ item.value } checked={ item.value === form.provider } onChange={ () => setForm( { ...form, provider: item.value } ) } />
				<strong>{ item.label }</strong>
				{ item.note && <small className="alpl-field-note">{ item.note }</small> }
			</label> ) }
		</fieldset>

		{ form.provider && <div className="alpl-keys">
			<p className="alpl-keys-link"><a className="alpl-keys-anchor" href={ provider.keys } target="_blank" rel="noopener noreferrer">{ __( 'Get the keys', 'softicon-poll' ) } ↗</a></p>
			<label htmlFor="alpl-site-key">{ __( 'Site key', 'softicon-poll' ) }</label>
			<input id="alpl-site-key" type="text" className="regular-text" value={ form.siteKey } onChange={ ( event ) => setForm( { ...form, siteKey: event.target.value } ) } autoComplete="off" />
			<label htmlFor="alpl-secret">{ __( 'Secret key', 'softicon-poll' ) }</label>
			<input id="alpl-secret" type="password" className="regular-text" value={ form.secret } onChange={ ( event ) => setForm( { ...form, secret: event.target.value } ) } autoComplete="new-password"
				placeholder={ saved.hasSecret && ! needsSecret ? __( 'Saved. Type a new one to change it.', 'softicon-poll' ) : '' } />
		</div> }

		<div className="alpl-settings-foot">
			<button type="submit" className="alpl-btn alpl-btn-coral" disabled={ ! canSave }>{ saving ? __( 'Saving…', 'softicon-poll' ) : __( 'Save settings', 'softicon-poll' ) }</button>
			<span className={ 'alpl-state ' + ( saved.ready ? 'is-open' : 'is-closed' ) }>{ saved.ready ? __( 'CAPTCHA ready', 'softicon-poll' ) : __( 'CAPTCHA off', 'softicon-poll' ) }</span>
			{ notice && <span role={ notice.ok ? 'status' : 'alert' } className={ notice.ok ? 'alpl-saved' : 'alpl-error' }>{ notice.text }</span> }
		</div>
	</form>;
};

// a card that loads its settings from path, edits them as a form and saves them back
export const useSettings = ( path, toForm ) => {
	const [ state, setState ] = useState( { loading: true } );
	const [ form, setForm ] = useState( null );
	const [ saving, setSaving ] = useState( false );
	const [ notice, setNotice ] = useState( null );
	useEffect( () => {
		apiFetch( { path } ).then( ( data ) => {
			setState( { data } );
			setForm( toForm( data ) );
		}, ( error ) => setState( { error: error.message } ) );
	}, [ path ] ); // eslint-disable-line react-hooks/exhaustive-deps
	const save = ( event, data = form ) => {
		event?.preventDefault();
		setSaving( true );
		setNotice( null );
		apiFetch( { path, method: 'POST', data } ).then( ( saved ) => {
			setState( { data: saved } );
			setForm( toForm( saved ) );
			setNotice( { ok: true, text: __( 'Settings saved.', 'softicon-poll' ) } );
		}, ( error ) => setNotice( { ok: false, text: error.message } ) ).finally( () => setSaving( false ) );
	};
	return { state, form, setForm, saving, notice, save };
};

export const Notice = ( { notice } ) => notice && <span role={ notice.ok ? 'status' : 'alert' } className={ notice.ok ? 'alpl-saved' : 'alpl-error' }>{ notice.text }</span>;

const Email = ( { play } ) => {
	// every setting but the fallback address, so an add-on's settings are saved with the address
	const { state, form, setForm, saving, notice, save } = useSettings( '/softicon-poll/v1/dashboard/settings/email', ( { fallback, ...data } ) => data );
	if ( state.loading || state.error ) {
		return <Status error={ state.error } />;
	}
	return <form className="alpl-card alpl-settings-card" onSubmit={ save }>
		<h2 className="alpl-card-title">{ __( 'Email', 'softicon-poll' ) }</h2>
		<p className="alpl-card-note">{ __( 'Where poll emails go, such as "Email me each vote" (turn it on in a poll\'s After voting settings). Your site sends them with WordPress; if they don\'t arrive, an SMTP plugin helps.', 'softicon-poll' ) } <Watch video={ videos.autopilot } title={ __( 'Schedule polls and get votes by email', 'softicon-poll' ) } play={ play } /></p>
		<div className="alpl-keys">
			<label htmlFor="alpl-email-to">{ __( 'Send to', 'softicon-poll' ) }</label>
			<input id="alpl-email-to" type="text" className="regular-text" value={ form.to } placeholder={ state.data.fallback } onChange={ ( event ) => setForm( { ...form, to: event.target.value } ) } />
			<small className="alpl-field-note">{ sprintf(
				/* translators: %s: the site's admin email address */
				__( 'One or more addresses, separated by commas. Empty: %s, the site\'s admin email.', 'softicon-poll' ),
				state.data.fallback
			) }</small>
		</div>
		{ /* SoftIcon Poll Pro adds its email options here */ }
		{ applyFilters( 'alpl.dashboard.emailSettings', null, { form, setForm, data: state.data } ) ?? ( ! window.alplDashboard?.pro && <p className="alpl-card-note">
			<span className="alpl-badge">{ __( 'Pro', 'softicon-poll' ) }</span> { __( 'An email at 10, 100 or 1,000 votes, a weekly summary of every poll and the final results when a poll closes.', 'softicon-poll' ) } <a href="#/pricing">{ __( 'See Pro', 'softicon-poll' ) }</a>
		</p> ) }
		<div className="alpl-settings-foot">
			<button type="submit" className="alpl-btn alpl-btn-coral" disabled={ saving }>{ saving ? __( 'Saving…', 'softicon-poll' ) : __( 'Save settings', 'softicon-poll' ) }</button>
			<Notice notice={ notice } />
		</div>
	</form>;
};

const Mailchimp = ( { play } ) => {
	const { state, form, setForm, saving, notice, save } = useSettings( '/softicon-poll/v1/dashboard/settings/mailchimp', ( data ) => ( { key: '', list: data.list, double: data.double } ) );
	if ( state.loading || state.error ) {
		return <Status error={ state.error } />;
	}
	const saved = state.data;
	return <form className="alpl-card alpl-settings-card" onSubmit={ save }>
		<h2 className="alpl-card-title">{ __( 'Mailchimp', 'softicon-poll' ) }</h2>
		<p className="alpl-card-note">{ __( 'Polls that ask for the voter\'s email can add it to a Mailchimp audience (turn on "Add to Mailchimp" in a poll\'s Voter details). The email and name are sent to Mailchimp only for those polls.', 'softicon-poll' ) } <Watch video={ videos.leads } title={ __( 'Turn votes into leads with Mailchimp', 'softicon-poll' ) } play={ play } /></p>
		<div className="alpl-keys">
			<p className="alpl-keys-link"><a className="alpl-keys-anchor" href="https://mailchimp.com/help/about-api-keys/" target="_blank" rel="noopener noreferrer">{ __( 'Get an API key', 'softicon-poll' ) } ↗</a></p>
			<label htmlFor="alpl-mc-key">{ __( 'API key', 'softicon-poll' ) }</label>
			<input id="alpl-mc-key" type="password" className="regular-text" value={ form.key } autoComplete="new-password" onChange={ ( event ) => setForm( { ...form, key: event.target.value } ) }
				placeholder={ saved.hasKey ? __( 'Saved. Type a new one to change it.', 'softicon-poll' ) : '' } />
			<label htmlFor="alpl-mc-list">{ __( 'Audience ID', 'softicon-poll' ) }</label>
			<input id="alpl-mc-list" type="text" className="regular-text" value={ form.list } onChange={ ( event ) => setForm( { ...form, list: event.target.value } ) } />
			<small className="alpl-field-note">{ __( 'In Mailchimp: Audience → All contacts → Settings → Audience name and defaults. Leave empty and save to turn Mailchimp off.', 'softicon-poll' ) }</small>
			<label className="alpl-check" htmlFor="alpl-mc-double">
				<input id="alpl-mc-double" type="checkbox" checked={ form.double } onChange={ ( event ) => setForm( { ...form, double: event.target.checked } ) } />
				{ __( 'Double opt-in: Mailchimp asks new people to confirm first (recommended)', 'softicon-poll' ) }
			</label>
		</div>
		<div className="alpl-settings-foot">
			<button type="submit" className="alpl-btn alpl-btn-coral" disabled={ saving }>{ saving ? __( 'Checking…', 'softicon-poll' ) : __( 'Save settings', 'softicon-poll' ) }</button>
			<span className={ 'alpl-state ' + ( saved.ready ? 'is-open' : 'is-closed' ) }>{ saved.ready ? sprintf(
				/* translators: %s: the name of a Mailchimp audience */
				__( 'Connected: %s', 'softicon-poll' ),
				saved.name || saved.list
			) : __( 'Mailchimp off', 'softicon-poll' ) }</span>
			<Notice notice={ notice } />
		</div>
		{ saved.error && <p className="alpl-error" role="alert">{ sprintf(
			/* translators: %s: an error message from Mailchimp */
			__( 'The last contact could not be added: %s', 'softicon-poll' ),
			saved.error
		) }</p> }
	</form>;
};

// voters who may not vote in any poll
const Blocked = () => {
	const { state, form, setForm, saving, notice, save } = useSettings( '/softicon-poll/v1/dashboard/settings/ban', ( { list } ) => ( { list } ) );
	if ( state.loading || state.error ) {
		return <Status error={ state.error } />;
	}
	return <form className="alpl-card alpl-settings-card" onSubmit={ save }>
		<h2 className="alpl-card-title">{ __( 'Blocked voters', 'softicon-poll' ) }</h2>
		<p className="alpl-card-note">{ __( 'People on this list see your polls but cannot vote in any of them, such as spammers or someone who votes again and again.', 'softicon-poll' ) }</p>
		<div className="alpl-keys">
			<label htmlFor="alpl-ban-list">{ __( 'One per line', 'softicon-poll' ) }</label>
			<textarea id="alpl-ban-list" className="large-text code" rows="6" value={ form.list } placeholder={ 'name@example.com\n@spam-domain.com\nusername\n203.0.113.7\n203.0.113.0/24' } onChange={ ( event ) => setForm( { ...form, list: event.target.value } ) } />
			<small className="alpl-field-note">{ __( 'An email address, a whole email domain (@example.com), a username, or an IP address or range. Emails match the voter\'s account and the email typed in the poll.', 'softicon-poll' ) } { state.data.ip && sprintf(
				/* translators: %s: the IP address of the admin who is looking at the page */
				__( 'Your own IP address is %s.', 'softicon-poll' ),
				state.data.ip
			) }</small>
		</div>
		<div className="alpl-settings-foot">
			<button type="submit" className="alpl-btn alpl-btn-coral" disabled={ saving }>{ saving ? __( 'Saving…', 'softicon-poll' ) : __( 'Save settings', 'softicon-poll' ) }</button>
			<Notice notice={ notice } />
		</div>
	</form>;
};

const Settings = ( { play } ) => <section className="alpl-settings">
	<Captcha />
	<Email play={ play } />
	<Mailchimp play={ play } />
	<Blocked />
	<Import play={ play } />
	{ /* SoftIcon Poll Pro adds its cards here, such as webhooks and FluentCRM */ }
	{ applyFilters( 'alpl.dashboard.settingsCards', null ) ?? ( ! window.alplDashboard?.pro && <div className="alpl-card alpl-settings-card">
		<h2 className="alpl-card-title">{ __( 'More apps', 'softicon-poll' ) } <span className="alpl-badge">{ __( 'Pro', 'softicon-poll' ) }</span></h2>
		<p className="alpl-card-note">{ __( 'Send each vote, with the voter\'s name and email, to Zapier, Make, Slack, Google Sheets or any app with a webhook, and add voters to FluentCRM or MailPoet.', 'softicon-poll' ) } <a href="#/pricing">{ __( 'See Pro', 'softicon-poll' ) }</a></p>
	</div> ) }
</section>;

export default Settings;
