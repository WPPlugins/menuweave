/**
 * Drives the Duplicate Menu screen.
 *
 * The screen lists every menu. Opening a row offers the whole menu or, once the
 * picker has been fetched, whichever items were ticked, and then either copies
 * the selection into a new menu or deletes it. The loop that runs either job
 * lives in bulk.js, because the menu editor runs the same one.
 *
 * @package MenuWeave
 */

( function ( $, bulk, settings ) {
	'use strict';

	var running = false;
	var table = null;

	/**
	 * Collects the parts of one row's form.
	 *
	 * @param {jQuery} row The form row.
	 * @return {Object} The form's elements, and the menu it belongs to.
	 */
	function formFor( row ) {
		return {
			row: row,
			menuId: row.prev( '.nstm-menu-row' ).data( 'menu' ),
			name: row.find( '.nstm-name' ),
			start: row.find( '.nstm-start' ),
			remove: row.find( '.nstm-delete' ),
			scope: row.find( '.nstm-scope-choice' ),
			picker: row.find( '.nstm-picker' ),
			list: row.find( '.nstm-picker-list' ),
			count: row.find( '.nstm-count' ),
			status: row.find( '.nstm-status' ),
			progress: row.find( '.nstm-progress' ),
			bar: row.find( '.nstm-progress-bar' )
		};
	}

	/**
	 * Returns the rows the picker is showing, in display order.
	 *
	 * @param {Object} form The form being used.
	 * @return {Array} One entry per item, each with its depth and checkbox.
	 */
	function rowsOf( form ) {
		var boxes = form.list.find( 'input[type="checkbox"]' );
		var cached = form.list.data( 'nstmRows' );

		// Rebuilt only when the picker's contents have actually changed. A menu
		// of several hundred items would otherwise be walked, and a jQuery object
		// made for every row of it, on each tick of a single box.
		if ( cached && cached.length === boxes.length ) {
			return cached;
		}

		cached = boxes.map( function ( position ) {
			var box = $( this );

			// The row's place in this list is stamped on the box, so that ticking
			// it can find its own descendants without searching for itself first.
			box.attr( 'data-row', position );

			return { depth: parseInt( box.attr( 'data-depth' ), 10 ) || 0, box: box };
		} ).get();

		form.list.data( 'nstmRows', cached );

		return cached;
	}

	/**
	 * Returns the ticked item IDs, or an empty string for the whole menu.
	 *
	 * @param {Object} form The form being used.
	 * @return {string} Comma separated IDs.
	 */
	function chosen( form ) {
		if ( 'some' !== form.scope.filter( ':checked' ).val() ) {
			return '';
		}

		return form.list.find( 'input[type="checkbox"]:checked' ).map( function () {
			return $( this ).val();
		} ).get().join( ',' );
	}

	/**
	 * Counts the ticked items and updates the wording and the buttons.
	 *
	 * @param {Object} form The form being used.
	 * @return {void}
	 */
	function refreshCount( form ) {
		var picking = 'some' === form.scope.filter( ':checked' ).val();
		var ticked = form.list.find( 'input[type="checkbox"]:checked' ).length;

		form.count.text( bulk.format( settings.i18n.selected, [ ticked ] ) );

		// Deleting is offered only for a selection. Emptying a whole menu in
		// one press is not something to make easy by accident.
		form.remove.prop( 'disabled', running || ! picking || 0 === ticked );
	}

	/**
	 * Holds the screen still while a job runs.
	 *
	 * @param {Object} form The form running the job.
	 * @return {void}
	 */
	function lock( form ) {
		running = true;
		table.find( '.nstm-start, .nstm-delete, .nstm-open, .nstm-cancel, .nstm-all, .nstm-none' ).prop( 'disabled', true );
		table.find( '.nstm-name, .nstm-scope-choice' ).prop( 'disabled', true );
		form.list.find( 'input[type="checkbox"]' ).prop( 'disabled', true );
	}

	/**
	 * Hands the screen back once a job has stopped.
	 *
	 * @param {Object}  form     The form that was running the job.
	 * @param {boolean} reusable Whether this row may be run again as it stands.
	 * @return {void}
	 */
	function unlock( form, reusable ) {
		var starts = table.find( '.nstm-start' );

		running = false;
		table.find( '.nstm-open, .nstm-cancel, .nstm-all, .nstm-none' ).prop( 'disabled', false );
		table.find( '.nstm-name, .nstm-scope-choice' ).prop( 'disabled', false );
		table.find( '.nstm-picker-list input[type="checkbox"]' ).prop( 'disabled', false );

		// After a copy succeeds the name it used is taken, so that row needs a
		// new one before it can run again.
		( reusable ? starts : starts.not( form.start ) ).prop( 'disabled', false );

		refreshCount( form );
	}

	/**
	 * Reports a failure and hands the form back.
	 *
	 * @param {Object} form    The form being used.
	 * @param {string} message What went wrong.
	 * @return {void}
	 */
	function fail( form, message ) {
		form.progress.prop( 'hidden', true );
		form.status.addClass( 'nstm-error' ).text( message || settings.i18n.failed );
		unlock( form, true );
	}

	/**
	 * Moves the progress bar and updates the wording beneath it.
	 *
	 * @param {Object} form    The form being used.
	 * @param {number} done    Items dealt with so far.
	 * @param {number} total   Items in total.
	 * @param {string} wording Template to fill with the two numbers.
	 * @return {void}
	 */
	function progress( form, done, total, wording ) {
		var percent = total > 0 ? Math.round( ( done / total ) * 100 ) : 100;

		form.progress.prop( 'hidden', false );
		form.bar.css( 'width', percent + '%' );
		form.status.removeClass( 'nstm-error' ).text( bulk.format( wording, [ done, total ] ) );
	}

	/**
	 * Says what a finished job managed, and links to the menu.
	 *
	 * @param {Object} form     The form being used.
	 * @param {Object} response The server's final payload.
	 * @param {number} done     How many items it dealt with.
	 * @param {string} wording  What to say when nothing failed.
	 * @param {string} counting Template for the progress line.
	 * @return {void}
	 */
	function finish( form, response, done, wording, counting ) {
		var failed = response.failed || 0;

		running = false;
		progress( form, done, response.total, counting );

		if ( failed > 0 ) {
			form.status
				.addClass( 'nstm-error' )
				.text( bulk.format( settings.i18n.partial, [ failed, response.total, response.error || '' ] ) );
		} else if ( response.error ) {
			form.status.addClass( 'nstm-error' ).text( response.error );
		} else {
			form.status.text( wording );
		}

		form.status.append(
			$( '<a/>', {
				href: response.editUrl,
				text: settings.i18n.editMenu,
				'class': 'nstm-edit-link'
			} )
		);
	}

	/**
	 * Fetches the item picker for a menu, once.
	 *
	 * @param {Object} form The form being used.
	 * @return {void}
	 */
	function loadPicker( form ) {
		if ( form.list.data( 'loaded' ) ) {
			form.picker.prop( 'hidden', false );
			return;
		}

		form.picker.prop( 'hidden', false );
		form.list.text( settings.i18n.loading );

		bulk.post( settings, 'nstm_menu_items', { source: form.menuId } )
			.done( function ( response ) {
				if ( ! response || ! response.success ) {
					form.list.empty();
					form.status
						.addClass( 'nstm-error' )
						.text( response && response.data ? response.data.message : settings.i18n.failed );
					form.scope.filter( '[value="all"]' ).prop( 'checked', true );
					form.picker.prop( 'hidden', true );
					return;
				}

				form.list.removeData( 'nstmRows' ).data( 'loaded', true ).empty().append( rowsFor( response.data.items ) );
				refreshCount( form );
			} )
			.fail( function () {
				form.list.empty();
				form.status.addClass( 'nstm-error' ).text( settings.i18n.failed );
			} );
	}

	/**
	 * Builds the picker's markup from what the server sent.
	 *
	 * Built here rather than sent as HTML, so a menu item's title is never
	 * anything but text in this page.
	 *
	 * @param {Array} items One entry per item, with its ID, title and depth.
	 * @return {Array} The rows, ready to append.
	 */
	function rowsFor( items ) {
		return $.map( items, function ( item ) {
			var label = $( '<label/>', { 'class': 'nstm-item-label' } );

			label.append(
				$( '<input/>', { type: 'checkbox', value: item.id } ).attr( 'data-depth', item.depth ),
				$( '<span/>', { text: item.title } )
			);

			return $( '<div/>', { 'class': 'nstm-item' } )
				.css( 'padding-left', ( item.depth * 1.6 ) + 'em' )
				.append( label );
		} );
	}

	/**
	 * Starts a duplication for one row.
	 *
	 * @param {Object} form The form being used.
	 * @return {void}
	 */
	function duplicate( form ) {
		var name = String( form.name.val() ).replace( /^\s+|\s+$/g, '' );

		// Said here rather than left to the server, which would otherwise
		// answer a request that was never worth sending.
		if ( ! name ) {
			form.status.addClass( 'nstm-error' ).text( settings.i18n.needName );
			form.name.trigger( 'focus' );
			return;
		}

		lock( form );
		form.status.removeClass( 'nstm-error' ).text( settings.i18n.copying );
		form.progress.prop( 'hidden', false );
		form.bar.css( 'width', '0%' );

		bulk.run( {
			settings: settings,
			startAction: 'nstm_duplicate_start',
			stepAction: 'nstm_duplicate_step',
			startData: { source: form.menuId, name: name, items: chosen( form ) },
			countKey: 'copied',
			onProgress: function ( done, total ) {
				progress( form, done, total, settings.i18n.progress );
			},
			onDone: function ( response ) {
				finish(
					form,
					response,
					response.created,
					bulk.format( settings.i18n.finished, [ name ] ),
					settings.i18n.progress
				);
				unlock( form, false );
			},
			onFail: function ( message ) {
				fail( form, message );
			}
		} );
	}

	/**
	 * Starts a deletion for one row, once it has been confirmed.
	 *
	 * @param {Object} form The form being used.
	 * @return {void}
	 */
	function remove( form ) {
		var items = chosen( form );

		if ( ! items ) {
			return;
		}

		lock( form );
		form.status.removeClass( 'nstm-error' ).text( settings.i18n.checking );
		form.progress.prop( 'hidden', true );
		form.bar.css( 'width', '0%' );

		bulk.run( {
			settings: settings,
			startAction: 'nstm_delete_start',
			stepAction: 'nstm_delete_step',
			startData: { source: form.menuId, items: items },
			// Sent with every request that deletes, not only the first, so no
			// part of a deletion can run on a job nobody agreed to.
			stepData: { confirm: 'delete' },
			countKey: 'deleted',
			onReady: function ( data, proceed ) {
				// Nothing has been deleted or moved at this point. Abandoning the
				// job here leaves the menu exactly as it was.
				form.status.text( '' ).append(
					bulk.confirmBlock( settings, data, function () {
						form.status.text( settings.i18n.deleting );
						form.progress.prop( 'hidden', false );
						proceed();
					}, function () {
						form.status.text( settings.i18n.cancelled );
						unlock( form, true );
					} )
				);
			},
			onProgress: function ( done, total ) {
				progress( form, done, total, settings.i18n.deleteProgress );
			},
			onDone: function ( response ) {
				finish(
					form,
					response,
					response.deleted,
					bulk.format( settings.i18n.deleted, [ response.deleted ] ),
					settings.i18n.deleteProgress
				);

				// The picker and the item count both describe a menu that has
				// just changed underneath them, so neither is shown again from
				// memory.
				form.list.removeData( 'loaded' ).removeData( 'nstmRows' ).empty();
				form.scope.filter( '[value="all"]' ).prop( 'checked', true );
				form.picker.prop( 'hidden', true );
				unlock( form, true );
			},
			onFail: function ( message ) {
				fail( form, message );
			}
		} );
	}

	$( function () {
		table = $( '.nstm-duplicate-table' );

		if ( ! table.length ) {
			return;
		}

		table.on( 'click', '.nstm-open', function () {
			var button = $( this );
			var row = $( '#' + button.attr( 'aria-controls' ) );
			var open = 'true' !== button.attr( 'aria-expanded' );

			button.attr( 'aria-expanded', open ? 'true' : 'false' );
			row.prop( 'hidden', ! open );

			if ( open ) {
				row.find( '.nstm-name' ).trigger( 'focus' ).trigger( 'select' );
			}
		} );

		table.on( 'click', '.nstm-cancel', function () {
			var row = $( this ).closest( '.nstm-form-row' );

			row.prop( 'hidden', true );
			table
				.find( '[aria-controls="' + row.attr( 'id' ) + '"]' )
				.attr( 'aria-expanded', 'false' )
				.trigger( 'focus' );
		} );

		table.on( 'change', '.nstm-scope-choice', function () {
			var form = formFor( $( this ).closest( '.nstm-form-row' ) );

			if ( 'some' === $( this ).val() ) {
				loadPicker( form );
			} else {
				form.picker.prop( 'hidden', true );
			}

			refreshCount( form );
		} );

		// Ticking a parent ticks everything under it, and unticking it clears
		// them again, so a branch is taken or left as a whole unless somebody
		// says otherwise item by item.
		table.on( 'change', '.nstm-picker-list input[type="checkbox"]', function () {
			var form = formFor( $( this ).closest( '.nstm-form-row' ) );
			var rows = rowsOf( form );
			var index = parseInt( $( this ).attr( 'data-row' ), 10 );
			var checked = this.checked;

			if ( ! isNaN( index ) && rows[ index ] ) {
				$.each( bulk.descendantsOf( rows, index ), function ( _, position ) {
					rows[ position ].box.prop( 'checked', checked );
				} );
			}

			refreshCount( form );
		} );

		table.on( 'click', '.nstm-all, .nstm-none', function () {
			var button = $( this );
			var form = formFor( button.closest( '.nstm-form-row' ) );

			form.list
				.find( 'input[type="checkbox"]' )
				.prop( 'checked', button.hasClass( 'nstm-all' ) );
			refreshCount( form );
		} );

		// A finished row is left locked so the same name cannot be sent twice.
		// Typing a different one is what makes it usable again.
		table.on( 'input', '.nstm-name', function () {
			if ( ! running ) {
				$( this ).closest( '.nstm-form' ).find( '.nstm-start' ).prop( 'disabled', false );
			}
		} );

		// Enter in the name field starts the copy rather than doing nothing.
		table.on( 'keydown', '.nstm-name', function ( event ) {
			if ( 13 === event.which ) {
				event.preventDefault();
				$( this ).closest( '.nstm-form' ).find( '.nstm-start' ).trigger( 'click' );
			}
		} );

		table.on( 'click', '.nstm-start', function () {
			if ( ! running ) {
				duplicate( formFor( $( this ).closest( '.nstm-form-row' ) ) );
			}
		} );

		table.on( 'click', '.nstm-delete', function () {
			if ( ! running ) {
				remove( formFor( $( this ).closest( '.nstm-form-row' ) ) );
			}
		} );

		$( window ).on( 'beforeunload', function ( event ) {
			if ( ! running ) {
				return;
			}

			event.preventDefault();

			if ( event.originalEvent ) {
				event.originalEvent.returnValue = settings.i18n.leaving;
			}

			return settings.i18n.leaving;
		} );
	} );
}( jQuery, window.nstmBulk, window.nstmDuplicate ) );
