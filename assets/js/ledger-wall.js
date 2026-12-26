/*
 * The Wall: every nomination in the ledger as one square on a canvas. A column
 * is a ceremony, gold is a win.
 *
 * The squares paint from the small grid printed in the page. The names arrive
 * with the atlas and turn the Wall into an index: a search, a tap or a spotlight
 * lifts the squares of one film, person or studio out of their years, a filter
 * restacks what is left, and "By race" files the same squares by race.
 *
 * Spotlights play until the visitor touches anything, and never under reduced
 * motion. Everything on the canvas is also words: the story around it, the
 * tooltip, and arrow keys with a spoken readout.
 */
(function () {
    'use strict';

    const Atlas = window.LunaraLedgerAtlas;
    if (!Atlas || window.LunaraLedgerWall) return;

    const el = Atlas.el;
    const clear = Atlas.clear;
    const FAMILIES = Atlas.families;
    const SPOTLIGHT_MS = 8000; // The shortest reading time the site allows for anything that changes by itself.
    const STRIP_MAX = 60;

    function easeOut(t) { return 1 - Math.pow(1 - t, 3); }

    /** `newer` replaces the rows printed in the page when the page is older than the ledger. */
    function create(root, newer) {
        const stage = root.querySelector('[data-llv-stage]');
        const source = root.querySelector('[data-llv-grid]');
        const canvas = stage && stage.querySelector('canvas');
        const brush = canvas && canvas.getContext && canvas.getContext('2d');
        if (!brush || !source) return null;
        let grid = newer;
        if (!grid) try { grid = Atlas.decodeGrid(JSON.parse(source.textContent)); } catch (error) { return null; }

        const story = root.querySelector('[data-llv-story]');
        const detail = root.querySelector('[data-llv-detail]');
        const tip = root.querySelector('[data-llv-tip]');
        const spoken = root.querySelector('[data-llv-spoken]');
        const input = root.querySelector('[data-llv-find]');
        const playButton = root.querySelector('[data-llv-play]');
        const facesUrl = root.dataset.faces || '';
        const controller = new AbortController();
        const on = { signal: controller.signal };
        const total = grid.total;
        const timers = new Set();
        const queue = (root.dataset.spotlights || '').split(',').filter(Boolean);
        const starters = Array.from(detail.querySelectorAll('.llv-strip__item')); // The links the page came with.
        const float = function () { return new Float32Array(total); };
        // Each square has a place it left, a place it goes to and the place it is.
        const from = { x: float(), y: float(), w: float(), h: float() };
        const to = { x: float(), y: float(), w: float(), h: float() };
        const now = { x: float(), y: float(), w: float(), h: float() };
        const delay = float();
        const lifted = new Uint8Array(total);

        let atlas = null;
        let width = 0, height = 0, ratio = 1;
        let mode = 'years', family = 'all', winnersOnly = false;
        let spot = null, cursor = -1, pointed = -1;
        let dim = 1, dimFrom = 1, dimTo = 1;
        let started = 0, lasting = 0, longest = 0, frame = 0;
        let flags = [], bands = [], column = { left: 0, width: 0, base: 0 };
        let playing = false, held = false, visible = true, turn = 0, playTimer = 0;
        let colours = {};
        let successor = null;

        /* ---- Layout --------------------------------------------------- */

        function shows(row) {
            if (winnersOnly && !grid.won[row]) return false;
            const keys = FAMILIES[family];
            return !keys || keys.indexOf(grid.groups[grid.races[grid.race[row]].group].key) >= 0;
        }

        /** How many squares stand side by side, so that the squares are as large as they can be. */
        function fit(columnWidth, room, tallest) {
            let best = null;
            for (let across = 1; across <= 4; across++) {
                const px = columnWidth / across;
                const py = Math.min(px, room / Math.ceil(tallest / across));
                const size = Math.min(px, py * 1.6);
                if (!best || size * py > best.area) best = { across: across, px: px, py: py, area: size * py };
            }
            return best;
        }

        function place(row, x, y, w, h) { to.x[row] = x; to.y[row] = y; to.w[row] = w; to.h[row] = h; }

        function layoutYears() {
            const years = grid.ceremonies.length;
            const top = 22, foot = 28;
            const headroom = Math.min(48, height * 0.14);
            const base = height - foot;
            const columnWidth = width / years;
            const inner = columnWidth * (columnWidth > 8 ? 0.9 : 0.94);
            const counts = new Uint16Array(years);
            for (let i = 0; i < total; i++) if (shows(i)) counts[grid.cer[i]]++;
            const shape = fit(inner, base - top - headroom, Math.max(1, Math.max.apply(null, counts)));
            const w = Math.max(1 / ratio, shape.px - Math.max(0.6, shape.px * 0.2));
            const h = Math.max(1 / ratio, shape.py - Math.max(0.5, shape.py * 0.2));
            const stacked = new Uint16Array(years);
            column = { left: 0, width: columnWidth, base: base };
            for (let i = 0; i < total; i++) {
                const c = grid.cer[i];
                const x = c * columnWidth + (columnWidth - inner) / 2;
                if (!shows(i)) { place(i, x + inner / 2, base, 0, 0); continue; }
                const k = stacked[c]++;
                place(i, x + (k % shape.across) * shape.px, base - (Math.floor(k / shape.across) + 1) * shape.py, w, h);
            }
            flags = [];
            if (spot && spot.lift) liftYears(counts, shape, columnWidth, base, top);
        }

        /** The squares of the spotlight stand above their year, large enough to count. */
        function liftYears(counts, shape, columnWidth, base, top) {
            const perYear = new Map();
            spot.rows.forEach(function (row) {
                const c = grid.cer[row];
                if (!perYear.has(c)) perYear.set(c, []);
                perYear.get(c).push(row);
            });
            perYear.forEach(function (rows, c) {
                const roof = base - Math.ceil(counts[c] / shape.across) * shape.py - 7;
                const across = columnWidth > 8 && rows.length > 3 ? 2 : 1;
                const size = Math.min(columnWidth * 0.92 / across, 11);
                const lines = Math.ceil(rows.length / across);
                const step = Math.min(Math.max(size, 4.6) + 1.2, (roof - top) / lines);
                const left = c * columnWidth + (columnWidth - size * across) / 2;
                rows.forEach(function (row, k) {
                    place(row, left + (k % across) * size, roof - (Math.floor(k / across) + 1) * step, size - (columnWidth > 8 ? 1.2 : 0.4), Math.max(1.5, step - 1.2));
                });
                flags.push({ c: c, x: (c + 0.5) * columnWidth, y: roof - lines * step - 6, text: grid.ceremonies[c].year, won: rows.some(function (row) { return grid.won[row]; }) });
            });
            flags.sort(function (a, b) { return a.c - b.c; });
        }

        function layoutRaces() {
            const years = grid.ceremonies.length;
            const wide = width >= 760;
            const gutter = wide ? 152 : 0;
            const foot = 28, top = 8;
            const columnWidth = (width - gutter) / years;
            const inner = columnWidth * (columnWidth > 8 ? 0.9 : 0.94);
            const counts = grid.groups.map(function () { return new Uint16Array(years); });
            const shown = [];
            for (let i = 0; i < total; i++) if (shows(i)) counts[grid.races[grid.race[i]].group][grid.cer[i]]++;
            const across = columnWidth > 8 ? 3 : 1;
            let lines = 0;
            grid.groups.forEach(function (group) {
                const tallest = Math.max.apply(null, counts[group.index]);
                if (!tallest) return;
                const need = Math.ceil(tallest / across);
                shown.push({ group: group, lines: need });
                lines += need;
            });
            const gap = wide ? 9 : 20;
            const px = inner / across;
            const py = Math.min(px, (height - top - foot - gap * shown.length) / Math.max(1, lines));
            const w = Math.max(1 / ratio, px - Math.max(0.6, px * 0.2));
            const h = Math.max(1 / ratio, py - Math.max(0.5, py * 0.2));
            const bases = {};
            let y = top;
            bands = shown.map(function (band) {
                y += gap + band.lines * py;
                bases[band.group.index] = y;
                return { group: band.group, top: y - band.lines * py, base: y };
            });
            const stacked = grid.groups.map(function () { return new Uint16Array(years); });
            column = { left: gutter, width: columnWidth, base: y };
            flags = [];
            for (let i = 0; i < total; i++) {
                const c = grid.cer[i], g = grid.races[grid.race[i]].group;
                const x = gutter + c * columnWidth + (columnWidth - inner) / 2;
                if (!shows(i)) { place(i, x + inner / 2, bases[g] || y, 0, 0); continue; }
                const k = stacked[g][c]++;
                place(i, x + (k % across) * px, bases[g] - (Math.floor(k / across) + 1) * py, w, h);
            }
            if (spot && spot.lift) spot.rows.forEach(function (row) {
                const size = Math.max(7, to.w[row] * 1.9);
                if (to.w[row]) place(row, to.x[row] + to.w[row] / 2 - size / 2, to.y[row] + to.h[row] / 2 - size / 2, size, size);
            });
        }

        /** Sends every square to its place. lasting = 0 puts it there at once. */
        function arrange(duration, spread) {
            if (!width || !height) return;
            const moving = duration > 0 && !Atlas.reducedMotion() && !document.hidden;
            ['x', 'y', 'w', 'h'].forEach(function (key) { from[key].set(now[key]); });
            lifted.fill(0);
            bands = [];
            if (spot) spot.rows.forEach(function (row) { lifted[row] = 1; });
            if (mode === 'races') layoutRaces(); else layoutYears();
            dimFrom = dim;
            dimTo = spot ? 0.3 : 1;
            longest = 0;
            for (let i = 0; i < total; i++) { delay[i] = spread ? grid.cer[i] * spread : 0; }
            if (spot && spot.lift) {
                const step = Math.min(110, 1300 / Math.max(1, spot.rows.length));
                spot.rows.forEach(function (row, k) { delay[row] = 160 + k * step; });
            }
            for (let i = 0; i < total; i++) if (delay[i] > longest) longest = delay[i];
            started = performance.now();
            lasting = moving ? duration : 0;
            if (moving) { run(); return; }
            ['x', 'y', 'w', 'h'].forEach(function (key) { now[key].set(to[key]); });
            dim = dimTo;
            paint(1);
        }

        /* ---- Drawing -------------------------------------------------- */

        function run() { if (!frame) frame = window.requestAnimationFrame(tick); }

        function tick(time) {
            frame = 0;
            const spent = Math.max(0, time - started);
            let settled = spent >= lasting + longest;
            for (let i = 0; i < total; i++) {
                const t = lasting ? Math.min(1, Math.max(0, (spent - delay[i]) / lasting)) : 1;
                const p = settled ? 1 : easeOut(t);
                now.x[i] = from.x[i] + (to.x[i] - from.x[i]) * p;
                now.y[i] = from.y[i] + (to.y[i] - from.y[i]) * p;
                now.w[i] = from.w[i] + (to.w[i] - from.w[i]) * p;
                now.h[i] = from.h[i] + (to.h[i] - from.h[i]) * p;
            }
            dim = dimFrom + (dimTo - dimFrom) * Math.min(1, spent / 420);
            paint(lasting ? Math.min(1, spent / (lasting + longest)) : 1);
            if (!settled) run();
        }

        function squares(won, lit) {
            const snap = function (value) { return Math.round(value * ratio) / ratio; };
            for (let i = 0; i < total; i++) {
                if (grid.won[i] !== won || lifted[i] !== lit || now.w[i] < 0.2) continue;
                const w = Math.max(1 / ratio, snap(now.w[i])), h = Math.max(1 / ratio, snap(now.h[i]));
                brush.fillRect(snap(now.x[i]), snap(now.y[i]), w, h);
            }
        }

        function paint(progress) {
            brush.setTransform(ratio, 0, 0, ratio, 0, 0);
            brush.clearRect(0, 0, width, height);
            brush.globalAlpha = dim;
            brush.fillStyle = colours.square;
            squares(0, 0);
            brush.fillStyle = colours.won;
            squares(1, 0);
            brush.globalAlpha = 1;
            brush.fillStyle = spot && !spot.lift ? colours.square : colours.lit;
            squares(0, 1);
            brush.fillStyle = spot && !spot.lift ? colours.won : colours.litWon;
            squares(1, 1);
            axis();
            if (mode === 'races') names();
            raise(progress);
            if (cursor >= 0) point();
        }

        function font(size, weight) { brush.font = (weight || 400) + ' ' + size + 'px ' + colours.font; }

        function axis() {
            font(13);
            brush.textBaseline = 'alphabetic';
            brush.textAlign = 'center';
            brush.fillStyle = colours.muted;
            const room = 52;
            let last = -room;
            grid.ceremonies.forEach(function (ceremony, c) {
                const x = column.left + (c + 0.5) * column.width;
                if (ceremony.sort % 10 === 0 && x - last >= room && x > 16 && x < width - 14) {
                    brush.fillText(String(ceremony.sort), x, column.base + 21);
                    brush.fillRect(Math.round(x), column.base + 3, 1, 5);
                    last = x;
                }
            });
            brush.globalAlpha = 0.45;
            brush.fillRect(column.left, column.base + 2, width - column.left, 1);
            brush.globalAlpha = 1;
        }

        function names() {
            font(13);
            const wide = column.left > 0;
            brush.textAlign = 'left';
            brush.fillStyle = colours.ink;
            brush.textBaseline = wide ? 'middle' : 'alphabetic';
            bands.forEach(function (band) {
                brush.fillText(band.group.name, 0, wide ? (band.top + band.base) / 2 : band.top - 5);
            });
        }

        /**
         * The years over lifted squares. The first, the last and the wins come
         * first. No label covers another, or a square beside its own.
         */
        function raise(progress) {
            if (!flags.length || progress < 0.55) return;
            font(13, 600);
            brush.textAlign = 'center';
            brush.textBaseline = 'alphabetic';
            brush.globalAlpha = Math.min(1, (progress - 0.55) / 0.3);
            const taken = [];
            const order = flags.slice().sort(function (a, b) {
                const rank = function (flag) { return flag === flags[0] || flag === flags[flags.length - 1] ? 0 : flag.won ? 1 : 2; };
                return rank(a) - rank(b) || a.c - b.c;
            });
            order.forEach(function (flag) {
                const half = brush.measureText(flag.text).width / 2;
                const x = Math.min(width - half - 1, Math.max(half + 1, flag.x));
                const clash = taken.some(function (other) { return Math.abs(other.x - x) < other.half + half + 8; });
                if (clash) return;
                taken.push({ x: x, half: half });
                const y = flags.reduce(function (top, other) { return Math.abs(other.x - x) < half + column.width / 2 + 2 ? Math.min(top, other.y) : top; }, flag.y);
                brush.fillStyle = flag.won ? colours.litWon : colours.ink;
                brush.fillText(flag.text, x, Math.max(12, y));
                if (flag.y - y > 8) { brush.globalAlpha *= 0.5; brush.fillRect(Math.round(flag.x), y + 4, 1, flag.y - y); brush.globalAlpha = Math.min(1, (progress - 0.55) / 0.3); }
            });
            brush.globalAlpha = 1;
        }

        /** Marks the square under the pointer, its rivals and its year. */
        function point() {
            const c = grid.cer[cursor];
            const x = column.left + c * column.width;
            brush.fillStyle = colours.ink;
            brush.globalAlpha = 0.1;
            brush.fillRect(x, 0, Math.max(2, column.width), column.base + 2);
            brush.globalAlpha = 0.85;
            for (let i = grid.ceremonies[c].start; i < grid.ceremonies[c].start + grid.ceremonies[c].count; i++) {
                if (grid.race[i] === grid.race[cursor] && !lifted[i]) brush.fillRect(now.x[i], now.y[i], now.w[i], now.h[i]);
            }
            brush.globalAlpha = 1;
            const grow = Math.max(0, 9 - now.w[cursor]) / 2 + 1;
            brush.fillStyle = colours.ground;
            brush.fillRect(now.x[cursor] - grow - 2, now.y[cursor] - grow - 2, now.w[cursor] + grow * 2 + 4, now.h[cursor] + grow * 2 + 4);
            brush.fillStyle = grid.won[cursor] ? colours.litWon : colours.lit;
            brush.fillRect(now.x[cursor] - grow, now.y[cursor] - grow, now.w[cursor] + grow * 2, now.h[cursor] + grow * 2);
        }

        /* ---- Reading a square ------------------------------------------ */

        function describe(row) {
            const ceremony = grid.ceremonies[grid.cer[row]];
            const race = atlas ? atlas.raceName(grid.race[row], ceremony.number) : grid.races[grid.race[row]].name;
            const credit = atlas ? atlas.credit(row, 3) : '';
            const film = atlas ? atlas.filmName(row) : '';
            const lead = grid.groups[grid.races[grid.race[row]].group].key === 'picture' && film ? film : credit || film || race;
            return {
                where: ceremony.year + ' · ' + race, lead: lead, second: lead === film ? credit : film,
                result: grid.result(row)
            };
        }

        function showTip(row, x, y) {
            const words = describe(row);
            clear(tip);
            tip.appendChild(el('span', 'llv-tip__where', words.where));
            tip.appendChild(el('strong', 'llv-tip__lead', words.lead));
            if (words.second) tip.appendChild(el('span', 'llv-tip__second', words.second));
            tip.appendChild(el('span', 'llv-tip__result' + (grid.won[row] ? ' is-won' : ''), words.result));
            tip.hidden = false;
            const box = tip.getBoundingClientRect();
            const left = Math.min(width - box.width, Math.max(0, x - box.width / 2));
            const above = y - box.height - 18;
            tip.style.transform = 'translate(' + Math.round(left) + 'px,' + Math.round(above > -40 ? above : y + 18) + 'px)';
        }

        function hideTip() {
            tip.hidden = true;
            if (cursor >= 0) { cursor = -1; if (!frame) paint(1); }
        }

        function nearest(x, y, reach) {
            let best = -1, distance = reach * reach;
            for (let i = 0; i < total; i++) {
                if (now.w[i] < 0.5) continue;
                const dx = Math.max(now.x[i] - x, 0, x - now.x[i] - now.w[i]);
                const dy = Math.max(now.y[i] - y, 0, y - now.y[i] - now.h[i]);
                const d = dx * dx + dy * dy;
                if (d < distance || (d === distance && lifted[i])) { best = i; distance = d; if (!d) break; }
            }
            return best;
        }

        /** The square a finger means: the year under it, at a height the finger does not cover. */
        function above(x, y) {
            const c = Math.max(0, Math.min(grid.ceremonies.length - 1, Math.floor((x - column.left) / column.width)));
            const year = grid.ceremonies[c];
            let best = -1, distance = Infinity;
            for (let i = year.start; i < year.start + year.count; i++) {
                const d = Math.abs(now.y[i] + now.h[i] / 2 - y);
                if (now.w[i] >= 0.5 && d < distance) { best = i; distance = d; }
            }
            return best;
        }

        function moveCursor(row, spoke) {
            cursor = row;
            if (!frame) paint(1);
            showTip(row, now.x[row] + now.w[row] / 2, now.y[row]);
            if (spoke) {
                const words = describe(row);
                spoken.textContent = [words.where, words.lead, words.second, words.result].filter(Boolean).join('. ');
            }
        }

        /* ---- The story --------------------------------------------------- */

        function tallies() {
            let count = 0, wins = 0;
            for (let i = 0; i < total; i++) if (shows(i)) { count += grid.official[i]; wins += grid.won[i]; }
            return { count: count, wins: wins };
        }

        function chip(text, detail, won, act) {
            const item = el('li', 'llv-strip__item');
            const button = el('button', 'llv-strip__button' + (won ? ' is-won' : ''));
            button.type = 'button';
            button.appendChild(el('span', 'llv-strip__year', detail));
            button.appendChild(el('span', 'llv-strip__name', text));
            if (won) button.appendChild(el('span', 'llv-sr', 'Won'));
            button.addEventListener('click', act);
            item.appendChild(button);
            return item;
        }

        function action(text, href) {
            const link = el('a', 'llv-link', text);
            link.href = href;
            return link;
        }

        /** The name of the light above the Wall, and what it is made of below. */
        function tell() {
            const words = el('div', 'llv-story__words');
            const strip = el('ul', 'llv-strip');
            const actions = el('div', 'llv-actions');
            clear(story);
            clear(detail);
            if (spot && spot.entity) {
                const entity = spot.entity;
                const film = entity.kind === 'film';
                story.appendChild(Atlas.plate(facesUrl, entity));
                words.appendChild(el('p', 'llv-story__name', entity.name));
                words.appendChild(el('p', 'llv-story__line', (film ? '' : atlas.role(entity) + '. ') + atlas.tally(entity) + ', ' + atlas.years(entity) + '.'));
                actions.appendChild(action('Open the full record', atlas.url(entity)));
                if (entity.kind === 'person' && root.dataset.connect) actions.appendChild(action('Connect to anyone', root.dataset.connect + '?from=' + entity.id));
                entity.rows.slice(0, STRIP_MAX).forEach(function (row) {
                    const ceremony = grid.ceremonies[grid.cer[row]];
                    const target = film ? atlas.people[row].map(function (index) { return atlas.entity('name', index); })[0] : (atlas.film[row] >= 0 ? atlas.entity('film', atlas.film[row]) : null);
                    const race = atlas.raceName(grid.race[row], ceremony.number);
                    strip.appendChild(chip(film ? race : atlas.filmName(row) || race, film ? atlas.credit(row, 1) : ceremony.year, grid.won[row], function () {
                        if (target) light(target, true); else window.location.href = atlas.ceremonyUrl(ceremony.number);
                    }));
                });
            } else if (spot) {
                const ceremony = spot.ceremony;
                const wins = spot.rows.filter(function (row) { return grid.won[row]; });
                const nominations = spot.rows.filter(function (row) { return grid.official[row]; });
                words.appendChild(el('p', 'llv-story__name', ceremony.label + ' Academy Awards, ' + ceremony.year));
                words.appendChild(el('p', 'llv-story__line', Atlas.plural(nominations.length, 'nomination') + ', ' + Atlas.plural(wins.length, 'win') + '.'));
                actions.appendChild(action('Open the ceremony', atlas.ceremonyUrl(ceremony.number)));
                if (root.dataset.play) actions.appendChild(action('Play this year', root.dataset.play + ceremony.number + '/'));
                wins.slice(0, STRIP_MAX).forEach(winner, strip);
            } else {
                const sum = tallies();
                const all = family === 'all';
                const button = root.querySelector('[data-llv-family="' + family + '"]');
                words.appendChild(el('p', 'llv-story__name', all ? (winnersOnly ? 'Every win' : 'Every nomination') : button ? button.textContent : ''));
                words.appendChild(el('p', 'llv-story__line', Atlas.plural(sum.count, winnersOnly ? 'win' : 'nomination') + (winnersOnly ? '' : ', ' + Atlas.plural(sum.wins, 'win')) + ' across ' + grid.ceremonies.length + ' ceremonies.'));
                if (atlas && !all) {
                    let left = 40;
                    for (let i = total - 1; i >= 0 && left; i--) if (grid.won[i] && shows(i)) { winner.call(strip, i); left--; }
                } else if (atlas) {
                    queue.map(function (id) { return atlas.find(id); }).filter(Boolean).forEach(function (entity) {
                        strip.appendChild(chip(entity.name, atlas.role(entity), false, function () { stop(); light(entity, true); }));
                    });
                } else {
                    starters.forEach(function (link) { strip.appendChild(link); });
                }
            }
            story.appendChild(words);
            if (strip.firstChild) detail.appendChild(strip);
            if (actions.firstChild) detail.appendChild(actions);
        }

        /** A winner on the strip ("this"): the film for Best Picture, the person for the rest. */
        function winner(row) {
            const picture = grid.groups[grid.races[grid.race[row]].group].key === 'picture';
            const person = !picture && atlas.people[row].length ? atlas.entity('name', atlas.people[row][0]) : null;
            const film = atlas.film[row] >= 0 ? atlas.entity('film', atlas.film[row]) : null;
            const target = person || film;
            this.appendChild(chip(person ? atlas.credit(row, 1) : film ? film.name : atlas.credit(row, 1), spot ? atlas.raceName(grid.race[row], grid.ceremonies[grid.cer[row]].number) : grid.ceremonies[grid.cer[row]].year, true, function () {
                if (target) light(target, true);
            }));
        }

        /* ---- What the visitor does --------------------------------------- */

        function mark() {
            root.querySelectorAll('[data-llv-family]').forEach(function (button) { button.setAttribute('aria-pressed', String(button.dataset.llvFamily === family)); });
            root.querySelectorAll('[data-llv-mode]').forEach(function (button) { button.setAttribute('aria-pressed', String(button.dataset.llvMode === mode)); });
            const wins = root.querySelector('[data-llv-winners]');
            if (wins) wins.setAttribute('aria-pressed', String(winnersOnly));
            root.classList.toggle('is-by-race', mode === 'races');
        }

        function light(entity, chosen) {
            spot = entity ? { entity: entity, rows: entity.rows, lift: true } : null;
            if (spot && !entity.rows.every(shows)) { family = 'all'; winnersOnly = false; }
            if (chosen) remember(entity);
            hideTip();
            mark();
            tell();
            arrange(620, 0);
        }

        function openYear(ceremony) {
            const rows = [];
            for (let i = ceremony.start; i < ceremony.start + ceremony.count; i++) rows.push(i);
            spot = { ceremony: ceremony, rows: rows, lift: false };
            family = 'all';
            winnersOnly = false;
            remember(null);
            hideTip();
            mark();
            tell();
            arrange(500, 0);
        }

        /** The address keeps the choice, so a copied link opens the same light. */
        function remember(entity) {
            if (!window.history || !window.history.replaceState) return;
            const bare = window.location.pathname + window.location.search;
            window.history.replaceState(window.history.state, '', entity ? bare + '#' + entity.id : bare);
        }

        function choose(item) {
            stop();
            if (item.kind === 'race') {
                const key = grid.groups[item.index].key;
                const match = Object.keys(FAMILIES).filter(function (name) { return FAMILIES[name] && FAMILIES[name].indexOf(key) >= 0; })[0];
                spot = null;
                if (match) family = match; else mode = 'races';
                hideTip(); mark(); tell(); arrange(700, 4);
            } else if (item.kind === 'ceremony') {
                openYear(grid.ceremonies[item.index]);
            } else {
                light(item, true);
            }
            if (input) input.value = item.name;
            Atlas.hideKeyboard();
            spoken.textContent = item.name + '. ' + (item.meta || '');
        }

        /* ---- Spotlights ----------------------------------------------------- */

        function wait(fn, ms) {
            const id = window.setTimeout(function () { timers.delete(id); fn(); }, ms);
            timers.add(id);
            return id;
        }

        function next() {
            window.clearTimeout(playTimer);
            if (!playing) return;
            if (held || !visible || document.hidden || !atlas || Atlas.touched()) { playTimer = wait(next, 1200); return; }
            const entity = atlas.find(queue[turn++ % queue.length]);
            if (entity) light(entity, false);
            playTimer = wait(next, entity ? SPOTLIGHT_MS : 0);
        }

        function play(soon) {
            if (!queue.length || Atlas.reducedMotion()) return;
            playing = true;
            playButton.hidden = false;
            playButton.textContent = 'Pause';
            story.setAttribute('aria-live', 'off');
            window.clearTimeout(playTimer);
            playTimer = wait(next, soon);
        }

        /** Any choice ends the spotlights for good; only the Play button starts them again. */
        function stop() {
            if (playing) { playing = false; window.clearTimeout(playTimer); playButton.textContent = 'Play'; }
            story.setAttribute('aria-live', 'polite');
        }

        function surprise() {
            if (!atlas) return;
            stop();
            const film = Math.random() < 0.4;
            const book = film ? atlas.films : atlas.names;
            const known = [];
            book.rows.forEach(function (rows, index) { if (rows.length >= (film ? 7 : 5)) known.push(index); });
            light(atlas.entity(film ? 'film' : 'name', known[Math.floor(Math.random() * known.length)]), true);
        }

        /* ---- Wiring ----------------------------------------------------------- */

        function read() {
            const style = window.getComputedStyle(root);
            const pick = function (name, fallback) { return style.getPropertyValue(name).trim() || fallback; };
            colours = {
                square: pick('--llv-square', '#34506c'), won: pick('--llv-won', '#c9a961'), lit: pick('--llv-lit', '#fafbfc'), litWon: pick('--llv-lit-won', '#f0cf7e'),
                ink: pick('--llv-ink', '#fafbfc'), muted: pick('--llv-muted', '#b7c0cc'), ground: pick('--llv-deep', '#050b12'), font: window.getComputedStyle(stage).fontFamily || 'Georgia, serif'
            };
        }

        function measure() {
            const box = stage.getBoundingClientRect();
            const wide = Math.round(box.width), tall = Math.round(box.height);
            if (!wide || !tall || (wide === width && tall === height)) return false;
            width = wide;
            height = tall;
            ratio = Math.min(3, window.devicePixelRatio || 1);
            canvas.width = Math.round(width * ratio);
            canvas.height = Math.round(height * ratio);
            return true;
        }

        read();
        measure();
        // The first picture: every year rises from the ground, one after the other.
        for (let i = 0; i < total; i++) { now.x[i] = (grid.cer[i] + 0.5) * width / grid.ceremonies.length; now.y[i] = height - 28; }
        mark();
        tell();
        root.classList.add('is-live');
        arrange(760, 13);

        const sized = new ResizeObserver(function () { if (measure()) { read(); arrange(0, 0); } });
        sized.observe(stage);
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { if (!controller.signal.aborted) { read(); if (!frame) paint(1); } });

        const seen = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) { visible = entries[0].isIntersecting; }) : null;
        if (seen) seen.observe(stage);

        const fetchAtlas = function () { return Atlas.load(root.dataset.atlas); };
        fetchAtlas().then(function (answer) {
            if (controller.signal.aborted) return;
            if (answer.key !== grid.key) {
                dispose();
                successor = create(root, answer);
                return;
            }
            atlas = answer;
            root.classList.add('is-ready');
            if (!spot) tell();
            const wanted = atlas.find(window.location.hash.slice(1));
            if (wanted) { light(wanted, false); story.setAttribute('aria-live', 'polite'); return; }
            play(2400);
        }).catch(function () { root.classList.add('is-offline'); });

        let finder = null;
        if (input) {
            finder = Atlas.combobox(input, { atlas: fetchAtlas, limit: 9, onPick: choose });
            input.addEventListener('focus', stop, on);
            if (input.form) input.form.addEventListener('submit', function (event) {
                if (!atlas || input.value.trim().length < 2) return;
                event.preventDefault();
                finder.best().then(function (item) { if (item) choose(item); else input.form.submit(); });
            }, on);
        }

        root.addEventListener('click', function (event) {
            const button = event.target.closest('button');
            if (!button || !root.contains(button)) return;
            if (button.dataset.llvFamily !== undefined) {
                stop(); spot = null; family = button.dataset.llvFamily; remember(null); mark(); tell(); arrange(760, 5);
            } else if (button.dataset.llvMode !== undefined) {
                if (button.dataset.llvMode === mode) return;
                stop(); mode = button.dataset.llvMode; mark(); measure(); arrange(900, 4);
            } else if (button.hasAttribute('data-llv-winners')) {
                stop(); if (spot) { spot = null; remember(null); } winnersOnly = !winnersOnly; mark(); tell(); arrange(760, 5);
            } else if (button.hasAttribute('data-llv-surprise')) {
                surprise();
            } else if (button.hasAttribute('data-llv-play')) {
                if (playing) stop(); else play(60);
            }
        }, on);
        root.addEventListener('click', function (event) {
            const link = event.target.closest('[data-llv-spot]');
            const entity = link && atlas && !event.metaKey && !event.ctrlKey && !event.shiftKey ? atlas.find(link.dataset.llvSpot) : null;
            if (!entity) return;
            event.preventDefault();
            stop();
            light(entity, true);
        }, on);

        const at = function (event) { const box = canvas.getBoundingClientRect(); return { x: event.clientX - box.left, y: event.clientY - box.top }; };
        // A finger that slides along the years reads them. Up and down still scrolls the page (touch-action in the stylesheet).
        let slide = null, letGo = 0;
        canvas.addEventListener('pointerdown', function (event) { slide = event.pointerType === 'touch' ? { from: event.clientX, reads: false } : null; }, on);
        canvas.addEventListener('pointermove', function (event) {
            const spotAt = at(event);
            let row;
            if (event.pointerType === 'touch') {
                if (!slide || (!slide.reads && Math.abs(event.clientX - slide.from) < 8)) return;
                if (!slide.reads) { slide.reads = true; stop(); window.clearTimeout(letGo); }
                row = above(spotAt.x, spotAt.y - 34);
            } else {
                row = nearest(spotAt.x, spotAt.y, 9);
            }
            if (row === pointed && row >= 0) return;
            pointed = row;
            canvas.classList.toggle('is-over', row >= 0);
            if (row < 0) hideTip(); else moveCursor(row, false);
        }, on);
        canvas.addEventListener('pointerenter', function () { held = true; }, on);
        canvas.addEventListener('pointerleave', function () {
            held = false;
            pointed = -1;
            // The words stay a moment after the finger lets go; the hand was over them.
            if (slide && slide.reads) letGo = wait(hideTip, 3500);
            else if (document.activeElement !== canvas) hideTip();
            slide = null;
        }, on);
        root.addEventListener('focusin', function () { held = true; }, on);
        root.addEventListener('focusout', function () { held = false; }, on);
        canvas.addEventListener('blur', hideTip, on);
        canvas.addEventListener('click', function (event) {
            const spotAt = at(event);
            const row = nearest(spotAt.x, spotAt.y, 22);
            if (row < 0) { if (spot) { stop(); spot = null; remember(null); tell(); arrange(520, 0); } return; }
            stop();
            open(row);
        }, on);

        /** A square opens its film; without a film, the person; without either, the year. */
        function open(row) {
            if (!atlas) return;
            const picture = grid.groups[grid.races[grid.race[row]].group].key === 'picture';
            const again = spot && spot.entity && spot.entity.kind === 'film' && atlas.film[row] === spot.entity.index && !picture;
            if (atlas.film[row] >= 0 && !(again && atlas.people[row].length)) light(atlas.entity('film', atlas.film[row]), true);
            else if (atlas.people[row].length) light(atlas.entity('name', atlas.people[row][0]), true);
            else openYear(grid.ceremonies[grid.cer[row]]);
        }

        canvas.addEventListener('keydown', function (event) {
            const move = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, 1], ArrowDown: [0, -1] }[event.key];
            if (move) {
                event.preventDefault();
                stop();
                if (cursor < 0) { const last = grid.ceremonies[grid.ceremonies.length - 1]; moveCursor(last.start, true); return; }
                const c = grid.cer[cursor], here = grid.ceremonies[c];
                if (move[0]) {
                    const beside = grid.ceremonies[c + move[0]];
                    if (beside) moveCursor(beside.start + Math.min(beside.count - 1, cursor - here.start), true);
                } else {
                    moveCursor(Math.min(here.start + here.count - 1, Math.max(here.start, cursor + move[1])), true);
                }
            } else if (event.key === 'Enter' && cursor >= 0) {
                event.preventDefault();
                open(cursor);
            } else if (event.key === 'Escape') {
                if (cursor >= 0) hideTip();
                else if (spot) { spot = null; remember(null); tell(); arrange(520, 0); }
            }
        }, on);

        function dispose() {
            if (successor) { successor(); return; }
            controller.abort();
            sized.disconnect();
            if (seen) seen.disconnect();
            if (finder) finder.destroy();
            timers.forEach(function (id) { window.clearTimeout(id); });
            if (frame) window.cancelAnimationFrame(frame);
            root.classList.remove('is-live', 'is-ready');
        }

        return dispose;
    }

    window.LunaraLedgerWall = { create: create };
    Atlas.register('ledger-wall', '[data-ledger-wall]', create);
})();
