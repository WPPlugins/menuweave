/**
 * Fills the nesting dropdown the first time it is used.
 *
 * Each menu item's dropdown is sent from the server holding nothing but what
 * that item is set to. A menu of several hundred items would otherwise carry a
 * full copy of the site's menu list per item, and the menu editor is already
 * the heaviest screen WordPress has: the tab itself runs out of memory before
 * the page finishes drawing.
 *
 * The rest of the list is put in here, per dropdown, at the moment somebody
 * goes to use one. A dropdown nobody touches is submitted exactly as it
 * arrived, so nothing depends on this having run.
 *
 * @package MenuWeave
 */

( function ( $, settings ) {
	'use strict';

	/**
	 * Puts every selectable menu into one dropdown, keeping its current value.
	 *
	 * @param {jQuery} select The dropdown.
	 * @return {void}
	 */
	function fill( select ) {
		var current = String( select.val() );
		var none = select.children( 'option[value="0"]' ).first();
		var options = [];

		$.each( settings.menus, function ( _, menu ) {
			// Built as elements with their text set, never as markup, so a
			// menu named after a piece of HTML stays a menu name.
			options.push(
				$( '<option/>', { value: menu.id, text: menu.label } )
			);
		} );

		select.empty().append( none.length ? none : $( '<option/>', { value: '0', text: '—' } ) ).append( options );

		// The value the item was saved with survives being rebuilt around it.
		// A menu that has since been deleted is not in the list any more, in
		// which case the dropdown falls back to none, which is what it means.
		select.val( current );

		if ( null === select.val() ) {
			select.val( '0' );
		}
	}

	$( function () {
		if ( ! settings || ! $.isArray( settings.menus ) ) {
			return;
		}

		/*
		 * Delegated from the document, because the menu editor builds items
		 * after the page has loaded and a dropdown added then must behave the
		 * same as one that arrived with the page.
		 */
		$( document ).on( 'mousedown keydown focus', 'select.nstm-menu-field', function () {
			var select = $( this );

			if ( select.data( 'nstmFilled' ) ) {
				return;
			}

			select.data( 'nstmFilled', true );
			fill( select );
		} );
	} );
}( jQuery, window.nstmField ) );
