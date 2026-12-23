/*
 * Oscar Ledger Explorer & Portal Quick Search: instant grouped typeahead,
 * server-rendered fragment navigation, multi-entity comparison, and a
 * progressive mobile filter drawer.
 *
 * Both /oscars/ and /oscars/explore/ remain complete without this file.
 * With it, every filter change, preset, chip, pager or "Explore" link fetches
 * the same URL with fragment=1 (or a fresh static snapshot) and swaps in the
 * server-rendered regions. The search box is an ARIA 1.2 combobox over
 * /wp-json/lunara-ledger/v1/search; API text is only ever written with
 * textContent.
 */
(function () {
    'use strict';

    if (window.LunaraLedgerExplorer) {
        window.LunaraLedgerExplorer.mount(document);
        return;
    }

    var instances = [];
    var KIND = { person: 'Person', film: 'Film', company: 'Studio', category: 'Category', ceremony: 'Ceremony' };
    var GROUPS = [
        ['films', 'Films'],
        ['people', 'People'],
        ['ceremonies', 'Ceremonies'],
        ['categories', 'Categories'],
        ['studios', 'Studios']
    ];

    function abortable() {
        return 'AbortController' in window ? new AbortController() : null;
    }

    function isSafeHttpUrl(url, baseUrl) {
        if (typeof url !== 'string' || !url) {
            return false;
        }
        try {
            var originRef = baseUrl ? new URL(baseUrl, window.location.href) : new URL(window.location.href);
            var target = new URL(url, originRef.href);
            return /^https?:$/.test(target.protocol)
                && target.origin === originRef.origin
                && !target.username
                && !target.password;
        } catch (error) {
            return false;
        }
    }

    function buildExploreUrl(base, explore) {
        var params = new URLSearchParams();
        Object.keys(explore || {}).forEach(function (key) {
            if (explore[key] !== '' && explore[key] !== null && explore[key] !== undefined) {
                params.set(key, String(explore[key]));
            }
        });
        var query = params.toString();
        return base + (query ? '?' + query : '');
    }

    // A plate for a result with no artwork: up to two initials, leading
    // articles skipped, the same rule as the server's plates.
    function initials(result) {
        if (result.type === 'category' || result.type === 'ceremony') {
            return '\u2605';
        }
        var words = String(result.name || '').split(/[^\p{L}\p{N}]+/u).filter(Boolean);
        if (words.length > 1 && /^(the|a|an)$/i.test(words[0])) {
            words.shift();
        }
        if (!words.length) {
            return '\u2605';
        }
        var mark = words[0].charAt(0);
        if (words.length > 1) {
            mark += words[words.length - 1].charAt(0);
        }
        return mark.toUpperCase();
    }

    function thumb(result) {
        var box = document.createElement('span');
        box.className = 'lle-suggest__thumb';
        box.setAttribute('aria-hidden', 'true');
        if (typeof result.image === 'string' && /^https:\/\//.test(result.image)) {
            var img = document.createElement('img');
            img.alt = '';
            img.width = 32;
            img.height = 48;
            img.decoding = 'async';
            img.src = result.image;
            box.appendChild(img);
        } else {
            box.className += ' is-plate';
            box.textContent = initials(result);
        }
        return box;
    }

    function resultMeta(result) {
        if (!result.nominations) {
            return '';
        }
        var text = result.nominations + (result.nominations === 1 ? ' nomination' : ' nominations');
        if (result.wins) {
            text += ' · ' + result.wins + (result.wins === 1 ? ' win' : ' wins');
        }
        return text;
    }

    function buildOptionElement(result, index, idPrefix) {
        var option = document.createElement('li');
        option.id = idPrefix + '-option-' + index;
        option.className = 'lle-suggest__item';
        option.setAttribute('role', 'option');
        option.setAttribute('aria-selected', 'false');
        option.appendChild(thumb(result));
        [
            ['lle-suggest__kind', KIND[result.type] || result.type || ''],
            ['lle-suggest__name', result.name || ''],
            ['lle-suggest__meta', resultMeta(result)]
        ].forEach(function (part) {
            var span = document.createElement('span');
            span.className = part[0];
            span.textContent = part[1];
            option.appendChild(span);
        });
        option.setAttribute('data-lle-option', String(index));
        return option;
    }

    /* Shared ARIA 1.2 grouped combobox used by /oscars/ and /oscars/explore/. */
    function attachTypeahead(root, options) {
        var form = root.querySelector('[data-lle-search-form]');
        var input = form ? form.querySelector('input[role="combobox"], input[name="q"]') : null;
        var controlsId = input ? input.getAttribute('aria-controls') : '';
        var list = (controlsId && document.getElementById(controlsId))
            || (form ? form.querySelector('[role="listbox"], .lle-suggest, #lle-suggest') : null);
        var searchUrl = options.searchUrl;
        if (!form || !input || !list || !searchUrl || !window.fetch || !window.URL) {
            return {
                dispose: function () {},
                focus: function () {},
                close: function () {}
            };
        }

        var disposed = false;
        var listeners = [];
        var results = [];
        var active = -1;
        var timer = null;
        var blurTimer = null;
        var searching = null;
        var shownFor = '';
        var idPrefix = input.id || 'lle';

        function listen(target, name, callback) {
            target.addEventListener(name, callback);
            listeners.push(function () { target.removeEventListener(name, callback); });
        }

        function openList() {
            list.hidden = false;
            root.classList.add('is-suggesting');
            input.setAttribute('aria-expanded', 'true');
        }

        function closeList() {
            list.hidden = true;
            root.classList.remove('is-suggesting');
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            active = -1;
        }

        function highlight(index) {
            var items = list.querySelectorAll('.lle-suggest__item[role="option"]');
            Array.prototype.forEach.call(items, function (option, i) {
                option.setAttribute('aria-selected', i === index ? 'true' : 'false');
            });
            active = index;
            if (items[index]) {
                input.setAttribute('aria-activedescendant', items[index].id);
                items[index].scrollIntoView({ block: 'nearest' });
            }
        }

        function render(data, query) {
            shownFor = query;
            active = -1;
            results = [];
            list.textContent = '';

            var grouped = data && data.groups && typeof data.groups === 'object' ? data.groups : null;
            var renderedGrouped = false;

            if (grouped) {
                GROUPS.forEach(function (spec) {
                    var bucket = Array.isArray(grouped[spec[0]]) ? grouped[spec[0]] : [];
                    bucket = bucket.filter(function (item) {
                        return item && typeof item === 'object';
                    });
                    if (options.filterResult) {
                        bucket = bucket.filter(options.filterResult);
                    }
                    if (!bucket.length) {
                        return;
                    }
                    renderedGrouped = true;
                    var heading = document.createElement('li');
                    heading.className = 'lle-suggest__group';
                    heading.setAttribute('role', 'presentation');
                    heading.textContent = spec[1];
                    list.appendChild(heading);

                    bucket.forEach(function (result) {
                        var index = results.length;
                        results.push(result);
                        list.appendChild(buildOptionElement(result, index, idPrefix));
                    });
                });
            }

            if (!renderedGrouped) {
                var flat = Array.isArray(data && data.results) ? data.results : [];
                if (options.filterResult) {
                    flat = flat.filter(options.filterResult);
                }
                flat.forEach(function (result) {
                    var index = results.length;
                    results.push(result);
                    list.appendChild(buildOptionElement(result, index, idPrefix));
                });
            }

            if (!results.length) {
                var empty = document.createElement('li');
                empty.className = 'lle-suggest__empty';
                empty.textContent = options.emptyText
                    ? options.emptyText()
                    : 'No film, person, ceremony, category or studio matches.';
                list.appendChild(empty);
            }
            openList();
        }

        function suggest(query) {
            if (disposed) { return; }
            if (searching) {
                searching.abort();
            }
            searching = abortable();
            var url = new URL(searchUrl, window.location.href);
            url.searchParams.set('q', query);
            url.searchParams.set('limit', '10');
            url.searchParams.set('grouped', '1');
            fetch(url.toString(), { headers: { Accept: 'application/json' }, signal: searching ? searching.signal : undefined })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    return response.json();
                })
                .then(function (data) {
                    if (!disposed && input.value.trim() === query) {
                        if (!data || typeof data !== 'object') {
                            results = [];
                            shownFor = '';
                            list.textContent = '';
                            closeList();
                            return;
                        }
                        render(data, query);
                    }
                })
                .catch(function (error) {
                    if (disposed || (error && error.name === 'AbortError')) {
                        return;
                    }
                    if (input.value.trim() === query) {
                        results = [];
                        shownFor = '';
                        list.textContent = '';
                        closeList();
                    }
                });
        }

        function choose(index) {
            var result = results[index];
            if (!result) {
                return;
            }
            closeList();
            input.value = '';
            results = [];
            options.onChoose(result);
        }

        listen(list, 'mousedown', function (event) {
            var option = event.target && event.target.closest ? event.target.closest('[data-lle-option]') : null;
            if (option && list.contains(option)) {
                event.preventDefault();
                choose(Number(option.getAttribute('data-lle-option')));
            }
        });

        listen(input, 'input', function () {
            window.clearTimeout(timer);
            var query = input.value.trim();
            if (query.length < 2) {
                results = [];
                closeList();
                return;
            }
            timer = window.setTimeout(function () {
                suggest(query);
            }, 160);
        });

        listen(input, 'keydown', function (event) {
            if (event.key === 'Escape') {
                if (!list.hidden) {
                    event.stopPropagation();
                    closeList();
                } else if (options.onEscapeClosed) {
                    options.onEscapeClosed();
                }
                return;
            }
            if (list.hidden || !results.length) {
                return;
            }
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                highlight((active + 1) % results.length);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                highlight((active - 1 + results.length) % results.length);
            } else if (event.key === 'Enter') {
                event.preventDefault();
                choose(active >= 0 ? active : 0);
            }
        });

        listen(input, 'blur', function () {
            window.clearTimeout(blurTimer);
            blurTimer = window.setTimeout(function () { if (!disposed) { closeList(); } }, 120);
        });

        listen(form, 'submit', function (event) {
            event.preventDefault();
            var query = input.value.trim();
            if (!query) {
                return;
            }
            if (results.length && shownFor === query) {
                choose(active >= 0 ? active : 0);
                return;
            }
            closeList();
            options.onSubmit(query);
        });

        return {
            dispose: function () {
                disposed = true;
                if (searching) { searching.abort(); }
                window.clearTimeout(timer);
                window.clearTimeout(blurTimer);
                closeList();
                listeners.forEach(function (remove) { remove(); });
                listeners = [];
            },
            focus: function () {
                input.focus();
            },
            close: closeList
        };
    }

    /* Standalone quick search widget mounted on /oscars/ landing. */
    function createQuickSearch(root) {
        var base = root.getAttribute('data-lle-base');
        var searchUrl = root.getAttribute('data-lle-search');
        if (!base || !searchUrl) {
            return function () {};
        }
        var combobox = attachTypeahead(root, {
            searchUrl: searchUrl,
            onChoose: function (result) {
                if (result.url && isSafeHttpUrl(result.url)) {
                    window.location.href = result.url;
                    return;
                }
                if (result.explore) {
                    window.location.href = buildExploreUrl(base, result.explore);
                }
            },
            onSubmit: function (query) {
                window.location.href = base + '?q=' + encodeURIComponent(query);
            }
        });
        return function () {
            combobox.dispose();
        };
    }

    /* Full Explorer page controller (/oscars/explore/). */
    function createExplorer(root) {
        if (!root || !window.fetch || !window.history || !window.history.pushState || !window.URLSearchParams || !window.URL) {
            return function () {};
        }

        var disposed = false;
        var listeners = [];
        var requestId = 0;
        var compareMode = false;
        var drawerLocked = false;
        var prevBodyOverflow = '';

        function listen(target, name, callback) {
            target.addEventListener(name, callback);
            listeners.push(function () { target.removeEventListener(name, callback); });
        }

        var base = root.getAttribute('data-lle-base');
        var searchUrl = root.getAttribute('data-lle-search');
        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var regions = {};
        ['filters', 'chips', 'debrief', 'status', 'results', 'pager'].forEach(function (name) {
            regions[name] = root.querySelector('[data-lle-region="' + name + '"]');
        });

        var pending = null;
        var manifestRequest = null;
        var snapshots = {};
        var snapshotConfig = {};
        try { snapshotConfig = JSON.parse(root.getAttribute('data-lle-snapshot') || '{}'); } catch (error) {}

        var compareBanner = root.querySelector('[data-lle-compare-banner]');
        var searchForm = root.querySelector('[data-lle-search-form]');

        // Progressive mobile filter drawer: activate strictly when JS mounts and drawer markup exists.
        if (root.querySelector('[data-lle-drawer-open]')) {
            root.classList.add('has-mobile-drawer');
        }

        function setDrawerExpanded(expanded) {
            var btn = root.querySelector('[data-lle-drawer-open]');
            if (btn) {
                btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            }
        }

        function lockBodyScroll(lock) {
            if (lock && !drawerLocked) {
                prevBodyOverflow = document.body ? document.body.style.overflow : '';
                if (document.body) {
                    document.body.style.overflow = 'hidden';
                }
                drawerLocked = true;
            } else if (!lock && drawerLocked) {
                if (document.body) {
                    document.body.style.overflow = prevBodyOverflow;
                }
                drawerLocked = false;
            }
        }

        function openDrawer() {
            if (disposed || !root.classList.contains('has-mobile-drawer')) {
                return;
            }
            if (combobox && typeof combobox.close === 'function') {
                combobox.close();
            }
            if (window.matchMedia) {
                var desktopMql = window.matchMedia('(min-width: 1024px)');
                if (desktopMql.matches) {
                    return;
                }
                var onDesktopSwitch = function () {
                    if (disposed || !root.classList.contains('is-drawer-open') || desktopMql.matches) {
                        if (desktopMql.removeEventListener) {
                            desktopMql.removeEventListener('change', onDesktopSwitch);
                        } else if (desktopMql.removeListener) {
                            desktopMql.removeListener(onDesktopSwitch);
                        }
                        if (!disposed && desktopMql.matches && root.classList.contains('is-drawer-open')) {
                            closeDrawer(false);
                        }
                    }
                };
                if (desktopMql.addEventListener) {
                    desktopMql.addEventListener('change', onDesktopSwitch);
                } else if (desktopMql.addListener) {
                    desktopMql.addListener(onDesktopSwitch);
                }
            }
            root.classList.add('is-drawer-open');
            setDrawerExpanded(true);
            lockBodyScroll(true);
            var drawer = root.querySelector('#lle-filter-drawer');
            var focusTarget = drawer && (drawer.querySelector('[data-lle-drawer-close]') || drawer.querySelector('select, input, button'));
            if (focusTarget) {
                focusTarget.focus();
            }
        }

        function closeDrawer(restoreFocus) {
            var wasOpen = root.classList.contains('is-drawer-open');
            root.classList.remove('is-drawer-open');
            setDrawerExpanded(false);
            lockBodyScroll(false);
            if (restoreFocus && wasOpen) {
                var openBtn = root.querySelector('[data-lle-drawer-open]');
                if (openBtn) {
                    openBtn.focus();
                }
            }
        }

        function enterCompareMode() {
            compareMode = true;
            if (compareBanner) {
                compareBanner.hidden = false;
            }
            if (searchForm) {
                searchForm.classList.add('is-comparing');
            }
            combobox.focus();
        }

        function exitCompareMode(returnFocus) {
            if (!compareMode) {
                return;
            }
            compareMode = false;
            if (compareBanner) {
                compareBanner.hidden = true;
            }
            if (searchForm) {
                searchForm.classList.remove('is-comparing');
            }
            if (returnFocus) {
                var addBtn = root.querySelector('[data-lle-compare-add]');
                if (addBtn) {
                    addBtn.focus();
                }
            }
        }

        function syncPresetLinks(url) {
            var presetLinks = root.querySelectorAll('[data-lle-preset]');
            if (!presetLinks.length) {
                return;
            }
            var activePreset = '';
            try {
                activePreset = new URL(url, window.location.href).searchParams.get('preset') || '';
            } catch (error) {}
            Array.prototype.forEach.call(presetLinks, function (link) {
                var isMatch = activePreset !== '' && link.getAttribute('data-lle-preset') === activePreset;
                link.classList.toggle('is-active', isMatch);
                if (isMatch) {
                    link.setAttribute('aria-current', 'true');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        }

        function freshSnapshot(stamp) {
            var age = Date.now() / 1000 - Number(stamp && stamp.created_at);
            return stamp && stamp.schema === 1 && stamp.generation === snapshotConfig.generation && age >= -5 && age <= Math.min(300, Number(snapshotConfig.max_age) || 300);
        }

        function trustedSnapshotUrl(url) {
            try {
                var target = new URL(url);
                var manifest = new URL(snapshotConfig.url);
                return /^https?:$/.test(target.protocol) && target.origin === manifest.origin && target.pathname.slice(0, target.pathname.lastIndexOf('/') + 1) === manifest.pathname.slice(0, manifest.pathname.lastIndexOf('/') + 1) && /\/[a-f0-9]{64}\.json$/.test(target.pathname) && !target.search;
            } catch (error) { return false; }
        }

        function readJson(url, signal, isStatic) {
            return fetch(url, { headers: { Accept: 'application/json' }, credentials: isStatic ? 'omit' : 'same-origin', cache: isStatic ? 'force-cache' : 'default', signal: signal }).then(function (response) {
                if (!response.ok) { throw new Error('HTTP ' + response.status); }
                return response.json();
            });
        }

        function fragment(url, signal) {
            var entry = snapshots[url];
            var fallback = function () { return readJson(fragmentUrl(url), signal, false); };
            if (!entry || !trustedSnapshotUrl(entry.url) || !freshSnapshot({ schema: 1, generation: snapshotConfig.generation, created_at: entry.created_at })) { return fallback(); }
            return readJson(entry.url, signal, true).then(function (data) {
                if (!freshSnapshot(data && data.snapshot) || data.url !== url || !data.regions || !Object.keys(regions).every(function (name) { return typeof data.regions[name] === 'string'; })) { throw new Error('Expired or invalid snapshot'); }
                return data;
            }).catch(function (error) {
                if (disposed || (signal && signal.aborted) || (error && error.name === 'AbortError')) { throw error; }
                delete snapshots[url];
                return fallback();
            });
        }

        function validSnapshotConfig(config) {
            if (!config || typeof config.generation !== 'string' || !config.generation || typeof config.url !== 'string') { return false; }
            try {
                var url = new URL(config.url);
                return /^https?:$/.test(url.protocol) && !url.username && !url.password;
            } catch (error) { return false; }
        }

        function loadManifest() {
            if (!validSnapshotConfig(snapshotConfig)) { return; }
            if (manifestRequest) { manifestRequest.abort(); }
            manifestRequest = abortable();
            readJson(snapshotConfig.url, manifestRequest ? manifestRequest.signal : undefined, true).then(function (data) {
                if (disposed || !freshSnapshot(data) || !data.entries || typeof data.entries !== 'object') { return; }
                Object.keys(data.entries).forEach(function (url) {
                    var entry = data.entries[url];
                    if (entry && (!snapshots[url] || Number(entry.created_at) > Number(snapshots[url].created_at))) { snapshots[url] = entry; }
                });
            }).catch(function () {});
        }

        function learnSnapshot(data) {
            var config = data.snapshot_manifest;
            if (validSnapshotConfig(config)) {
                var changed = config.generation !== snapshotConfig.generation || config.url !== snapshotConfig.url;
                if (config.generation !== snapshotConfig.generation) { snapshots = {}; }
                snapshotConfig = config;
                if (changed) { loadManifest(); }
            }
            if (data.snapshot_url && trustedSnapshotUrl(data.snapshot_url)) {
                snapshots[data.url] = { url: data.snapshot_url, created_at: Date.now() / 1000 };
            }
        }
        loadManifest();

        function fragmentUrl(url) {
            var u = new URL(url, window.location.href);
            u.searchParams.set('fragment', '1');
            return u.toString();
        }

        function setBusy(busy) {
            if (regions.results) {
                regions.results.setAttribute('aria-busy', busy ? 'true' : 'false');
            }
        }

        function isExplorerUrl(url) {
            try {
                var target = new URL(url, window.location.href);
                var home = new URL(base, window.location.href);
                return target.origin === home.origin && target.pathname === home.pathname;
            } catch (error) { return false; }
        }

        function historyState(url) {
            return Object.assign({}, window.history.state || {}, {
                url: new URL(url, window.location.href).href,
                lle: {
                    base: new URL(base, window.location.href).pathname,
                    url: new URL(url, window.location.href).href
                }
            });
        }

        function load(url, push, focusName) {
            if (disposed || !isExplorerUrl(url)) { return Promise.resolve(); }
            var sequence = ++requestId;
            if (pending) {
                pending.abort();
            }
            pending = abortable();
            setBusy(true);
            return fragment(url, pending ? pending.signal : undefined).then(function (data) {
                if (disposed || sequence !== requestId) { return; }
                var fresh = data && data.regions ? data.regions : {};
                if (!isExplorerUrl(data && data.url) || !Object.keys(regions).every(function (name) { return typeof fresh[name] === 'string'; })) {
                    throw new Error('Invalid Explorer fragment');
                }
                Object.keys(regions).forEach(function (name) {
                    if (regions[name] && typeof fresh[name] === 'string') {
                        regions[name].innerHTML = fresh[name];
                    }
                });
                if (data.title) {
                    document.title = data.title;
                }
                var next = data.url || url;
                learnSnapshot(data);
                if (push) {
                    window.history.pushState(historyState(next), '', next);
                } else {
                    window.history.replaceState(historyState(next), '', next);
                }
                syncPresetLinks(next);
                setDrawerExpanded(root.classList.contains('is-drawer-open'));
                setBusy(false);
                if (focusName && regions.filters) {
                    var control = regions.filters.querySelector('[name="' + focusName + '"]');
                    if (control) {
                        control.focus({ preventScroll: true });
                    }
                }
            }).catch(function (error) {
                if (disposed || sequence !== requestId || (error && error.name === 'AbortError')) {
                    return;
                }
                window.location.href = url;
            });
        }

        function scrollToResults() {
            if (disposed) { return; }
            var status = root.querySelector('#lle-status');
            if (!status) {
                return;
            }
            var top = status.getBoundingClientRect().top;
            if (top < 0 || top > window.innerHeight * 0.7) {
                status.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
            }
        }

        function urlFromForm(form) {
            var params = new URLSearchParams();
            Array.prototype.forEach.call(form.elements, function (el) {
                if (!el.name || el.disabled) {
                    return;
                }
                if (el.type === 'checkbox') {
                    if (el.checked) {
                        params.set(el.name, el.value);
                    }
                    return;
                }
                if (el.value !== '') {
                    params.set(el.name, el.value);
                }
            });
            var query = params.toString();
            return base + (query ? '?' + query : '');
        }

        function buildCompareAddUrl(entityId) {
            var currentUrl = new URL(window.location.href);
            var params = new URLSearchParams(currentUrl.search);
            var rawEntity = params.get('entity') || '';
            if (!rawEntity && regions.filters) {
                var entityInput = regions.filters.querySelector('input[name="entity"]');
                if (entityInput) {
                    rawEntity = entityInput.value || '';
                }
            }
            var seen = Object.create(null);
            var existing = [];
            rawEntity.split(',').forEach(function (item) {
                var clean = item.trim().toLowerCase();
                if (/^(tt|nm|co)\d{6,10}$/.test(clean) && !seen[clean]) {
                    seen[clean] = true;
                    existing.push(clean);
                }
            });
            var nextId = String(entityId || '').trim().toLowerCase();
            if (/^(tt|nm|co)\d{6,10}$/.test(nextId) && !seen[nextId] && existing.length < 4) {
                seen[nextId] = true;
                existing.push(nextId);
            }
            existing.sort();
            params.delete('q');
            params.delete('pg');
            params.delete('by');
            params.delete('preset');
            params.delete('sort');
            if (existing.length) {
                params.set('entity', existing.join(','));
            }
            if (existing.length >= 2) {
                params.set('compare', '1');
            } else {
                params.delete('compare');
            }
            var query = params.toString();
            return base + (query ? '?' + query : '');
        }

        /* Filters: one change, one fetch. The rules mirror the server's. */
        listen(root, 'change', function (event) {
            var target = event.target;
            var form = target && target.closest ? target.closest('form[data-lle-filters]') : null;
            if (!form || !target.name) {
                return;
            }
            var clear = function (name) {
                var field = form.querySelector('[name="' + name + '"]');
                if (field) {
                    field.value = '';
                }
            };
            if (target.name === 'class') {
                clear('category');
            }
            if (target.name === 'decade') {
                clear('ceremony');
            }
            if (target.name === 'ceremony') {
                clear('decade');
            }
            if (target.name === 'by') {
                clear('sort');
            }
            if (target.name === 'winner' && target.checked) {
                var presetField = form.querySelector('[name="preset"]');
                if (presetField && presetField.value === 'unwon') {
                    presetField.value = '';
                }
            }
            load(urlFromForm(form), true, target.name);
        });

        listen(root, 'submit', function (event) {
            var form = event.target;
            if (form && form.matches && form.matches('form[data-lle-filters]')) {
                event.preventDefault();
                load(urlFromForm(form), true);
            }
        });

        listen(root, 'click', function (event) {
            var drawerOpen = event.target && event.target.closest ? event.target.closest('[data-lle-drawer-open]') : null;
            if (drawerOpen && root.contains(drawerOpen)) {
                event.preventDefault();
                openDrawer();
                return;
            }
            var drawerClose = event.target && event.target.closest ? event.target.closest('[data-lle-drawer-close]') : null;
            if (drawerClose && root.contains(drawerClose)) {
                event.preventDefault();
                closeDrawer(true);
                return;
            }
            var compareAdd = event.target && event.target.closest ? event.target.closest('[data-lle-compare-add]') : null;
            if (compareAdd && root.contains(compareAdd)) {
                event.preventDefault();
                enterCompareMode();
                return;
            }
            var compareCancel = event.target && event.target.closest ? event.target.closest('[data-lle-compare-cancel]') : null;
            if (compareCancel && root.contains(compareCancel)) {
                event.preventDefault();
                exitCompareMode(true);
                return;
            }

            var randomDuelBtn = event.target && event.target.closest ? event.target.closest('[data-lle-random-duel]') : null;
            if (randomDuelBtn && root.contains(randomDuelBtn)) {
                event.preventDefault();
                launchRandomDuel(randomDuelBtn);
                return;
            }
            var peekBtn = event.target && event.target.closest ? event.target.closest('[data-lle-quick-peek]') : null;
            if (peekBtn && root.contains(peekBtn)) {
                event.preventDefault();
                openQuickPeek(peekBtn.getAttribute('data-lle-quick-peek'), peekBtn);
                return;
            }
            var peekClose = event.target && event.target.closest ? event.target.closest('[data-lle-peek-close]') : null;
            if (peekClose && root.contains(peekClose)) {
                event.preventDefault();
                closeQuickPeek(true);
                return;
            }

            var link = event.target && event.target.closest ? event.target.closest('a[data-lle-nav]') : null;
            if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            event.preventDefault();
            var startCompare = link.hasAttribute('data-lle-compare-start');
            exitCompareMode(false);
            closeDrawer(false);
            closeQuickPeek(false);
            load(link.href, true).then(function () {
                if (startCompare && !disposed) {
                    enterCompareMode();
                }
                scrollToResults();
            });
        });

        /* ── 2.11.0: 98-Ceremony Interactive Timeline Scrubber ── */
        var timelineUrl = root.getAttribute('data-lle-timeline') || '';
        var timelineStage = root.querySelector('[data-lle-timeline-stage]');
        var timelineReq = null;
        var timelinePlayTimer = 0;

        function stopTimelinePlay(playBtn) {
            if (timelinePlayTimer) {
                window.clearInterval(timelinePlayTimer);
                timelinePlayTimer = 0;
            }
            if (playBtn) {
                playBtn.setAttribute('aria-pressed', 'false');
                playBtn.textContent = 'Play 98 years';
            }
        }

        function mountTimeline(data) {
            if (disposed || !timelineStage || !data || !Array.isArray(data.ceremonies) || !data.ceremonies.length) {
                return;
            }
            var ceremonies = data.ceremonies;
            var decades = Array.isArray(data.decades) ? data.decades : [];
            var maxNoms = Math.max(1, Number(data.max_nominations) || 1);
            var activeDecade = 0;
            var activeIdx = ceremonies.length - 1;
            var reduced = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

            while (timelineStage.firstChild) { timelineStage.removeChild(timelineStage.firstChild); }

            var inner = document.createElement('div');
            inner.className = 'lle-tl';

            var head = document.createElement('div');
            head.className = 'lle-tl__head';
            var titleWrap = document.createElement('div');
            var kicker = document.createElement('span');
            kicker.className = 'lle-tl__kicker';
            kicker.textContent = 'Interactive Era Scrubber';
            var title = document.createElement('h2');
            title.className = 'lle-tl__title';
            title.textContent = ceremonies.length + ' Ceremonies · 1927/28 to ' + (ceremonies[ceremonies.length - 1].year_label || 'Present');
            titleWrap.appendChild(kicker);
            titleWrap.appendChild(title);
            head.appendChild(titleWrap);

            var controls = document.createElement('div');
            controls.className = 'lle-tl__controls';
            var playBtn = document.createElement('button');
            playBtn.type = 'button';
            playBtn.className = 'lle-tl__play';
            playBtn.setAttribute('aria-pressed', 'false');
            playBtn.textContent = 'Play 98 years';
            if (reduced) { playBtn.hidden = true; }
            controls.appendChild(playBtn);
            head.appendChild(controls);
            inner.appendChild(head);

            var decBar = document.createElement('div');
            decBar.className = 'lle-tl__decades';
            decBar.setAttribute('role', 'group');
            decBar.setAttribute('aria-label', 'Filter timeline by decade');
            var decButtons = [];
            function addDecBtn(val, label) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'lle-tl__decade' + (val === 0 ? ' is-active' : '');
                b.setAttribute('aria-pressed', val === 0 ? 'true' : 'false');
                b.textContent = label;
                listen(b, 'click', function () {
                    activeDecade = val;
                    decButtons.forEach(function (btn) {
                        var on = btn === b;
                        btn.classList.toggle('is-active', on);
                        btn.setAttribute('aria-pressed', on ? 'true' : 'false');
                    });
                    var firstVisible = -1;
                    barButtons.forEach(function (bar, i) {
                        var match = val === 0 || Number(ceremonies[i].decade) === val;
                        bar.classList.toggle('is-dimmed', !match);
                        if (match && firstVisible === -1) { firstVisible = i; }
                    });
                    if (firstVisible !== -1) { selectCeremony(firstVisible); }
                });
                decButtons.push(b);
                decBar.appendChild(b);
            }
            addDecBtn(0, 'All Eras');
            decades.forEach(function (d) { addDecBtn(Number(d.decade), d.label || (d.decade + 's')); });
            inner.appendChild(decBar);

            var rail = document.createElement('div');
            rail.className = 'lle-tl__rail';
            rail.setAttribute('role', 'listbox');
            rail.setAttribute('aria-label', 'Academy Award ceremonies');
            var barButtons = [];

            var readout = document.createElement('div');
            readout.className = 'lle-tl__readout';
            readout.setAttribute('aria-live', 'polite');

            function selectCeremony(index) {
                if (index < 0 || index >= ceremonies.length) { return; }
                activeIdx = index;
                var c = ceremonies[index];
                barButtons.forEach(function (btn, idx) {
                    var on = idx === index;
                    btn.classList.toggle('is-selected', on);
                    btn.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                while (readout.firstChild) { readout.removeChild(readout.firstChild); }

                var info = document.createElement('div');
                info.className = 'lle-tl__readout-main';
                var heading = document.createElement('strong');
                heading.className = 'lle-tl__readout-ceremony';
                heading.textContent = c.label + ' Academy Awards (' + c.year_label + ')';
                info.appendChild(heading);

                var meta = document.createElement('div');
                meta.className = 'lle-tl__readout-meta';
                if (c.best_picture && c.best_picture.title) {
                    var bpSpan = document.createElement('span');
                    bpSpan.textContent = 'Best Picture: ';
                    if (c.best_picture.url) {
                        var bpA = document.createElement('a');
                        bpA.href = c.best_picture.url;
                        bpA.textContent = c.best_picture.title;
                        bpSpan.appendChild(bpA);
                    } else {
                        var bpStrong = document.createElement('strong');
                        bpStrong.textContent = c.best_picture.title;
                        bpSpan.appendChild(bpStrong);
                    }
                    meta.appendChild(bpSpan);
                }
                if (c.top_film && c.top_film.title) {
                    var topSpan = document.createElement('span');
                    topSpan.textContent = 'Most Nominated: ' + c.top_film.title + ' (' + c.top_film.nominations + 'N / ' + c.top_film.wins + 'W)';
                    meta.appendChild(topSpan);
                }
                var statSpan = document.createElement('span');
                statSpan.textContent = c.nominations + ' nominations · ' + c.wins + ' wins';
                meta.appendChild(statSpan);
                info.appendChild(meta);
                readout.appendChild(info);

                var actions = document.createElement('div');
                actions.className = 'lle-tl__readout-actions';
                if (c.explore_url) {
                    var filterA = document.createElement('a');
                    filterA.className = 'lle-tl__action is-primary';
                    filterA.href = c.explore_url;
                    filterA.setAttribute('rel', 'nofollow');
                    filterA.setAttribute('data-lle-nav', '');
                    filterA.textContent = 'Filter Explorer';
                    actions.appendChild(filterA);
                }
                if (c.url) {
                    var dossierA = document.createElement('a');
                    dossierA.className = 'lle-tl__action';
                    dossierA.href = c.url;
                    dossierA.textContent = 'Open Ceremony Dossier';
                    actions.appendChild(dossierA);
                }
                readout.appendChild(actions);
            }

            ceremonies.forEach(function (c, idx) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'lle-tl__bar';
                btn.setAttribute('role', 'option');
                btn.setAttribute('aria-selected', 'false');
                btn.setAttribute('aria-label', c.label + ' Academy Awards (' + c.year_label + '), ' + c.nominations + ' nominations, ' + c.wins + ' wins');
                var hPct = Math.max(14, Math.round((Number(c.nominations) / maxNoms) * 100));
                var wPct = Number(c.nominations) > 0 ? Math.max(12, Math.round((Number(c.wins) / Number(c.nominations)) * 100)) : 20;
                var stem = document.createElement('span');
                stem.className = 'lle-tl__stem';
                stem.style.height = hPct + '%';
                var gold = document.createElement('span');
                gold.className = 'lle-tl__gold';
                gold.style.height = wPct + '%';
                stem.appendChild(gold);
                btn.appendChild(stem);

                listen(btn, 'mouseenter', function () { stopTimelinePlay(playBtn); selectCeremony(idx); });
                listen(btn, 'focus', function () { stopTimelinePlay(playBtn); selectCeremony(idx); });
                listen(btn, 'click', function () {
                    stopTimelinePlay(playBtn);
                    selectCeremony(idx);
                    if (c.explore_url && isExplorerUrl(c.explore_url)) {
                        load(c.explore_url, true).then(scrollToResults);
                    }
                });
                listen(btn, 'keydown', function (e) {
                    if (e.key === 'ArrowRight' && idx + 1 < barButtons.length) {
                        e.preventDefault(); barButtons[idx + 1].focus();
                    } else if (e.key === 'ArrowLeft' && idx - 1 >= 0) {
                        e.preventDefault(); barButtons[idx - 1].focus();
                    }
                });
                barButtons.push(btn);
                rail.appendChild(btn);
            });

            listen(playBtn, 'click', function () {
                if (timelinePlayTimer) {
                    stopTimelinePlay(playBtn);
                    return;
                }
                playBtn.setAttribute('aria-pressed', 'true');
                playBtn.textContent = 'Pause sweep';
                if (activeIdx >= ceremonies.length - 1) { activeIdx = 0; selectCeremony(0); }
                timelinePlayTimer = window.setInterval(function () {
                    if (disposed) { stopTimelinePlay(playBtn); return; }
                    var next = (activeIdx + 1) % ceremonies.length;
                    if (activeDecade !== 0) {
                        var tries = 0;
                        while (tries < ceremonies.length && Number(ceremonies[next].decade) !== activeDecade) {
                            next = (next + 1) % ceremonies.length;
                            tries++;
                        }
                    }
                    selectCeremony(next);
                }, 420);
            });

            inner.appendChild(rail);
            inner.appendChild(readout);
            timelineStage.appendChild(inner);
            timelineStage.hidden = false;
            selectCeremony(activeIdx);
        }

        if (timelineStage && timelineUrl && typeof window.fetch === 'function') {
            timelineReq = new AbortController();
            window.fetch(timelineUrl, { credentials: 'same-origin', signal: timelineReq.signal })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(mountTimeline)
                .catch(function () {});
        }

        /* ── 2.11.0: Random Iconic Duel Launcher ── */
        var duelsUrl = root.getAttribute('data-lle-duels') || '';
        var duelsCache = null;
        var duelsReq = null;
        var lastDuelIdx = -1;

        function launchRandomDuel(triggerBtn) {
            if (!duelsUrl || typeof window.fetch !== 'function') { return; }
            var runPick = function (list) {
                if (disposed || !Array.isArray(list) || !list.length) { return; }
                var idx = Math.floor(Math.random() * list.length);
                if (list.length > 1 && idx === lastDuelIdx) {
                    idx = (idx + 1) % list.length;
                }
                lastDuelIdx = idx;
                var duel = list[idx];
                if (duel && duel.explore_url && isExplorerUrl(duel.explore_url)) {
                    exitCompareMode(false);
                    closeDrawer(false);
                    load(duel.explore_url, true).then(scrollToResults);
                }
            };
            if (duelsCache) {
                runPick(duelsCache);
                return;
            }
            if (triggerBtn) { triggerBtn.setAttribute('aria-busy', 'true'); }
            if (duelsReq) { duelsReq.abort(); }
            duelsReq = new AbortController();
            window.fetch(duelsUrl, { credentials: 'same-origin', signal: duelsReq.signal })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (payload) {
                    if (triggerBtn) { triggerBtn.removeAttribute('aria-busy'); }
                    if (payload && Array.isArray(payload.duels)) {
                        duelsCache = payload.duels;
                        runPick(duelsCache);
                    }
                })
                .catch(function () {
                    if (triggerBtn) { triggerBtn.removeAttribute('aria-busy'); }
                });
        }

        /* ── 2.11.0: Quick-Peek Dossier Drawer ── */
        var entityApiBase = root.getAttribute('data-lle-entity-base') || '';
        var connectionsApiBase = root.getAttribute('data-lle-connections-base') || '';
        var peekDrawer = null;
        var peekReq = null;
        var peekReturnEl = null;

        function ensurePeekDrawer() {
            if (peekDrawer && root.contains(peekDrawer)) { return peekDrawer; }
            var wrap = document.createElement('div');
            wrap.className = 'lle-peek';
            wrap.hidden = true;
            var backdrop = document.createElement('div');
            backdrop.className = 'lle-peek__backdrop';
            backdrop.setAttribute('data-lle-peek-close', '');
            var panel = document.createElement('aside');
            panel.className = 'lle-peek__panel';
            panel.setAttribute('role', 'dialog');
            panel.setAttribute('aria-modal', 'true');
            panel.setAttribute('aria-label', 'Oscar Quick-Peek Dossier');
            var head = document.createElement('div');
            head.className = 'lle-peek__head';
            var heading = document.createElement('span');
            heading.className = 'lle-peek__kicker';
            heading.textContent = 'Quick-Peek Dossier';
            var closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'lle-peek__close';
            closeBtn.setAttribute('data-lle-peek-close', '');
            closeBtn.setAttribute('aria-label', 'Close quick peek');
            closeBtn.textContent = '×';
            head.appendChild(heading);
            head.appendChild(closeBtn);
            var body = document.createElement('div');
            body.className = 'lle-peek__body';
            panel.appendChild(head);
            panel.appendChild(body);
            wrap.appendChild(backdrop);
            wrap.appendChild(panel);
            root.appendChild(wrap);
            peekDrawer = wrap;
            return wrap;
        }

        function closeQuickPeek(restoreFocus) {
            if (peekReq) { peekReq.abort(); peekReq = null; }
            if (peekDrawer) { peekDrawer.hidden = true; }
            if (restoreFocus && peekReturnEl && peekReturnEl.isConnected) {
                peekReturnEl.focus();
            }
            peekReturnEl = null;
        }

        function openQuickPeek(entityId, triggerEl) {
            if (!entityId || !entityApiBase || typeof window.fetch !== 'function') { return; }
            peekReturnEl = triggerEl || null;
            var wrap = ensurePeekDrawer();
            var body = wrap.querySelector('.lle-peek__body');
            while (body.firstChild) { body.removeChild(body.firstChild); }
            var loading = document.createElement('p');
            loading.className = 'lle-peek__loading';
            loading.textContent = 'Loading Oscar dossier…';
            body.appendChild(loading);
            wrap.hidden = false;
            var closeBtn = wrap.querySelector('.lle-peek__close');
            if (closeBtn) { closeBtn.focus(); }

            if (peekReq) { peekReq.abort(); }
            peekReq = new AbortController();
            var sig = peekReq.signal;
            var entFetch = window.fetch(entityApiBase + encodeURIComponent(entityId), { credentials: 'same-origin', signal: sig }).then(function (r) { return r.ok ? r.json() : null; });
            var connFetch = connectionsApiBase
                ? window.fetch(connectionsApiBase + encodeURIComponent(entityId), { credentials: 'same-origin', signal: sig }).then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; })
                : Promise.resolve(null);

            Promise.all([entFetch, connFetch]).then(function (pair) {
                if (disposed || !peekDrawer || peekDrawer.hidden) { return; }
                var ent = pair[0];
                var conn = pair[1];
                while (body.firstChild) { body.removeChild(body.firstChild); }
                if (!ent || !ent.name) {
                    var err = document.createElement('p');
                    err.textContent = 'Dossier could not be loaded right now.';
                    body.appendChild(err);
                    return;
                }
                var h = document.createElement('h3');
                h.className = 'lle-peek__name';
                h.textContent = ent.name;
                body.appendChild(h);

                var noms = Number(ent.nominations) || 0;
                var wins = Number(ent.wins) || 0;
                var rate = noms > 0 ? Math.round((wins / noms) * 100) : 0;
                var stats = document.createElement('dl');
                stats.className = 'lle-peek__stats';
                [
                    ['Nominations', noms],
                    ['Wins', wins],
                    ['Win rate', rate + '%'],
                    ['Ceremonies', Number(ent.ceremonies) || 0]
                ].forEach(function (kv) {
                    var d = document.createElement('div');
                    var dt = document.createElement('dt'); dt.textContent = kv[0];
                    var dd = document.createElement('dd'); dd.textContent = String(kv[1]);
                    d.appendChild(dt); d.appendChild(dd); stats.appendChild(d);
                });
                body.appendChild(stats);

                if (Array.isArray(ent.categories) && ent.categories.length) {
                    var catH = document.createElement('h4');
                    catH.className = 'lle-peek__sub';
                    catH.textContent = 'Category Record';
                    body.appendChild(catH);
                    var catList = document.createElement('ul');
                    catList.className = 'lle-peek__cats';
                    ent.categories.slice(0, 6).forEach(function (cat) {
                        var li = document.createElement('li');
                        var nm = document.createElement('span'); nm.textContent = cat.name;
                        var cnt = document.createElement('strong'); cnt.textContent = cat.wins + 'W / ' + cat.nominations + 'N';
                        li.appendChild(nm); li.appendChild(cnt);
                        catList.appendChild(li);
                    });
                    body.appendChild(catList);
                }

                if (conn && Array.isArray(conn.rivals) && conn.rivals.length) {
                    var rivH = document.createElement('h4');
                    rivH.className = 'lle-peek__sub';
                    rivH.textContent = 'Head-to-Head Category Rivals';
                    body.appendChild(rivH);
                    var rivList = document.createElement('ul');
                    rivList.className = 'lle-peek__links';
                    conn.rivals.slice(0, 4).forEach(function (r) {
                        var li = document.createElement('li');
                        var a = document.createElement('a');
                        a.href = r.compare_url;
                        a.setAttribute('rel', 'nofollow');
                        a.setAttribute('data-lle-nav', '');
                        a.textContent = r.name + ' · Duel (' + r.beat_them + '–' + r.lost_to_them + ')';
                        li.appendChild(a);
                        rivList.appendChild(li);
                    });
                    body.appendChild(rivList);
                }

                if (conn && Array.isArray(conn.collaborators) && conn.collaborators.length) {
                    var colH = document.createElement('h4');
                    colH.className = 'lle-peek__sub';
                    colH.textContent = conn.collaborators_mode === 'alumni' ? 'Oscar-Decorated Alumni' : 'Frequent Oscar Collaborators';
                    body.appendChild(colH);
                    var colList = document.createElement('ul');
                    colList.className = 'lle-peek__links';
                    conn.collaborators.slice(0, 4).forEach(function (c) {
                        var li = document.createElement('li');
                        var a = document.createElement('a');
                        a.href = c.url;
                        a.textContent = c.name + ' (' + c.career_wins + 'W / ' + c.career_nominations + 'N)';
                        li.appendChild(a);
                        colList.appendChild(li);
                    });
                    body.appendChild(colList);
                }

                var foot = document.createElement('div');
                foot.className = 'lle-peek__foot';
                if (ent.url) {
                    var prof = document.createElement('a');
                    prof.className = 'lle-tl__action is-primary';
                    prof.href = ent.url;
                    prof.textContent = 'Full Oscar Profile';
                    foot.appendChild(prof);
                }
                var comp = document.createElement('a');
                comp.className = 'lle-tl__action';
                comp.href = buildCompareAddUrl(entityId);
                comp.setAttribute('rel', 'nofollow');
                comp.setAttribute('data-lle-nav', '');
                comp.textContent = '+ Compare';
                foot.appendChild(comp);
                body.appendChild(foot);
            }).catch(function () {});
        }

        listen(document, 'keydown', function (event) {
            if (event.key !== 'Escape') {
                return;
            }
            if (peekDrawer && !peekDrawer.hidden) {
                event.preventDefault();
                closeQuickPeek(true);
            } else if (root.classList.contains('is-drawer-open')) {
                event.preventDefault();
                closeDrawer(true);
            } else if (compareMode) {
                event.preventDefault();
                exitCompareMode(true);
            }
        });

        window.history.replaceState(historyState(window.location.href), '', window.location.href);
        listen(window, 'popstate', function (event) {
            var state = event.state && event.state.lle;
            if (!disposed && root.isConnected && state && state.base === new URL(base, window.location.href).pathname && state.url === window.location.href && isExplorerUrl(window.location.href)) {
                closeDrawer(false);
                exitCompareMode(false);
                closeQuickPeek(false);
                load(window.location.href, false);
            }
        });

        var combobox = attachTypeahead(root, {
            searchUrl: searchUrl,
            filterResult: function (result) {
                if (!compareMode) {
                    return true;
                }
                return Boolean(result && result.explore && result.explore.entity);
            },
            emptyText: function () {
                return compareMode
                    ? 'No film, person or studio matches to add to this comparison.'
                    : 'No film, person, ceremony, category or studio matches.';
            },
            onEscapeClosed: function () {
                if (compareMode) {
                    exitCompareMode(true);
                }
            },
            onChoose: function (result) {
                if (compareMode && result.explore && result.explore.entity) {
                    var nextUrl = buildCompareAddUrl(result.explore.entity);
                    exitCompareMode(false);
                    load(nextUrl, true).then(scrollToResults);
                    return;
                }
                exitCompareMode(false);
                load(buildExploreUrl(base, result.explore), true).then(scrollToResults);
            },
            onSubmit: function (query) {
                exitCompareMode(false);
                load(base + '?q=' + encodeURIComponent(query), true).then(scrollToResults);
            }
        });

        return function dispose() {
            disposed = true;
            requestId++;
            if (pending) { pending.abort(); }
            if (manifestRequest) { manifestRequest.abort(); }
            if (timelineReq) { timelineReq.abort(); }
            if (duelsReq) { duelsReq.abort(); }
            stopTimelinePlay();
            closeQuickPeek(false);
            if (peekDrawer && peekDrawer.parentNode) { peekDrawer.parentNode.removeChild(peekDrawer); }
            closeDrawer(false);
            exitCompareMode(false);
            root.classList.remove('has-mobile-drawer');
            combobox.dispose();
            listeners.forEach(function (remove) { remove(); });
            listeners = [];
            setBusy(false);
        };
    }

    function collectRoots(scope, selector) {
        var found = [];
        if (scope && scope.matches && scope.matches(selector)) {
            found.push(scope);
        }
        if (scope && scope.querySelectorAll) {
            Array.prototype.forEach.call(scope.querySelectorAll(selector), function (el) {
                if (found.indexOf(el) === -1) {
                    found.push(el);
                }
            });
        }
        return found;
    }

    function hasInstance(root) {
        return instances.some(function (entry) {
            return entry.root === root && root.isConnected;
        });
    }

    function mount(scope) {
        scope = scope || document;
        instances = instances.filter(function (entry) {
            if (!entry.root || !entry.root.isConnected) {
                entry.dispose();
                return false;
            }
            return true;
        });

        collectRoots(scope, '[data-lle-root]').forEach(function (root) {
            if (!hasInstance(root)) {
                instances.push({ root: root, dispose: createExplorer(root) });
            }
        });

        collectRoots(scope, '[data-lle-quick-search]').forEach(function (root) {
            if (!hasInstance(root)) {
                instances.push({ root: root, dispose: createQuickSearch(root) });
            }
        });
    }

    function teardown(scope) {
        instances = instances.filter(function (entry) {
            var inScope = !scope || scope === entry.root || (scope.contains && scope.contains(entry.root));
            if (inScope) {
                entry.dispose();
                return false;
            }
            return true;
        });
    }

    window.LunaraLedgerExplorer = { mount: mount, teardown: teardown };
    if (window.LunaraApp && typeof window.LunaraApp.register === 'function') {
        window.LunaraApp.register('ledger-explorer', function (scope) {
            mount(scope);
            return function () { teardown(scope); };
        });
    } else {
        window.addEventListener('lunara:page:mount', function (event) { mount(event.detail && event.detail.root); });
        window.addEventListener('lunara:page:teardown', function (event) { teardown(event.detail && event.detail.root); });
        if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { mount(document); }, { once: true }); }
        else { mount(document); }
    }
})();
