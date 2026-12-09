/**
 * Manoush Review Cards: slider controls (arrows, dots, autoplay).
 * Only acts on .mrc--slider; grid mode is pure CSS.
 */
( function () {
    'use strict';

    var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

    function init( root ) {
        if ( ! root || root.getAttribute( 'data-mrc-init' ) || ! root.classList.contains( 'mrc--slider' ) ) {
            return;
        }
        root.setAttribute( 'data-mrc-init', '1' );

        var track = root.querySelector( '.mrc__track' );
        var cards = track ? track.querySelectorAll( '.mrc__card' ) : [];
        if ( ! cards.length ) {
            return;
        }

        var wantArrows = root.getAttribute( 'data-arrows' ) === '1';
        var wantDots = root.getAttribute( 'data-dots' ) === '1';
        var autoplay = root.getAttribute( 'data-autoplay' ) === '1' && ! reduceMotion;
        // Optional settings (the Approved Order Reviews widget sets them; without them nothing changes).
        var speed = parseInt( root.getAttribute( 'data-speed' ), 10 ) || 5000;
        var pauseOnHover = root.getAttribute( 'data-pause' ) !== '0';
        var loop = root.getAttribute( 'data-loop' ) === '1';
        var timer = null;
        var prev, next, dotsWrap, dots = [];

        function cols() {
            var v = parseInt( getComputedStyle( root ).getPropertyValue( '--mrc-cols' ), 10 );
            return v > 0 ? v : 1;
        }

        function step() {
            var gap = parseFloat( getComputedStyle( track ).columnGap ) || 0;
            return cards[ 0 ].getBoundingClientRect().width + gap;
        }

        function pages() {
            return Math.max( 1, cards.length - cols() + 1 );
        }

        function current() {
            return Math.min( pages() - 1, Math.round( track.scrollLeft / step() ) );
        }

        function go( i ) {
            i = Math.max( 0, Math.min( pages() - 1, i ) );
            track.scrollTo( { left: i * step(), behavior: reduceMotion ? 'auto' : 'smooth' } );
        }

        function update() {
            var c = current();
            if ( prev ) {
                prev.disabled = ! loop && c <= 0;
                next.disabled = ! loop && c >= pages() - 1;
            }
            dots.forEach( function ( d, i ) {
                d.classList.toggle( 'is-active', i === c );
            } );
        }

        function buildDots() {
            if ( ! dotsWrap ) {
                return;
            }
            dotsWrap.innerHTML = '';
            dots = [];
            for ( var i = 0; i < pages(); i++ ) {
                var b = document.createElement( 'button' );
                b.type = 'button';
                b.className = 'mrc__dot';
                b.setAttribute( 'aria-label', 'Go to review ' + ( i + 1 ) );
                ( function ( n ) {
                    b.addEventListener( 'click', function () { go( n ); } );
                } )( i );
                dotsWrap.appendChild( b );
                dots.push( b );
            }
            dotsWrap.style.display = dots.length > 1 ? '' : 'none';
        }

        if ( wantArrows || wantDots ) {
            var nav = document.createElement( 'div' );
            nav.className = 'mrc__nav';
            if ( wantArrows ) {
                prev = document.createElement( 'button' );
                prev.type = 'button';
                prev.className = 'mrc__arrow mrc__arrow--prev';
                prev.setAttribute( 'aria-label', 'Previous review' );
                // Server-rendered icon markup (Elementor icon picker), else a plain chevron.
                prev.innerHTML = root.getAttribute( 'data-prev-icon' ) || '&#8249;';
                prev.addEventListener( 'click', function () {
                    var c = current();
                    go( loop && c <= 0 ? pages() - 1 : c - 1 );
                } );
                nav.appendChild( prev );
            }
            if ( wantDots ) {
                dotsWrap = document.createElement( 'div' );
                dotsWrap.className = 'mrc__dots';
                nav.appendChild( dotsWrap );
            }
            if ( wantArrows ) {
                next = document.createElement( 'button' );
                next.type = 'button';
                next.className = 'mrc__arrow mrc__arrow--next';
                next.setAttribute( 'aria-label', 'Next review' );
                next.innerHTML = root.getAttribute( 'data-next-icon' ) || '&#8250;';
                next.addEventListener( 'click', function () {
                    var c = current();
                    go( loop && c >= pages() - 1 ? 0 : c + 1 );
                } );
                nav.appendChild( next );
            }
            root.appendChild( nav );
        }

        buildDots();
        update();

        var raf = null;
        track.addEventListener( 'scroll', function () {
            if ( raf ) {
                return;
            }
            raf = window.requestAnimationFrame( function () {
                raf = null;
                update();
            } );
        }, { passive: true } );

        window.addEventListener( 'resize', function () {
            buildDots();
            update();
        } );

        if ( autoplay ) {
            var stop = function () { if ( timer ) { clearInterval( timer ); timer = null; } };
            var start = function () {
                stop();
                timer = setInterval( function () {
                    go( current() >= pages() - 1 ? 0 : current() + 1 );
                }, speed );
            };
            // Keyboard focus always pauses it; the mouse only when "Pause on hover" is on.
            if ( pauseOnHover ) {
                root.addEventListener( 'mouseenter', stop );
                root.addEventListener( 'mouseleave', start );
            }
            root.addEventListener( 'focusin', stop );
            root.addEventListener( 'focusout', start );
            start();
        }
    }

    function initAll() {
        document.querySelectorAll( '.mrc--slider' ).forEach( init );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', initAll );
    } else {
        initAll();
    }

    // Elementor editor: re-run when the widget is (re)rendered.
    window.addEventListener( 'elementor/frontend/init', function () {
        if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
            // Both widgets share this slider: the static cards and the approved order reviews.
            [ 'manoush-review-cards', 'manoush-order-reviews' ].forEach( function ( widget ) {
                window.elementorFrontend.hooks.addAction( 'frontend/element_ready/' + widget + '.default', function ( $scope ) {
                    var el = $scope && $scope[ 0 ] ? $scope[ 0 ].querySelector( '.mrc' ) : null;
                    init( el );
                } );
            } );
        }
    } );
} )();
