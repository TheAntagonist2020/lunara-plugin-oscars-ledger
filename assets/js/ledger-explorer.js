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
            fit();
        }

        /** The keyboard of a phone lies over the page. The answers end above it. */
        function fit() {
            var eye = window.visualViewport;
            if (list.hidden || !eye || !window.matchMedia('(hover: none)').matches || window.getComputedStyle(list).position !== 'absolute') { return; }
            var top = list.getBoundingClientRect().top - document.documentElement.getBoundingClientRect().top - eye.pageTop;
            list.style.maxHeight = Math.max(170, Math.round(eye.height - top - 8)) + 'px';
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
                /* Films and people come first, and the one with the strongest answer leads. */
                var most = function (spec) { return Math.max.apply(null, [0].concat((Array.isArray(grouped[spec[0]]) ? grouped[spec[0]] : []).map(function (item) { return Number(item && item.nominations) || 0; }))); };
                GROUPS.slice(0, 2).sort(function (a, b) { return most(b) - most(a); }).concat(GROUPS.slice(2)).forEach(function (spec) {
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

                    var row = document.createElement('li');
                    var answers = document.createElement('ul');
                    row.className = 'lle-suggest__row is-' + spec[0];
                    row.setAttribute('role', 'presentation');
                    answers.setAttribute('role', 'group');
                    answers.setAttribute('aria-label', spec[1]);
                    row.appendChild(answers);
                    list.appendChild(row);
                    bucket.filter(function (item) { return item.image; }).concat(bucket.filter(function (item) { return !item.image; })).forEach(function (result) {
                        var index = results.length;
                        results.push(result);
                        answers.appendChild(buildOptionElement(result, index, idPrefix));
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

        listen(list, 'mousedown', function (event) { event.preventDefault(); }); // The field keeps the focus until the choice.
        listen(list, 'click', function (event) {
            var option = event.target && event.target.closest ? event.target.closest('[data-lle-option]') : null;
            if (option && list.contains(option)) { choose(Number(option.getAttribute('data-lle-option'))); }
        });
        if (window.visualViewport) { listen(window.visualViewport, 'resize', fit); }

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
        ['wall', 'filters', 'chips', 'debrief', 'status', 'results', 'pager'].forEach(function (name) {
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

        /* The search field of a phone waits behind the word Find, at the top of the stage. */
        var stage = root.querySelector('[data-lle-stage]');
        var findBtn = root.querySelector('[data-lle-find]');

        function find(open) {
            if (!stage || !findBtn) { return; }
            stage.classList.toggle('is-finding', open);
            findBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        /** An answer is chosen: the keyboard of a phone goes, and the wall is free again. */
        function found() {
            var field = searchForm && searchForm.querySelector('input[name="q"]');
            if (field && touches.matches) { field.blur(); }
            find(false);
        }

        if (findBtn && searchForm) {
            listen(findBtn, 'click', function () { find(true); combobox.focus(); });
            listen(searchForm, 'focusin', function (event) {
                find(true);
                if (event.target.name !== 'q' || !touches.matches) { return; }
                /* The field goes to the top: more room for the answers above the keyboard. The header of the site goes away with the page, up to 1024px. */
                window.scrollBy({ top: searchForm.getBoundingClientRect().top - (window.innerWidth > 1024 ? parseFloat(window.getComputedStyle(stage).scrollMarginTop) : 0) - 5, behavior: 'instant' });
            });
            listen(searchForm, 'focusout', function () {
                window.setTimeout(function () {
                    var field = searchForm.querySelector('input[name="q"]');
                    if (!disposed && !compareMode && !searchForm.contains(document.activeElement) && !(field && field.value)) { find(false); }
                }, 160);
            });
        }

        function enterCompareMode() {
            find(true);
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
            return stamp && stamp.schema === snapshotConfig.schema && stamp.generation === snapshotConfig.generation && age >= -5 && age <= Math.min(300, Number(snapshotConfig.max_age) || 300);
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
            if (!entry || !trustedSnapshotUrl(entry.url) || !freshSnapshot({ schema: snapshotConfig.schema, generation: snapshotConfig.generation, created_at: entry.created_at })) { return fallback(); }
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

        /* The wall asks for its next decade before it goes there. An answer is used one time. */
        var warmed = {};
        function ready(url) {
            if (!warmed[url]) {
                warmed[url] = fragment(url);
                warmed[url].catch(function () { delete warmed[url]; });
            }
            return warmed[url].then(function (data) { return data && data.regions ? data.regions.wall : ''; });
        }

        function load(url, push, focusName) {
            if (disposed || !isExplorerUrl(url)) { return Promise.resolve(); }
            var sequence = ++requestId;
            if (pending) {
                pending.abort();
            }
            pending = abortable();
            setBusy(true);
            var asked = warmed[url] || fragment(url, pending ? pending.signal : undefined);
            delete warmed[url];
            return asked.then(function (data) {
                if (disposed || sequence !== requestId) { return; }
                var fresh = data && data.regions ? data.regions : {};
                if (!isExplorerUrl(data && data.url) || !Object.keys(regions).every(function (name) { return typeof fresh[name] === 'string'; })) {
                    throw new Error('Invalid Explorer fragment');
                }
                Object.keys(regions).forEach(function (name) {
                    if (name === 'wall' && wall) {
                        wall.swap(fresh.wall);
                    } else if (regions[name] && typeof fresh[name] === 'string') {
                        regions[name].innerHTML = fresh[name];
                    }
                });
                complete();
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

        /** The wall answers every choice, so the reader goes back to it. */
        function scrollToWall() {
            if (disposed || !stage) { return; }
            var top = stage.getBoundingClientRect().top;
            if (top < -80) {
                stage.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
            }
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
            /* A finger looks first: the picture of a card opens the quick look, and the name below it opens the page. */
            var looked = look && event.target && event.target.closest ? event.target.closest('[data-lle-quick-peek], .lle-look [data-lle-look]') || (touches.matches ? event.target.closest('[data-lle-look]') : null) : null;
            if (looked && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey) {
                event.preventDefault();
                look.open(looked.getAttribute('data-lle-quick-peek') || looked.getAttribute('data-lle-look'), looked);
                return;
            }

            var link = event.target && event.target.closest ? event.target.closest('a[data-lle-nav]') : null;
            if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            event.preventDefault();
            var startCompare = link.hasAttribute('data-lle-compare-start');
            var turnsPage = regions.pager && regions.pager.contains(link);
            exitCompareMode(false);
            closeDrawer(false);
            if (look) { look.close(); }
            load(link.href, true).then(function () {
                if (startCompare && !disposed) {
                    enterCompareMode();
                }
                if (turnsPage) { scrollToResults(); } else { scrollToWall(); }
            });
        });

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
                    load(duel.explore_url, true).then(scrollToWall);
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

        listen(document, 'keydown', function (event) {
            if (event.key !== 'Escape') {
                return;
            }
            if (root.classList.contains('is-drawer-open')) {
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
                if (look) { look.close(); }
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
                    found();
                    load(nextUrl, true).then(scrollToWall);
                    return;
                }
                exitCompareMode(false);
                found();
                load(buildExploreUrl(base, result.explore), true).then(scrollToWall);
            },
            onSubmit: function (query) {
                exitCompareMode(false);
                found();
                load(base + '?q=' + encodeURIComponent(query), true).then(scrollToWall);
            }
        });

        Array.prototype.forEach.call(root.querySelectorAll('[data-lle-random-duel]'), function (button) { button.hidden = !duelsUrl; });

        var touches = window.matchMedia ? window.matchMedia('(hover: none)') : { matches: false };
        var look = window.LunaraLedgerLook ? window.LunaraLedgerLook.create(root, { base: base, compare: buildCompareAddUrl }) : null;
        root.classList.toggle('can-look', Boolean(look));

        /* The pictures of the first view (ledger-mosaic.js). Without that script the server's wall takes the place of the old one. */
        var wall = window.LunaraLedgerMosaic ? window.LunaraLedgerMosaic.create(root, {
            base: base,
            filtered: root.hasAttribute('data-lle-chosen'), // Not the address: a link from another site can add a mark of its own to it.
            go: load,
            ready: ready
        }) : null;

        /*
         * On a slow line the wall comes first. The pictures below it wait until it is complete (ledger-mosaic.css), or until the visitor goes on or chooses another wall.
         * A visitor whom the browser has put below the wall already, on the way back, sees them first.
         */
        function complete() { root.classList.add('is-complete'); }
        if (wall && !(window.scrollY > 0)) {
            wall.first.then(complete);
            listen(window, 'scroll', complete);
        } else {
            complete();
        }

        return function dispose() {
            disposed = true;
            if (wall) { wall.dispose(); }
            requestId++;
            if (pending) { pending.abort(); }
            if (manifestRequest) { manifestRequest.abort(); }
            if (duelsReq) { duelsReq.abort(); }
            if (look) { look.dispose(); }
            closeDrawer(false);
            exitCompareMode(false);
            root.classList.remove('has-mobile-drawer', 'can-look');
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
