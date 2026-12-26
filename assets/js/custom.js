/* global wc_advance_payment_params */
jQuery( function ( $ ) {
	var params = window.wc_advance_payment_params;
	var checked = false;
	var request = null;

	if ( ! params ) {
		return;
	}

	function clearSummary() {
		$( '#order_review .accodps-summary-row' ).remove();
		var $label = $( '#order_review .order-total th' );
		if ( $label.data( 'accodpsLabel' ) ) {
			$label.text( $label.data( 'accodpsLabel' ) );
		}
	}

	function row( cls, label, html ) {
		return $( '<tr class="accodps-summary-row ' + cls + '"><th></th><td></td></tr>' )
			.find( 'th' ).text( label ).end()
			.find( 'td' ).html( html ).end();
	}

	// Amounts come from the server, calculated and formatted exactly as the order will be.
	function applySummary() {
		if ( request ) {
			request.abort();
		}
		if ( ! checked ) {
			clearSummary();
			return;
		}
		request = $.post( params.ajax_url, { action: 'get_order_total', nonce: params.nonce } )
			.done( function ( response ) {
				if ( ! response || ! response.success || ! checked ) {
					return;
				}
				var data = response.data;
				var $totalRow = $( '#order_review .order-total' ).first();
				var $label = $totalRow.find( 'th' );

				clearSummary();
				if ( ! $label.data( 'accodpsLabel' ) ) {
					$label.data( 'accodpsLabel', $label.text() );
				}
				$totalRow.before( row( 'accodps-order-total', params.i18n.order_total, data.total ) );
				$totalRow.before( row( 'accodps-due', params.i18n.due, data.remaining ) );
				$label.text( params.i18n.pay_now );
				$totalRow.find( 'td' ).html( '<strong>' + data.advance + '</strong>' );
			} );
	}

	// Delegated: the checkbox is re-rendered every time the checkout refreshes.
	$( document.body ).on( 'change', '#advance_payment_checkbox', function () {
		checked = $( this ).is( ':checked' );
		applySummary();
	} );

	// After a refresh the totals are re-rendered: keep the box ticked and the summary in place.
	$( document.body ).on( 'updated_checkout', function () {
		var $box = $( '#advance_payment_checkbox' );
		if ( ! $box.length ) {
			checked = false;
			return;
		}
		if ( checked ) {
			$box.prop( 'checked', true );
		}
		checked = $box.is( ':checked' );
		applySummary();
	} );
} );
