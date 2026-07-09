/**
 * Admin JS for Affiliate Links Inserter.
 */
jQuery( function ( $ ) {
    'use strict';

    var ajaxUrl      = aliAdmin.ajaxUrl;
    var nonce        = aliAdmin.nonce;
    var confirmMsg   = aliAdmin.confirmDelete;
    var confirmBulk  = aliAdmin.confirmBulkDelete;

    // ── Delete single link ─────────────────────────────────────────────────
    $( document ).on( 'click', '.ali-delete-link', function ( e ) {
        e.preventDefault();

        if ( ! window.confirm( confirmMsg ) ) {
            return;
        }

        var $btn = $( this );
        var id   = $btn.data( 'id' );
        var $row = $btn.closest( 'tr' );

        $.post( ajaxUrl, {
            action:  'ali_delete_link',
            nonce:   nonce,
            id:      id,
        } ).done( function ( response ) {
            if ( response.success ) {
                $row.fadeOut( 300, function () {
                    $( this ).remove();
                    aliUpdateBulkBar();
                } );
            } else {
                alert( 'Error deleting link.' );
            }
        } ).fail( function () {
            alert( 'Request failed.' );
        } );
    } );

    // ── Checkboxes ─────────────────────────────────────────────────────────
    $( document ).on( 'change', '#ali-select-all', function () {
        $( '.ali-row-check' ).prop( 'checked', this.checked );
        aliUpdateBulkBar();
    } );

    $( document ).on( 'change', '.ali-row-check', function () {
        var total    = $( '.ali-row-check' ).length;
        var checked  = $( '.ali-row-check:checked' ).length;
        $( '#ali-select-all' ).prop( 'indeterminate', checked > 0 && checked < total )
                               .prop( 'checked', checked === total );
        aliUpdateBulkBar();
    } );

    function aliUpdateBulkBar() {
        var checked = $( '.ali-row-check:checked' ).length;
        $( '#ali-bulk-delete' ).prop( 'disabled', checked === 0 );
        $( '#ali-bulk-count' ).text( checked > 0 ? checked + ' ' + aliAdmin.selectedText : '' );
    }

    // ── Bulk delete ────────────────────────────────────────────────────────
    $( document ).on( 'click', '#ali-bulk-delete', function () {
        var ids = $( '.ali-row-check:checked' ).map( function () {
            return $( this ).val();
        } ).get();

        if ( ! ids.length ) {
            return;
        }

        if ( ! window.confirm( confirmBulk.replace( '%d', ids.length ) ) ) {
            return;
        }

        var $btn = $( this ).prop( 'disabled', true );

        $.post( ajaxUrl, {
            action: 'ali_bulk_delete_links',
            nonce:  nonce,
            ids:    ids,
        } ).done( function ( response ) {
            if ( response.success ) {
                $.each( ids, function ( i, id ) {
                    $( 'tr[data-id="' + id + '"]' ).fadeOut( 200, function () { $( this ).remove(); } );
                } );
                // Deselect all-checkbox and update bar after animations settle.
                setTimeout( function () {
                    $( '#ali-select-all' ).prop( 'checked', false ).prop( 'indeterminate', false );
                    aliUpdateBulkBar();
                }, 300 );
            } else {
                alert( 'Error during bulk delete.' );
                $btn.prop( 'disabled', false );
            }
        } ).fail( function () {
            alert( 'Request failed.' );
            $btn.prop( 'disabled', false );
        } );
    } );

    // ── Toggle stats detail row ────────────────────────────────────────────
    $( document ).on( 'click', '.ali-toggle-detail', function ( e ) {
        e.preventDefault();
        var target = $( this ).attr( 'href' );
        $( target ).toggle();
    } );
} );
