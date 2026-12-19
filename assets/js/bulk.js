/**
 * The parts of a bulk operation that both screens need.
 *
 * Duplicating and deleting are driven the same way: one request starts the job,
 * then the browser asks for more until the server reports it finished. How much
 * each request gets through is the server's decision. Keeping that loop here
 * rather than in each screen is what lets the Duplicate Menu screen and the
 * menu editor behave identically without either owning the other.
 *
 * @package MenuWeave
 */

window.nstmBulk = ( function ( $ ) {
	'use strict';

	/**
	 * Fills the numbered placeholders in a translated string.
	 *
	 * @param {string} template String containing %1$s style placeholders.
	 * @param {Array}  values   Values to substitute, in order.
	 * @return {string} The filled string.
	 */
	function format( template, values ) {
		var next = 0;

		// Both forms occur: numbered (%1$s) where a string has several values,
		// and plain (%s) where it has one. Plain ones are filled in order.
		return String( template ).replace( /%(?:(\d+)\$)?s/g, function ( match, position ) {
			var value = values[ position ? parseInt( position, 10 ) - 1 : next++ ];

			return 'undefined' === typeof value ? match : value;
		} );
	}

	/**
	 * Sends one request to the plugin's endpoints.
	 *
	 * @param {Object} settings Localised settings for the screen.
	 * @param {string} action   Endpoint to call.
	 * @param {Object} data     Fields to send alongside the nonce.
	 * @return {jQuery.Deferred} The request.
	 */
	function post( settings, action, data ) {
		return $.post(
			settings.ajaxUrl,
			$.extend( { action: action, nonce: settings.nonce }, data )
		);
	}

	/**
	 * Reads the message out of a reply, whatever shape it came back in.
	 *
	 * A request killed by the server does not answer in the plugin's shape at
	 * all, so there is not always a message to find.
	 *
	 * @param {Object} response The reply.
	 * @return {string} The message, or an empty string.
	 */
	function messageIn( response ) {
		return response && response.data && response.data.message ? response.data.message : '';
	}

	/**
	 * Runs a job to its end, asking for more until the server says it is done.
	 *
	 * @param {Object} job              What to run.
	 * @param {Object} job.settings     Localised settings for the screen.
	 * @param {string} job.startAction  Endpoint that starts the job.
	 * @param {string} job.stepAction   Endpoint that continues it.
	 * @param {Object} job.startData    Fields the start endpoint needs.
	 * @param {string} job.countKey     Field in each reply holding the progress.
	 * @param {Object} [job.stepData]   Extra fields to send with every step.
	 * @param {Function} [job.onReady]  Called with the start reply and a
	 *                                  callback that continues. When given,
	 *                                  nothing proceeds until it is called, so
	 *                                  an operation can be looked at before it
	 *                                  is allowed to happen.
	 * @param {Function} job.onProgress Called with how far along and the total.
	 * @param {Function} job.onDone     Called with the final payload.
	 * @param {Function} job.onFail     Called with a message, or an empty string.
	 * @return {void}
	 */
	function run( job ) {
		function step( id ) {
			post( job.settings, job.stepAction, $.extend( { job: id }, job.stepData || {} ) )
				.done( function ( response ) {
					if ( ! response || ! response.success ) {
						job.onFail( messageIn( response ) );
						return;
					}

					if ( response.data.done ) {
						job.onDone( response.data );
						return;
					}

					job.onProgress( response.data[ job.countKey ], response.data.total );
					step( id );
				} )
				.fail( function () {
					job.onFail( '' );
				} );
		}

		post( job.settings, job.startAction, job.startData )
			.done( function ( response ) {
				if ( ! response || ! response.success ) {
					job.onFail( messageIn( response ) );
					return;
				}

				if ( response.data.done ) {
					job.onDone( response.data );
					return;
				}

				var proceed = function () {
					job.onProgress( 0, response.data.total );
					step( response.data.job );
				};

				if ( job.onReady ) {
					job.onReady( response.data, proceed );
					return;
				}

				proceed();
			} )
			.fail( function () {
				job.onFail( '' );
			} );
	}

	/**
	 * Returns the positions of everything nested under the given one.
	 *
	 * Both screens list items in display order with a depth on each, so an
	 * item's descendants are the entries that follow it until the depth comes
	 * back to its own level or above. This is what makes ticking a parent tick
	 * its children, and it is the same rule whether the depths came from the
	 * server or were read off the menu editor's markup.
	 *
	 * @param {Array}  rows  Entries in display order, each with a depth.
	 * @param {number} index Position of the entry to look under.
	 * @return {Array} Positions of the descendants, in order.
	 */
	function descendantsOf( rows, index ) {
		var depth = rows[ index ].depth;
		var found = [];
		var i;

		for ( i = index + 1; i < rows.length; i++ ) {
			if ( rows[ i ].depth <= depth ) {
				break;
			}

			found.push( i );
		}

		return found;
	}

	/**
	 * Builds the block that shows what a deletion resolved to.
	 *
	 * The server works out which items a selection actually comes to, reading
	 * the menu as it is stored, and names them here before any of them is
	 * touched. A selection that picked up more than was meant is a thing you
	 * can see in a list; it is not a thing you can see in a number.
	 *
	 * @param {Object}   settings Localised settings for the screen.
	 * @param {Object}   data     The start reply, with its preview and total.
	 * @param {Function} onYes    Called when the deletion is allowed to run.
	 * @param {Function} onNo     Called when it is called off.
	 * @return {jQuery} The block, ready to append.
	 */
	function confirmBlock( settings, data, onYes, onNo ) {
		var total = data.total || 0;
		var named = data.preview || [];
		var block = $( '<div/>', { 'class': 'nstm-confirm' } );
		var items = $( '<ul/>', { 'class': 'nstm-confirm-list' } );

		$.each( named, function ( _, item ) {
			items.append( $( '<li/>', { text: item.title } ) );
		} );

		block.append(
			$( '<p/>', {
				'class': 'nstm-confirm-head',
				text: format( settings.i18n.confirmHead, [ total ] )
			} ),
			items
		);

		if ( total > named.length ) {
			block.append(
				$( '<p/>', {
					'class': 'nstm-confirm-more',
					text: format( settings.i18n.confirmMore, [ total - named.length ] )
				} )
			);
		}

		block.append(
			$( '<p/>' ).append(
				$( '<button/>', {
					type: 'button',
					'class': 'button button-primary nstm-confirm-yes',
					text: format( settings.i18n.confirmYes, [ total ] )
				} ).on( 'click', function () {
					block.remove();
					onYes();
				} ),
				$( '<button/>', {
					type: 'button',
					'class': 'button-link nstm-confirm-no',
					text: settings.i18n.confirmNo
				} ).on( 'click', function () {
					block.remove();
					onNo();
				} )
			)
		);

		return block;
	}

	return {
		format: format,
		post: post,
		run: run,
		confirmBlock: confirmBlock,
		descendantsOf: descendantsOf
	};
}( jQuery ) );
