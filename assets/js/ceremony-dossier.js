(function () {
  'use strict';
  var key = 'LunaraCeremonyDossier', blocks = new Set(), io, boundBars = new Set();
  if (window[key]) { window[key].mount(document); return; }

  function bindFilterBar(bar) {
    if (boundBars.has(bar)) return;
    var scope = bar.closest('.aat-ceremony-dossier') || document;
    var pills = Array.from(bar.querySelectorAll('[data-ceremony-branch]'));
    var input = bar.querySelector('[data-ceremony-filter-input]');
    var countEl = bar.querySelector('[data-ceremony-filter-count]');
    var groups = Array.from(scope.querySelectorAll('.aat-ceremony-ballot-group'));
    var winnerCards = Array.from(scope.querySelectorAll('.aat-winner-circle-card'));
    var total = groups.length || parseInt((countEl && countEl.getAttribute('data-total')) || '0', 10) || 0;
    var activeBranch = 'all';

    function applyFilter() {
      var query = input ? input.value.trim().toLowerCase() : '';
      var visibleGroups = 0;

      groups.forEach(function (group) {
        var branch = group.getAttribute('data-category-branch') || 'craft';
        var haystack = (group.getAttribute('data-search-text') || group.textContent || '').toLowerCase();
        var branchOk = activeBranch === 'all' || branch === activeBranch;
        var queryOk = !query || haystack.indexOf(query) !== -1;
        var show = branchOk && queryOk;
        group.hidden = !show;
        if (show) visibleGroups += 1;
      });

      winnerCards.forEach(function (card) {
        var branch = card.getAttribute('data-category-branch') || 'craft';
        var haystack = (card.getAttribute('data-search-text') || card.textContent || '').toLowerCase();
        var branchOk = activeBranch === 'all' || branch === activeBranch;
        var queryOk = !query || haystack.indexOf(query) !== -1;
        card.hidden = !(branchOk && queryOk);
      });

      if (countEl) {
        if (activeBranch === 'all' && !query) {
          countEl.textContent = total === 1 ? '1 category' : total + ' categories';
        } else {
          countEl.textContent = visibleGroups + ' of ' + total;
        }
      }
    }

    function onPillClick(e) {
      var btn = e.currentTarget;
      activeBranch = btn.getAttribute('data-ceremony-branch') || 'all';
      pills.forEach(function (pill) {
        var isCurrent = pill === btn;
        pill.classList.toggle('is-active', isCurrent);
        pill.setAttribute('aria-pressed', isCurrent ? 'true' : 'false');
      });
      applyFilter();
    }

    function onInput() {
      applyFilter();
    }

    function onKeydown(e) {
      if (e.key === 'Escape' && input && input.value) {
        input.value = '';
        applyFilter();
      }
    }

    pills.forEach(function (pill) { pill.addEventListener('click', onPillClick); });
    if (input) {
      input.addEventListener('input', onInput);
      input.addEventListener('keydown', onKeydown);
    }

    bar._aatTeardown = function () {
      pills.forEach(function (pill) { pill.removeEventListener('click', onPillClick); });
      if (input) {
        input.removeEventListener('input', onInput);
        input.removeEventListener('keydown', onKeydown);
      }
      groups.forEach(function (group) { group.hidden = false; });
      winnerCards.forEach(function (card) { card.hidden = false; });
      delete bar._aatTeardown;
    };

    boundBars.add(bar);
  }

  function mount(root) {
    root = root || document;
    var bars = Array.from(root.querySelectorAll('[data-ceremony-filter-bar]'));
    bars.forEach(bindFilterBar);

    if (!window.IntersectionObserver || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) return;
    if (!io) io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (blocks.has(entry.target) && entry.isIntersecting) {
          entry.target.classList.add('aat-inview'); io.unobserve(entry.target);
        }
      });
    }, {threshold:0, rootMargin:'0px 0px -60px 0px'});
    var s = '.aat-ceremony-dossier > :is(section:not(.aat-ceremony-dossier-hero),nav,div.aat-hub-section)';
    var targets = Array.from(root.querySelectorAll(s));
    if (root.matches && root.matches(s)) targets.push(root);
    targets.forEach(function (block) {
      if (blocks.has(block)) return;
      blocks.add(block); block.classList.add('aat-dossier-reveal'); io.observe(block);
    });
  }

  function teardown(root) {
    boundBars.forEach(function (bar) {
      if (!root || root.contains(bar)) {
        if (typeof bar._aatTeardown === 'function') bar._aatTeardown();
        boundBars.delete(bar);
      }
    });
    blocks.forEach(function (block) {
      if (!root || root.contains(block)) {
        if (io) io.unobserve(block);
        blocks.delete(block);
        block.classList.remove('aat-dossier-reveal', 'aat-inview');
      }
    });
    if (io && !blocks.size) io.disconnect();
  }

  window[key] = {mount:mount, teardown:teardown};
  if (window.LunaraApp && typeof window.LunaraApp.register === 'function') {
    window.LunaraApp.register('ceremony-dossier', function (root) { mount(root); return function () { teardown(root); }; });
  } else {
    ['mount', 'teardown'].forEach(function (event) {
      window.addEventListener('lunara:page:' + event, function (e) { window[key][event](e.detail && e.detail.root); });
    });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { mount(document); }, {once:true});
    else mount(document);
  }
})();
