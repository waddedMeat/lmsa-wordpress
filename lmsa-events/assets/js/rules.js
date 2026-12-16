/**
 * Event rules editor (Settings › LMSA Events): edits the rules as rows and keeps them as JSON in a
 * hidden field, which the form saves.
 * Each rule: { type: 'exact'|'contains'|'regex', pattern, label, highlight, link, hide }.
 * After each change, WordPress checks the rules as they are on the page and tries them on the test title
 * (lmsa_events_settings_test() in PHP), so this matches what saving and the site do. Nothing is saved.
 */
( function () {
	const input = document.getElementById( 'lmsa-events-rules-value' );
	const box = document.getElementById( 'lmsa-events-rules' );
	const defaultInput = document.getElementById( 'lmsa-events-default-label' );
	const t = window.lmsaEventsRules;
	if ( ! input || ! box || ! t ) {
		return;
	}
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

	const base = 'lmsa-events-rule';
	const rows = parse( input.value );
	let testTitle = '';
	let uid = 0;

	const save = () => { input.value = serialize( rows ); };

	// An empty label box shows what the event gets instead: the default label, as typed on this page.
	function defaultLabel() {
		return ( defaultInput ? defaultInput.value.trim() : '' ) || t.noLabel;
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
			const field = ( key, label, hint, cls ) => el( 'div', { class: `lmsa-rules-field is-${ key }` }, [
				el( 'label', { for: `${ id }-${ key }`, class: 'lmsa-rules-label', text: label } ),
				el( 'input', {
					type: 'text', id: `${ id }-${ key }`, value: row[ key ], placeholder: hint, spellcheck: 'false', class: cls,
					oninput: ( e ) => { row[ key ] = e.target.value; save(); check(); },
				} ),
			] );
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
				el( 'div', { class: 'lmsa-rules-field is-type' }, [
					el( 'label', { for: id + '-type', class: 'lmsa-rules-label', text: t.type } ),
					el( 'select', { id: id + '-type', class: 'lmsa-rules-type', onchange: ( e ) => { row.type = e.target.value; save(); render( [ i, 'type' ] ); } }, [
						el( 'option', { value: 'exact', selected: row.type === 'exact', text: t.exact } ),
						el( 'option', { value: 'contains', selected: ! TYPES.includes( row.type ) || row.type === 'contains', text: t.contains } ),
						el( 'option', { value: 'regex', selected: row.type === 'regex', text: t.regex } ),
					] ),
				] ),
				field( 'pattern', row.type === 'exact' ? t.patternExact : t.pattern, row.type === 'exact' ? t.exactHint : t.patternHint, 'lmsa-rules-pattern' + ( row.type === 'regex' ? ' is-regex' : '' ) ),
				el( 'label', { class: 'lmsa-rules-check lmsa-rules-hide' }, [
					el( 'input', { type: 'checkbox', checked: row.hide, onchange: ( e ) => { row.hide = e.target.checked; save(); render( [ i, 'hide' ] ); } } ),
					document.createTextNode( ' ' + t.hide ),
				] ),
				row.hide && row.type !== 'exact' ? el( 'p', { class: 'description lmsa-rules-hidenote', text: t.hideNote } ) : null,
				...( row.hide ? [] : [
					field( 'label', t.label, defaultLabel(), 'lmsa-rules-labeltext' ),
					el( 'label', { class: 'lmsa-rules-check lmsa-rules-highlight' }, [
						el( 'input', { type: 'checkbox', checked: row.highlight, onchange: ( e ) => { row.highlight = e.target.checked; save(); check(); } } ),
						document.createTextNode( ' ' + t.highlight ),
					] ),
					field( 'link', t.link, t.linkHint, 'lmsa-rules-link' ),
				] ),
				err,
			] );
			list.append( item );
		} );

		box.append( list );
		box.append( el( 'button', { type: 'button', class: 'button lmsa-rules-add', text: '+ ' + t.add,
			onclick: () => { rows.push( blank() ); render( [ rows.length - 1, 'pattern' ] ); } } ) );

		const testId = `${ base }-test`;
		box.append( el( 'div', { class: 'lmsa-rules-test' }, [
			el( 'label', { for: testId, class: 'lmsa-rules-label', text: t.test } ),
			el( 'input', { type: 'text', id: testId, placeholder: t.testHint, value: testTitle, oninput: ( e ) => { testTitle = e.target.value; check(); }, 'aria-describedby': testId + '-note' } ),
			el( 'p', { class: 'description', id: testId + '-note', text: t.testNote } ),
			el( 'div', { class: 'lmsa-rules-result', 'aria-live': 'polite' } ),
		] ) );
		check();

		if ( focus && focus[ 0 ] >= 0 ) {
			const row = list.children[ focus[ 0 ] ];
			const sel = { pattern: '.lmsa-rules-pattern', type: '.lmsa-rules-type', hide: '.lmsa-rules-hide input', up: '[data-tool="up"]', down: '[data-tool="down"]' }[ focus[ 1 ] ];
			const node = row && row.querySelector( sel );
			( node && ! node.disabled ? node : row && row.querySelector( '.lmsa-rules-pattern' ) )?.focus();
		}
	}

	// Ask WordPress once typing pauses. Only the answer to the latest request is shown.
	let timer = 0;
	let latest = 0;
	function check() {
		const request = ++latest;
		clearTimeout( timer );
		timer = setTimeout( async () => {
			let data = null;
			try {
				const response = await fetch( window.ajaxurl, {
					method: 'POST',
					credentials: 'same-origin',
					body: new URLSearchParams( {
						action: 'lmsa_events_test',
						_ajax_nonce: t.nonce,
						rules: JSON.stringify( rows ),
						title: testTitle,
						default_label: defaultInput ? defaultInput.value : '',
					} ),
				} );
				const answer = await response.json();
				data = answer && answer.success ? answer.data : null;
			} catch ( e ) {
				data = null;
			}
			if ( request === latest ) {
				show( data );
			}
		}, 300 );
	}

	// Problems and notes go under their rule, the test result under the test title.
	function show( data ) {
		const result = box.querySelector( '.lmsa-rules-result' );
		if ( ! data ) {
			result.replaceChildren( el( 'p', { class: 'lmsa-rules-error', text: t.testFailed } ) );
			return;
		}
		box.querySelectorAll( '.lmsa-rules-row' ).forEach( ( item, i ) => {
			const errors = data.errors.filter( ( e ) => e.row === i );
			const err = item.querySelector( '.lmsa-rules-error' );
			const notes = data.notes.filter( ( n ) => n.row === i );
			const text = [ ...errors, ...notes ].map( ( m ) => m.message ).join( ' ' );
			err.classList.toggle( 'is-note', ! errors.length );
			if ( err.textContent !== text ) {
				err.textContent = text;
			}
			[ 'pattern', 'link' ].forEach( ( key ) => {
				const field = item.querySelector( `.is-${ key } input` );
				if ( field && errors.some( ( e ) => e.field === key ) ) {
					field.setAttribute( 'aria-invalid', 'true' );
					field.setAttribute( 'aria-describedby', err.id );
				} else if ( field ) {
					field.removeAttribute( 'aria-invalid' );
					field.removeAttribute( 'aria-describedby' );
				}
			} );
		} );
		result.replaceChildren( ...data.result.map( ( line ) => el( 'p', { text: line } ) ) );
	}

	render();

	// The rules' empty label boxes and the tester show the default label: keep them in step with it.
	if ( defaultInput ) {
		defaultInput.addEventListener( 'input', () => {
			box.querySelectorAll( '.lmsa-rules-labeltext' ).forEach( ( field ) => {
				field.placeholder = defaultLabel();
			} );
			check();
		} );
	}

	// Enter in a rule or in the tester shouldn't save the whole form.
	box.addEventListener( 'keydown', ( e ) => {
		if ( e.key === 'Enter' && e.target.matches( 'input' ) ) {
			e.preventDefault();
		}
	} );
}() );
