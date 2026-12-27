/*
 * About the Oscar Ledger (includes/class-aat-about-page.php): the 4 numbers of the ledger, counted
 * in front of the reader.
 *
 * The picture is made of as many pieces as the ledger has nominations. In the wall of all Best
 * Pictures the pieces of one scene are the nominations of its year, so the scene is whole. Then the
 * pieces leave it, and each number counts the pieces, the gold ones or the categories while they
 * arrive. Nothing here is an ornament: what lies on the stage is what the number says.
 *
 * One call of WebGL draws all pieces. Without it, or without this script, the wall stands here as a
 * picture and the numbers stand as words.
 */
(function () {
    'use strict';

    const Atlas = window.LunaraLedgerAtlas;
    if (!Atlas) return;
    const el = Atlas.el;

    const FIRST_RACE = 35;  // "#" is the first category in the line of categories.
    const WAIT = 2800;      // Nobody did anything for so long: the pieces begin to move.
    const REST = 4600;      // How long a number rests while they play.
    const TIME = [2300, 3000, 2600, 3000]; // How long the way to each picture takes.
    const SPREAD = [0.55, 0.62, 0.86, 0.6]; // Which part of that time lies between the first piece and the last one.
    const GLASS = [1.1, 2.6, 2.6, 2.6]; // The glass under a finger: 2.6 makes a piece in its middle 3.6 times as large.

    const VERTEX = [
        'attribute vec4 a_from, a_to, a_part, a_kind, a_tone;',
        'uniform vec2 u_size, u_hot; uniform vec4 u_glass; uniform float u_dpr, u_time, u_spread, u_bend, u_burst;',
        'varying vec4 v_part; varying vec2 v_fill; varying float v_gold, v_light;',
        'void main() {',
        '  float t = clamp((u_time - a_kind.x * u_spread) / (1.0 - u_spread), 0.0, 1.0);',
        '  float e = t * t * t * (t * (6.0 * t - 15.0) + 10.0), arc = 4.0 * t * (1.0 - t);',
        '  vec4 box = mix(a_from, a_to, e); vec2 way = a_to.xy - a_from.xy;',
        '  float turn = a_kind.y * 6.2832;',
        '  box.xy += arc * (vec2(-way.y, way.x) * (a_kind.y - 0.5) * u_bend + vec2(cos(turn), sin(turn)) * u_burst);',
        '  float gold = mix(a_tone.x, a_tone.y, e), pop = 1.0 + 1.1 * arc * abs(a_tone.y - a_tone.x);',
        '  vec2 middle = box.xy + box.zw * 0.5, off = middle - u_glass.xy; box.zw *= pop;',
        '  float far = length(off) / u_glass.z, near = u_glass.w * far + 1.0;',
        '  if (far < 1.0) { middle = u_glass.xy + off * (u_glass.w + 1.0) / near; box.zw *= (u_glass.w + 1.0) / pow(near, 1.5); }',
        '  float side = max(box.z, box.w);',
        '  gl_Position = vec4(middle.x / u_size.x * 2.0 - 1.0, 1.0 - middle.y / u_size.y * 2.0, 0.0, 1.0);',
        '  gl_PointSize = max(side * u_dpr, 1.0);',
        '  v_part = a_part; v_fill = box.zw / side; v_gold = gold;',
        '  float mine = u_hot.x < 0.5 ? 1.0 : abs((u_hot.x < 1.5 ? a_kind.z : a_kind.w) - u_hot.y) < 0.5 ? 1.2 : 0.62;',
        '  v_light = mix(a_tone.z, a_tone.w, e) * mine;',
        '}'
    ].join('\n');

    const FRAGMENT = [
        'precision highp float;',
        'uniform sampler2D u_sheet; uniform vec3 u_gold;',
        'varying vec4 v_part; varying vec2 v_fill; varying float v_gold, v_light;',
        'void main() {',
        '  vec2 at = (gl_PointCoord - 0.5) / v_fill;',
        '  if (abs(at.x) > 0.5 || abs(at.y) > 0.5) discard;',
        '  vec3 scene = texture2D(u_sheet, v_part.xy + (at + 0.5) * v_part.zw).rgb;',
        '  float tone = dot(scene, vec3(0.3, 0.59, 0.11));',
        '  gl_FragColor = vec4(mix(scene, u_gold * (0.78 + 0.34 * tone), v_gold) * v_light, 1.0);',
        '}'
    ].join('\n');

    /** 12056 as 12,056. It runs in each frame, and toLocaleString() loads the languages of the browser for it. */
    const digits = function (n) { return String(n).replace(/\B(?=(\d{3})+$)/g, ','); };
    const clamp = function (value, low, high) { return Math.max(low, Math.min(high, value)); };
    const smooth = function (t) { return t * t * t * (t * (6 * t - 15) + 10); };

    /** Every nomination: its night, its category, and if it won. The oldest is the first one. */
    function pieces(raw) {
        const left_out = new Set(raw.unofficial), nights = raw.ceremonies.length;
        const night = [], race = [], won = [], from = [], many = [];
        let row = 0;
        raw.ceremonies.forEach(function (one, index) {
            from.push(night.length);
            for (let n = 0; n < one[2]; n++, row++) {
                if (left_out.has(row)) continue;
                night.push(index);
                race.push(raw.race.charCodeAt(row) - FIRST_RACE);
                won.push(raw.won.charAt(row) === '1' ? 1 : 0);
            }
            many.push(night.length - from[index]);
        });
        const wins = new Uint16Array(night.length + 1); // Wins up to a place.
        won.forEach(function (one, index) { wins[index + 1] = wins[index] + one; });
        const per = new Uint16Array(raw.races.length);
        const gold = new Uint16Array(raw.races.length);
        race.forEach(function (one, index) { per[one]++; gold[one] += won[index]; });
        const longest = raw.races.map(function (one, index) { return index; }).filter(function (index) { return per[index]; }).sort(function (a, b) { return per[a] - per[b] || b - a; });
        const scenes = Math.max.apply(null, raw.ceremonies.map(function (one) { return one[3]; })) + 1; // Fewer than the nights, as long as the newest one has no scene.
        return { count: night.length, nights: nights, scenes: scenes, night: night, race: race, won: won, from: from, many: many, wins: wins, per: per, gold: gold, towers: longest };
    }

    function create(root) {
        const raw = JSON.parse(root.querySelector('[data-about-ledger]').textContent), all = pieces(raw), N = all.count;
        const find = function (name) { return root.querySelector('[data-about-' + name + ']'); };
        const stage = find('stage'), wall = find('wall'), halves = Array.from(wall.children), canvas = find('film'), number = find('number'), unit = find('unit'), line = find('line'), door = find('door'), playing = find('play');
        const tabs = Array.from(root.querySelectorAll('[data-about-go]')), words = find('words');
        const controller = new AbortController(), on = { signal: controller.signal };
        const calm = Atlas.reducedMotion;

        let gl = null, program = null, places = {}, buffers = {}, ready = false, gone = false, seen = false;
        let box = { w: 0, h: 0, dpr: 1 }, band = null;
        let chapter = 0, time = 1, start = 0, raf = 0, plays = false, playAt = 0, pausing = 0, began = false, hot = [0, 0];
        const glass = { x: 0, y: 0, wide: 1, now: 0, goal: 0 };
        const from = new Float32Array(N * 4), to = new Float32Array(N * 4), kind = new Float32Array(N * 4), tone = new Float32Array(N * 4), part = new Float32Array(N * 4);

        /* ---- Where the pieces lie ---- */

        /** The wall of the server gives the height of every picture. Each piece of a field or a line fills whole pixels of the screen. */
        function measure() {
            const at = stage.getBoundingClientRect(), half = halves[0].getBoundingClientRect(), two = halves.length > 1 && halves[1].offsetTop > halves[0].offsetTop;
            const whole = function (length, up) { return Math.max(1, (up ? Math.round : Math.floor)(length * box.dpr)) / box.dpr; };
            const high = Math.min(half.height * (two ? 2 : 1), box.h * 0.86), dot = 1 / box.dpr;
            const across = Math.max(1, Math.round(Math.sqrt(all.scenes * box.w / high * 9 / 16)));
            const step = whole(Math.sqrt(box.w * high / N), true), columns = Math.floor(box.w / step);
            const wide = box.w / all.towers.length, most = all.per[all.towers[all.towers.length - 1]], side = Math.max(1, Math.round(Math.sqrt(most * wide * 0.9 / high)));
            const thin = whole(wide * 0.92 / side);
            band = {
                first: { x: half.left - at.left, w: half.width / 7, h: half.height / 7, two: two },
                wall: { across: across, w: box.w / across, h: box.w / across * 9 / 16 },
                field: { step: step, size: step - Math.max(dot, step > 5 ? 1 : 0), columns: columns, x: (box.w - columns * step) / 2 },
                tower: { w: wide, side: side, step: thin, size: thin > 3 * dot ? thin - dot : thin, x: (wide - side * thin) / 2 }
            };
        }

        /** The scene of a night in the first picture (that of the server), or on the wall with the newest at the top: left, top, width, height. */
        function corner(night, first) {
            const cell = raw.ceremonies[night][3], one = first ? band.first : band.wall;
            if (first) {
                const column = cell % 14, row = Math.floor(cell / 14);
                if (row > 6) return [-one.w, -one.h, one.w, one.h]; // That picture has room for 98 scenes. A newer one waits outside of the screen.
                return [one.x + (one.two ? column % 7 : column) * one.w, (row + (one.two && column > 6 ? 7 : 0)) * one.h, one.w, one.h];
            }
            const place = all.scenes - 1 - cell;
            return [place % one.across * one.w, Math.floor(place / one.across) * one.h, one.w, one.h];
        }

        /** The pieces of a scene: rows of equal height, and in each row as many pieces as it needs to reach the exact number. */
        function cut(night, visit) {
            const many = all.many[night], rows = clamp(Math.round(Math.sqrt(many * 9 / 16)), 1, many), least = Math.floor(many / rows), more = many % rows;
            let index = all.from[night];
            for (let row = 0; row < rows; row++) {
                const some = least + (row < more ? 1 : 0);
                for (let n = 0; n < some; n++) visit(index++, n / some, row / rows, 1 / some, 1 / rows);
            }
        }

        function put(into, index, a, b, c, d) {
            const at = index * 4;
            into[at] = a;
            into[at + 1] = b;
            into[at + 2] = c;
            into[at + 3] = d;
        }

        function hang(into, first) {
            for (let night = 0; night < all.nights; night++) {
                const at = corner(night, first);
                cut(night, function (index, x, y, w, h) {
                    // Half a pixel more on each side, so that no line shows between two pieces.
                    put(into, index, at[0] + x * at[2] - 0.25, at[1] + y * at[3] - 0.25, w * at[2] + 0.5, h * at[3] + 0.5);
                });
            }
        }

        /** A field of squares, one for each nomination. The newest is the first one. */
        function field(into) {
            const one = band.field;
            for (let index = 0; index < N; index++) {
                const place = N - 1 - index;
                put(into, index, one.x + place % one.columns * one.step, Math.floor(place / one.columns) * one.step, one.size, one.size);
            }
        }

        /** One line for each category, from the short ones to the long ones. Its winners hang at the top. */
        function towers(into) {
            const now = [new Uint16Array(raw.races.length), new Uint16Array(raw.races.length)], place = new Uint8Array(raw.races.length), one = band.tower;
            all.towers.forEach(function (race, index) { place[race] = index; now[0][race] = all.gold[race]; });
            for (let index = N - 1; index >= 0; index--) {
                const race = all.race[index], n = now[all.won[index]][race]++;
                put(into, index, place[race] * one.w + one.x + n % one.side * one.step, Math.floor(n / one.side) * one.step, one.size, one.size);
            }
            return place;
        }

        /** The places, the light and the order of arrival in one picture. */
        function lay(next) {
            let places_ = null;
            if (next === 0) hang(to, false);
            else if (next === 3) places_ = towers(to);
            else field(to);
            for (let index = 0; index < N; index++) {
                const won = all.won[index], at = index * 4;
                kind[at] = next === 0 ? all.night[index] / all.nights : next === 3 ? places_[all.race[index]] / all.towers.length : index / N;
                tone[at + 1] = next > 1 ? won : 0;
                tone[at + 3] = next === 2 && !won ? 0.17 : 1;
            }
        }

        /** Every piece has arrived. */
        function rest() {
            from.set(to);
            for (let at = 0; at < N * 4; at += 4) { tone[at] = tone[at + 1]; tone[at + 2] = tone[at + 3]; }
        }

        /** Where a piece is at this moment. A tap in the middle of a flight starts the next one from here. */
        function catch_() {
            if (time >= 1) { rest(); return; }
            const spread = SPREAD[chapter];
            for (let index = 0; index < N; index++) {
                const at = index * 4, t = clamp((time - kind[at] * spread) / (1 - spread), 0, 1), e = smooth(t), arc = 4 * t * (1 - t);
                const x = to[at] - from[at], y = to[at + 1] - from[at + 1], turn = kind[at + 1] * 6.2832, bend = (kind[at + 1] - 0.5) * force.bend;
                from[at] += x * e + arc * (-y * bend + Math.cos(turn) * force.burst);
                from[at + 1] += y * e + arc * (x * bend + Math.sin(turn) * force.burst);
                from[at + 2] += (to[at + 2] - from[at + 2]) * e;
                from[at + 3] += (to[at + 3] - from[at + 3]) * e;
                tone[at] += (tone[at + 1] - tone[at]) * e;
                tone[at + 2] += (tone[at + 3] - tone[at + 2]) * e;
            }
        }
        let force = { bend: 0, burst: 0 };

        /** How many of the things that this number counts have arrived. */
        function arrived() {
            const spread = SPREAD[chapter], share = clamp((time - (1 - spread)) / spread, 0, 1), chapter_ = raw.chapters[chapter];
            if (share >= 1) return chapter_.count;
            if (chapter === 2) return all.wins[Math.floor(share * N)];
            return Math.floor(share * chapter_.count);
        }

        /* ---- WebGL ---- */

        function shader(type, source) {
            const one = gl.createShader(type);
            gl.shaderSource(one, source);
            gl.compileShader(one);
            gl.attachShader(program, one);
        }

        /** @return {boolean} false when this browser cannot draw the pieces: then the wall stays a picture. */
        function build(sheet) {
            // Without preserveDrawingBuffer the engine of Safari shows a black canvas when the pieces stand still after one drawing.
            gl = canvas.getContext('webgl', { alpha: false, antialias: false, depth: false, preserveDrawingBuffer: true });
            if (!gl) return false;
            program = gl.createProgram();
            shader(gl.VERTEX_SHADER, VERTEX);
            shader(gl.FRAGMENT_SHADER, FRAGMENT);
            gl.linkProgram(program);
            if (!gl.getProgramParameter(program, gl.LINK_STATUS) || gl.getParameter(gl.MAX_TEXTURE_SIZE) < sheet.width) return false;
            gl.useProgram(program);
            places = {};
            ['u_size', 'u_hot', 'u_glass', 'u_dpr', 'u_time', 'u_spread', 'u_bend', 'u_burst', 'u_gold', 'u_sheet'].forEach(function (name) { places[name] = gl.getUniformLocation(program, name); });
            buffers = {};
            [['a_from', from], ['a_to', to], ['a_part', part], ['a_kind', kind], ['a_tone', tone]].forEach(function (pair) {
                const place = gl.getAttribLocation(program, pair[0]);
                buffers[pair[0]] = [gl.createBuffer(), pair[1]];
                gl.bindBuffer(gl.ARRAY_BUFFER, buffers[pair[0]][0]);
                gl.enableVertexAttribArray(place);
                gl.vertexAttribPointer(place, 4, gl.FLOAT, false, 0, 0);
            });
            gl.bindTexture(gl.TEXTURE_2D, gl.createTexture());
            gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, sheet);
            [[gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE], [gl.TEXTURE_MIN_FILTER, gl.LINEAR], [gl.TEXTURE_MAG_FILTER, gl.LINEAR]].forEach(function (pair) { gl.texParameteri(gl.TEXTURE_2D, pair[0], pair[1]); });
            gl.uniform1i(places.u_sheet, 0);
            gl.uniform3f(places.u_gold, 0.93, 0.79, 0.47);
            gl.clearColor(10 / 255, 21 / 255, 32 / 255, 1);
            return true;
        }

        function send(names) {
            names.forEach(function (name) {
                gl.bindBuffer(gl.ARRAY_BUFFER, buffers[name][0]);
                gl.bufferData(gl.ARRAY_BUFFER, buffers[name][1], gl.DYNAMIC_DRAW);
            });
        }

        function draw() {
            gl.viewport(0, 0, canvas.width, canvas.height);
            gl.clear(gl.COLOR_BUFFER_BIT);
            gl.uniform2f(places.u_size, box.w, box.h);
            gl.uniform2f(places.u_hot, hot[0], hot[1]);
            gl.uniform4f(places.u_glass, glass.x, glass.y, glass.wide, glass.now);
            gl.uniform1f(places.u_dpr, box.dpr);
            gl.uniform1f(places.u_time, time);
            gl.uniform1f(places.u_spread, SPREAD[chapter]);
            gl.uniform1f(places.u_bend, force.bend);
            gl.uniform1f(places.u_burst, force.burst);
            gl.drawArrays(gl.POINTS, 0, N);
        }

        /* ---- Time ---- */

        function wake() { if (!raf && seen && !gone) raf = window.requestAnimationFrame(frame); }

        function frame(clock) {
            raf = 0;
            if (gone) return;
            if (time < 1) {
                time = Math.min(1, (clock - start) / TIME[chapter]);
                number.textContent = digits(arrived());
                if (time >= 1) land();
            }
            glass.now = Math.abs(glass.goal - glass.now) < 0.02 || calm() ? glass.goal : glass.now + (glass.goal - glass.now) * 0.24;
            if (ready) draw();
            if (glass.now !== glass.goal) wake();
            if (plays && time >= 1 && playAt && clock >= playAt) { playAt = 0; if (chapter === 0) pause(); else go((chapter + 1) % 4); }
            window.clearTimeout(pausing);
            if (time < 1) wake(); else if (plays && playAt) pausing = window.setTimeout(wake, Math.max(0, playAt - clock)); // Nothing moves until then.
        }

        function land() {
            root.classList.remove('is-moving');
            if (plays) playAt = performance.now() + REST;
        }

        function say(next) {
            const one = raw.chapters[next];
            unit.textContent = one.unit;
            line.textContent = one.line;
            door.firstElementChild.textContent = one.door[0];
            door.href = one.door[1];
            tabs.forEach(function (tab, index) { tab.setAttribute('aria-pressed', String(index === next)); });
        }

        /** The pieces take the place of the picture of the server. They lie where it was. */
        function show() {
            canvas.style.opacity = '1';
            wall.style.visibility = 'hidden';
        }

        function go(next) {
            if (next === chapter && time >= 1) return;
            point(null);
            if (ready) {
                catch_();
                first = false;
                glass.now = 0;
                chapter = next;
                lay(next);
                send(['a_from', 'a_to', 'a_kind', 'a_tone']);
                const field_ = next === 2;
                force = { bend: field_ ? 0 : next === 3 ? 0.9 : 1.3, burst: field_ ? 0 : Math.min(box.w, box.h) * (next === 1 ? 0.2 : 0.07) };
                show();
            }
            chapter = next;
            say(next);
            const parts = [unit, line, door];
            if (calm()) { time = 1; number.textContent = digits(arrived()); land(); } else {
                time = 0;
                start = performance.now();
                number.textContent = '0';
                root.classList.add('is-moving');
                parts.forEach(function (node, at) { node.animate([{ opacity: 0.01, transform: 'translateY(12px)' }, { opacity: 1, transform: 'none' }], { duration: 380, delay: 60 + at * 60, easing: 'cubic-bezier(0.2, 0.7, 0.2, 1)', fill: 'backwards' }); });
            }
            wake();
        }

        function play() {
            began = true;
            plays = true;
            playing.textContent = 'Pause';
            playing.classList.add('is-playing');
            go((chapter + 1) % 4);
        }

        function pause() {
            plays = false;
            playAt = 0;
            playing.textContent = 'Play';
            playing.classList.remove('is-playing');
        }

        /* ---- What lies under a finger ---- */

        const label = el('a', 'llv-about__label'), labelYear = el('b'), labelName = el('span');
        label.appendChild(labelYear);
        label.appendChild(labelName);
        label.hidden = true;
        stage.appendChild(label);

        /** @return {Array|null} what the pieces share (1 the scene, 2 the category), its number, two words for it, and its address */
        function under(x, y) {
            if (!ready || time < 1 || x < 0 || x >= box.w || y < 0) return null;
            const night = function (index, name) { return [1, raw.ceremonies[index][3], raw.ceremonies[index][1], name || raw.ceremonies[index][4], raw.base + 'ceremony/' + raw.ceremonies[index][0] + '/']; };
            if (chapter === 0) {
                for (let index = 0; index < all.nights; index++) {
                    const at = corner(index, first);
                    if (x >= at[0] && x < at[0] + at[2] && y >= at[1] && y < at[1] + at[3]) return night(index);
                }
                return null;
            }
            if (chapter === 3) {
                const place = Math.floor(x / band.tower.w), race = all.towers[place];
                if (race === undefined || y > Math.ceil(all.per[race] / band.tower.side) * band.tower.step + 40) return null;
                return [2, race, digits(all.per[race]), raw.races[race][1], raw.base + 'category/' + raw.races[race][0] + '/'];
            }
            const index = N - 1 - (Math.floor(y / band.field.step) * band.field.columns + clamp(Math.floor((x - band.field.x) / band.field.step), 0, band.field.columns - 1));
            if (index < 0 || index >= N) return null;
            return night(all.night[index], raw.races[all.race[index]][1] + (all.won[index] ? ', won' : ''));
        }

        let shown = null;

        function point(found, x, y) {
            shown = found;
            hot = found ? [found[0], found[1]] : [0, 0];
            label.hidden = !found;
            glass.goal = found ? GLASS[chapter] : 0;
            if (found) {
                show();
                glass.x = x;
                glass.y = y;
                glass.wide = clamp(Math.min(box.w, box.h) * 0.2, 76, 380);
                labelYear.textContent = found[2];
                labelName.textContent = found[3];
                label.href = found[4];
                const w = label.offsetWidth, h = label.offsetHeight, room = window.getComputedStyle(label), from = parseFloat(room.marginLeft); // Its margins keep it off the edge, and off the camera of a phone that lies on its side.
                const up = y - glass.wide - h - 8;
                label.style.transform = 'translate(' + Math.round(clamp(x - w / 2, from, box.w - w - parseFloat(room.marginRight)) - from) + 'px,' + Math.round(up > 4 ? up : y + glass.wide + 8) + 'px)';
            }
            wake();
        }

        function place(event) { const at = stage.getBoundingClientRect(); return [event.clientX - at.left, event.clientY - at.top]; }

        stage.addEventListener('pointermove', function (event) {
            if (label.contains(event.target)) return;
            const at = place(event);
            if (event.pointerType === 'mouse') { const found = under(at[0], at[1]); point(found, at[0], at[1]); stage.classList.toggle('is-over', !!found); }
            else if (event.isPrimary) point(under(at[0], at[1]), at[0], at[1]);
        }, on);
        stage.addEventListener('pointerleave', function (event) { if (event.pointerType === 'mouse') { point(null); stage.classList.remove('is-over'); } }, on);
        stage.addEventListener('pointerdown', function (event) {
            if (label.contains(event.target)) return;
            pause();
            const at = place(event);
            if (event.pointerType !== 'mouse') point(under(at[0], at[1]), at[0], at[1]);
        }, on);
        stage.addEventListener('click', function (event) {
            if (label.contains(event.target) || !shown || !window.matchMedia('(hover: hover)').matches) return;
            window.location.href = shown[4];
        }, on);

        /* ---- Controls and sizes ---- */

        tabs.forEach(function (tab, index) { tab.addEventListener('click', function () { began = true; pause(); go(index); }, on); });
        playing.addEventListener('click', function () { if (plays) pause(); else play(); }, on);
        root.addEventListener('keydown', function (event) { if (event.key === 'Escape') point(null); }, on);

        let first = true; // The wall is still the picture of the server.

        function size() {
            const w = stage.clientWidth, h = stage.clientHeight, dpr = Math.min(window.devicePixelRatio || 1, 3);
            if (!w || !h || (w === box.w && h === box.h && dpr === box.dpr)) return;
            box = { w: w, h: h, dpr: dpr };
            canvas.width = Math.round(w * dpr);
            canvas.height = Math.round(h * dpr);
            measure();
            if (!ready) return;
            // A phone that turns: the picture stands at once in its new size.
            lay(chapter);
            if (chapter === 0 && first) hang(to, true);
            rest();
            if (time < 1) { time = 1; number.textContent = digits(arrived()); land(); }
            point(null);
            send(['a_from', 'a_to', 'a_kind', 'a_tone']);
            draw();
        }

        function prepare(sheet) {
            if (!build(sheet)) return false;
            const rows = Math.round(sheet.height / sheet.width * 14 * 16 / 9);
            for (let night = 0; night < all.nights; night++) {
                const cell = raw.ceremonies[night][3], u = cell % 14 / 14, v = Math.floor(cell / 14) / rows;
                cut(night, function (index, x, y, w, h) {
                    put(part, index, u + x / 14, v + y / rows, w / 14, h / rows);
                    kind[index * 4 + 1] = Math.random();
                    kind[index * 4 + 2] = cell;
                    kind[index * 4 + 3] = all.race[index];
                });
            }
            for (let at = 0; at < N * 4; at += 4) { tone[at] = tone[at + 1] = 0; tone[at + 2] = tone[at + 3] = 1; }
            hang(from, true);
            to.set(from);
            send(['a_from', 'a_to', 'a_part', 'a_kind', 'a_tone']);
            return true;
        }

        const sizes = new ResizeObserver(size);
        const sight = new IntersectionObserver(function (entries) {
            seen = entries[entries.length - 1].isIntersecting;
            if (seen) { if (plays && time >= 1) playAt = performance.now() + 900; wake(); }
        });

        canvas.addEventListener('webglcontextlost', function (event) { event.preventDefault(); ready = false; canvas.style.opacity = ''; wall.style.visibility = ''; }, on);

        root.querySelectorAll('[data-about-tools]').forEach(function (node) { node.hidden = false; });
        root.classList.add('is-live');
        box.w = 0;
        size();
        sizes.observe(stage);
        sight.observe(root);

        // The first look can be the small file. The pieces come from a sharp one, and they take the place of the wall at once.
        // The scenes further down waited for the wall in a <noscript>.
        Atlas.complete(function () {
            document.querySelectorAll('[data-about-later]').forEach(function (node) { node.outerHTML = node.textContent; });
            const images = Array.from(wall.querySelectorAll('img')), named = function () {
                const small = images[0].currentSrc.indexOf('-small.') > 0;
                Atlas.decoded(small ? images[0].src : images[0].currentSrc).then(function (sheet) {
                    if (gone) return;
                    ready = prepare(sheet);
                    // Without WebGL the wall itself gets the sharp file. `sync`, or the wall is empty until the browser has unpacked it.
                    if (!ready) { if (small) images.forEach(function (image) { image.decoding = 'sync'; image.removeAttribute('srcset'); }); }
                    else if (chapter) { const next = chapter; chapter = 0; go(next); } // Somebody asked for it before the pieces were here.
                    else { draw(); show(); }
                    window.setTimeout(function () {
                        if (began || gone || Atlas.touched() || !seen || document.hidden || window.scrollY > 40 || calm()) return;
                        play();
                    }, WAIT);
                }).catch(function () {});
            };
            // On a slow line the wall is not here yet, and Chrome names its file only when it is.
            if (images[0].currentSrc) named(); else images[0].addEventListener('load', named, { once: true, signal: controller.signal });
        });

        // A phone can empty the canvas while the page is out of sight.
        document.addEventListener('visibilitychange', function () { if (!document.hidden) wake(); }, on);
        window.addEventListener('pageshow', wake, on);

        ['pointerdown', 'keydown', 'wheel', 'touchstart'].forEach(function (name) { root.addEventListener(name, function (event) { if (!playing.contains(event.target)) began = true; }, { passive: true, signal: controller.signal }); });

        return function () {
            gone = true;
            controller.abort();
            sizes.disconnect();
            sight.disconnect();
            if (raf) window.cancelAnimationFrame(raf);
            window.clearTimeout(pausing);
            label.remove();
        };
    }

    Atlas.register('about', '[data-ledger-about]', create);
})();
