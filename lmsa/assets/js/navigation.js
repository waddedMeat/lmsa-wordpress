/**
 * Main menu: mobile toggle and keyboard-accessible submenus.
 * Without JavaScript the menu is shown expanded and submenus open on hover/focus.
 */
( function () {
	const header = document.getElementById( 'site-header' );
	const nav = document.getElementById( 'primary-nav' );
	if ( ! header || ! nav ) {
		return;
	}

	const toggle = header.querySelector( '.menu-toggle' );
	const desktop = window.matchMedia( '(min-width: 1024px)' );
	const labelTemplate = ( window.lmsaNav && window.lmsaNav.expand ) || 'Show submenu for %s';

	function setMenu( open ) {
		header.classList.toggle( 'is-menu-open', open );
		document.body.classList.toggle( 'menu-open', open );
		if ( toggle ) {
			toggle.setAttribute( 'aria-expanded', String( open ) );
		}
	}

	if ( toggle ) {
		toggle.addEventListener( 'click', () => {
			setMenu( ! header.classList.contains( 'is-menu-open' ) );
		} );
	}

	// Submenu toggle buttons.
	const parents = nav.querySelectorAll( '.menu-item-has-children, .page_item_has_children' );
	parents.forEach( ( item, index ) => {
		const link = item.querySelector( ':scope > a' );
		const submenu = item.querySelector( ':scope > ul' );
		if ( ! link || ! submenu ) {
			return;
		}
		if ( ! submenu.id ) {
			submenu.id = 'submenu-' + index;
		}
		const button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'submenu-toggle';
		button.setAttribute( 'aria-expanded', 'false' );
		button.setAttribute( 'aria-controls', submenu.id );
		button.setAttribute( 'aria-label', labelTemplate.replace( '%s', link.textContent.trim() ) );
		button.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg>';
		link.after( button );

		button.addEventListener( 'click', ( event ) => {
			event.stopPropagation();
			const open = button.getAttribute( 'aria-expanded' ) !== 'true';
			if ( desktop.matches ) {
				closeAll( item );
			}
			setSubmenu( item, open );
		} );
	} );

	function setSubmenu( item, open ) {
		item.classList.toggle( 'is-open', open );
		const button = item.querySelector( ':scope > .submenu-toggle' );
		if ( button ) {
			button.setAttribute( 'aria-expanded', String( open ) );
		}
	}

	function closeAll( except ) {
		nav.querySelectorAll( '.is-open' ).forEach( ( item ) => {
			if ( item !== except ) {
				setSubmenu( item, false );
			}
		} );
	}

	// Escape closes the open submenu (desktop) or the whole menu (mobile).
	document.addEventListener( 'keydown', ( event ) => {
		if ( event.key !== 'Escape' ) {
			return;
		}
		const open = nav.querySelector( '.is-open' );
		if ( open && desktop.matches ) {
			setSubmenu( open, false );
			const button = open.querySelector( ':scope > .submenu-toggle' );
			if ( button ) {
				button.focus();
			}
		} else if ( header.classList.contains( 'is-menu-open' ) ) {
			setMenu( false );
			toggle.focus();
		}
	} );

	// Clicking elsewhere closes desktop dropdowns.
	document.addEventListener( 'click', ( event ) => {
		if ( desktop.matches && ! nav.contains( event.target ) ) {
			closeAll();
		}
	} );

	// Tabbing out of a desktop dropdown closes it.
	nav.addEventListener( 'focusout', ( event ) => {
		if ( ! desktop.matches ) {
			return;
		}
		const item = event.target.closest( '.is-open' );
		if ( item && ! item.contains( event.relatedTarget ) ) {
			setSubmenu( item, false );
		}
	} );

	desktop.addEventListener( 'change', () => {
		setMenu( false );
		closeAll();
	} );
}() );
