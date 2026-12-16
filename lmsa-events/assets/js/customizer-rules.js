/**
 * Event rules Customizer control: edits the label/link rules as rows and saves them as JSON.
 * Each rule: { type: 'exact'|'contains'|'regex', pattern, label, highlight, link, hide }. Matching mirrors
 * lmsa_events_calendar_classify() in PHP: any matching hide rule hides the event; otherwise label and link
 * each come from the first matching rule that sets one.
 */
( function ( api ) {
	const t = ( window.lmsaEventsRules && window.lmsaEventsRules.i18n ) || {};
	const fmt = ( s, ...a ) => a.reduce( ( out, v, i ) => out.split( `%${ i + 1 }$d` ).join( v ).split( `%${ i + 1 }$s` ).join( v ), s ).replace( '%d', a[ 0 ] );

	const blank = () => ( { type: 'contains', pattern: '', label: '', highlight: false, link: '', hide: false } );
	const TYPES = [ 'exact', 'contains', 'regex' ];

	function parse( value ) {
		try {
			const list = JSON.parse( value || '[]' );
			return Array.isArray( list ) ? list.map( ( r ) => ( { ...blank(), ...r, highlight: !! r.highlight, hide: !! r.hide } ) ) : [];
		} catch ( e ) {
			return [];
		}
	}

	const isEmpty = ( r ) => ! r.pattern.trim() && ! r.label.trim() && ! r.link.trim() && ! r.hide;
	const serialize = ( rows ) => JSON.stringify( rows.filter( ( r ) => ! isEmpty( r ) ).map( ( r ) => ( {
		type: TYPES.includes( r.type ) ? r.type : 'contains',
		pattern: r.pattern.trim(),
		label: r.hide ? '' : r.label.trim(),
		highlight: ! r.hide && !! r.highlight,
		link: r.hide ? '' : r.link.trim(),
		hide: !! r.hide,
	} ) ) );

	// Same normalisation as PHP: capitals, spacing and straight/curly apostrophes don't matter.
	const norm = ( s ) => s.replace( /'/g, '’' ).replace( /\s+/g, ' ' ).trim().toLowerCase();

	function regexFor( row ) {
		try {
			// Browser regexes differ slightly from PHP's; without the strict u flag, valid PHP patterns aren't flagged.
			return new RegExp( row.pattern, 'i' );
		} catch ( e ) {
			return null;
		}
	}

	function matches( row, title ) {
		if ( ! row.pattern.trim() ) {
			return false;
		}
		if ( row.type === 'exact' ) {
			return norm( title ) === norm( row.pattern );
		}
		if ( row.type === 'regex' ) {
			const re = regexFor( row );
			return !! re && re.test( title );
		}
		return title.toLowerCase().includes( row.pattern.trim().toLowerCase() );
	}

	function el( tag, attrs = {}, children = [] ) {
		const node = document.createElement( tag );
		Object.entries( attrs ).forEach( ( [ k, v ] ) => {
			if ( k === 'text' ) {
				node.textContent = v;
			} else if ( k === 'checked' || k === 'value' ) {
				node[ k ] = v;
			} else if ( k.startsWith( 'on' ) ) {
				node.addEventListener( k.slice( 2 ), v );
			} else if ( v !== false && v !== null && v !== undefined ) {
				node.setAttribute( k, v === true ? '' : v );
			}
		} );
		children.forEach( ( c ) => c && node.append( c ) );
		return node;
	}

	api.controlConstructor.lmsa_events_rules = api.Control.extend( {
		ready() {
			const control = this;
			const box = control.container.find( '.lmsa-rules' )[ 0 ];
			const base = control.id.replace( /\W/g, '' );
			let rows = parse( control.setting.get() );
			let uid = 0;

			const save = () => control.setting.set( serialize( rows ) );

			function problems( row ) {
				if ( isEmpty( row ) ) {
					return '';
				}
				if ( row.type === 'regex' && row.pattern && ! regexFor( row ) ) {
					return t.badRegex;
				}
				if ( row.pattern.trim() && ! row.hide && ! row.label.trim() && ! row.link.trim() ) {
					return t.needOutput;
				}
				return '';
			}

			function render( focus ) {
				box.replaceChildren();
				if ( ! rows.length ) {
					box.append( el( 'p', { class: 'description', text: t.empty } ) );
				}
				const list = el( 'ol', { class: 'lmsa-rules-list' } );

				rows.forEach( ( row, i ) => {
					const id = `${ base }-${ ++uid }`;
					const name = fmt( t.rule, i + 1 );
					const err = el( 'p', { class: 'lmsa-rules-error', id: id + '-err', role: 'status' } );
					const field = ( key, label, hint, cls ) => [
						el( 'label', { for: `${ id }-${ key }`, class: 'lmsa-rules-label', text: label } ),
						el( 'input', {
							type: 'text', id: `${ id }-${ key }`, value: row[ key ], placeholder: hint, spellcheck: 'false', class: cls,
							oninput: ( e ) => { row[ key ] = e.target.value; save(); check(); runTest(); },
						} ),
					];
					const check = () => {
						const msg = problems( row );
						err.textContent = msg;
						err.hidden = ! msg;
						const p = item.querySelector( '.lmsa-rules-pattern' );
						if ( msg === t.badRegex ) {
							p.setAttribute( 'aria-invalid', 'true' );
							p.setAttribute( 'aria-describedby', id + '-err' );
						} else {
							p.removeAttribute( 'aria-invalid' );
							p.removeAttribute( 'aria-describedby' );
						}
					};
					const move = ( to, key ) => () => { [ rows[ to ], rows[ i ] ] = [ rows[ i ], rows[ to ] ]; save(); render( [ to, key ] ); };

					const item = el( 'li', { class: 'lmsa-rules-row' + ( row.hide ? ' is-hide' : '' ) }, [
						el( 'div', { class: 'lmsa-rules-head' }, [
							el( 'span', { class: 'lmsa-rules-num', text: name } ),
							el( 'span', { class: 'lmsa-rules-tools' }, [
								el( 'button', { type: 'button', class: 'button-link', 'data-tool': 'up', 'aria-label': `${ t.up } (${ name })`, disabled: i === 0, text: '↑', onclick: move( i - 1, 'up' ) } ),
								el( 'button', { type: 'button', class: 'button-link', 'data-tool': 'down', 'aria-label': `${ t.down } (${ name })`, disabled: i === rows.length - 1, text: '↓', onclick: move( i + 1, 'down' ) } ),
								el( 'button', { type: 'button', class: 'button-link button-link-delete', 'aria-label': `${ t.remove } (${ name })`, text: '✕',
									onclick: () => { rows.splice( i, 1 ); save(); render( [ Math.min( i, rows.length - 1 ), 'pattern' ] ); } } ),
							] ),
						] ),
						el( 'label', { for: id + '-type', class: 'lmsa-rules-label', text: t.type } ),
						el( 'select', { id: id + '-type', class: 'lmsa-rules-type', onchange: ( e ) => { row.type = e.target.value; save(); render( [ i, 'type' ] ); } }, [
							el( 'option', { value: 'exact', selected: row.type === 'exact', text: t.exact } ),
							el( 'option', { value: 'contains', selected: ! TYPES.includes( row.type ) || row.type === 'contains', text: t.contains } ),
							el( 'option', { value: 'regex', selected: row.type === 'regex', text: t.regex } ),
						] ),
						...field( 'pattern', row.type === 'exact' ? t.patternExact : t.pattern, row.type === 'exact' ? t.exactHint : t.patternHint, 'lmsa-rules-pattern' + ( row.type === 'regex' ? ' is-regex' : '' ) ),
						el( 'label', { class: 'lmsa-rules-check lmsa-rules-hide' }, [
							el( 'input', { type: 'checkbox', checked: row.hide, onchange: ( e ) => { row.hide = e.target.checked; save(); render( [ i, 'hide' ] ); } } ),
							document.createTextNode( ' ' + t.hide ),
						] ),
						row.hide && row.type !== 'exact' ? el( 'p', { class: 'description lmsa-rules-hidenote', text: t.hideNote } ) : null,
						...( row.hide ? [] : [
							...field( 'label', t.label, t.labelHint, 'lmsa-rules-labeltext' ),
							el( 'label', { class: 'lmsa-rules-check' }, [
								el( 'input', { type: 'checkbox', checked: row.highlight, onchange: ( e ) => { row.highlight = e.target.checked; save(); runTest(); } } ),
								document.createTextNode( ' ' + t.highlight ),
							] ),
							...field( 'link', t.link, t.linkHint, 'lmsa-rules-link' ),
						] ),
						err,
					] );
					list.append( item );
					check();
				} );

				box.append( list );
				box.append( el( 'button', { type: 'button', class: 'button lmsa-rules-add', text: '+ ' + t.add,
					onclick: () => { rows.push( blank() ); render( [ rows.length - 1, 'pattern' ] ); } } ) );

				const testId = `${ base }-test`;
				box.append( el( 'div', { class: 'lmsa-rules-test' }, [
					el( 'label', { for: testId, class: 'lmsa-rules-label', text: t.test } ),
					el( 'input', { type: 'text', id: testId, placeholder: t.testHint, value: control.testTitle || '', oninput: ( e ) => { control.testTitle = e.target.value; runTest(); } } ),
					el( 'p', { class: 'lmsa-rules-result', 'aria-live': 'polite' } ),
				] ) );
				runTest();

				if ( focus && focus[ 0 ] >= 0 ) {
					const row = list.children[ focus[ 0 ] ];
					const sel = { pattern: '.lmsa-rules-pattern', type: '.lmsa-rules-type', hide: '.lmsa-rules-hide input', up: '[data-tool="up"]', down: '[data-tool="down"]' }[ focus[ 1 ] ];
					const node = row && row.querySelector( sel );
					( node && ! node.disabled ? node : row && row.querySelector( '.lmsa-rules-pattern' ) )?.focus();
				}
			}

			function defaultLabel() {
				const id = window.lmsaEventsRules && window.lmsaEventsRules.defaultSetting;
				const value = id && api.has( id ) ? String( api( id ).get() ).trim() : '';
				return value ? t.testDefault.replace( '%s', value ) : t.testNoLabel;
			}

			function runTest() {
				const out = box.querySelector( '.lmsa-rules-result' );
				if ( ! out ) {
					return;
				}
				const title = ( control.testTitle || '' ).trim();
				out.replaceChildren();
				if ( ! title ) {
					return;
				}
				const usable = rows.map( ( r, i ) => ( { r, i } ) ).filter( ( { r } ) => ! problems( r ) && matches( r, title ) );
				const hidden = usable.find( ( { r } ) => r.hide );
				if ( hidden ) {
					out.append( el( 'strong', { text: fmt( t.testHidden, hidden.i + 1 ) } ) );
					return;
				}
				const lab = usable.find( ( { r } ) => ! r.hide && r.label.trim() );
				const lnk = usable.find( ( { r } ) => ! r.hide && r.link.trim() );
				out.append(
					el( 'span', { text: lab ? fmt( t.testLabel, lab.r.label.trim() + ( lab.r.highlight ? ` (${ t.testHigh })` : '' ), lab.i + 1 ) : defaultLabel() } ),
					el( 'br' ),
					el( 'span', { text: lnk ? fmt( t.testLink, lnk.r.link.trim(), lnk.i + 1 ) : t.testNoLink } ),
				);
			}

			render();

			// The tester mentions the default label, so refresh it when that field changes.
			const defaultId = window.lmsaEventsRules && window.lmsaEventsRules.defaultSetting;
			if ( defaultId ) {
				api( defaultId, ( s ) => s.bind( runTest ) );
			}

			// Keep the rows in step if the value changes elsewhere (e.g. a changeset is reverted).
			control.setting.bind( ( value ) => {
				if ( value !== serialize( rows ) ) {
					rows = parse( value );
					render();
				}
			} );
		},
	} );
}( wp.customize ) );
