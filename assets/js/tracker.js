/**
 * Front-end click tracker for Affiliate Links Inserter.
 * Intercepts clicks on [data-ali-id] anchors and fires an AJAX request
 * before following the link, so the click is logged without blocking navigation.
 */
( function () {
    'use strict';

    if ( ! window.aliTracker ) {
        return;
    }

    var ajaxUrl = aliTracker.ajaxUrl;
    var nonce   = aliTracker.nonce;
    var postId  = 0;

    // WP sets wpPostId via wp_add_inline_script; fall back gracefully.
    if ( typeof wpPostId !== 'undefined' ) {
        postId = wpPostId;
    } else {
        // Try to read from <body> data attribute added by some themes.
        var bodyId = document.body && document.body.dataset.postId;
        if ( bodyId ) {
            postId = parseInt( bodyId, 10 ) || 0;
        }
    }

    function trackClick( linkId, callback ) {
        var xhr = new XMLHttpRequest();
        xhr.open( 'POST', ajaxUrl, true );
        xhr.setRequestHeader( 'Content-Type', 'application/x-www-form-urlencoded' );
        xhr.onreadystatechange = function () {
            if ( xhr.readyState === XMLHttpRequest.DONE ) {
                callback();
            }
        };
        xhr.onerror = callback; // Don't block navigation on error.
        xhr.send(
            'action=ali_track_click' +
            '&nonce='   + encodeURIComponent( nonce ) +
            '&link_id=' + encodeURIComponent( linkId ) +
            '&post_id=' + encodeURIComponent( postId )
        );
    }

    document.addEventListener( 'click', function ( e ) {
        var el = e.target;

        // Walk up to find the anchor in case the click was on a child element.
        while ( el && el.tagName !== 'A' ) {
            el = el.parentElement;
        }

        if ( ! el || ! el.dataset.aliId ) {
            return;
        }

        var linkId = el.dataset.aliId;
        var href   = el.href;

        // Only intercept real navigation (not javascript: or # links).
        if ( ! href || href.indexOf( 'javascript:' ) === 0 ) {
            return;
        }

        // If opening in same tab, delay navigation until XHR sent.
        if ( el.target === '_blank' || el.target === '_self' ) {
            // For new tabs, navigation is already happening; just send async.
            trackClick( linkId, function () {} );
        } else {
            e.preventDefault();
            trackClick( linkId, function () {
                window.location.href = href;
            } );
        }
    } );
}() );
