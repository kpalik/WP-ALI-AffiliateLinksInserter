/**
 * Admin JS for Affiliate Links Inserter.
 */
jQuery( function ( $ ) {
    'use strict';

    var ajaxUrl      = aliAdmin.ajaxUrl;
    var nonce        = aliAdmin.nonce;
    var confirmMsg   = aliAdmin.confirmDelete;

    // ── Delete link ────────────────────────────────────────────────────────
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
                $row.fadeOut( 300, function () { $( this ).remove(); } );
            } else {
                alert( 'Error deleting link.' );
            }
        } ).fail( function () {
            alert( 'Request failed.' );
        } );
    } );

    // ── Toggle stats detail row ────────────────────────────────────────────
    $( document ).on( 'click', '.ali-toggle-detail', function ( e ) {
        e.preventDefault();
        var target = $( this ).attr( 'href' );
        $( target ).toggle();
    } );
} );
