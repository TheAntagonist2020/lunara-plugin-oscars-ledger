/**
 * Ledger Motion (2.8.8): plays the Nomination Ring and the Career Arc.
 *
 * The server renders the finished picture. This script hides it (.is-armed)
 * and, when the section is a third into view, plays it back once
 * (.is-playing): the CSS carries the choreography, the script only counts
 * the tally up in step. Nothing plays under prefers-reduced-motion (the phone
 * caption still works), and a section already on screen at load plays immediately.
 */
( function () {
    'use strict';
    if (window.LunaraLedgerMotion) { window.LunaraLedgerMotion.mount(document); return; }
    var instances = new Map();
    function create(section) {
        var disposed = false, timers = new Set(), frames = new Set(), removers = [], boxes = [], observer = null;
        function listen(target, type, callback, options) {
            target.addEventListener(type, callback, options);
            removers.push(function () { target.removeEventListener(type, callback, options); });
        }
        function frame(callback) {
            var id = window.requestAnimationFrame(function (at) { frames.delete(id); if (!disposed) { callback(at); } });
            frames.add(id); return id;
        }
        function later(callback, delay) {
            var id = window.setTimeout(function () { timers.delete(id); if (!disposed) { callback(); } }, delay);
            timers.add(id); return id;
        }
        function cleanup() {
            disposed = true;
            if (observer) { observer.disconnect(); }
            timers.forEach(window.clearTimeout); frames.forEach(window.cancelAnimationFrame);
            removers.forEach(function (remove) { remove(); });
            boxes.forEach(function (box) { box.remove(); });
            section.classList.remove('is-armed', 'is-playing');
            section.querySelectorAll('.is-selected').forEach(function (link) { link.classList.remove('is-selected'); });
            section.querySelectorAll('[data-aat-count]').forEach(function (el) { el.textContent = el.getAttribute('data-aat-count'); });
        }
	var still = !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	var phone = window.matchMedia ? window.matchMedia( '(max-width: 640px)' ) : null;

	function countUp( el, from, to, delay, duration ) {
		if ( to <= from ) {
			el.textContent = String( to );
			return;
		}
		el.textContent = String( from );
		var start = 0;
		var step = function ( now ) {
			if ( ! start ) {
				start = now;
			}
			var p = Math.min( 1, ( now - start ) / duration );
			el.textContent = String( Math.round( from + ( to - from ) * p ) );
			if ( p < 1 ) {
				frame( step );
			}
		};
		later( function () {
			frame( step );
		}, delay );
	}

	/**
	 * On a narrow screen the arc scrolls inside its frame. While it plays, the
	 * frame pans with the career, first nomination to last; any touch, wheel or
	 * key hands control straight back to the reader. The right edge fades while
	 * there is more to see.
	 */
	function edge( stage ) {
		var more = stage.scrollLeft + stage.clientWidth < stage.scrollWidth - 4;
		stage.classList.toggle( 'has-more', more );
	}

	function pan( stage ) {
		if ( ! stage || stage.scrollWidth <= stage.clientWidth + 4 ) {
			return;
		}
		var stopped = false;
		var stop = function () { stopped = true; };
		[ 'pointerdown', 'wheel', 'touchstart', 'keydown' ].forEach( function ( type ) {
			listen( stage, type, stop, { passive: true, once: true } );
		} );
		var max = stage.scrollWidth - stage.clientWidth;
		var start = 0;
		var duration = 1700;
		var step = function ( now ) {
			if ( stopped ) {
				return;
			}
			if ( ! start ) {
				start = now;
			}
			var p = Math.min( 1, ( now - start ) / duration );
			var eased = p < 0.5 ? 2 * p * p : 1 - Math.pow( -2 * p + 2, 2 ) / 2;
			stage.scrollLeft = max * eased;
			if ( p < 1 ) {
				frame( step );
			}
		};
		later( function () {
			frame( step );
		}, 250 );
	}

	function play( section ) {
		var ignite = parseFloat( getComputedStyle( section ).getPropertyValue( '--ignite' ) ) || 2;
		var isRing = section.classList.contains( 'aat-ledger-motion--ring' );
		var spokes = section.querySelectorAll( '.aat-motion-spoke' ).length;
		var wins = section.querySelectorAll( '.aat-motion-spoke.is-win' ).length;
		var winStep = ( parseFloat( getComputedStyle( section ).getPropertyValue( '--wstep' ) ) || ( isRing ? 0.26 : 0.22 ) ) * 1000;

		// Two frames: commit the armed state, then let the transitions run.
		frame( function () {
			frame( function () {
				section.classList.add( 'is-playing' );
			} );
		} );

		if ( ! isRing ) {
			pan( section.querySelector( '.aat-motion-stage' ) );
		}

		section.querySelectorAll( '[data-aat-count]' ).forEach( function ( el ) {
			var to = parseInt( el.getAttribute( 'data-aat-count' ), 10 ) || 0;
			if ( 'ignite' === el.getAttribute( 'data-aat-count-phase' ) ) {
				countUp( el, 0, to, ignite * 1000, Math.max( 1, wins ) * winStep );
			} else {
				countUp( el, 0, to, 350, isRing ? spokes * 90 + 300 : 1500 );
			}
		} );
	}

	/**
	 * 2.8.11: phones hide the labels, so a dot alone says nothing. There the
	 * first tap on a dot names it in a caption under the drawing, with a link
	 * into its race; a second tap on the same dot (or the link) opens the race.
	 * Wider screens keep their labels and one-click links.
	 */
	function caption( section ) {
		if ( ! section.querySelector( '.aat-motion-link' ) ) {
			return;
		}
		var isRing = section.classList.contains( 'aat-ledger-motion--ring' );
		var box = document.createElement( 'div' );
		box.className = 'aat-motion-caption';
		box.setAttribute( 'role', 'status' );
		box.setAttribute( 'aria-live', 'polite' );
		var title = document.createElement( 'span' );
		title.className = 'aat-motion-caption-title';
		title.textContent = isRing ? 'Tap any dot to see the award.' : 'Tap any dot to see the nomination.';
		var meta = document.createElement( 'span' );
		meta.className = 'aat-motion-caption-meta';
		var go = document.createElement( 'a' );
		go.className = 'aat-motion-caption-go';
		go.textContent = 'Open the race \u2192';
		go.hidden = true;
		box.appendChild( title );
		box.appendChild( meta );
		box.appendChild( go );
		var stage = section.querySelector( '.aat-motion-stage' );
		if ( ! stage ) { return; }
		stage.parentNode.insertBefore( box, stage.nextSibling );
		boxes.push( box );

		var current = null;
		listen( section, 'click', function ( event ) {
			var link = event.target.closest ? event.target.closest( '.aat-motion-link' ) : null;
			if ( ! link || ! phone || ! phone.matches || link === current ) {
				return; // Desktop, or the second tap: follow the link.
			}
			event.preventDefault();
			if ( current ) {
				current.classList.remove( 'is-selected' );
			}
			current = link;
			link.classList.add( 'is-selected' );
			box.classList.add( 'has-pick' );
			box.classList.toggle( 'is-win', !! link.closest( '.is-win' ) );
			title.textContent = link.getAttribute( 'data-aat-cap' ) || '';
			meta.textContent = link.getAttribute( 'data-aat-cap-meta' ) || '';
			go.href = link.getAttribute( 'href' ) || link.getAttribute( 'xlink:href' ) || '';
			go.hidden = ! go.href;
		} );
	}


        caption(section);
        if (still || !('IntersectionObserver' in window)) { return cleanup; }
        observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!disposed && entry.isIntersecting) { observer.unobserve(entry.target); play(entry.target); }
            });
        }, {threshold:0.3});
        var stage = section.querySelector('.aat-motion-stage');
        if (stage && section.classList.contains('aat-ledger-motion--arc')) {
            edge(stage);
            listen(stage, 'scroll', function () { edge(stage); }, {passive:true});
            listen(window, 'resize', function () { edge(stage); });
        }
        section.classList.add('is-armed');
        section.querySelectorAll('[data-aat-count]').forEach(function (el) { el.textContent = '0'; });
        observer.observe(section);
        return cleanup;
    }
    var connectionInstances = new Map();
    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text !== undefined && text !== null) { node.textContent = String(text); }
        return node;
    }
    function buildConnectionsCard(titleText, subtitleText, rows, mode) {
        var card = el('article', 'aat-connections-card');
        card.appendChild(el('h3', 'aat-connections-card-title', titleText));
        if (subtitleText) { card.appendChild(el('p', 'aat-connections-card-sub', subtitleText)); }
        var list = el('ul', 'aat-connections-list');
        rows.forEach(function (item) {
            var li = el('li', 'aat-connection-row');
            var info = el('div', 'aat-connection-info');
            var displayName = item.name || item.label || item.id;
            if (item.url) {
                var link = el('a', 'aat-connection-name', displayName);
                link.href = item.url;
                info.appendChild(link);
            } else {
                info.appendChild(el('span', 'aat-connection-name', displayName));
            }
            var metaParts = [];
            if (mode === 'rivals') {
                var mCount = Number(item.matchups || 0);
                metaParts.push(mCount + ' direct ' + (mCount === 1 ? 'race' : 'races'));
                if (item.sample_category) { metaParts.push(item.sample_category); }
            } else {
                var sCount = Number(item.shared_films || item.shared_nominations || 0);
                var sLabel = item.shared_films ? (sCount === 1 ? 'shared film' : 'shared films') : (sCount === 1 ? 'nomination' : 'nominations');
                metaParts.push(sCount + ' ' + sLabel);
                var winCount = Number(item.shared_wins || item.career_wins || item.wins || 0);
                if (item.won_for_film) {
                    metaParts.push('Won for this film');
                } else if (winCount > 0) {
                    metaParts.push(winCount + ' win' + (winCount === 1 ? '' : 's'));
                }
            }
            info.appendChild(el('span', 'aat-connection-meta', metaParts.join(' · ')));
            li.appendChild(info);

            var actions = el('div', 'aat-connection-actions');
            if (mode === 'rivals') {
                var beat = Number(item.beat_them || 0);
                var lost = Number(item.lost_to_them || 0);
                var recText = beat || lost ? ('Beat ' + beat + ' · Lost ' + lost) : 'Head-to-head';
                actions.appendChild(el('span', 'aat-connection-record' + (beat > lost ? ' is-ahead' : ''), recText));
            }
            if (item.compare_url) {
                var duel = el('a', 'aat-connection-duel-btn', 'Duel \u2192');
                duel.href = item.compare_url;
                actions.appendChild(duel);
            } else if (item.url) {
                var open = el('a', 'aat-connection-duel-btn', 'Dossier \u2192');
                open.href = item.url;
                actions.appendChild(open);
            }
            li.appendChild(actions);
            list.appendChild(li);
        });
        card.appendChild(list);
        return card;
    }
    function mountConnection(section) {
        var endpoint = section.getAttribute('data-aat-connections-endpoint');
        if (!endpoint || typeof window.fetch !== 'function') { return function () {}; }
        var controller = typeof window.AbortController === 'function' ? new AbortController() : null;
        var disposed = false;
        window.fetch(endpoint, { credentials: 'omit', signal: controller ? controller.signal : undefined })
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(function (data) {
                if (disposed || !data) { return; }
                var rivals = Array.isArray(data.rivals) ? data.rivals : [];
                var collabs = Array.isArray(data.collaborators) ? data.collaborators : [];
                if (!rivals.length && !collabs.length) { return; }
                while (section.firstChild) { section.removeChild(section.firstChild); }
                var head = el('div', 'aat-section-head');
                head.appendChild(el('h2', 'aat-section-title', 'Oscar Rivals & Collaborators'));
                head.appendChild(el('p', 'aat-section-description', 'Direct Academy Awards category matchups and recurring Oscar partnerships from the Lunara Film ledger.'));
                section.appendChild(head);
                var grid = el('div', 'aat-connections-grid');
                if (rivals.length) {
                    grid.appendChild(buildConnectionsCard('Head-to-Head Category Rivals', 'Matched in the same ceremony and category', rivals, 'rivals'));
                }
                if (collabs.length) {
                    var isTitle = section.getAttribute('data-aat-connections-kind') === 'title';
                    grid.appendChild(buildConnectionsCard(
                        isTitle ? 'Oscar-Decorated Alumni' : 'Frequent Oscar Collaborators',
                        isTitle ? 'Academy-recognized talent credited on this film' : 'People and studios sharing nominated films',
                        collabs,
                        'collaborators'
                    ));
                }
                section.appendChild(grid);
                section.hidden = false;
            })
            .catch(function () {});
        return function () {
            disposed = true;
            if (controller) { controller.abort(); }
            while (section.firstChild) { section.removeChild(section.firstChild); }
            section.hidden = true;
        };
    }
    function mount(scope) {
        scope = scope || document;
        var sections = Array.from(scope.querySelectorAll('[data-aat-motion]'));
        if (scope.matches && scope.matches('[data-aat-motion]')) { sections.unshift(scope); }
        sections.forEach(function (section) { if (!instances.has(section)) { instances.set(section, create(section)); } });
        var connSections = Array.from(scope.querySelectorAll('[data-aat-connections-id]'));
        if (scope.matches && scope.matches('[data-aat-connections-id]')) { connSections.unshift(scope); }
        connSections.forEach(function (section) { if (!connectionInstances.has(section)) { connectionInstances.set(section, mountConnection(section)); } });
    }
    function teardown(scope) {
        instances.forEach(function (cleanup, section) {
            if (!scope || scope === section || (scope.contains && scope.contains(section))) { cleanup(); instances.delete(section); }
        });
        connectionInstances.forEach(function (cleanup, section) {
            if (!scope || scope === section || (scope.contains && scope.contains(section))) { cleanup(); connectionInstances.delete(section); }
        });
    }
    window.LunaraLedgerMotion = {mount:mount,teardown:teardown};
    if (window.LunaraApp && typeof window.LunaraApp.register === 'function') {
        window.LunaraApp.register('ledger-motion', function (scope) { mount(scope); return function () { teardown(scope); }; });
    } else {
        window.addEventListener('lunara:page:mount', function (event) { mount(event.detail && event.detail.root); });
        window.addEventListener('lunara:page:teardown', function (event) { teardown(event.detail && event.detail.root); });
        if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { mount(document); }, {once:true}); }
        else { mount(document); }
    }
}() );
