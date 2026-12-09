/**
 * Seodozo admin screen.
 *
 * One screen, drawn from what the REST routes return. Every element is built
 * with createElement and textContent, so nothing from the site or the
 * assistant is ever treated as markup.
 */
/*
 * This file is the free edition's screen. It is made from the same source as Seodozo Pro's screen
 * (assets/app-pro.js in Seodozo Pro) with everything that belongs to Pro taken out, then laid out
 * with Prettier. It is not minified, and nothing in it is switched off: what is here is what runs.
 */
( function () {
	'use strict';
	const boot = window.SeodozoBoot || {};
	const root = document.getElementById( 'seodozo-app' );
	if ( ! root || ! boot.root ) {
		return;
	}

	const i18n = window.wp && window.wp.i18n ? window.wp.i18n : null;
	const __ = i18n ? i18n.__ : ( s ) => s;
	const _n = i18n ? i18n._n : ( one, many, n ) => ( 1 === n ? one : many );
	const sprintf = i18n
		? i18n.sprintf
		: ( s, ...args ) => {
				let i = 0;
				return s.replace( /%[sd]/g, () => args[ i++ ] );
		  };

	const S = {
		data: null,
		view: 'home',
		offerFor: '',
		busy: '',
		notice: null,
		confirmDiscard: false,
		lastPct: 0,
		lists: { need: null, sample: null, left: null, written: null },
		wording: {},
		checks: null,
		checksBusy: false,
		confirmTrash: false,
		groups: null,
		checkErr: {},
		checkOk: {},
		rowOpen: {},
		fieldDraft: {},
		fieldOpen: {},
	};

	/* ---------- small helpers ---------- */

	function h( tag, attrs, kids ) {
		const el = document.createElement( tag );
		if ( attrs ) {
			Object.keys( attrs ).forEach( ( k ) => {
				const v = attrs[ k ];
				if ( null === v || undefined === v || false === v ) {
					return;
				}
				if ( 'class' === k ) {
					el.className = v;
				} else if ( 'text' === k ) {
					el.textContent = v;
				} else if ( 'value' === k ) {
					el.value = v;
				} else if ( 'on' === k.slice( 0, 2 ) ) {
					el.addEventListener( k.slice( 2 ), v );
				} else if ( true === v ) {
					el.setAttribute( k, '' );
				} else {
					el.setAttribute( k, v );
				}
			} );
		}
		add( el, kids );
		return el;
	}

	function add( el, kids ) {
		if ( null === kids || undefined === kids || false === kids ) {
			return;
		}
		if ( Array.isArray( kids ) ) {
			kids.forEach( ( kid ) => add( el, kid ) );
		} else if ( kids instanceof Node ) {
			el.appendChild( kids );
		} else {
			el.appendChild( document.createTextNode( String( kids ) ) );
		}
	}

	const SVG = 'http://www.w3.org/2000/svg';

	function s( tag, attrs ) {
		const el = document.createElementNS( SVG, tag );
		Object.keys( attrs || {} ).forEach( ( k ) => el.setAttribute( k, attrs[ k ] ) );
		return el;
	}

	const ICONS = {
		search: [ 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14z', 'M21 21l-4.3-4.3' ],
		user: [ 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2', 'M12 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8z' ],
		voice: [ 'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z' ],
		check: [ 'M20 6L9 17l-5-5' ],
		undo: [ 'M3 7v6h6', 'M21 17a9 9 0 0 0-15-6.7L3 13' ],
		edit: [ 'M12 20h9', 'M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z' ],
		refresh: [ 'M21 12a9 9 0 1 1-3-6.7L21 8', 'M21 3v5h-5' ],
		mail: [ 'M4 5h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z', 'M22 7l-10 7L2 7' ],
		key: [ 'M7.5 11a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9z', 'M10.7 12.3L21 2', 'M16 7l3 3', 'M19 4l2 2' ],
		shield: [ 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z', 'M9 12l2 2 4-4' ],
		x: [ 'M18 6L6 18', 'M6 6l12 12' ],
		arrow: [ 'M5 12h14', 'M12 5l7 7-7 7' ],
		pause: [ 'M8 5v14', 'M16 5v14' ],
		play: [ 'M6 4l14 8-14 8z' ],
		trash: [ 'M3 6h18', 'M8 6V4h8v2', 'M6 6l1 14h10l1-14' ],
		out: [ 'M14 4h6v6', 'M20 4L10 14', 'M18 14v6H4V6h6' ],
		pen: [ 'M4 20l4-1L20 7l-3-3L5 16z', 'M14 6l3 3' ],
		list: [ 'M8 6h13', 'M8 12h13', 'M8 18h13', 'M3 6h.01', 'M3 12h.01', 'M3 18h.01' ],
		lock: [ 'M6 11h12v10H6z', 'M8 11V7a4 4 0 0 1 8 0v4' ],
		star: [ 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z' ],
		calendar: [
			'M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z',
			'M16 3v4',
			'M8 3v4',
			'M3 10h18',
		],
		bars: [ 'M5 20v-6', 'M12 20V9', 'M19 20V4' ],
		layers: [ 'M12 2l9 5-9 5-9-5z', 'M3 12l9 5 9-5', 'M3 17l9 5 9-5' ],
		globe: [
			'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z',
			'M3 12h18',
			'M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9s1.3-6.4 3.8-9z',
		],
		type: [ 'M5 7V4h14v3', 'M12 4v16', 'M9 20h6' ],
		image: [
			'M5 4h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z',
			'M8.5 10.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z',
			'M21 15l-5-5L5 20',
		],
		share: [
			'M18 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
			'M6 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
			'M18 22a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
			'M8.6 13.5l6.8 4',
			'M15.4 6.5l-6.8 4',
		],
		eye: [ 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z', 'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z' ],
		tree: [ 'M9 3h6v5H9z', 'M3 16h6v5H3z', 'M15 16h6v5h-6z', 'M12 8v4', 'M6 16v-4h12v4' ],
		bot: [
			'M5 9h14a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2z',
			'M12 9V5',
			'M12 5a1 1 0 1 0 0-2 1 1 0 0 0 0 2z',
			'M9 14v1',
			'M15 14v1',
		],
		plug: [ 'M9 2v6', 'M15 2v6', 'M6 8h12v4a6 6 0 0 1-12 0z', 'M12 18v4' ],
		crumbs: [ 'M5 6l6 6-6 6', 'M13 6l6 6-6 6' ],
		idcard: [
			'M4 5h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z',
			'M8.5 12.5a2 2 0 1 0 0-4 2 2 0 0 0 0 4z',
			'M5.5 16c.6-1.3 1.7-2 3-2s2.4.7 3 2',
			'M14 10h5',
			'M14 14h4',
		],
		pin: [ 'M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z', 'M12 7.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5z' ],
		store: [
			'M4 10l1.5-5h13L20 10',
			'M5 10v10h14V10',
			'M4 10a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0',
			'M10 20v-5h4v5',
		],
		chain: [
			'M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1.2 1.2',
			'M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1.2-1.2',
		],
		camera: [
			'M4 7h3l2-3h6l2 3h3a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2z',
			'M12 10a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7z',
		],
		folder: [ 'M3 7a2 2 0 0 1 2-2h4l2 2.5h8a2 2 0 0 1 2 2V18a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z' ],
		sign: [ 'M12 3v18', 'M12 5h6l2.5 2.5L18 10h-6', 'M12 12H6l-2.5 2.5L6 17h6' ],
		spark: [
			'M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z',
			'M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z',
		],
	};

	// The picture that goes with each Housekeeping box, so a box is known at a glance.
	const CHECK_ICON = {
		title: 'globe',
		tagline: 'type',
		icon: 'image',
		share: 'share',
		visible: 'eye',
		verify: 'search',
		sitemap: 'tree',
		robots: 'bot',
		robots_sitemap: 'tree',
		archives: 'calendar',
		categories: 'folder',
		llms: 'spark',
		rankmath: 'plug',
		plugin: 'plug',
		rm_ok: 'plug',
		rm_global: 'eye',
		rm_hidden: 'eye',
		rm_schema: 'idcard',
		rm_sitemap: 'tree',
		breadcrumbs: 'crumbs',
		rm_breadcrumbs: 'crumbs',
		moved: 'sign',
		card: 'idcard',
		local: 'store',
		gbp: 'pin',
		https: 'lock',
		address: 'chain',
		permalinks: 'chain',
		photos: 'camera',
		xmlrpc: 'shield',
	};
	// Each open box has a colour of its own, so one box is easy to tell from the next. Red is kept for "Needs fixing" and green for "Good".
	const HUES = 5;
	const HUE_ORDER = Object.keys( CHECK_ICON );

	// A drawing of our own, from markup written in this file.
	function art( markup, cls ) {
		const doc = new window.DOMParser().parseFromString( markup, 'image/svg+xml' );
		const el = document.importNode( doc.documentElement, true );
		el.setAttribute( 'aria-hidden', 'true' );
		el.setAttribute( 'focusable', 'false' );
		if ( cls ) {
			el.setAttribute( 'class', cls );
		}
		return el;
	}

	const ART = {
		mark: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 300"><rect width="300" height="300" rx="72" fill="#fbbf24"/><path d="M62 196A92 92 0 0 1 88.5 128.5" fill="none" stroke="#b91c1c" stroke-width="24" stroke-linecap="round"/><path d="M102 116a92 92 0 0 1 109.5 12.5" fill="none" stroke="#0b1f4b" stroke-width="24" stroke-linecap="round"/><path d="M225 143a92 92 0 0 1 13 53" fill="none" stroke="#15803d" stroke-width="24" stroke-linecap="round"/><path d="M150 196l56-64" stroke="#0b1f4b" stroke-width="18" stroke-linecap="round"/><circle cx="150" cy="196" r="22" fill="#0b1f4b"/><circle cx="150" cy="196" r="8" fill="#fbbf24"/></svg>',
		laurel: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 30 54"><path d="M24 52C8 44 4 24 14 4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><g fill="currentColor"><path d="M0 0C3.6-3 3.6-8.5 0-12.5C-3.6-8.5-3.6-3 0 0z" transform="translate(17.6 47.6) rotate(-100)"/><path d="M0 0C3.6-3 3.6-8.5 0-12.5C-3.6-8.5-3.6-3 0 0z" transform="translate(17.6 47.6) rotate(-30)"/><path d="M0 0C3.6-3 3.6-8.5 0-12.5C-3.6-8.5-3.6-3 0 0z" transform="translate(11.7 39.7) rotate(-70)"/><path d="M0 0C3.6-3 3.6-8.5 0-12.5C-3.6-8.5-3.6-3 0 0z" transform="translate(11.7 39.7) rotate(5)"/><path d="M0 0C3.6-3 3.6-8.5 0-12.5C-3.6-8.5-3.6-3 0 0z" transform="translate(8.8 29.9) rotate(-48)"/><path d="M0 0C3.6-3 3.6-8.5 0-12.5C-3.6-8.5-3.6-3 0 0z" transform="translate(8.8 29.9) rotate(28)"/><path d="M0 0C3.6-3 3.6-8.5 0-12.5C-3.6-8.5-3.6-3 0 0z" transform="translate(9.1 18.8) rotate(-30)"/><path d="M0 0C3.6-3 3.6-8.5 0-12.5C-3.6-8.5-3.6-3 0 0z" transform="translate(9.1 18.8) rotate(45)"/><path d="M0 0C3.6-3 3.6-8.5 0-12.5C-3.6-8.5-3.6-3 0 0z" transform="translate(12.6 7.0) rotate(-15)"/><path d="M0 0C3.6-3 3.6-8.5 0-12.5C-3.6-8.5-3.6-3 0 0z" transform="translate(12.6 7.0) rotate(25)"/></g></svg>',
		desk: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 280 200"><path d="M0 176c44-34 92-40 140-18s96 8 140-26v68H0z" fill="#fbd98a"/><path d="M0 190c60-26 120-26 170-10s80 6 110-10v30H0z" fill="#f8c95a"/><g stroke="#f5a700" stroke-width="5" stroke-linecap="round"><path d="M40 44l-12-8"/><path d="M52 30l-5-14"/><path d="M68 28l2-13"/></g><rect x="72" y="34" width="160" height="108" rx="12" fill="#0b1f4b"/><rect x="80" y="42" width="144" height="92" rx="6" fill="#f3f6ff"/><rect x="80" y="42" width="144" height="14" rx="6" fill="#dbe4f7"/><circle cx="89" cy="49" r="2.5" fill="#f5a700"/><rect x="96" y="46.5" width="26" height="5" rx="2.5" fill="#9fb0cc"/><rect x="92" y="66" width="46" height="8" rx="4" fill="#1d4ed8"/><rect x="92" y="82" width="62" height="5" rx="2.5" fill="#b9c4d8"/><rect x="92" y="93" width="54" height="5" rx="2.5" fill="#b9c4d8"/><rect x="92" y="104" width="60" height="5" rx="2.5" fill="#b9c4d8"/><rect x="92" y="116" width="34" height="10" rx="5" fill="#15803d"/><rect x="164" y="70" width="50" height="50" rx="10" fill="#fff" stroke="#f3d9a0" stroke-width="2"/><path d="M189 78l4.5 12 12 4.5-12 4.5-4.5 12-4.5-12-12-4.5 12-4.5z" fill="#f5a700"/><path d="M48 142h208l14 16c1 5-2 8-7 8H41c-5 0-8-3-7-8z" fill="#c3cee3"/><path d="M34 158h236c1 5-2 8-7 8H41c-5 0-8-3-7-8z" fill="#9fb0cc"/><rect x="126" y="146" width="52" height="5" rx="2.5" fill="#9fb0cc"/></svg>',
		photo: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 160"><g transform="rotate(9 112 96)"><rect x="52" y="46" width="122" height="98" rx="13" fill="#fbd3aa" stroke="#f1b07a" stroke-width="3"/></g><g transform="rotate(-5 98 88)"><rect x="34" y="34" width="126" height="102" rx="13" fill="#fff" stroke="#c2410c" stroke-width="5"/><rect x="47" y="47" width="100" height="76" rx="6" fill="#fdebd8"/><circle cx="123" cy="70" r="11" fill="#f59e0b"/><path d="M47 123l27-35 21 25 14-15 38 25z" fill="#f4b06c"/></g><path d="M172 12c2 10 5 13 15 15-10 2-13 5-15 15-2-10-5-13-15-15 10-2 13-5 15-15z" fill="#f59e0b"/><path d="M190 0c1 5 3 7 8 8-5 1-7 3-8 8-1-5-3-7-8-8 5-1 7-3 8-8z" fill="#f59e0b"/></svg>',
	};

	// Numbers in a headline are picked out in gold.
	function goldNums( text ) {
		const out = [];
		const re = /\d[\d.,]*%?(?:\s+of\s+(?:your\s+)?\d[\d.,]*)?/g;
		let at = 0;
		let m = re.exec( text );
		while ( m ) {
			if ( m.index > at ) {
				out.push( text.slice( at, m.index ) );
			}
			out.push( h( 'span', { class: 'sd-gold', text: m[ 0 ] } ) );
			at = m.index + m[ 0 ].length;
			m = re.exec( text );
		}
		if ( at < text.length ) {
			out.push( text.slice( at ) );
		}
		return out;
	}

	// A screen's heading, with its picture in the colour of its step.
	function titled( name, tone, text, tag ) {
		return h( 'div', { class: 'sd-title' }, [ rowIcon( name, tone ), h( tag || 'h2', { text } ) ] );
	}

	// The small picture at the start of a one-line card.
	function rowIcon( name, tone ) {
		return h( 'span', { class: 'sd-row__icon sd-row__icon--' + ( tone || 'navy' ), 'aria-hidden': 'true' }, [
			icon( name ),
		] );
	}

	function icon( name ) {
		const svg = s( 'svg', {
			viewBox: '0 0 24 24',
			width: '18',
			height: '18',
			fill: 'none',
			stroke: 'currentColor',
			'stroke-width': '2.2',
			'stroke-linecap': 'round',
			'stroke-linejoin': 'round',
			'aria-hidden': 'true',
			class: 'sd-icon',
		} );
		( ICONS[ name ] || [] ).forEach( ( d ) => svg.appendChild( s( 'path', { d } ) ) );
		return svg;
	}

	function btn( label, opts ) {
		const o = opts || {};
		return h(
			'button',
			{
				type: 'button',
				class:
					'sd-btn sd-btn--' +
					( o.tone || 'blue' ) +
					( o.solid ? ' is-solid' : '' ) +
					( o.small ? ' is-small' : '' ),
				disabled: o.disabled ? true : false,
				onclick: o.onclick,
				'aria-pressed': undefined === o.pressed ? null : String( o.pressed ),
			},
			[ o.icon ? icon( o.icon ) : null, h( 'span', { text: label } ) ]
		);
	}

	// A button that is a link: it goes to another screen (the plans, the account, a checkout).
	function linkBtn( label, url, opts ) {
		const o = opts || {};
		return h(
			'a',
			{
				href: url,
				class:
					'sd-btn sd-btn--' +
					( o.tone || 'blue' ) +
					( o.solid ? ' is-solid' : '' ) +
					( o.small ? ' is-small' : '' ),
				target: o.blank ? '_blank' : null,
				rel: o.blank ? 'noopener' : null,
			},
			[ o.icon ? icon( o.icon ) : null, h( 'span', { text: label } ) ]
		);
	}

	// The one button that leads to Pro: the trial while it has never been used, the plans after that.
	function proBtn( opts ) {
		const p = S.data.plan;
		const o = Object.assign( { icon: 'star', tone: 'amber', solid: true }, opts || {} );
		if ( p.waiting || p.install ) {
			// The trial waits on the email, or has started and Seodozo Pro is still to be installed. Lead to where that is spelled out.
			return btn(
				p.install ? __( 'Install Seodozo Pro', 'seodozo' ) : __( 'Check your email', 'seodozo' ),
				Object.assign( o, {
					icon: p.install ? 'arrow' : 'mail',
					onclick: () => {
						if ( 'home' !== S.view ) {
							go( 'home' );
						}
						window.scrollTo( { top: 0, behavior: 'smooth' } );
					},
				} )
			);
		}
		return p.trial_used
			? linkBtn( __( 'See the plans', 'seodozo' ), p.urls.upgrade, o )
			: linkBtn( __( 'Start the free trial', 'seodozo' ), p.urls.trial, o );
	}

	// The trial was asked for, and Freemius waits for the button in its email to be clicked. Until then
	// nothing has started, so this takes the place of the trial button and says what to do.
	function waitBox( dark ) {
		const p = S.data.plan;
		/* translators: %s: an email address. */
		const line = __(
			'We sent an email to %s. Open it and click the button inside. That starts your trial and brings you back to your site.',
			'seodozo'
		).split( '%s' );
		return h( 'div', { class: 'sd-wait' + ( dark ? ' sd-wait--dark' : '' ), role: 'status' }, [
			h( 'p', { class: 'sd-wait__head' }, [
				icon( 'mail' ),
				h( 'b', { text: __( 'One step left: open your email', 'seodozo' ) } ),
			] ),
			h( 'p', { class: 'sd-wait__text' }, [ line[ 0 ], h( 'b', { text: p.waiting_for } ), line[ 1 ] || '' ] ),
			h( 'p', {
				class: 'sd-wait__text',
				text: __(
					'It can take a minute or two to arrive. If it is not there, look in your spam folder for an email from Freemius, the company that looks after the trial.',
					'seodozo'
				),
			} ),
			h( 'div', { class: 'sd-actions' }, [
				btn( __( 'I clicked the button', 'seodozo' ), {
					icon: 'check',
					tone: 'amber',
					solid: true,
					onclick: () => window.location.reload(),
				} ),
				linkBtn( __( 'No email? Start the trial again', 'seodozo' ), p.urls.trial, {
					icon: 'refresh',
					tone: dark ? 'white' : 'navy',
				} ),
			] ),
		] );
	}

	// The trial has started, or a plan was bought, and this is still the edition without the Pro tools.
	// The one thing left is to put Seodozo Pro on the site, so this takes the place of every offer.
	function installBox( dark ) {
		const p = S.data.plan;
		const got = gotPro();
		const steps = [
			__(
				'Click Download Seodozo Pro. A zip file is saved to your computer, usually in your Downloads folder. Leave it as it is, do not open it.',
				'seodozo'
			),
			__(
				'Click Upload it to this site. On the page that opens, click Choose file, pick that zip, then click Install Now.',
				'seodozo'
			),
			__(
				'When it says the plugin is installed, click Activate Plugin. Seodozo Pro takes over from this edition by itself, and everything already here carries across.',
				'seodozo'
			),
		];
		const down = linkBtn(
			got ? __( 'Download it again', 'seodozo' ) : __( 'Download Seodozo Pro', 'seodozo' ),
			p.urls.download,
			got ? { icon: 'refresh', tone: dark ? 'white' : 'navy' } : { icon: 'arrow', tone: 'amber', solid: true }
		);
		// The download leaves this screen where it is, so say what comes next the moment it has been asked for.
		down.addEventListener( 'click', () => {
			window.setTimeout( () => {
				gotPro( true );
				render();
			}, 800 );
		} );
		const up = linkBtn(
			__( 'Upload it to this site', 'seodozo' ),
			p.urls.upload,
			got ? { icon: 'arrow', tone: 'amber', solid: true } : { icon: 'arrow', tone: dark ? 'white' : 'navy' }
		);
		let head =
			'trial' === p.install_why
				? __( 'Your free trial has started. One step left: install Seodozo Pro', 'seodozo' )
				: __( 'Your plan is ready. One step left: install Seodozo Pro', 'seodozo' );
		if ( got ) {
			head = __( 'Seodozo Pro is downloaded. Next: upload it to this site', 'seodozo' );
		}
		return h( 'div', { class: 'sd-wait' + ( dark ? ' sd-wait--dark' : '' ), role: 'status' }, [
			h( 'p', { class: 'sd-wait__head' }, [ icon( 'check' ), h( 'b', { text: head } ) ] ),
			h( 'p', {
				class: 'sd-wait__text',
				text:
					'trial' === p.install_why
						? __(
								'Seodozo Pro is a second plugin: the one with your assistant in it. It comes with your free trial and replaces this edition. Three clicks:',
								'seodozo'
						  )
						: __(
								'Seodozo Pro is a second plugin: the one with your assistant in it. It comes with your plan and replaces this edition. Three clicks:',
								'seodozo'
						  ),
			} ),
			h(
				'ol',
				{ class: 'sd-wait__steps' },
				steps.map( ( step, at ) =>
					h( 'li', {}, [
						h( 'span', { text: step } ),
						0 === at && got ? h( 'em', { class: 'sd-wait__done', text: __( 'Done', 'seodozo' ) } ) : null,
					] )
				)
			),
			h( 'div', { class: 'sd-actions' }, got ? [ up, down ] : [ down, up ] ),
		] );
	}

	// Whether the Pro download has been asked for from this browser. Kept for the visit only.
	function gotPro( set ) {
		try {
			if ( set ) {
				window.sessionStorage.setItem( 'seodozoGotPro', '1' );
			}
			return '1' === window.sessionStorage.getItem( 'seodozoGotPro' ) || !! S.gotPro;
		} catch ( e ) {
			if ( set ) {
				S.gotPro = true;
			}
			return !! S.gotPro;
		}
	}

	// What stands between the owner and Pro right now, if anything: the email, or the install.
	function pendingBox( dark ) {
		const p = S.data.plan;
		return p.install ? installBox( dark ) : p.waiting ? waitBox( dark ) : null;
	}

	function trialLine() {
		const p = S.data.plan;
		return sprintf(
			/* translators: 1: number of days, 2: number of pages. */
			__(
				'The trial is free for %1$s days and asks for no card. Your assistant writes %2$s of your pages in that time, your home page first.',
				'seodozo'
			),
			num( p.trial_days ),
			num( p.trial_pages )
		);
	}

	function num( n ) {
		return Number( n || 0 ).toLocaleString();
	}

	function api( method, path, data ) {
		let url = boot.root + path;
		const opts = {
			method,
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': boot.nonce },
		};
		if ( 'GET' === method && data ) {
			const q = Object.keys( data )
				.map( ( k ) => encodeURIComponent( k ) + '=' + encodeURIComponent( data[ k ] ) )
				.join( '&' );
			url += ( -1 === url.indexOf( '?' ) ? '?' : '&' ) + q;
		} else if ( data ) {
			opts.headers[ 'Content-Type' ] = 'application/json';
			opts.body = JSON.stringify( data );
		}
		return fetch( url, opts )
			.catch( () => {
				const err = new Error(
					__(
						'The connection to your site dropped. Check your internet and try again. Nothing is lost.',
						'seodozo'
					)
				);
				err.code = 'offline';
				throw err;
			} )
			.then( ( res ) => res.json().catch( () => null ) )
			.then( ( json ) => {
				if ( ! json ) {
					const err = new Error(
						__(
							'Your site did not answer properly. Wait a moment and try again. Nothing is lost.',
							'seodozo'
						)
					);
					err.code = 'offline';
					throw err;
				}
				if ( false === json.ok || ( undefined === json.ok && json.code && json.message ) ) {
					let text = json.message || __( 'Something went wrong. Please try again.', 'seodozo' );
					if (
						'rest_cookie_invalid_nonce' === json.code ||
						'rest_forbidden' === json.code ||
						'rest_not_logged_in' === json.code
					) {
						text = __(
							'Your login has timed out. Reload this page and log in again. Nothing is lost.',
							'seodozo'
						);
					}
					const err = new Error( text );
					err.code = json.code;
					throw err;
				}
				return json;
			} );
	}

	// WordPress hands out a fresh security token every so often. Keep ours current during long sessions.
	if ( window.jQuery ) {
		window.jQuery( document ).on( 'heartbeat-tick', ( event, data ) => {
			if ( data && data.rest_nonce ) {
				boot.nonce = data.rest_nonce;
			}
		} );
	}

	function fail( err ) {
		S.busy = '';
		S.notice = { tone: 'red', text: err && err.message ? err.message : String( err ) };
		render();
	}

	// Every screen has an address of its own, so the browser's Back button, a reload, and a link from
	// the top bar all land on the right screen.
	const ROUTES = {
		home: 'site',
		about: 'about',
		voice: 'voice',
		written: 'written',
		house: 'housekeeping',
		card: 'card',
		moved: 'addresses',
		connect: 'pro',
	};

	function routeOf( hash ) {
		const name = String( hash || '' ).replace( /^#/, '' );
		if ( 'sd-house' === name ) {
			return 'house';
		}
		return Object.keys( ROUTES ).find( ( view ) => ROUTES[ view ] === name ) || '';
	}

	function remember( view ) {
		if ( S.arriving || ! ROUTES[ view ] ) {
			return;
		}
		const hash = '#' + ROUTES[ view ];
		if ( window.location.hash === hash ) {
			return;
		}
		try {
			window.history.pushState( { seodozo: view }, '', hash );
		} catch ( e ) {
			// The screen still works without an address of its own.
		}
	}

	function go( view ) {
		S.view = view;
		// The offer remembers which Pro step it was opened from, and only while it is on screen.
		if ( 'connect' !== view ) {
			S.offerFor = '';
		}
		S.notice = null;
		S.confirmDiscard = false;
		S.scoreDone = '';
		// The way back to the scorecard lasts while a box from it is being put right, and no longer.
		if ( -1 === [ 'house', 'card', 'moved' ].indexOf( view ) ) {
			S.back = null;
		}
		remember( view );
		render();
		window.scrollTo( { top: 0 } );
	}

	// The browser's Back or Forward button was pressed, or a link to one of the screens was followed.
	function arrive() {
		if ( ! S.data ) {
			return;
		}
		const view = routeOf( window.location.hash ) || 'home';
		if ( view === S.view ) {
			return;
		}
		S.arriving = true;
		const step = stepList().find( ( item ) => item.id === view );
		if ( step && ! step.open ) {
			go( 'home' );
			S.notice = { tone: 'orange', text: step.why };
			render();
		} else {
			enter( view );
		}
		S.arriving = false;
	}

	// Bring one Housekeeping box into view and mark it out for a moment.
	function focusRow( id ) {
		window.setTimeout( () => {
			const box = document.querySelector( '[data-check="' + id + '"]' );
			if ( box ) {
				box.scrollIntoView( { block: 'center' } );
				box.classList.add( 'is-found' );
				window.setTimeout( () => box.classList.remove( 'is-found' ), 2600 );
			}
		}, 60 );
	}

	// Housekeeping, at one of its boxes: where the business card and the addresses screen send you back to.
	function backToRow( id ) {
		go( 'house' );
		focusRow( id );
	}

	// Bring the scorecard into view. It sits at the foot of Housekeeping.
	function showScore() {
		window.setTimeout( () => {
			const card = document.getElementById( 'sd-score' );
			if ( card ) {
				card.scrollIntoView( { block: 'start' } );
			}
		}, 60 );
	}

	// Back to the scorecard, saying what was just ticked.
	function backToScore( ticked ) {
		if ( 'house' !== S.view ) {
			go( 'house' );
		}
		S.back = null;
		S.scoreDone = ticked || '';
		render();
		showScore();
	}

	// The button that goes back to the scorecard, shown wherever a box from it is being put right.
	function scoreBtn( opts ) {
		return S.back
			? btn(
					__( 'Back to your scorecard', 'seodozo' ),
					Object.assign( { icon: 'undo', tone: 'navy', onclick: () => backToScore( '' ) }, opts || {} )
			  )
			: null;
	}

	// Bring Dozo Health in the top bar up to date without reloading the page.
	function updateBar( v ) {
		const node = document.getElementById( 'wp-admin-bar-seodozo-health' );
		if ( ! v || ! node ) {
			return;
		}
		const pill = node.querySelector( '.sdz-pill' );
		if ( pill ) {
			pill.className = 'sdz-pill sdz-pill--' + v.state;
			const pct = pill.querySelector( '.sdz-pill__pct' );
			if ( pct ) {
				pct.textContent = v.pct + '%';
			}
			const needle = pill.querySelector( '.sdz-needle' );
			if ( needle ) {
				needle.setAttribute( 'transform', 'rotate(' + Number( v.angle ) + ' 12 12)' );
			}
			const count = pill.querySelector( '.sdz-pill__count' );
			if ( count ) {
				count.textContent = num( v.count );
				count.hidden = ! ( v.count > 0 );
			}
		}
		const top = node.querySelector( ':scope > .ab-item' );
		if ( top ) {
			top.setAttribute( 'title', v.tip );
		}
		const list = node.querySelector( '.ab-submenu' );
		if ( list ) {
			while ( list.firstChild ) {
				list.removeChild( list.firstChild );
			}
			( v.lines || [] ).forEach( ( line ) => {
				list.appendChild(
					h( 'li', { id: 'wp-admin-bar-seodozo-health-' + line.id, role: 'group' }, [
						h( 'a', { class: 'ab-item', role: 'menuitem', href: line.href }, [
							h( 'span', { class: 'sdz-dot' + ( line.dot ? ' sdz-dot--' + line.dot : '' ) } ),
							line.text,
						] ),
					] )
				);
			} );
		}
	}

	function refresh() {
		return api( 'GET', '/state' ).then( ( data ) => {
			S.data = data;
			updateBar( data.health );
			return data;
		} );
	}

	/* ---------- the rev counter ---------- */

	function gauge( pct, caption, read ) {
		const cx = 120;
		const cy = 122;
		const r = 96;
		const pt = ( p, rad ) => {
			const a = Math.PI * ( 1 - p / 100 );
			return [ ( cx + rad * Math.cos( a ) ).toFixed( 2 ), ( cy - rad * Math.sin( a ) ).toFixed( 2 ) ];
		};
		const arc = ( from, to, rad ) => {
			const a = pt( from, rad );
			const b = pt( to, rad );
			return 'M' + a[ 0 ] + ' ' + a[ 1 ] + ' A' + rad + ' ' + rad + ' 0 0 1 ' + b[ 0 ] + ' ' + b[ 1 ];
		};

		const svg = s( 'svg', {
			viewBox: '0 0 240 150',
			class: 'sd-gauge__dial',
			role: 'img',
			'aria-label': ( read || pct + '%' ) + ' ' + caption,
		} );
		svg.appendChild(
			s( 'path', {
				d: 'M12 ' + cy + ' A108 108 0 0 1 228 ' + cy + ' L228 138 Q228 146 220 146 L20 146 Q12 146 12 138 Z',
				class: 'sd-gauge__face',
			} )
		);
		const defs = s( 'defs', {} );
		const grad = s( 'linearGradient', {
			id: 'sd-gauge-run',
			gradientUnits: 'userSpaceOnUse',
			x1: String( cx - r ),
			y1: '0',
			x2: String( cx + r ),
			y2: '0',
		} );
		[
			[ '0', '#ef4444' ],
			[ '0.3', '#f97316' ],
			[ '0.55', '#fbbf24' ],
			[ '0.8', '#84cc16' ],
			[ '1', '#22c55e' ],
		].forEach( ( stop ) => grad.appendChild( s( 'stop', { offset: stop[ 0 ], 'stop-color': stop[ 1 ] } ) ) );
		defs.appendChild( grad );
		svg.appendChild( defs );
		// The colour is set on the arc itself, so it is the same in every browser.
		svg.appendChild(
			s( 'path', { d: arc( 0, 100, r ), class: 'sd-gauge__track', style: 'stroke:url(#sd-gauge-run)' } )
		);
		for ( let p = 0; p <= 100; p += 5 ) {
			const big = 0 === p % 10;
			const a = pt( p, r - 8 );
			const b = pt( p, r - ( big ? 22 : 15 ) );
			svg.appendChild(
				s( 'line', {
					x1: a[ 0 ],
					y1: a[ 1 ],
					x2: b[ 0 ],
					y2: b[ 1 ],
					class: big ? 'sd-gauge__tick is-big' : 'sd-gauge__tick',
				} )
			);
		}
		[ 25, 50, 75 ].forEach( ( p ) => {
			const at = pt( p, r - 36 );
			const label = s( 'text', {
				x: at[ 0 ],
				y: Number( at[ 1 ] ) + 4,
				class: 'sd-gauge__num',
				'text-anchor': 'middle',
			} );
			label.textContent = String( p );
			svg.appendChild( label );
		} );

		const needle = s( 'g', { class: 'sd-gauge__needle' } );
		needle.appendChild(
			s( 'path', {
				d:
					'M' +
					( cx - r + 12 ) +
					' ' +
					cy +
					' L' +
					( cx + 14 ) +
					' ' +
					( cy - 4 ) +
					' L' +
					( cx + 14 ) +
					' ' +
					( cy + 4 ) +
					' Z',
			} )
		);
		needle.style.transformOrigin = cx + 'px ' + cy + 'px';
		needle.style.transform = 'rotate(' + ( S.lastPct * 1.8 ).toFixed( 1 ) + 'deg)';
		svg.appendChild( needle );
		svg.appendChild( s( 'circle', { cx, cy, r: 11, class: 'sd-gauge__hub' } ) );
		svg.appendChild( s( 'circle', { cx, cy, r: 4, class: 'sd-gauge__pin' } ) );

		window.requestAnimationFrame( () => {
			window.requestAnimationFrame( () => {
				needle.style.transform = 'rotate(' + ( pct * 1.8 ).toFixed( 1 ) + 'deg)';
				S.lastPct = pct;
			} );
		} );

		const top = pct >= 100;
		return h( 'div', { class: 'sd-gauge' }, [
			svg,
			h( 'div', { class: 'sd-gauge__read' + ( top ? ' is-top' : '' ) }, [
				h( 'strong', {}, [
					top ? art( ART.laurel, 'sd-gauge__laurel' ) : null,
					h( 'span', { text: read || pct + '%' } ),
					top ? art( ART.laurel, 'sd-gauge__laurel is-right' ) : null,
				] ),
				h( 'span', { text: caption } ),
			] ),
		] );
	}

	/* ---------- a page as a search result ---------- */

	function result( o ) {
		const site = S.data.site.name || '';
		return h( 'div', { class: 'sd-result' + ( o.tone ? ' sd-result--' + o.tone : '' ) }, [
			o.tag ? h( 'span', { class: 'sd-tag sd-tag--' + ( o.tagTone || 'orange' ), text: o.tag } ) : null,
			h( 'div', { class: 'sd-result__site' }, [
				h( 'span', { class: 'sd-result__dot', text: ( site.charAt( 0 ) || 'S' ).toUpperCase() } ),
				h( 'span', {}, [ h( 'b', { text: site } ), h( 'i', { text: o.url || '' } ) ] ),
			] ),
			h( 'div', { class: 'sd-result__title', text: o.title || '' } ),
			h( 'div', {
				class: 'sd-result__desc',
				text: o.desc || __( 'There is no text on this page for Google to use.', 'seodozo' ),
			} ),
		] );
	}

	/* ---------- header and steps ---------- */

	function header() {
		const d = S.data;
		const own = 'native' === d.adapter.id;
		return h( 'header', { class: 'sd-head' }, [
			h( 'div', { class: 'sd-head__brand' }, [
				art( ART.mark, 'sd-logo__mark' ),
				h( 'div', { class: 'sd-head__names' }, [
					h( 'span', { class: 'sd-logo' }, [ h( 'span', { text: 'Seodozo' } ) ] ),
					h( 'span', {
						class: 'sd-head__with',
						text: own
							? __( 'No other plugin needed. Seodozo adds the wording to your pages itself.', 'seodozo' )
							: /* translators: %s: name of the SEO plugin on the site, for example Rank Math. */
							  sprintf(
									__( 'Working through %s, which you already have.', 'seodozo' ),
									d.adapter.label
							  ),
					} ),
				] ),
			] ),
			h( 'div', { class: 'sd-head__side' }, [
				h( 'span', { class: 'sd-promise' }, [
					icon( 'shield' ),
					h( 'span', { text: __( 'Nothing changes without your say-so', 'seodozo' ) } ),
				] ),
				btn(
					d.plan.install
						? __( 'Install Seodozo Pro', 'seodozo' )
						: d.plan.waiting
						? __( 'Check your email', 'seodozo' )
						: __( 'Seodozo Pro', 'seodozo' ),
					{
						icon: d.plan.install ? 'arrow' : d.plan.waiting ? 'mail' : 'star',
						tone: 'amber',
						small: true,
						solid: true,
						onclick: () => go( 'connect' === S.view ? 'home' : 'connect' ),
					}
				),
			] ),
		] );
	}

	// The open Housekeeping rows, or null while the site is still being checked.
	function houseOpen() {
		return S.checks ? S.checks.filter( ( row ) => 'good' !== row.state ) : null;
	}

	function stepList() {
		const d = S.data;
		const open = houseOpen();
		const home = { id: 'home', label: __( 'Your site today', 'seodozo' ), tone: 'blue', open: true };
		// This edition: three steps of its own, and the three that belong to Seodozo Pro, marked as such.
		return [
			home,
			{ id: 'about', label: __( 'About you', 'seodozo' ), tone: 'orange', pro: true, open: true },
			{ id: 'voice', label: __( 'Your voice', 'seodozo' ), tone: 'green', pro: true, open: true },
			{
				id: 'written',
				label: __( 'What is written', 'seodozo' ),
				tone: 'navy',
				open: d.summary.covered > 0,
				done: d.summary.total > 0 && 0 === d.summary.need,
				why: __(
					'Nothing has been written yet. As soon as a page has its wording, it is listed in Step 4.',
					'seodozo'
				),
			},
			{
				id: 'house',
				label: __( 'Housekeeping', 'seodozo' ),
				tone: 'purple',
				open: true,
				done: !! open && 0 === open.length,
				todo: open ? open.length : 0,
			},
			{ id: 'card', label: __( 'Business card', 'seodozo' ), tone: 'teal', pro: true, open: true },
		];
	}

	function steps() {
		const list = stepList();
		let current = 'writing' === S.view || 'review' === S.view ? 'check' : S.view;
		// A Pro step opened without a plan shows the offer: the step that was pressed stays lit, so the press is seen to have landed.
		if ( 'connect' === current && S.offerFor ) {
			current = S.offerFor;
		}
		// The addresses screen is part of Housekeeping.
		if ( 'moved' === current ) {
			current = 'house';
		}
		return h(
			'nav',
			{ class: 'sd-steps', 'aria-label': __( 'Steps', 'seodozo' ) },
			list.map( ( step, at ) =>
				h(
					'button',
					{
						type: 'button',
						class:
							'sd-step sd-step--' +
							step.tone +
							( current === step.id ? ' is-on' : '' ) +
							( step.open ? '' : ' is-locked' ),
						'aria-disabled': step.open ? null : 'true',
						'aria-current': current === step.id ? 'step' : null,
						onclick: () => {
							if ( ! step.open ) {
								// A closed step never just sits there: it says what opens it.
								S.notice = { tone: 'orange', text: step.why };
								render();
							} else if ( step.pro ) {
								S.offerFor = step.id;
								go( 'connect' );
							} else {
								enter( step.id );
							}
						},
					},
					[
						h( 'span', { class: 'sd-step__num', 'aria-hidden': 'true', text: String( at + 1 ) } ),
						h( 'span', { class: 'sd-step__words' }, [
							/* translators: %s: the number of the step, 1 to 6. */
							h( 'small', { text: sprintf( __( 'Step %s', 'seodozo' ), String( at + 1 ) ) } ),
							h( 'span', { text: step.label } ),
						] ),
						step.pro ? h( 'em', { class: 'sd-step__pro', text: __( 'Pro', 'seodozo' ) } ) : null,
						! step.pro && step.todo
							? h( 'em', {
									class: 'sd-step__todo',
									/* translators: %s: number of things to do. */
									text: sprintf( __( '%s to do', 'seodozo' ), num( step.todo ) ),
							  } )
							: null,
						! step.pro && step.done && ! step.todo
							? h( 'em', { class: 'sd-step__done', text: __( 'Done', 'seodozo' ) } )
							: null,
					]
				)
			)
		);
	}

	/* ---------- what to do next ---------- */

	// The one thing that moves this site forward right now, whichever screen is open.
	function nextThing() {
		const d = S.data;
		const sum = d.summary;
		const p = d.plan;
		/* translators: 1: the number of a step, 2: its name. */
		const to = ( n, name ) => sprintf( __( 'Go to Step %1$s: %2$s', 'seodozo' ), String( n ), name );
		if ( p.install ) {
			return {
				at: [ 'home' ],
				act: () => go( 'home' ),
				label: __( 'Show me how', 'seodozo' ),
				text:
					'trial' === p.install_why
						? __(
								'Your free trial has started. Install Seodozo Pro and your assistant is ready to work.',
								'seodozo'
						  )
						: __(
								'Your plan is ready. Install Seodozo Pro and your assistant is ready to work.',
								'seodozo'
						  ),
				here: __( 'Follow the three clicks in the yellow box below.', 'seodozo' ),
			};
		}
		if ( p.waiting ) {
			return {
				at: [ 'home' ],
				act: () => go( 'home' ),
				label: __( 'Show me', 'seodozo' ),
				text: __( 'Your free trial is waiting for one click in your email.', 'seodozo' ),
				here: __(
					'Open the email and click the button inside it. The yellow box below has the details.',
					'seodozo'
				),
			};
		}
		if ( sum.need > 0 ) {
			const count = sprintf(
				/* translators: %s: number of pages. */
				_n(
					'%s page has nothing written for Google.',
					'%s pages have nothing written for Google.',
					sum.need,
					'seodozo'
				),
				num( sum.need )
			);
			return {
				at: [ 'home' ],
				act: () => go( 'home' ),
				label: to( 1, __( 'Your site today', 'seodozo' ) ),
				text:
					count +
					' ' +
					__(
						'Write them yourself in Step 1, or have your assistant write them with Seodozo Pro.',
						'seodozo'
					),
				here:
					count +
					' ' +
					( p.trial_used
						? __(
								'Press "Write them myself" to write them by hand, or see the plans to have your assistant write them.',
								'seodozo'
						  )
						: __(
								'Press "Start the free trial" and your assistant writes them, or press "Write them myself" to do it by hand.',
								'seodozo'
						  ) ),
			};
		}
		const open = houseOpen();
		const wrote = sum.total > 0 ? __( 'Every page has its wording.', 'seodozo' ) + ' ' : '';
		if ( null === open ) {
			// The rest of the site is still being looked at. Say so, so the bar is never missing.
			return {
				busy: true,
				at: [],
				text: wrote + __( 'Checking the rest of what Google needs. This takes a few seconds…', 'seodozo' ),
			};
		}
		const rest = open.filter( ( row ) => 'card' !== row.id );
		if ( rest.length ) {
			return {
				at: [ 'house' ],
				act: () => go( 'house' ),
				label: to( 5, __( 'Housekeeping', 'seodozo' ) ),
				text:
					wrote +
					sprintf(
						/* translators: %s: number of things. */
						_n(
							'Next is Housekeeping: %s thing still needs you.',
							'Next is Housekeeping: %s things still need you.',
							open.length,
							'seodozo'
						),
						num( open.length )
					),
				here: __(
					'Work down the list. Each box says what is wrong and has its own button or its own clicks to follow. A finished box folds to one line with a green "Good" badge. Your scorecard is at the bottom.',
					'seodozo'
				),
			};
		}
		// Everything is done. This is the moment to offer Rank Math to anyone who wants more, never before.
		const alone = S.checks.find(
			( row ) => 'rankmath' === row.id && 'good' === row.state && row.skip && ! row.skip.now
		);
		return {
			done: true,
			text:
				__(
					'Every page has its wording and Housekeeping is in order. Seodozo now keeps watch: Dozo Health in the top bar tells you when a new page needs wording or something needs you.',
					'seodozo'
				) +
				( alone
					? ' ' + __( 'Want more controls? This is a good time to add Rank Math free beside it.', 'seodozo' )
					: '' ),
			more: alone
				? { label: __( 'Show me how to add Rank Math free', 'seodozo' ), act: () => jumpTo( 'rankmath' ) }
				: null,
		};
	}

	// Said under the steps on every screen, and again at the foot when there is somewhere to go:
	// what to do next, and the button that goes there. No screen is a dead end.
	function guide( foot ) {
		const n = nextThing();
		if ( ! n ) {
			return null;
		}
		const here = ! n.done && ! n.busy && -1 !== n.at.indexOf( S.view );
		if ( foot && ( here || n.done || n.busy || -1 === [ 'written', 'card', 'moved' ].indexOf( S.view ) ) ) {
			return null;
		}
		let tag = __( 'What to do next', 'seodozo' );
		if ( n.done ) {
			tag = __( 'All done', 'seodozo' );
		} else if ( here ) {
			tag = __( 'What to do here', 'seodozo' );
		}
		return h(
			'section',
			{
				class:
					'sd-guide' +
					( n.done ? ' sd-guide--done' : '' ) +
					( here ? ' sd-guide--here' : '' ) +
					( foot ? ' sd-guide--foot' : '' ),
				role: 'status',
			},
			[
				h( 'span', { class: 'sd-guide__tag' }, [
					icon( n.done ? 'check' : 'arrow' ),
					h( 'b', { text: tag } ),
				] ),
				h( 'p', { class: 'sd-guide__text', text: here ? n.here : n.text } ),
				here || n.done || n.busy
					? null
					: btn( n.label, { icon: 'arrow', tone: 'amber', solid: true, onclick: n.act } ),
				n.done && n.more
					? btn( n.more.label, { icon: 'arrow', tone: 'navy', small: true, onclick: n.more.act } )
					: null,
			]
		);
	}

	function notice() {
		if ( ! S.notice ) {
			return null;
		}
		return h( 'div', { class: 'sd-note sd-note--' + S.notice.tone, role: 'status' }, [
			h( 'span', { text: S.notice.text } ),
			h(
				'button',
				{
					type: 'button',
					class: 'sd-note__x',
					'aria-label': __( 'Close', 'seodozo' ),
					onclick: () => {
						S.notice = null;
						render();
					},
				},
				icon( 'x' )
			),
		] );
	}

	/* ---------- moving between steps ---------- */

	function enter( view ) {
		if ( 'moved' === view ) {
			S.moved = null;
			S.movedPick = {};
			S.movedNew = { from: '', to: '' };
			go( 'moved' );
			api( 'GET', '/moved' ).then( takeMoved ).catch( fail );
			return;
		}
		if ( 'card' === view || 'about' === view || 'voice' === view ) {
			S.offerFor = view;
			return go( 'connect' );
		}
		if ( 'written' === view ) {
			S.wording = {};
			// The first time the list is opened once the assistant is set up, the guide stays on it to say what can be done here.
			S.redoHere = false;
			go( 'written' );
			openList( 'written' );
			return;
		}
		go( view );
	}

	/* ---------- view: your site today ---------- */

	// The welcome: what Seodozo is and what to do first, said once at the top until it is put away.
	function welcome() {
		const d = S.data;
		const p = d.plan;
		if ( ! d.welcome || p.waiting || p.install ) {
			return null;
		}
		const hide = btn( __( 'Hide this', 'seodozo' ), {
			icon: 'x',
			tone: 'navy',
			small: true,
			onclick: () => {
				d.welcome = false;
				render();
				api( 'POST', '/welcome', { show: false } ).catch( () => {} );
			},
		} );
		const points = [
			[ 'check', __( 'Fixes in one click', 'seodozo' ) ],
			[ 'list', __( 'Every other click spelled out', 'seodozo' ) ],
			[ 'shield', __( 'Nothing changes without your say-so', 'seodozo' ) ],
		];
		let lead = __(
			'Seodozo gets your site ready for Google, and you do not need to know any SEO to use it. It works perfectly on its own, and even better with the free Rank Math plugin beside it.',
			'seodozo'
		);
		let text;
		text = __(
			'Step 1 shows how every page looks on Google today, and you can write the wording for any of them yourself. Step 5 checks the rest of what Google needs: what Seodozo can put right it fixes in one click, and for everything else it gives you the exact clicks.',
			'seodozo'
		);
		text +=
			' ' +
			( p.trial_used
				? __( 'Seodozo Pro adds an assistant that writes every page for you, in your own voice.', 'seodozo' )
				: __(
						'Seodozo Pro adds an assistant that writes every page for you, in your own voice. It is free to try for 14 days, and no card is asked for.',
						'seodozo'
				  ) );
		return h( 'section', { class: 'sd-card sd-welcome' }, [
			h( 'div', { class: 'sd-welcome__head' }, [
				h( 'h2', {}, [
					/* translators: the heading of the welcome box; the name of the plugin follows it. */
					__( 'Welcome to', 'seodozo' ) + ' ',
					h( 'span', { class: 'sd-welcome__name', text: 'Seodozo' } ),
				] ),
				hide,
			] ),
			h( 'div', { class: 'sd-welcome__cols' }, [
				h( 'div', { class: 'sd-welcome__words' }, [
					h( 'p', { class: 'sd-welcome__lead', text: lead } ),
					h( 'p', { text: text } ),
					h(
						'ul',
						{ class: 'sd-welcome__points' },
						points.map( ( point, at ) =>
							h( 'li', { class: 'is-' + ( at + 1 ) }, [
								icon( point[ 0 ] ),
								h( 'span', { text: point[ 1 ] } ),
							] )
						)
					),
					h( 'div', { class: 'sd-welcome__later' }, [
						rowIcon( 'layers', 'gold' ),
						h( 'p', {}, [
							h( 'b', { text: __( 'Rank Math comes later, if you want it.', 'seodozo' ) } ),
							' ',
							__(
								'Get Seodozo working first. Step 5 then shows you how to add Rank Math free beside it, and Seodozo carries everything it has written across.',
								'seodozo'
							),
						] ),
					] ),
					h( 'div', { class: 'sd-actions sd-actions--tight' }, [ proBtn() ] ),
				] ),
				art( ART.desk, 'sd-welcome__art' ),
			] ),
		] );
	}

	function viewHome() {
		const d = S.data;
		const sum = d.summary;
		const out = [ welcome() ];

		let head;
		let sub;
		if ( 0 === sum.total ) {
			head = __( 'There are no published pages on this site yet.', 'seodozo' );
			sub = __( 'Publish a page and come back. Seodozo will pick it up.', 'seodozo' );
		} else if ( 0 === sum.need ) {
			head = sprintf(
				/* translators: %s: number of pages. */
				_n(
					'Your %s page has its own description for Google.',
					'All %s of your pages have their own description for Google.',
					sum.total,
					'seodozo'
				),
				num( sum.total )
			);
			sub = __(
				'Nothing is missing. You can still see what every page gives Google and change a few words yourself. When you publish something new, it will show up here.',
				'seodozo'
			);
		} else {
			head = sprintf(
				/* translators: 1: pages with no description, 2: all pages. */
				_n(
					'%1$s of your %2$s pages has nothing written for Google.',
					'%1$s of your %2$s pages have nothing written for Google.',
					sum.need,
					'seodozo'
				),
				num( sum.need ),
				num( sum.total )
			);
			sub = __(
				'When a page has no description, Google picks a few words off the page by itself. Below is how that can look. You can write each one yourself from the list below. With Seodozo Pro your assistant writes them all, in your voice, and you check every one before it goes live.',
				'seodozo'
			);
		}

		let action =
			0 === sum.need && sum.total > 0
				? btn( __( 'See what is written', 'seodozo' ), {
						icon: 'list',
						tone: 'amber',
						solid: true,
						onclick: () => enter( 'written' ),
				  } )
				: null;
		if ( sum.need > 0 ) {
			// Without a plan there are two ways on: have the assistant write them (Pro), or write them by hand here.
			if ( ! d.plan.trial_used && ! d.plan.waiting && ! d.plan.install ) {
				sub += ' ' + trialLine();
			}
			action = h( 'div', { class: pendingBox( true ) ? 'sd-hero__waiting' : 'sd-actions' }, [
				pendingBox( true ) || proBtn(),
				btn( __( 'Write them myself', 'seodozo' ), {
					icon: 'edit',
					tone: 'white',
					onclick: () => {
						openList( 'need' );
						window.setTimeout( () => {
							const el = document.getElementById( 'sd-need' );
							if ( el ) {
								el.scrollIntoView( { behavior: 'smooth', block: 'start' } );
							}
						}, 200 );
					},
				} ),
			] );
		}

		out.push(
			h( 'section', { class: 'sd-hero' }, [
				h( 'div', { class: 'sd-hero__text' }, [
					h( 'h2', {}, goldNums( head ) ),
					h( 'p', { text: sub } ),
					action,
					'start' === S.busy
						? h( 'p', { class: 'sd-hero__wait', text: __( 'Getting the pages ready…', 'seodozo' ) } )
						: null,
					0 === sum.need
						? null
						: h( 'p', {
								class: 'sd-hero__small',
								text: __(
									'Counting your pages happens on your own site. Nothing leaves your site.',
									'seodozo'
								),
						  } ),
				] ),
				gauge( sum.pct, __( 'of your pages have their own description', 'seodozo' ) ),
			] )
		);

		if ( sum.samples > 0 ) {
			out.push( sampleCard() );
		}

		if ( d.previews.length ) {
			out.push(
				h( 'section', { class: 'sd-card', id: 'sd-need' }, [
					h( 'h3', { text: __( 'How these pages can look on Google today', 'seodozo' ) } ),
					h(
						'div',
						{ class: 'sd-grid' },
						d.previews.map( ( p ) =>
							result( {
								url: p.shown_url,
								title: p.title,
								desc: p.desc,
								tag: __( 'Google chooses this text', 'seodozo' ),
								tone: 'today',
							} )
						)
					),
					sum.need > d.previews.length
						? h( 'p', {
								class: 'sd-quiet',
								text: sprintf(
									/* translators: %s: number of pages. */
									_n(
										'and %s more page like these.',
										'and %s more pages like these.',
										sum.need - d.previews.length,
										'seodozo'
									),
									num( sum.need - d.previews.length )
								),
						  } )
						: null,
					h( 'div', { class: 'sd-actions' }, [
						btn(
							S.lists.need
								? __( 'Hide the list', 'seodozo' )
								: __( 'See every page and write its description yourself', 'seodozo' ),
							{
								icon: 'list',
								tone: 'blue',
								solid: !! S.lists.need,
								onclick: () => ( S.lists.need ? closeList( 'need' ) : openList( 'need' ) ),
							}
						),
					] ),
					S.lists.need ? listRows( 'need' ) : null,
				] )
			);
		}

		if ( sum.hidden > 0 ) {
			out.push(
				h( 'section', { class: 'sd-card sd-card--row' }, [
					rowIcon( 'eye', 'blue' ),
					h( 'p', {}, [
						h( 'b', {
							text: sprintf(
								/* translators: %s: number of pages. */
								_n(
									'%s page is hidden from Google.',
									'%s pages are hidden from Google.',
									sum.hidden,
									'seodozo'
								),
								num( sum.hidden )
							),
						} ),
						' ',
						d.hide
							? __(
									'Still on your site, but Google is asked not to list them, and nothing is written for them.',
									'seodozo'
							  )
							: __(
									"Your SEO plugin is hiding them. To change that, open the page for editing and use that plugin's box.",
									'seodozo'
							  ),
					] ),
					h( 'div', { class: 'sd-actions sd-actions--tight' }, [
						btn( S.lists.hidden ? __( 'Hide the list', 'seodozo' ) : __( 'See them', 'seodozo' ), {
							icon: 'list',
							tone: 'blue',
							small: true,
							solid: !! S.lists.hidden,
							onclick: () => ( S.lists.hidden ? closeList( 'hidden' ) : openList( 'hidden' ) ),
						} ),
					] ),
					S.lists.hidden ? listRows( 'hidden' ) : null,
				] )
			);
		}

		if ( sum.left_out > 0 ) {
			out.push(
				h( 'section', { class: 'sd-card sd-card--row' }, [
					rowIcon( 'list', 'navy' ),
					h( 'p', {
						text: sprintf(
							/* translators: %s: number of pages. */
							_n(
								'You chose to leave %s page out. It will not be offered again unless you ask.',
								'You chose to leave %s pages out. They will not be offered again unless you ask.',
								sum.left_out,
								'seodozo'
							),
							num( sum.left_out )
						),
					} ),
					h( 'div', { class: 'sd-actions sd-actions--tight' }, [
						btn( S.lists.left ? __( 'Hide', 'seodozo' ) : __( 'See them', 'seodozo' ), {
							icon: 'list',
							tone: 'blue',
							small: true,
							solid: !! S.lists.left,
							onclick: () => ( S.lists.left ? closeList( 'left' ) : openList( 'left' ) ),
						} ),
						btn( __( 'Offer them all again', 'seodozo' ), {
							icon: 'refresh',
							tone: 'orange',
							small: true,
							disabled: !! S.busy,
							onclick: () => {
								api( 'POST', '/left-out/clear' )
									.then( ( data ) => {
										S.lists.left = null;
										afterPages( data );
									} )
									.catch( fail );
							},
						} ),
					] ),
					S.lists.left ? listRows( 'left' ) : null,
				] )
			);
		}

		out.push( scoreStrip() );
		return out;
	}

	// Take the owner to one Housekeeping box, open it and mark it out, so a box on the scorecard leads to its fix,
	// and remember the scorecard so that putting the box right leads back to it.
	function jumpTo( id ) {
		if ( 'house' !== S.view ) {
			go( 'house' );
		}
		S.back = { row: id };
		S.scoreDone = '';
		S.rowOpen[ id ] = true;
		render();
		focusRow( id );
	}

	// Step 1 says in one line how the scorecard stands. The scorecard itself is at the foot of Housekeeping, beside the boxes it counts.
	function scoreStrip() {
		const sum = S.data.summary;
		let line = __( 'Checking your site…', 'seodozo' );
		if ( S.checks ) {
			const all = S.checks.length + ( sum.total > 0 ? 1 : 0 );
			const done =
				S.checks.filter( ( row ) => 'good' === row.state ).length + ( sum.total > 0 && 0 === sum.need ? 1 : 0 );
			line =
				done === all
					? __( 'Every box is ticked. Google will love this site.', 'seodozo' )
					: /* translators: 1: boxes ticked, 2: boxes in all. */
					  sprintf(
							__(
								'%1$s of %2$s boxes ticked. Each one you tick makes your site easier for Google to find, read and show.',
								'seodozo'
							),
							num( done ),
							num( all )
					  );
		}
		return h( 'section', { class: 'sd-card sd-card--row' }, [
			rowIcon( 'bars', 'navy' ),
			h( 'p', {}, [ h( 'b', { text: __( 'Your scorecard.', 'seodozo' ) } ), ' ', line ] ),
			h( 'div', { class: 'sd-actions sd-actions--tight' }, [
				btn( __( 'See your scorecard', 'seodozo' ), {
					icon: 'arrow',
					tone: 'navy',
					solid: true,
					small: true,
					onclick: () => {
						go( 'house' );
						showScore();
					},
				} ),
			] ),
		] );
	}

	// The scorecard: everything Google looks for on a site, each with a tick or without one, and a plain
	// word on how the site stands. It is drawn from the same checks as Housekeeping, so a tick is always true.
	function scorecard() {
		const d = S.data;
		const sum = d.summary;
		if ( ! S.checks ) {
			return h( 'section', { class: 'sd-card sd-score', id: 'sd-score' }, [
				h( 'h2', { text: __( 'Your scorecard', 'seodozo' ) } ),
				h( 'p', { text: __( 'Checking your site. This takes a few seconds…', 'seodozo' ) } ),
			] );
		}
		const words = {
			bad: __( 'Needs fixing', 'seodozo' ),
			warn: __( 'Worth fixing', 'seodozo' ),
			todo: __( 'To do', 'seodozo' ),
		};
		const parts = [];
		if ( sum.total > 0 ) {
			parts.push( {
				title: __( 'Your pages', 'seodozo' ),
				tiles: [
					{
						label: __( 'Page descriptions', 'seodozo' ),
						ok: 0 === sum.need,
						state: 0 === sum.need ? 'good' : 'bad',
						/* translators: %s: number of pages. */
						note:
							0 === sum.need
								? __( 'Every page', 'seodozo' )
								: sprintf( _n( '%s to write', '%s to write', sum.need, 'seodozo' ), num( sum.need ) ),
						act: () => ( sum.covered > 0 && 0 === sum.need ? enter( 'written' ) : go( 'home' ) ),
					},
				],
			} );
		}
		Object.keys( S.groups || {} ).forEach( ( key ) => {
			const rows = S.checks.filter( ( row ) => row.group === key );
			if ( rows.length ) {
				parts.push( {
					title: S.groups[ key ].title,
					tiles: rows.map( ( row ) => ( {
						label: row.short || row.title,
						ok: 'good' === row.state,
						state: row.state,
						note: 'good' === row.state ? __( 'Done', 'seodozo' ) : words[ row.state ] || words.todo,
						act: () => jumpTo( row.id ),
					} ) ),
				} );
			}
		} );
		const all = parts.reduce( ( list, part ) => list.concat( part.tiles ), [] );
		const done = all.filter( ( tile ) => tile.ok ).length;
		const share = all.length ? done / all.length : 0;
		let level = 'low';
		let head = __( 'Google needs more from you before it takes notice.', 'seodozo' );
		let text = __( 'Every box you tick makes your site easier for Google to find, read and show.', 'seodozo' );
		if ( done === all.length ) {
			level = 'top';
			head = __( 'Google will love this site.', 'seodozo' );
			text = __(
				'Every box is ticked. Seodozo keeps watch from here and tells you the moment something needs you.',
				'seodozo'
			);
		} else if ( share >= 0.75 ) {
			level = 'high';
			head = __( 'Nearly there. Google likes what it sees.', 'seodozo' );
			text = __( 'Tick the last few boxes and Google will love it.', 'seodozo' );
		} else if ( share >= 0.5 ) {
			level = 'mid';
			head = __( "A good start. A little more work gets Google's attention.", 'seodozo' );
			text = __( 'You are over half way. The boxes without a tick are what is holding you back.', 'seodozo' );
		}
		const tile = ( t ) =>
			h(
				'button',
				{
					type: 'button',
					class:
						'sd-tile sd-tile--' +
						( t.ok ? 'good' : t.state ) +
						( S.scoreDone && S.scoreDone === t.label ? ' is-new' : '' ),
					onclick: t.act,
				},
				[
					h( 'span', { class: 'sd-tile__mark', 'aria-hidden': 'true' }, t.ok ? icon( 'check' ) : null ),
					h( 'span', { class: 'sd-tile__words' }, [
						h( 'b', { text: t.label } ),
						h( 'small', { text: t.note } ),
					] ),
				]
			);
		const left = all.length - done;
		return h( 'section', { class: 'sd-card sd-score sd-score--' + level, id: 'sd-score' }, [
			h( 'div', { class: 'sd-score__top' }, [
				h( 'div', { class: 'sd-score__say' }, [
					h( 'p', { class: 'sd-score__tag', text: __( 'Your scorecard', 'seodozo' ) } ),
					h( 'h2', { text: head } ),
					h( 'p', { text: text } ),
				] ),
				// The same rev counter as Step 1, here counting ticks.
				h( 'div', { class: 'sd-score__count' }, [
					gauge(
						all.length ? Math.round( ( done / all.length ) * 100 ) : 0,
						/* translators: %s: number of boxes in all. */
						sprintf( __( 'of %s ticked', 'seodozo' ), num( all.length ) ),
						num( done )
					),
				] ),
			] ),
			S.scoreDone
				? h( 'p', { class: 'sd-score__done', role: 'status' }, [
						icon( 'check' ),
						/* translators: %s: the name of a box on the scorecard. */
						h( 'span', {
							text: sprintf( __( '"%s" is now ticked. Choose the next box.', 'seodozo' ), S.scoreDone ),
						} ),
				  ] )
				: null,
			h(
				'div',
				{ class: 'sd-score__parts' },
				parts.map( ( part ) =>
					h( 'div', { class: 'sd-score__part' }, [
						h( 'h3', { text: part.title } ),
						h( 'div', { class: 'sd-tiles' }, part.tiles.map( tile ) ),
					] )
				)
			),
			h( 'p', {
				class: 'sd-score__why',
				text: __(
					'This card covers the ground the well known SEO plugins cover: your descriptions, name and tagline, icon, sharing picture, sitemap, robots file, schema, breadcrumbs, Search Console and more. A tick is only shown when your site really has it.',
					'seodozo'
				),
			} ),
			h( 'div', { class: 'sd-score__foot' }, [
				h( 'p', {
					text:
						left > 0
							? __(
									'Press a box without a tick and you are taken to it. When it is put right you come back here.',
									'seodozo'
							  )
							: __(
									'Dozo Health in the top bar shows the same picture at a glance, on every screen.',
									'seodozo'
							  ),
				} ),
				h( 'div', { class: 'sd-actions sd-actions--tight' }, [
					btn( __( 'Back to the top', 'seodozo' ), {
						icon: 'undo',
						tone: 'navy',
						small: true,
						onclick: () => window.scrollTo( { top: 0 } ),
					} ),
				] ),
			] ),
		] );
	}

	/* ---------- view: addresses that lead nowhere, and old addresses sent on ---------- */

	function takeMoved( r ) {
		const before = S.moved ? S.moved.misses.length : 0;
		S.moved = r;
		S.busy = '';
		render();
		// Housekeeping and the scorecard count these, so they are looked at again.
		loadChecks().then( () => {
			// Opened from the scorecard, and the last address that led nowhere has just been dealt with: back to the scorecard.
			const row = ( S.checks || [] ).find( ( item ) => 'moved' === item.id );
			if (
				S.back &&
				'moved' === S.back.row &&
				'moved' === S.view &&
				before > 0 &&
				0 === r.misses.length &&
				row &&
				'good' === row.state
			) {
				backToScore( row.short || row.title );
			}
		} );
	}

	function movedAct( path, data ) {
		S.busy = 'moved';
		S.notice = null;
		render();
		api( 'POST', path, data ).then( takeMoved ).catch( fail );
	}

	function viewMoved() {
		const m = S.moved;
		if ( ! m ) {
			return h( 'section', { class: 'sd-card sd-wait' }, [
				h( 'div', { class: 'sd-spin' } ),
				h( 'h2', { text: __( 'Fetching the addresses…', 'seodozo' ) } ),
			] );
		}
		const busy = !! S.busy;
		const pick = ( key, label ) => {
			const sel = h(
				'select',
				{
					class: 'sd-input',
					'aria-label': label,
					onchange: ( e ) => {
						if ( 'new' === key ) {
							S.movedNew.to = e.target.value;
						} else {
							S.movedPick[ key ] = e.target.value;
						}
					},
				},
				[ h( 'option', { value: '', text: __( 'Choose the page to send it to…', 'seodozo' ) } ) ].concat(
					m.pages.map( ( page ) => h( 'option', { value: page.url, text: page.title } ) )
				)
			);
			sel.value = ( 'new' === key ? S.movedNew.to : S.movedPick[ key ] ) || '';
			return sel;
		};
		const send = ( from, to ) => {
			if ( ! to ) {
				S.notice = { tone: 'orange', text: __( 'Choose the page to send it to first.', 'seodozo' ) };
				render();
				return;
			}
			movedAct( '/moved/add', { from, to } );
		};
		const out = [
			h( 'section', { class: 'sd-bar' }, [
				h( 'div', {}, [
					titled(
						'sign',
						'purple',
						__( 'Addresses that lead nowhere, and old addresses sent on', 'seodozo' )
					),
					h( 'p', {
						text: __(
							'When a page is renamed or deleted, its old address is left pointing at nothing. Anyone who follows an old link, and Google itself, gets "page not found". Sending the old address on to the right page keeps your visitors, and Google passes the old page\'s standing to the new one.',
							'seodozo'
						),
					} ),
				] ),
				h( 'div', { class: 'sd-bar__go' }, [
					btn( __( 'Back to Step 5: Housekeeping', 'seodozo' ), {
						icon: 'undo',
						tone: 'blue',
						disabled: busy,
						onclick: () => backToRow( 'moved' ),
					} ),
					scoreBtn( { disabled: busy } ),
				] ),
			] ),
			h( 'section', { class: 'sd-card' }, [
				h( 'h3', {
					text: m.misses.length
						? sprintf(
								/* translators: %s: number of addresses. */
								_n( '%s address led nowhere', '%s addresses led nowhere', m.misses.length, 'seodozo' ),
								num( m.misses.length )
						  )
						: __( 'No address has led nowhere', 'seodozo' ),
				} ),
				h( 'p', {
					text: m.misses.length
						? __(
								'The most asked for is first. For each one, choose the page that replaced it and press Send visitors there. If it was never a real page, press Ignore it.',
								'seodozo'
						  )
						: __(
								'Seodozo notes them here as they happen. Robots trying their luck with made-up addresses are left out.',
								'seodozo'
						  ),
				} ),
				m.misses.length
					? h(
							'div',
							{ class: 'sd-rows' },
							m.misses.map( ( miss ) =>
								h( 'div', { class: 'sd-row sd-row--moved' }, [
									h( 'div', { class: 'sd-row__what' }, [
										h( 'b', { text: miss.path } ),
										/* translators: 1: number of times, 2: a date. */
										h( 'i', {
											text: sprintf(
												_n(
													'Asked for %1$s time, last on %2$s',
													'Asked for %1$s times, last on %2$s',
													miss.n,
													'seodozo'
												),
												num( miss.n ),
												miss.last
											),
										} ),
									] ),
									h( 'div', { class: 'sd-row__acts' }, [
										pick( miss.path, __( 'Where to send it', 'seodozo' ) ),
										btn( __( 'Send visitors there', 'seodozo' ), {
											icon: 'arrow',
											tone: 'green',
											solid: true,
											small: true,
											disabled: busy,
											onclick: () => send( miss.path, S.movedPick[ miss.path ] ),
										} ),
										btn( __( 'Ignore it', 'seodozo' ), {
											icon: 'x',
											tone: 'navy',
											small: true,
											disabled: busy,
											onclick: () => movedAct( '/moved/forget', { path: miss.path } ),
										} ),
									] ),
								] )
							)
					  )
					: null,
				m.misses.length > 1
					? h(
							'p',
							{ class: 'sd-foot' },
							btn( __( 'Ignore them all', 'seodozo' ), {
								icon: 'x',
								tone: 'navy',
								small: true,
								disabled: busy,
								onclick: () => movedAct( '/moved/forget', { all: true } ),
							} )
					  )
					: null,
			] ),
			h( 'section', { class: 'sd-card' }, [
				h( 'h3', { text: __( 'Send an old address to a page yourself', 'seodozo' ) } ),
				h( 'p', {
					text: __( 'Use this when you have renamed or removed a page and know its old address.', 'seodozo' ),
				} ),
				h( 'div', { class: 'sd-inline' }, [
					h( 'label', {
						for: 'sd-moved-from',
						text: __( 'The old address, for example /old-page', 'seodozo' ),
					} ),
					h( 'div', { class: 'sd-inline__row' }, [
						h( 'input', {
							id: 'sd-moved-from',
							type: 'text',
							class: 'sd-input',
							value: S.movedNew.from,
							placeholder: '/old-page',
							disabled: busy ? true : false,
							oninput: ( e ) => {
								S.movedNew.from = e.target.value;
							},
						} ),
						pick( 'new', __( 'Where to send it', 'seodozo' ) ),
						btn( 'moved' === S.busy ? __( 'Saving…', 'seodozo' ) : __( 'Send visitors there', 'seodozo' ), {
							icon: 'arrow',
							tone: 'green',
							solid: true,
							small: true,
							disabled: busy,
							onclick: () => {
								if ( ! S.movedNew.from.trim() ) {
									S.notice = { tone: 'orange', text: __( 'Type the old address first.', 'seodozo' ) };
									render();
									return;
								}
								const from = S.movedNew.from;
								const to = S.movedNew.to;
								if ( to ) {
									S.movedNew = { from: '', to: '' };
								}
								send( from, to );
							},
						} ),
					] ),
				] ),
			] ),
			h( 'section', { class: 'sd-card' }, [
				h( 'h3', {
					text: m.sent.length
						? sprintf(
								/* translators: %s: number of addresses. */
								_n(
									'%s old address is being sent on',
									'%s old addresses are being sent on',
									m.sent.length,
									'seodozo'
								),
								num( m.sent.length )
						  )
						: __( 'No old address is being sent on yet', 'seodozo' ),
				} ),
				m.sent.length
					? h(
							'div',
							{ class: 'sd-rows' },
							m.sent.map( ( go2 ) =>
								h( 'div', { class: 'sd-row' }, [
									h( 'div', { class: 'sd-row__what' }, [
										h( 'b', { text: go2.from } ),
										/* translators: %s: an address. */
										h( 'i', {
											text: sprintf( __( 'goes to %s', 'seodozo' ), go2.show || go2.to ),
										} ),
									] ),
									h( 'div', { class: 'sd-row__acts' }, [
										btn( __( 'Stop sending it on', 'seodozo' ), {
											icon: 'x',
											tone: 'red',
											small: true,
											disabled: busy,
											onclick: () => movedAct( '/moved/remove', { from: go2.from } ),
										} ),
									] ),
								] )
							)
					  )
					: h( 'p', {
							text: __(
								'WordPress already looks after a page whose address you change by editing it. This list is for everything else.',
								'seodozo'
							),
					  } ),
			] ),
		];
		return out;
	}

	/* ---------- view: housekeeping ---------- */

	function viewHouse() {
		return [ housekeeping(), scorecard() ];
	}

	/* ---------- the site's pages, in three lists ---------- */

	function loadList( group, append ) {
		const list = S.lists[ group ];
		const offset = append && list ? list.rows.length : 0;
		return api( 'GET', '/pages', { group, offset } ).then( ( r ) => {
			S.lists[ group ] = {
				rows: append && list ? list.rows.concat( r.rows ) : r.rows,
				more: r.more,
				total: r.total,
			};
			render();
		} );
	}

	function openList( group ) {
		S.lists[ group ] = S.lists[ group ] || { rows: [], more: false, total: 0 };
		loadList( group, false ).catch( fail );
	}

	function closeList( group ) {
		S.lists[ group ] = null;
		render();
	}

	// After any change to pages: take the fresh numbers and reload whichever lists are open.
	function afterPages( data ) {
		S.data = data;
		S.busy = '';
		S.confirmTrash = false;
		render();
		[ 'need', 'sample', 'left', 'written', 'hidden' ].forEach( ( group ) => {
			if ( S.lists[ group ] ) {
				loadList( group, false ).catch( fail );
			}
		} );
	}

	function setPage( row, action ) {
		S.busy = 'page';
		render();
		api( 'POST', '/pages/set', { id: row.id, action } ).then( afterPages ).catch( fail );
	}

	// Whether this site's pages can be hidden from Google from here: only when no other SEO plugin is running (that plugin has its own switch).
	function canHide() {
		return !! S.data.hide;
	}

	function hidePage( row, hide ) {
		S.busy = 'page';
		S.notice = null;
		render();
		api( 'POST', '/pages/hide', { id: row.id, hide } )
			.then( ( data ) => {
				afterPages( data );
				S.notice = hide
					? {
							tone: 'orange',
							text: __(
								'Hidden from Google. The page is still on your site for anyone with its address. Google drops it from its results the next time it visits, and it is out of your sitemap. You can show it again from the list of hidden pages on Step 1.',
								'seodozo'
							),
					  }
					: {
							tone: 'green',
							text: __( 'Google can list that page again. It is back in your sitemap.', 'seodozo' ),
					  };
				render();
			} )
			.catch( fail );
	}

	function trashPage( row ) {
		S.busy = 'page';
		render();
		api( 'POST', '/pages/trash', { id: row.id } )
			.then( ( data ) => {
				afterPages( data );
				S.notice = data.trashed
					? {
							tone: 'orange',
							text: __(
								'Moved to the Trash. WordPress keeps it there for 30 days, so you can put it back from Pages or Posts, then Trash.',
								'seodozo'
							),
					  }
					: { tone: 'red', text: __( 'That page could not be moved to the Trash.', 'seodozo' ) };
				render();
			} )
			.catch( fail );
	}

	function listRows( group ) {
		const list = S.lists[ group ];
		if ( ! list ) {
			return null;
		}
		const busy = !! S.busy;
		return h( 'div', { class: 'sd-rows' }, [
			list.rows.map( ( row ) => {
				const acts = [];
				const edit = 'need' === group ? S.wording[ row.id ] : null;
				if ( 'need' === group ) {
					acts.push(
						btn( __( 'Write it myself', 'seodozo' ), {
							icon: 'edit',
							tone: 'blue',
							solid: true,
							small: true,
							disabled: busy || !! edit,
							onclick: () => {
								S.wording[ row.id ] = { title: '', desc: '' };
								render();
							},
						} )
					);
					acts.push(
						btn( __( 'Leave out', 'seodozo' ), {
							icon: 'x',
							tone: 'navy',
							small: true,
							disabled: busy,
							onclick: () => setPage( row, 'leave' ),
						} )
					);
				}
				if ( 'left' === group ) {
					acts.push(
						btn( __( 'Put back', 'seodozo' ), {
							icon: 'refresh',
							tone: 'green',
							small: true,
							disabled: busy,
							onclick: () => setPage( row, 'back' ),
						} )
					);
				}
				if ( 'hidden' === group && canHide() ) {
					acts.push(
						btn( __( 'Show to Google again', 'seodozo' ), {
							icon: 'refresh',
							tone: 'green',
							solid: true,
							small: true,
							disabled: busy,
							onclick: () => hidePage( row, false ),
						} )
					);
				}
				if ( ( 'need' === group || 'left' === group ) && canHide() && row.can_trash ) {
					acts.push(
						btn( __( 'Hide from Google', 'seodozo' ), {
							icon: 'lock',
							tone: 'orange',
							small: true,
							disabled: busy,
							onclick: () => hidePage( row, true ),
						} )
					);
				}
				if ( 'sample' === group ) {
					acts.push(
						btn( __( 'It is a real page', 'seodozo' ), {
							icon: 'check',
							tone: 'green',
							small: true,
							disabled: busy,
							onclick: () => setPage( row, 'real' ),
						} )
					);
				}
				if ( row.can_trash ) {
					acts.push(
						btn( __( 'Move to Trash', 'seodozo' ), {
							icon: 'trash',
							tone: 'red',
							small: true,
							disabled: busy,
							onclick: () => trashPage( row ),
						} )
					);
				}
				return h( 'div', { class: 'sd-row' + ( edit ? ' is-open' : '' ) }, [
					h( 'div', { class: 'sd-row__what' }, [
						h( 'span', { class: 'sd-tag sd-tag--navy', text: row.type || __( 'Page', 'seodozo' ) } ),
						h( 'b', { text: row.page || row.shown_url } ),
						h( 'i', { text: row.shown_url } ),
					] ),
					h( 'div', { class: 'sd-row__acts' }, [
						row.url
							? h( 'a', { href: row.url, target: '_blank', rel: 'noopener', class: 'sd-link' }, [
									h( 'span', { text: __( 'Open', 'seodozo' ) } ),
									icon( 'out' ),
							  ] )
							: null,
						row.edit
							? h( 'a', { href: row.edit, target: '_blank', rel: 'noopener', class: 'sd-link' }, [
									h( 'span', { text: __( 'Edit', 'seodozo' ) } ),
									icon( 'edit' ),
							  ] )
							: null,
						acts,
					] ),
					edit
						? h( 'div', { class: 'sd-row__edit' }, [
								wordingBoxes( row, edit ),
								h( 'div', { class: 'sd-actions sd-actions--tight' }, [
									btn(
										'wording' === S.busy
											? __( 'Saving…', 'seodozo' )
											: __( 'Save my wording', 'seodozo' ),
										{
											icon: 'check',
											tone: 'green',
											solid: true,
											small: true,
											disabled: busy,
											onclick: () => saveNeedWording( row ),
										}
									),
									btn( __( 'Cancel', 'seodozo' ), {
										tone: 'navy',
										small: true,
										onclick: () => {
											delete S.wording[ row.id ];
											render();
										},
									} ),
								] ),
						  ] )
						: null,
				] );
			} ),
			list.more
				? h(
						'p',
						{ class: 'sd-foot' },
						btn( __( 'Show more', 'seodozo' ), {
							icon: 'arrow',
							tone: 'blue',
							small: true,
							onclick: () => loadList( group, true ).catch( fail ),
						} )
				  )
				: null,
		] );
	}

	function sampleCard() {
		const n = S.data.summary.samples;
		const open = !! S.lists.sample;
		return h( 'section', { class: 'sd-card sd-card--orange' }, [
			h( 'h3', {
				text: sprintf(
					/* translators: %s: number of pages. */
					_n(
						'%s page looks like a sample page left over from a template.',
						'%s pages look like sample pages left over from a template.',
						n,
						'seodozo'
					),
					num( n )
				),
			} ),
			h( 'p', {
				text: __(
					"They still hold a template's filler text, not your own words. They have been set aside, so they are not counted as pages waiting for wording. They are still published on your site, where Google can find them, so the tidy thing is to delete them.",
					'seodozo'
				),
			} ),
			S.confirmTrash
				? h( 'div', { class: 'sd-actions' }, [
						btn(
							'page' === S.busy
								? __( 'Moving…', 'seodozo' )
								: sprintf(
										/* translators: %s: number of pages. */
										_n(
											'Yes, move %s page to the Trash',
											'Yes, move all %s to the Trash',
											n,
											'seodozo'
										),
										num( n )
								  ),
							{
								icon: 'trash',
								tone: 'red',
								solid: true,
								disabled: !! S.busy,
								onclick: () => {
									S.busy = 'page';
									render();
									api( 'POST', '/pages/trash', { all_samples: true } )
										.then( ( data ) => {
											afterPages( data );
											S.notice = {
												tone: 'orange',
												text: sprintf(
													/* translators: %s: number of pages. */
													_n(
														'%s sample page moved to the Trash. WordPress keeps it there for 30 days.',
														'%s sample pages moved to the Trash. WordPress keeps them there for 30 days.',
														data.trashed,
														'seodozo'
													),
													num( data.trashed )
												),
											};
											render();
										} )
										.catch( fail );
								},
							}
						),
						btn( __( 'No, keep them', 'seodozo' ), {
							tone: 'navy',
							onclick: () => {
								S.confirmTrash = false;
								render();
							},
						} ),
				  ] )
				: h( 'div', { class: 'sd-actions' }, [
						btn( open ? __( 'Hide the list', 'seodozo' ) : __( 'See which pages', 'seodozo' ), {
							icon: 'list',
							tone: 'blue',
							solid: open,
							onclick: () => ( open ? closeList( 'sample' ) : openList( 'sample' ) ),
						} ),
						btn( __( 'Move them all to the Trash', 'seodozo' ), {
							icon: 'trash',
							tone: 'red',
							disabled: !! S.busy,
							onclick: () => {
								S.confirmTrash = true;
								render();
							},
						} ),
				  ] ),
			open ? listRows( 'sample' ) : null,
		] );
	}

	// Without a plan: what Seodozo Pro adds, and the one button that starts it.
	function viewOffer() {
		const d = S.data;
		const p = d.plan;
		const points = [
			[
				'pen',
				__(
					'Your assistant writes the description Google shows for every page that has none, in your voice. You see each one before it goes live, and one click takes them back off.',
					'seodozo'
				),
			],
			[
				'check',
				__(
					'It writes the way you do. You pick the voice that sounds like you, and every page is written in it. Pages already written can be written again in a new voice.',
					'seodozo'
				),
			],
			[
				'user',
				__(
					'Google is given your business card: who you are, what you do, where you are and how to reach you, filled in from your own site.',
					'seodozo'
				),
			],
			[
				'shield',
				__(
					'Nothing to set up. No key to paste, no other account to open. The assistant comes with your plan.',
					'seodozo'
				),
			],
		];
		// Opened from Step 2, 3 or 6: say which step this is and what it does, so each of the three opens on its own words.
		const about = {
			about: [
				'2',
				__( 'About you', 'seodozo' ),
				'orange',
				'user',
				__(
					'Your assistant reads your site and tells you, in plain words, what it understood about your business: who you are and who you help. You put right anything it got wrong, and everything it writes afterwards is built on that.',
					'seodozo'
				),
			],
			voice: [
				'3',
				__( 'Your voice', 'seodozo' ),
				'green',
				'pen',
				__(
					'Your assistant writes your front page three ways. You pick the one that sounds like you, and every page it writes from then on is in that voice.',
					'seodozo'
				),
			],
			card: [
				'6',
				__( 'Business card', 'seodozo' ),
				'teal',
				'user',
				__(
					'Your business card tells Google who you are, what you do, where you are and how to reach you. Seodozo fills it in from your own site, you check it, and it is added to your pages for Google to read.',
					'seodozo'
				),
			],
		};
		const step = about[ S.offerFor ];
		return [
			step
				? h( 'section', { class: 'sd-card sd-stepinfo sd-stepinfo--' + step[ 2 ] }, [
						/* translators: %s: the number of the step, 2, 3 or 6. */
						h( 'small', {
							class: 'sd-stepinfo__k',
							text: sprintf( __( 'Step %s is part of Seodozo Pro', 'seodozo' ), step[ 0 ] ),
						} ),
						titled( step[ 3 ], step[ 2 ], step[ 1 ] ),
						h( 'p', { text: step[ 4 ] } ),
						h( 'p', {
							class: 'sd-stepinfo__open',
							text: p.waiting
								? __( 'It opens as soon as your trial is confirmed: see the box below.', 'seodozo' )
								: p.trial_used
								? __( 'It opens again as soon as a plan is running.', 'seodozo' )
								: __( 'It opens as soon as your free trial or a plan is running.', 'seodozo' ),
						} ),
				  ] )
				: null,
			h( 'section', { class: 'sd-card sd-offer' }, [
				titled( 'star', 'gold', __( 'Let your assistant do the writing', 'seodozo' ) ),
				h( 'p', {
					text: __(
						"This edition of Seodozo shows you how your site looks on Google, puts Housekeeping right with you, and lets you write any page's wording by hand. Seodozo Pro writes it for you.",
						'seodozo'
					),
				} ),
				h( 'p', { class: 'sd-offer__why' }, [
					h( 'b', { text: __( 'Other SEO plugins give you the tools. Seodozo does the work.', 'seodozo' ) } ),
					' ',
					__(
						'With a toolkit you still write every title and description yourself, one page at a time, and work out what the settings mean. Here your assistant writes the whole site in your voice, and you check it and press one button.',
						'seodozo'
					),
				] ),
				pendingBox(),
				h(
					'ul',
					{ class: 'sd-points' },
					points.map( ( point ) => h( 'li', {}, [ icon( point[ 0 ] ), h( 'span', { text: point[ 1 ] } ) ] ) )
				),
				p.trial_used || p.waiting || p.install
					? null
					: h( 'p', { class: 'sd-offer__trial', text: trialLine() } ),
				h( 'div', { class: 'sd-actions' }, [
					p.waiting || p.install ? null : proBtn(),
					p.trial_used || p.install
						? null
						: linkBtn( __( 'See the plans', 'seodozo' ), p.urls.upgrade, { icon: 'list', tone: 'navy' } ),
					p.urls.account
						? linkBtn( __( 'Your account', 'seodozo' ), p.urls.account, { icon: 'user', tone: 'navy' } )
						: null,
				] ),
				p.install
					? null
					: h( 'p', {
							class: 'sd-quiet',
							text: __(
								'When the trial starts you are given Seodozo Pro to install. It takes over from this edition, and everything already here carries across.',
								'seodozo'
							),
					  } ),
			] ),
		];
	}

	function viewConnect() {
		return viewOffer();
	}

	// Change view while keeping the notice that was just set.
	function go2( view ) {
		const keep = S.notice;
		go( view );
		S.notice = keep;
		render();
	}

	/* ---------- housekeeping ---------- */

	function loadChecks() {
		S.checksBusy = true;
		render();
		return api( 'GET', '/checks' )
			.then( ( r ) => {
				S.checks = r.checks;
				S.groups = r.groups || S.groups;
				updateBar( r.health );
				S.checksBusy = false;
				render();
			} )
			.catch( ( err ) => {
				S.checksBusy = false;
				S.checks = S.checks || [];
				fail( err );
			} );
	}

	// One change from a Housekeeping row. A refusal is shown inside that row, where the owner is looking.
	function checkAct( path, data, rowId ) {
		S.checksBusy = true;
		S.notice = null;
		// The scorecard's "is now ticked" line is about the last thing done. A new action clears it.
		S.scoreDone = '';
		S.checkErr = {};
		render();
		S.checkOk = {};
		S.checkActing = rowId || '';
		api( 'POST', path, data )
			.then( ( r ) => {
				S.checks = r.checks;
				S.groups = r.groups || S.groups;
				updateBar( r.health );
				S.checksBusy = false;
				S.checkActing = '';
				if ( rowId ) {
					delete S.fieldDraft[ rowId ];
					delete S.fieldOpen[ rowId ];
					// Every save is answered on the row itself, so a button never seems to do nothing.
					S.checkOk[ rowId ] = true;
				}
				return refresh();
			} )
			.then( () => {
				const row = rowId ? ( S.checks || [] ).find( ( item ) => item.id === rowId ) : null;
				// Reached from the scorecard and now put right: back to the scorecard, where its tick shows.
				if ( row && S.back && S.back.row === rowId && 'good' === row.state && 'house' === S.view ) {
					backToScore( row.short || row.title );
					return;
				}
				render();
				// A box moves down its list once it is done. Follow it, so it does not vanish from under the eye.
				if ( row && 'house' === S.view ) {
					focusRow( rowId );
				}
			} )
			.catch( ( err ) => {
				S.checksBusy = false;
				S.checkActing = '';
				if ( rowId ) {
					S.busy = '';
					S.checkErr[ rowId ] = err && err.message ? err.message : String( err );
					render();
					return;
				}
				fail( err );
			} );
	}

	// Open the Media Library so the owner can choose a picture, then hand the choice to the fix.
	function pickPicture( row ) {
		if ( ! window.wp || ! window.wp.media ) {
			S.checkErr[ row.id ] = __(
				'The Media Library could not be opened here. Please use the steps shown instead.',
				'seodozo'
			);
			render();
			return;
		}
		const frame = window.wp.media( {
			title: row.pick.title,
			button: { text: __( 'Use this picture', 'seodozo' ) },
			library: { type: 'image' },
			multiple: false,
		} );
		frame.on( 'select', () => {
			const chosen = frame.state().get( 'selection' ).first();
			if ( chosen ) {
				checkAct( '/checks/fix', { id: row.pick.id, value: String( chosen.get( 'id' ) ) }, row.id );
			}
		} );
		frame.open();
	}

	function copyText( text, button ) {
		const done = () => {
			button.querySelector( 'span' ).textContent = __( 'Copied', 'seodozo' );
		};
		if ( window.navigator.clipboard && window.navigator.clipboard.writeText ) {
			window.navigator.clipboard
				.writeText( text )
				.then( done )
				.catch( () => {} );
			return;
		}
		const box = button.parentNode.querySelector( 'input' );
		if ( box ) {
			box.select();
			try {
				document.execCommand( 'copy' );
				done();
			} catch ( e ) {
				// The address stays selected, ready to copy by hand.
			}
		}
	}

	function checkRow( row ) {
		const states = {
			good: [ 'green', __( 'Good', 'seodozo' ) ],
			bad: [ 'red', __( 'Needs fixing', 'seodozo' ) ],
			warn: [ 'orange', __( 'Worth fixing', 'seodozo' ) ],
			todo: [ 'blue', __( 'A job for you', 'seodozo' ) ],
		};
		const st = states[ row.state ] || states.todo;
		const busy = S.checksBusy;
		const good = 'good' === row.state;
		// A box that is in order takes one line, so the ones that need the owner stand out. It opens on request, and stays open while it is being worked on.
		if (
			good &&
			! S.rowOpen[ row.id ] &&
			! S.fieldOpen[ row.id ] &&
			! S.checkErr[ row.id ] &&
			! ( S.checkOk && S.checkOk[ row.id ] ) &&
			! ( busy && S.checkActing === row.id )
		) {
			return h( 'div', { class: 'sd-check sd-check--green is-folded', 'data-check': row.id }, [
				h( 'span', { class: 'sd-check__tick', 'aria-hidden': 'true' }, [ icon( 'check' ) ] ),
				h( 'b', { text: row.title } ),
				h( 'span', { class: 'sd-tag sd-tag--green', text: st[ 1 ] } ),
				btn( __( 'Show', 'seodozo' ), {
					tone: 'navy',
					small: true,
					onclick: () => {
						S.rowOpen[ row.id ] = true;
						render();
					},
				} ),
			] );
		}
		// The main button takes the colour the row is not, so it is the first thing the eye lands on: orange on a blue row, blue on every other.
		const main = 'blue' === st[ 0 ] ? 'orange' : 'blue';
		const acts = [];
		if ( row.fix ) {
			acts.push(
				btn( row.fix.label, {
					icon: 'check',
					tone: main,
					solid: true,
					small: true,
					disabled: busy,
					onclick: () => checkAct( '/checks/fix', { id: row.fix.id }, row.id ),
				} )
			);
		}
		if ( row.pick ) {
			acts.push(
				btn( row.pick.label, {
					icon: 'pen',
					tone: main,
					solid: true,
					small: true,
					disabled: busy,
					onclick: () => pickPicture( row ),
				} )
			);
		}
		if ( row.open ) {
			acts.push(
				btn( row.open.label, {
					icon: 'arrow',
					tone: main,
					solid: true,
					small: true,
					onclick: () => enter( row.open.view ),
				} )
			);
		}
		if ( row.done ) {
			const label = row.done.now
				? __( 'Not done after all', 'seodozo' )
				: row.done.label || __( 'I have done this', 'seodozo' );
			acts.push(
				btn( label, {
					icon: row.done.now ? 'undo' : 'check',
					tone: 'navy',
					solid: ! row.done.now,
					small: true,
					disabled: busy,
					onclick: () => checkAct( '/checks/done', { id: row.done.id, done: ! row.done.now }, row.id ),
				} )
			);
		}
		if ( row.skip ) {
			acts.push(
				btn( row.skip.label, {
					icon: row.skip.now ? 'undo' : 'x',
					tone: 'navy',
					small: true,
					disabled: busy,
					onclick: () => checkAct( '/checks/done', { id: row.skip.id, done: ! row.skip.now }, row.id ),
				} )
			);
		}

		// A box to type in: the site name, the tagline, the tag from Google. On a row that is already good it stays folded away behind "Change it".
		let field = null;
		if ( row.field ) {
			const f = row.field;
			const open = ! good || S.fieldOpen[ row.id ];
			if ( open ) {
				if ( undefined === S.fieldDraft[ row.id ] ) {
					S.fieldDraft[ row.id ] = f.value || f.suggest || '';
				}
				const id = 'sd-f-' + row.id;
				const save = () => checkAct( '/checks/fix', { id: f.id, value: S.fieldDraft[ row.id ] }, row.id );
				field = h( 'div', { class: 'sd-inline' }, [
					h( 'label', { for: id, text: f.label } ),
					h( 'div', { class: 'sd-inline__row' }, [
						h( 'input', {
							id,
							type: 'text',
							class: 'sd-input',
							value: S.fieldDraft[ row.id ],
							maxlength: f.max ? String( f.max ) : null,
							placeholder: f.placeholder,
							disabled: busy ? true : false,
							oninput: ( e ) => {
								S.fieldDraft[ row.id ] = e.target.value;
							},
							onkeydown: ( e ) => {
								if ( 'Enter' === e.key ) {
									e.preventDefault();
									save();
								}
							},
						} ),
						btn( busy && S.checkActing === row.id ? __( 'Saving…', 'seodozo' ) : f.button, {
							icon: 'check',
							tone: main,
							solid: true,
							small: true,
							disabled: busy,
							onclick: save,
						} ),
						good
							? btn( __( 'Leave it as it is', 'seodozo' ), {
									tone: 'navy',
									small: true,
									disabled: busy,
									onclick: () => {
										delete S.fieldOpen[ row.id ];
										delete S.fieldDraft[ row.id ];
										render();
									},
							  } )
							: null,
					] ),
					f.hint && ! f.value ? h( 'p', { class: 'sd-inline__hint', text: f.hint } ) : null,
				] );
			} else {
				acts.push(
					btn( __( 'Change it', 'seodozo' ), {
						icon: 'pen',
						tone: 'blue',
						solid: true,
						small: true,
						disabled: busy,
						onclick: () => {
							S.fieldOpen[ row.id ] = true;
							render();
						},
					} )
				);
			}
		}

		// Reached from the scorecard: the way back is on the box itself.
		if ( S.back && S.back.row === row.id ) {
			acts.push( scoreBtn( { small: true } ) );
		}
		// A box that is in order folds away again.
		if ( good && ! busy ) {
			acts.push(
				btn( __( 'Close', 'seodozo' ), {
					icon: 'x',
					tone: 'navy',
					small: true,
					onclick: () => {
						delete S.rowOpen[ row.id ];
						delete S.fieldOpen[ row.id ];
						delete S.checkErr[ row.id ];
						if ( S.checkOk ) {
							delete S.checkOk[ row.id ];
						}
						render();
					},
				} )
			);
		}

		let copy = null;
		if ( row.copy ) {
			const copyBtn = btn( __( 'Copy', 'seodozo' ), { icon: 'list', tone: 'navy', solid: true, small: true } );
			copyBtn.addEventListener( 'click', () => copyText( row.copy, copyBtn ) );
			copy = h( 'div', { class: 'sd-copy' }, [
				h( 'input', {
					type: 'text',
					class: 'sd-input',
					readonly: true,
					value: row.copy,
					'aria-label': __( 'Address to copy', 'seodozo' ),
					onfocus: ( e ) => e.target.select(),
				} ),
				copyBtn,
			] );
		}
		// Photo descriptions are sold by themselves, beside Seodozo.
		let extra = null;
		const extraUrl = row.extra && S.data.extras ? S.data.extras[ row.extra ] : '';
		if ( row.addon && ! good ) {
			// A card that sells it: the question, what it does in two lines, a picture, and one solid button.
			// Until the add-on is on sale there is no page to send anyone to, so it is marked as coming
			// and the solid button is the way to do the job by hand today.
			const ways = [];
			if ( extraUrl ) {
				/* translators: %s: name of the photo add-on. */
				ways.push(
					linkBtn( sprintf( __( 'See %s', 'seodozo' ), row.addon.name ), extraUrl, {
						icon: 'out',
						tone: 'orange',
						solid: true,
						blank: true,
					} )
				);
			}
			if ( row.link ) {
				ways.push(
					linkBtn( row.link.label, row.link.url, {
						icon: 'out',
						tone: 'orange',
						solid: ! extraUrl,
						blank: true,
					} )
				);
			}
			extra = h( 'div', { class: 'sd-extra' }, [
				h( 'div', { class: 'sd-extra__words' }, [
					h( 'p', { class: 'sd-extra__head' }, [
						h( 'b', { text: row.addon.lead } ),
						extraUrl ? null : h( 'em', { class: 'sd-extra__soon', text: __( 'Coming soon', 'seodozo' ) } ),
					] ),
					h( 'p', { class: 'sd-extra__sell', text: row.addon.text } ),
					row.addon.note ? h( 'p', { class: 'sd-extra__note', text: row.addon.note } ) : null,
					extraUrl && row.addon.where ? h( 'p', { class: 'sd-extra__note', text: row.addon.where } ) : null,
					ways.length ? h( 'div', { class: 'sd-extra__go' }, ways ) : null,
				] ),
				art( ART.photo, 'sd-extra__art' ),
			] );
		}
		// The row's own link sits on the card when there is one, so it is not shown twice.
		const rowLink = extra ? null : row.link;
		const pic = ( row.pick && row.pick.now ) || row.pic || '';
		const wide = ( row.pick && row.pick.wide ) || row.pic_wide;
		const err = S.checkErr[ row.id ];
		const hue =
			S.hues && S.hues[ row.id ] && ! good && 'bad' !== row.state ? ' sd-hue sd-hue--' + S.hues[ row.id ] : '';
		return h( 'div', { class: 'sd-check sd-check--' + st[ 0 ] + hue, 'data-check': row.id }, [
			h( 'div', { class: 'sd-check__body' }, [
				h( 'div', { class: 'sd-check__head' }, [
					h( 'span', { class: 'sd-check__icon', 'aria-hidden': 'true' }, [
						icon( good ? 'check' : CHECK_ICON[ row.id ] || 'list' ),
					] ),
					h( 'b', { text: row.title } ),
					h( 'span', { class: 'sd-tag sd-tag--' + st[ 0 ], text: st[ 1 ] } ),
					busy && S.checkActing === row.id
						? h( 'span', { class: 'sd-tag sd-tag--navy sd-check__saved', role: 'status' }, [
								icon( 'refresh' ),
								h( 'span', { text: __( 'Saving…', 'seodozo' ) } ),
						  ] )
						: null,
					S.checkOk && S.checkOk[ row.id ]
						? h( 'span', { class: 'sd-tag sd-tag--green sd-check__saved', role: 'status' }, [
								icon( 'check' ),
								h( 'span', { text: __( 'Saved just now', 'seodozo' ) } ),
						  ] )
						: null,
				] ),
				h( 'p', { text: row.text } ),
				copy,
				row.steps && row.steps.length && row.steps_title
					? h( 'p', { class: 'sd-how__title', text: row.steps_title } )
					: null,
				row.steps && row.steps.length
					? h(
							'ol',
							{ class: 'sd-how' },
							row.steps.map( ( step ) => h( 'li', { text: step } ) )
					  )
					: null,
				row.lines && row.lines.length
					? h(
							'ul',
							{ class: 'sd-lines' },
							row.lines.map( ( line ) => h( 'li', { text: line } ) )
					  )
					: null,
				field,
				extra,
				err ? h( 'p', { class: 'sd-check__err', role: 'alert', text: err } ) : null,
				acts.length || rowLink
					? h( 'div', { class: 'sd-actions sd-actions--tight' }, [
							acts,
							rowLink
								? h(
										'a',
										{
											href: rowLink.url,
											target: '_blank',
											rel: 'noopener',
											class: 'sd-btn sd-btn--blue is-small',
										},
										[ icon( 'out' ), h( 'span', { text: rowLink.label } ) ]
								  )
								: null,
					  ] )
					: null,
			] ),
			pic ? h( 'img', { class: 'sd-check__pic' + ( wide ? ' is-wide' : '' ), src: pic, alt: '' } ) : null,
		] );
	}

	function housekeeping() {
		const rows = S.checks;
		const groups = S.groups || {};
		let summary = null;
		let body = h( 'p', { class: 'sd-loading', text: __( 'Checking your site…', 'seodozo' ) } );
		if ( rows && rows.length ) {
			const open = rows.filter( ( row ) => 'good' !== row.state ).length;
			summary =
				0 === open
					? __( 'Everything here is in order.', 'seodozo' )
					: sprintf(
							/* translators: 1: number of things still to do, 2: number of things checked. */
							_n(
								'%1$s thing needs you, out of %2$s checked.',
								'%1$s things need you, out of %2$s checked.',
								open,
								'seodozo'
							),
							num( open ),
							num( rows.length )
					  );
			// One block for each part, with its own tally.
			const keys = Object.keys( groups ).length ? Object.keys( groups ) : [ '' ];
			// A colour for each open box. A box keeps its own colour from visit to visit, and only steps on one when its neighbour has the same.
			S.hues = {};
			let last = 0;
			keys.forEach( ( key ) => {
				rows.filter( ( row ) => '' === key || row.group === key ).forEach( ( row ) => {
					if ( 'good' === row.state || 'bad' === row.state ) {
						return;
					}
					const at = HUE_ORDER.indexOf( row.id );
					let hue = ( ( at < 0 ? 0 : at ) % HUES ) + 1;
					if ( hue === last ) {
						hue = ( hue % HUES ) + 1;
					}
					S.hues[ row.id ] = hue;
					last = hue;
				} );
			} );
			body = keys.map( ( key ) => {
				const mine = rows.filter( ( row ) => '' === key || row.group === key );
				if ( ! mine.length ) {
					return null;
				}
				const left = mine.filter( ( row ) => 'good' !== row.state ).length;
				const g = groups[ key ];
				return h( 'div', { class: 'sd-group', 'data-group': key }, [
					g
						? h( 'div', { class: 'sd-group__head' }, [
								h( 'div', {}, [ h( 'h4', { text: g.title } ), h( 'p', { text: g.text } ) ] ),
								h( 'span', {
									class: 'sd-tag sd-tag--' + ( left ? 'orange' : 'green' ),
									/* translators: %s: number of things to do. */
									text: left
										? sprintf( __( '%s to do', 'seodozo' ), num( left ) )
										: __( 'All done', 'seodozo' ),
								} ),
						  ] )
						: null,
					h( 'div', { class: 'sd-checks' }, mine.map( checkRow ) ),
				] );
			} );
		}
		return h( 'section', { class: 'sd-card', id: 'sd-house' }, [
			titled( 'shield', 'purple', __( 'Housekeeping: the rest of what Google needs', 'seodozo' ), 'h3' ),
			h( 'p', {
				text: __(
					'Wording is one part. These decide whether Google can find you, understand you and show you properly. Where Seodozo can put something right, it does it from here. Where it cannot, it gives you the exact clicks.',
					'seodozo'
				),
			} ),
			h( 'div', { class: 'sd-house__top' }, [
				summary ? h( 'p', { class: 'sd-house__sum', text: summary } ) : null,
				btn( __( 'See your scorecard', 'seodozo' ), {
					icon: 'arrow',
					tone: 'navy',
					solid: true,
					small: true,
					onclick: showScore,
				} ),
			] ),
			body,
			h( 'div', { class: 'sd-actions' }, [
				btn( S.checksBusy ? __( 'Checking…', 'seodozo' ) : __( 'Check again', 'seodozo' ), {
					icon: 'refresh',
					tone: 'blue',
					small: true,
					disabled: S.checksBusy,
					onclick: loadChecks,
				} ),
			] ),
		] );
	}

	function saveWording( row ) {
		const edit = S.wording[ row.id ];
		if ( ! ( edit.desc || '' ).trim() ) {
			return fail( new Error( __( 'The description cannot be empty.', 'seodozo' ) ) );
		}
		S.busy = 'wording';
		render();
		api( 'POST', '/pages/wording', { id: row.id, title: edit.title, desc: edit.desc } )
			.then( ( r ) => {
				S.busy = '';
				delete S.wording[ row.id ];
				const list = S.lists.written;
				if ( list ) {
					list.rows = list.rows.map( ( old ) => ( old.id === r.row.id ? r.row : old ) );
				}
				S.notice = { tone: 'green', text: __( 'Saved. That page now gives Google your wording.', 'seodozo' ) };
				render();
			} )
			.catch( fail );
	}

	// The two boxes for typing a page's own wording, with the length shown as it is typed.
	function wordingBoxes( row, edit ) {
		const titleBox = h( 'div', { class: 'sd-len' } );
		const descBox = h( 'div', { class: 'sd-len' } );
		const paint = () => {
			titleBox.textContent = '';
			descBox.textContent = '';
			if ( edit.title ) {
				titleBox.appendChild( lengthTag( edit.title, 'title' ) );
			}
			descBox.appendChild( lengthTag( edit.desc, 'desc' ) );
		};
		paint();
		return h( 'div', { class: 'sd-item__edit' }, [
			h( 'div', { class: 'sd-field' }, [
				h( 'label', {
					for: 'sd-wt-' + row.id,
					text: __( 'Headline (leave empty to use the page name)', 'seodozo' ),
				} ),
				h( 'input', {
					type: 'text',
					id: 'sd-wt-' + row.id,
					class: 'sd-input',
					value: edit.title,
					oninput: ( e ) => {
						edit.title = e.target.value;
						paint();
					},
				} ),
				titleBox,
			] ),
			h( 'div', { class: 'sd-field' }, [
				h( 'label', {
					for: 'sd-wd-' + row.id,
					text: __(
						'Description: one or two plain sentences on what this page offers, about 150 characters',
						'seodozo'
					),
				} ),
				h(
					'textarea',
					{
						id: 'sd-wd-' + row.id,
						class: 'sd-input',
						rows: '3',
						oninput: ( e ) => {
							edit.desc = e.target.value;
							paint();
						},
					},
					edit.desc
				),
				descBox,
			] ),
		] );
	}

	// A page that had nothing written gets the owner's own wording.
	function saveNeedWording( row ) {
		const edit = S.wording[ row.id ];
		if ( ! ( edit.desc || '' ).trim() ) {
			return fail( new Error( __( 'The description cannot be empty.', 'seodozo' ) ) );
		}
		S.busy = 'wording';
		render();
		api( 'POST', '/pages/wording', { id: row.id, title: edit.title, desc: edit.desc } )
			.then( () => {
				delete S.wording[ row.id ];
				return refresh();
			} )
			.then( ( data ) => {
				afterPages( data );
				S.notice = { tone: 'green', text: __( 'Saved. That page now gives Google your wording.', 'seodozo' ) };
				render();
			} )
			.catch( fail );
	}

	function writtenRow( row ) {
		const t = row.today;
		const edit = S.wording[ row.id ];
		const busy = !! S.busy;

		let body;
		if ( edit ) {
			body = wordingBoxes( row, edit );
		} else {
			body = result( { url: t.shown_url, title: t.title, desc: t.desc } );
		}

		return h( 'article', { class: 'sd-item' }, [
			h( 'div', { class: 'sd-item__head' }, [
				h( 'span', { class: 'sd-tag sd-tag--navy', text: row.type || __( 'Page', 'seodozo' ) } ),
				h( 'b', { text: row.page || row.shown_url } ),
				h( 'span', {
					class: 'sd-tag sd-tag--' + ( row.ours ? 'green' : 'blue' ),
					text: row.ours
						? __( 'Written by Seodozo', 'seodozo' )
						: __( 'Was already on your site', 'seodozo' ),
				} ),
				row.url
					? h( 'a', { href: row.url, target: '_blank', rel: 'noopener', class: 'sd-link' }, [
							h( 'span', { text: __( 'Open the page', 'seodozo' ) } ),
							icon( 'out' ),
					  ] )
					: null,
			] ),
			body,
			h(
				'div',
				{ class: 'sd-actions' },
				edit
					? [
							btn(
								'wording' === S.busy ? __( 'Saving…', 'seodozo' ) : __( 'Save my wording', 'seodozo' ),
								{
									icon: 'check',
									tone: 'green',
									solid: true,
									small: true,
									disabled: busy,
									onclick: () => saveWording( row ),
								}
							),
							btn( __( 'Cancel', 'seodozo' ), {
								tone: 'navy',
								small: true,
								onclick: () => {
									delete S.wording[ row.id ];
									render();
								},
							} ),
					  ]
					: [
							btn( __( 'Change the wording myself', 'seodozo' ), {
								icon: 'edit',
								tone: 'blue',
								small: true,
								disabled: busy,
								onclick: () => {
									S.wording[ row.id ] = { title: t.has_title ? t.title : '', desc: t.desc };
									render();
								},
							} ),
							canHide() && row.can_trash
								? btn( __( 'Hide from Google', 'seodozo' ), {
										icon: 'lock',
										tone: 'navy',
										small: true,
										disabled: busy,
										onclick: () => hidePage( row, true ),
								  } )
								: null,
					  ]
			),
		] );
	}

	function viewWritten() {
		const list = S.lists.written;
		let intro = __(
			'This is the headline and description for every page that has one. To change one, press "Change the wording myself" under it, type your own, and save.',
			'seodozo'
		);
		return [
			h( 'section', { class: 'sd-bar' }, [
				h( 'div', {}, [
					titled( 'list', 'navy', __( 'What each page gives Google today', 'seodozo' ) ),
					h( 'p', { text: intro } ),
				] ),
				h( 'div', { class: 'sd-bar__go' }, [] ),
			] ),
			list
				? h( 'div', { class: 'sd-items' }, list.rows.map( writtenRow ) )
				: h( 'p', { class: 'sd-loading', text: __( 'Fetching your pages…', 'seodozo' ) } ),
			list && list.more
				? h(
						'p',
						{ class: 'sd-foot' },
						btn( __( 'Show more pages', 'seodozo' ), {
							icon: 'arrow',
							tone: 'blue',
							onclick: () => loadList( 'written', true ).catch( fail ),
						} )
				  )
				: null,
		];
	}

	function lengthTag( text, kind ) {
		const n = Array.from( text || '' ).length;
		const max = 'title' === kind ? 60 : 170;
		const min = 'title' === kind ? 15 : 110;
		if ( n > max ) {
			return h( 'span', {
				class: 'sd-tag sd-tag--orange',
				text: __( 'A little long, Google may cut the end', 'seodozo' ),
			} );
		}
		if ( n < min ) {
			return h( 'span', { class: 'sd-tag sd-tag--orange', text: __( 'A little short', 'seodozo' ) } );
		}
		return h( 'span', { class: 'sd-tag sd-tag--green', text: __( 'Good length', 'seodozo' ) } );
	}

	// Which Seodozo this is, at the foot of every screen, so nobody has to guess whether an update took.
	function versionLine() {
		const d = S.data;
		if ( ! d.version ) {
			return null;
		}
		return h( 'p', { class: 'sd-version', text: 'Seodozo ' + d.version } );
	}

	/* ---------- draw ---------- */

	function render() {
		if ( ! S.data ) {
			return;
		}
		let body = null;
		if ( 'review' === S.view ) {
			S.view = 'home';
		} else if ( -1 !== [ 'about', 'voice', 'writing', 'card' ].indexOf( S.view ) ) {
			S.view = 'connect';
		}
		if ( null === body ) {
			switch ( S.view ) {
				case 'connect':
					body = viewConnect();
					break;
				case 'written':
					body = viewWritten();
					break;
				case 'house':
					body = viewHouse();
					break;
				case 'moved':
					body = viewMoved();
					break;
				default:
					body = viewHome();
			}
		}
		root.textContent = '';
		add( root, [
			h( 'div', { class: 'sd-deck' }, [ header(), steps() ] ),
			guide(),
			notice(),
			h( 'main', { class: 'sd-main' }, body ),
			guide( true ),
			versionLine(),
		] );
		// A message that answers a button pressed further down the page must not be left out of sight at the top.
		if ( S.notice && S.notice !== S.noticeSeen ) {
			window.setTimeout( () => {
				const note = root.querySelector( '.sd-note' );
				if ( note ) {
					const box = note.getBoundingClientRect();
					if ( box.top < 40 || box.bottom > window.innerHeight ) {
						note.scrollIntoView( { block: 'center' } );
					}
				}
			}, 90 );
		}
		S.noticeSeen = S.notice;
	}

	window.addEventListener( 'popstate', arrive );
	window.addEventListener( 'hashchange', arrive );

	refresh()
		.then( () => {
			render();
			loadChecks();
			// Opened on the address of one of the screens: go to it.
			arrive();
		} )
		.catch( ( err ) => {
			root.textContent = '';
			root.appendChild( h( 'div', { class: 'sd-note sd-note--red', text: err.message } ) );
		} );
} )();
