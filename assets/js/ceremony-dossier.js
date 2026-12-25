/* Not for new pages. Only a ceremony page of 2.12.1 that a cache still holds after the deployment of 2.13.0 asks for this file. Delete it in the release after 2.13.0. */
(function () {
	'use strict';
	var KEY = 'LunaraCeremonyDossier';
	var RV = 'aat-dossier-reveal';
	var IV = 'aat-inview';
	var REVEAL_SELECTOR = '.aat-ceremony-dossier > :is(section:not(.aat-ceremony-dossier-hero),nav,div.aat-hub-section)';
	var observed = new Set();
	var bars = new Set();
	var io = null;
	var W = window;
	var D = document;

	if (W[KEY]) {
		W[KEY].mount(D);
		return;
	}

	function qs(root, sel) {
		return Array.prototype.slice.call((root || D).querySelectorAll(sel));
	}

	function low(val) {
		return String(val || '').toLowerCase();
	}

	function mountBar(barEl) {
		if (bars.has(barEl)) return;
		var scope = barEl.closest('.aat-ceremony-dossier') || D;
		var branchBtns = qs(barEl, '[data-ceremony-branch]');
		var winnersBtn = barEl.querySelector('[data-ceremony-winners-only]');
		var envBtn = barEl.querySelector('[data-ceremony-envelope-mode]');
		var revealAllBtn = barEl.querySelector('[data-ceremony-envelope-reveal-all]');
		var envTally = barEl.querySelector('[data-ceremony-envelope-tally]');
		var searchInput = barEl.querySelector('[data-ceremony-filter-input]');
		var countEl = barEl.querySelector('[data-ceremony-filter-count]');
		var filmBtns = qs(scope, '[data-ceremony-film]');
		var groups = qs(scope, '.aat-ceremony-ballot-group');
		var winnerCards = qs(scope, '.aat-winner-circle-card');
		var total = groups.length;
		var activeBranch = 'all';
		var activeFilm = '';
		var winnersOnly = false;
		var envelopeMode = false;
		var removers = [];
		var sealEls = [];

		function listen(target, type, fn) {
			if (!target) return;
			target.addEventListener(type, fn);
			removers.push(function () { target.removeEventListener(type, fn); });
		}

		function applyFilters() {
			var query = low(searchInput && searchInput.value).trim();
			var visibleGroups = 0;
			var spotlightWins = 0;
			groups.forEach(function (group) {
				var branchOk = activeBranch === 'all' || group.dataset.categoryBranch === activeBranch;
				var groupFilms = low(group.dataset.groupFilms).split('|').filter(Boolean);
				var filmOk = !activeFilm || groupFilms.indexOf(activeFilm) !== -1;
				var queryOk = !query || low(group.dataset.searchText).indexOf(query) !== -1;
				var rows = qs(group, '.aat-ceremony-ballot-row');
				var visibleRows = 0;
				rows.forEach(function (row) {
					var isWin = row.dataset.rowWinner === '1' || row.classList.contains('is-winner');
					var rowFilm = low(row.dataset.rowFilm);
					var rowMatch = (!winnersOnly || isWin) && (!activeFilm || rowFilm === activeFilm);
					row.hidden = !rowMatch;
					if (rowMatch) {
						visibleRows++;
						if (activeFilm && isWin) spotlightWins++;
					}
				});
				var showGroup = branchOk && filmOk && queryOk && (!rows.length || visibleRows > 0);
				group.hidden = !showGroup;
				if (showGroup) visibleGroups++;
			});

			winnerCards.forEach(function (card) {
				var branchOk = activeBranch === 'all' || card.dataset.categoryBranch === activeBranch;
				var txt = low(card.dataset.searchText);
				var filmOk = !activeFilm || txt.indexOf(activeFilm) !== -1;
				var queryOk = !query || txt.indexOf(query) !== -1;
				card.hidden = !(branchOk && filmOk && queryOk);
			});

			if (countEl) {
				if (!query && activeBranch === 'all' && !activeFilm && !winnersOnly) {
					countEl.textContent = total + ' categories';
				} else if (activeFilm) {
					countEl.textContent = visibleGroups + '/' + total + ' · ' + spotlightWins + ' win' + (spotlightWins === 1 ? '' : 's');
				} else {
					countEl.textContent = visibleGroups + '/' + total;
				}
			}
		}

		/* One envelope per winner in the ballot. The other sections that name a winner stay away until the last one is open. */
		function envelopeTargets() {
			return qs(scope, '.aat-ceremony-ballot-row.is-winner');
		}

		/* Sections above the ballot come and go; the ballot itself stays under the visitor's eyes. */
		function keepBallotInPlace(change) {
			var anchor = scope.querySelector('[data-ceremony-ballot-groups]') || barEl;
			var before = anchor.getBoundingClientRect().top;
			change();
			var moved = anchor.getBoundingClientRect().top - before;
			if (moved) W.scrollBy({ top: moved, behavior: 'instant' });
		}

		function updateEnvelopeTally() {
			if (!envTally) return;
			var targets = envelopeTargets();
			var opened = targets.filter(function (t) { return t.classList.contains('is-envelope-opened'); }).length;
			envTally.textContent = opened + ' / ' + targets.length + ' opened';
			if (opened >= targets.length) keepBallotInPlace(function () { scope.classList.add('is-envelope-complete'); });
			if (revealAllBtn) {
				revealAllBtn.hidden = !envelopeMode || opened >= targets.length;
			}
		}

		function clearEnvelopes() {
			scope.classList.remove('is-envelope-mode', 'is-envelope-complete');
			sealEls.forEach(function (btn) { btn.remove(); });
			sealEls = [];
			envelopeTargets().forEach(function (target) {
				target.classList.remove('is-envelope-sealed', 'is-envelope-opened');
			});
			if (envTally) {
				envTally.hidden = true;
				envTally.textContent = '';
			}
			if (revealAllBtn) revealAllBtn.hidden = true;
		}

		function setEnvelopeMode(nextOn) {
			envelopeMode = !!nextOn;
			if (envBtn) {
				envBtn.classList.toggle('is-active', envelopeMode);
				envBtn.setAttribute('aria-pressed', envelopeMode ? 'true' : 'false');
			}
			clearEnvelopes();
			if (!envelopeMode) return;
			scope.classList.add('is-envelope-mode');
			envelopeTargets().forEach(function (target) {
				target.classList.add('is-envelope-sealed');
				var seal = D.createElement('button');
				seal.type = 'button';
				seal.className = 'aat-envelope-seal';
				var label = D.createElement('span');
				label.className = 'aat-envelope-seal-label';
				label.textContent = 'Sealed Envelope — Open Winner';
				seal.appendChild(label);
				seal.addEventListener('click', function () {
					target.classList.remove('is-envelope-sealed');
					target.classList.add('is-envelope-opened');
					seal.remove();
					updateEnvelopeTally();
				});
				target.appendChild(seal);
				sealEls.push(seal);
			});
			if (envTally) envTally.hidden = false;
			updateEnvelopeTally();
		}

		branchBtns.forEach(function (btn) {
			listen(btn, 'click', function () {
				activeBranch = btn.dataset.ceremonyBranch || 'all';
				branchBtns.forEach(function (other) {
					var on = other === btn;
					other.classList.toggle('is-active', on);
					other.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				applyFilters();
			});
		});

		filmBtns.forEach(function (btn) {
			listen(btn, 'click', function () {
				activeFilm = low(btn.dataset.ceremonyFilm || '');
				filmBtns.forEach(function (other) {
					var on = other === btn;
					other.classList.toggle('is-active', on);
					other.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				applyFilters();
			});
		});

		if (winnersBtn) {
			listen(winnersBtn, 'click', function () {
				winnersOnly = !winnersOnly;
				winnersBtn.classList.toggle('is-active', winnersOnly);
				winnersBtn.setAttribute('aria-pressed', winnersOnly ? 'true' : 'false');
				applyFilters();
			});
		}

		if (envBtn) {
			listen(envBtn, 'click', function () {
				keepBallotInPlace(function () { setEnvelopeMode(!envelopeMode); });
			});
		}

		if (revealAllBtn) {
			listen(revealAllBtn, 'click', function () {
				sealEls.forEach(function (btn) { btn.remove(); });
				sealEls = [];
				envelopeTargets().forEach(function (target) {
					target.classList.remove('is-envelope-sealed');
					target.classList.add('is-envelope-opened');
				});
				updateEnvelopeTally();
			});
		}

		if (searchInput) {
			listen(searchInput, 'input', applyFilters);
			listen(searchInput, 'keydown', function (e) {
				if (e.key === 'Escape') {
					searchInput.value = '';
					applyFilters();
				}
			});
		}

		bars.add(barEl);
		barEl._aatTeardown = function () {
			removers.forEach(function (fn) { fn(); });
			clearEnvelopes();
			groups.forEach(function (g) {
				g.hidden = false;
				qs(g, '.aat-ceremony-ballot-row').forEach(function (r) { r.hidden = false; });
			});
			winnerCards.forEach(function (c) { c.hidden = false; });
		};
	}

	function mount(root) {
		root = root || D;
		qs(root, '[data-ceremony-filter-bar]').forEach(mountBar);
		if (!W.IntersectionObserver || (W.matchMedia && W.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
			return;
		}
		if (!io) {
			io = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (observed.has(entry.target) && entry.isIntersecting) {
						entry.target.classList.add(IV);
						io.unobserve(entry.target);
					}
				});
			}, { rootMargin: '0px 0px -60px' });
		}
		var targets = qs(root, REVEAL_SELECTOR);
		if (root.matches && root.matches(REVEAL_SELECTOR)) {
			targets.unshift(root);
		}
		targets.forEach(function (block) {
			if (!observed.has(block)) {
				observed.add(block);
				block.classList.add(RV);
				io.observe(block);
			}
		});
	}

	function teardown(root) {
		bars.forEach(function (barEl) {
			if (!root || root === barEl || (root.contains && root.contains(barEl))) {
				if (barEl._aatTeardown) barEl._aatTeardown();
				bars.delete(barEl);
			}
		});
		observed.forEach(function (block) {
			if (!root || root === block || (root.contains && root.contains(block))) {
				if (io) io.unobserve(block);
				observed.delete(block);
				block.classList.remove(RV, IV);
			}
		});
		if (!observed.size && io) {
			io.disconnect();
			io = null;
		}
	}

	W[KEY] = { mount: mount, teardown: teardown };
	if (W.LunaraApp && typeof W.LunaraApp.register === 'function') {
		W.LunaraApp.register('ceremony-dossier', function (scope) {
			mount(scope);
			return function () { teardown(scope); };
		});
	} else {
		['mount', 'teardown'].forEach(function (phase) {
			W.addEventListener('lunara:page:' + phase, function (e) {
				W[KEY][phase](e.detail && e.detail.root);
			});
		});
		if (D.readyState === 'loading') {
			D.addEventListener('DOMContentLoaded', function () { mount(D); }, { once: true });
		} else {
			mount(D);
		}
	}
})();