/**
 * Shows the Persian Calendar plugin's date picker in the block editor's
 * date panel. The plugin hides WordPress's own picker with CSS but only
 * recognises the older panel markup, so on current WordPress versions the
 * panel opens empty. Panels the plugin does recognise are left alone.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.data || ! window.PersianCalendar ) {
		return;
	}

	function pad2( value ) {
		return String( value ).padStart( 2, '0' );
	}

	/**
	 * Adds the Persian picker after one of WordPress's hidden ones.
	 *
	 * @param {Element} picker The native picker element.
	 */
	function addPersianPicker( picker ) {
		var isPostDate = picker.closest( '[class*="dataforms-layouts"]' );
		var pluginHandlesIt = picker.closest( '.block-editor-publish-date-time-picker' );
		if ( ! isPostDate || pluginHandlesIt || picker.dataset.sholaJalali ) {
			return;
		}
		picker.dataset.sholaJalali = 'true';

		var container = document.createElement( 'div' );
		container.className = 'persian-calendar-container';
		picker.after( container );

		// The editor stores the site's own clock time, with no timezone.
		var saved = wp.data.select( 'core/editor' ).getEditedPostAttribute( 'date' );

		new window.PersianCalendar( container, {
			selectedDate: saved ? new Date( saved ) : new Date(),
			showTime: true,
			showCloseButton: false,
			onDateSelect: function ( picked ) {
				var day = picked.gregorian;
				var date = [ day.year, pad2( day.month ), pad2( day.day ) ].join( '-' );
				var time = [ pad2( picked.time.hour ), pad2( picked.time.minute ), '00' ].join( ':' );
				wp.data.dispatch( 'core/editor' ).editPost( { date: date + 'T' + time } );
			}
		} );
	}

	function scan() {
		document.querySelectorAll( '.components-datetime' ).forEach( addPersianPicker );
	}

	new MutationObserver( scan ).observe( document.body, { childList: true, subtree: true } );
	scan();
} )( window.wp );
