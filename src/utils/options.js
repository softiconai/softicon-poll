import { __ } from '@wordpress/i18n';
import { icons } from './icons';
import { icons as shared } from '../vendor/softicon-tools/components/icons';

export const tabs = [
	{ name: 'general', title: __( 'General', 'softicon-poll' ), className: 'general' },
	{ name: 'style', title: __( 'Style', 'softicon-poll' ), className: 'style' },
];

export const showResultsOptions = [
	{ label: __( 'After voting', 'softicon-poll' ), value: 'after', icon: icons.afterVote },
	{ label: __( 'Always', 'softicon-poll' ), value: 'always', icon: icons.always },
	{ label: __( 'When closed', 'softicon-poll' ), value: 'closed', icon: icons.closed },
	{ label: __( 'Never', 'softicon-poll' ), value: 'never', icon: icons.never },
	{ label: __( 'On a date', 'softicon-poll' ), value: 'date', icon: icons.calendar },
];

export const formats = [
	{ label: __( 'Both', 'softicon-poll' ), value: 'both', icon: icons.both },
	{ label: __( 'Percent', 'softicon-poll' ), value: 'percent', icon: icons.percent },
	{ label: __( 'Votes', 'softicon-poll' ), value: 'count', icon: icons.count },
];

export const layouts = [
	{ label: __( 'List', 'softicon-poll' ), value: 0, icon: icons.list },
	// short labels, four tiles fit the sidebar
	{ label: __( '2 cols', 'softicon-poll' ), value: 2, icon: icons.cols2 },
	{ label: __( '3 cols', 'softicon-poll' ), value: 3, icon: icons.cols3 },
	{ label: __( '4 cols', 'softicon-poll' ), value: 4, icon: icons.cols4 },
];

// how often the same visitor votes (the Voting panel)
export const voteAgainOptions = [
	{ label: __( 'Once', 'softicon-poll' ), value: 'never' },
	{ label: __( 'Hourly', 'softicon-poll' ), value: 'hour' },
	{ label: __( 'Daily', 'softicon-poll' ), value: 'day' },
	{ label: __( 'Weekly', 'softicon-poll' ), value: 'week' },
];

// how often the poll starts over with no votes (the Voting panel)
export const resultsOrders = [
	{ label: __( 'As written', 'softicon-poll' ), value: 'written' },
	{ label: __( 'Most votes', 'softicon-poll' ), value: 'votes' },
	{ label: __( 'Fewest votes', 'softicon-poll' ), value: 'fewest' },
	{ label: __( 'A–Z', 'softicon-poll' ), value: 'az' },
];

export const voteCheckOptions = [
	{ label: __( 'By network', 'softicon-poll' ), value: 'network' },
	{ label: __( 'By browser', 'softicon-poll' ), value: 'browser' },
];

export const startOverOptions = [
	{ label: __( 'Never', 'softicon-poll' ), value: 'never' },
	{ label: __( 'Daily', 'softicon-poll' ), value: 'day' },
	{ label: __( 'Weekly', 'softicon-poll' ), value: 'week' },
	{ label: __( 'Monthly', 'softicon-poll' ), value: 'month' },
];

// the cards in the Help panel
export const helpCards = [
	{ href: 'https://wordpress.org/support/plugin/softicon-poll/', label: __( 'Get support', 'softicon-poll' ), icon: shared.support },
	{ href: 'https://wordpress.org/support/plugin/softicon-poll/reviews/#new-post', label: __( 'Rate Poll', 'softicon-poll' ), icon: shared.star },
	{ href: 'https://wordpress.org/plugins/author/softiconai/', label: __( 'More plugins', 'softicon-poll' ), icon: shared.plugins },
];
