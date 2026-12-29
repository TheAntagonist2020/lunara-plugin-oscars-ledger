/*
 * Beat the Academy: the visitor sees the nominees, chooses, and the envelope opens.
 *
 * /play/ is the ballot of the day, seven races that everyone gets on that date.
 * /play/{n}/ is the ballot of one ceremony. The winners come from the ledger; a
 * tie counts for every winner. Only this browser remembers the day's answers and
 * the streak: nothing about a visitor is sent anywhere.
 */
(function () {
    'use strict';

    const Atlas = window.LunaraLedgerAtlas;
    const Engine = Atlas && Atlas.engine;
    if (!Engine || window.LunaraLedgerPlay) return;

    const el = Atlas.el;
    const clear = Atlas.clear;
    const diary = Engine.diary;
    const announce = Engine.verdict;
    const SUSPENSE_MS = 900;

    function create(root) {
        const stage = root.querySelector('[data-llv-ballot]');
        if (!stage) return null;

        const faces = root.dataset.faces || '';
        const number = Number(root.dataset.ceremony) || 0;
        const today = new Date();
        const controller = new AbortController();
        const on = { signal: controller.signal };
        let atlas = null, races = [], more = [], answers = [], at = 0, open = false, timer = 0, alive = true;

        function race() { return races[at]; }

        /* ---- One race ------------------------------------------------- */

        function progress() {
            const list = el('ol', 'llv-marks');
            races.forEach(function (one, index) {
                const mark = el('li', 'llv-marks__mark');
                const answer = answers[index];
                mark.classList.toggle('is-right', !!answer && answer.right);
                mark.classList.toggle('is-wrong', !!answer && !answer.right);
                mark.classList.toggle('is-now', index === at && !answer);
                mark.appendChild(el('span', 'llv-sr', 'Race ' + (index + 1) + ': ' + (answer ? (answer.right ? 'right' : 'wrong') : 'open')));
                list.appendChild(mark);
            });
            return list;
        }

        function nominee(card, index) {
            const item = el('li', 'llv-nominees__item');
            const button = el('button', 'llv-nominee');
            button.type = 'button';
            button.dataset.llvCard = String(index);
            button.appendChild(Atlas.plate(faces, card.face || { id: '', name: card.title }));
            const words = el('span', 'llv-nominee__words');
            words.appendChild(el('span', 'llv-nominee__name', card.title));
            if (card.second) words.appendChild(el('span', 'llv-nominee__second', card.second));
            words.appendChild(el('span', 'llv-nominee__result'));
            button.appendChild(words);
            item.appendChild(button);
            return item;
        }

        function ask(focus) {
            const now = race();
            open = true;
            clear(stage);
            stage.appendChild(progress());
            stage.appendChild(el('p', 'llv-ballot__note', (number ? 'Race ' : 'Today, race ') + (at + 1) + ' of ' + races.length));
            const title = el('h2', 'llv-subtitle is-answer', 'Who won ' + now.name + ' for ' + now.ceremony.year + '?');
            title.tabIndex = -1;
            stage.appendChild(title);
            const list = el('ul', 'llv-nominees' + (now.cards.length > 5 ? ' is-many' : ''));
            now.cards.forEach(function (card, index) {
                const item = nominee(card, index);
                item.style.setProperty('--turn', index);
                list.appendChild(item);
            });
            stage.appendChild(list);
            const verdict = el('div', 'llv-verdict');
            const line = el('p', 'llv-verdict__line');
            line.setAttribute('role', 'status');
            line.dataset.llvVerdict = '';
            verdict.appendChild(line);
            stage.appendChild(verdict);
            if (focus) title.focus({ preventScroll: true });
        }

        function choose(index) {
            if (!open || !race().cards[index]) return;
            open = false;
            const now = race();
            const card = now.cards[index];
            const buttons = Array.from(stage.querySelectorAll('[data-llv-card]'));
            const line = stage.querySelector('[data-llv-verdict]');
            buttons.forEach(function (button) { button.disabled = true; });
            buttons[index].classList.add('is-picked');
            stage.querySelector('.llv-nominees').classList.add('is-waiting');
            line.textContent = 'And the Oscar goes to …';
            timer = window.setTimeout(reveal, Atlas.reducedMotion() ? 0 : SUSPENSE_MS, now, card, buttons, line);
        }

        function reveal(now, card, buttons, line) {
            if (!alive) return;
            answers[at] = { right: card.won, pick: card.title };
            if (!number) diary.save(today, answers, races.length);
            stage.querySelector('.llv-nominees').classList.remove('is-waiting');
            stage.querySelector('.llv-nominees').classList.add('is-open');
            buttons.forEach(function (button, index) {
                const one = now.cards[index];
                const result = button.querySelector('.llv-nominee__result');
                button.classList.toggle('is-won', one.won);
                if (one.won) result.textContent = one === card ? 'Winner, your choice' : 'Winner';
                else if (one === card) result.textContent = 'Your choice';
            });
            line.textContent = card.won
                ? (now.winners > 1 ? 'Right. It was a tie: ' + announce(now) + '.' : 'Right. ' + announce(now) + '.')
                : announce(now) + (now.winners > 1 ? ' shared the Oscar.' : ' won the Oscar.');
            const actions = el('div', 'llv-actions');
            const next = el('button', 'llv-button', at + 1 < races.length ? 'Next race' : 'See the result');
            next.type = 'button';
            next.dataset.llvNext = '';
            const record = el('a', 'llv-link', 'Open the ' + now.ceremony.year + ' record');
            record.href = atlas.ceremonyUrl(now.ceremony.number);
            actions.appendChild(next);
            actions.appendChild(record);
            stage.querySelector('.llv-verdict').appendChild(actions);
            const marks = stage.querySelector('.llv-marks');
            marks.parentNode.replaceChild(progress(), marks);
            next.focus({ preventScroll: true });
            if (next.getBoundingClientRect().bottom > window.innerHeight) next.scrollIntoView({ block: 'nearest', behavior: Atlas.reducedMotion() ? 'auto' : 'smooth' });
        }

        /* ---- The result ----------------------------------------------- */

        function right() { return answers.filter(function (answer) { return answer.right; }).length; }

        function remark(share) {
            if (share === 1) return 'A perfect ballot';
            if (share >= 0.7) return 'You know this room';
            if (share >= 0.4) return 'You and the Academy agree half the time';
            return 'The Academy surprised you';
        }

        function shareText() {
            const what = number ? atlas.ceremonies.find(function (one) { return one.number === number; }).year + ' Oscars' : today.toLocaleDateString('en-US', { day: 'numeric', month: 'long', year: 'numeric' });
            const squares = answers.map(function (answer) { return answer.right ? '\ud83d\udfe8' : '\u2b1b'; }).join('');
            return 'Beat the Academy, ' + what + ': ' + right() + ' of ' + races.length + '\n' + squares + '\n' + root.dataset.url + (number ? number + '/' : '');
        }

        function finish(focus) {
            const score = right();
            clear(stage);
            stage.appendChild(progress());
            const title = el('h2', 'llv-subtitle is-answer', score + ' of ' + races.length + ' right');
            title.tabIndex = -1;
            stage.appendChild(title);
            const days = number ? 0 : diary.streak(today);
            stage.appendChild(el('p', 'llv-ballot__note', remark(score / races.length) + (days > 1 ? '. ' + days + ' days in a row.' : '.') + (number ? '' : ' The next ballot opens tomorrow.')));
            const actions = el('div', 'llv-actions');
            const copy = el('button', 'llv-button', 'Copy my result');
            copy.type = 'button';
            copy.dataset.llvCopy = '';
            actions.appendChild(copy);
            if (more.length) {
                const rest = el('button', 'llv-button is-quiet', 'Play the other ' + more.length + ' races');
                rest.type = 'button';
                rest.dataset.llvMore = '';
                actions.appendChild(rest);
            }
            const random = el('a', 'llv-button is-quiet', 'Play a random year');
            random.href = root.dataset.url + atlas.ceremonies[Math.floor(Math.random() * atlas.ceremonies.length)].number + '/';
            actions.appendChild(random);
            stage.appendChild(actions);
            const list = el('ol', 'llv-answers');
            races.forEach(function (one, index) {
                const item = el('li', 'llv-answers__item' + (answers[index].right ? ' is-right' : ''));
                const link = el('a', 'llv-answers__race', one.name + ', ' + one.ceremony.year);
                link.href = atlas.ceremonyUrl(one.ceremony.number);
                item.appendChild(link);
                item.appendChild(el('span', 'llv-answers__winner', announce(one)));
                item.appendChild(el('span', 'llv-answers__pick', answers[index].right ? 'You were right' : 'You chose ' + answers[index].pick));
                list.appendChild(item);
            });
            stage.appendChild(list);
            if (focus) title.focus({ preventScroll: true });
        }

        function advance() {
            at++;
            if (at < races.length) ask(true); else finish(true);
            const top = root.getBoundingClientRect().top;
            if (top < -40) root.scrollIntoView({ block: 'start', behavior: Atlas.reducedMotion() ? 'auto' : 'smooth' });
        }

        /* ---- Events --------------------------------------------------- */

        stage.addEventListener('click', function (event) {
            const button = event.target.closest('button');
            if (!button) return;
            if (button.dataset.llvCard) choose(Number(button.dataset.llvCard));
            else if ('llvNext' in button.dataset) advance();
            else if ('llvCopy' in button.dataset) Atlas.copy(shareText(), button, 'Copied');
            else if ('llvMore' in button.dataset) { races = more; more = []; answers = []; at = 0; ask(true); }
        }, on);

        // 1 to 9 choose a nominee, in the order they stand.
        document.addEventListener('keydown', function (event) {
            if (event.altKey || event.ctrlKey || event.metaKey || !/^[1-9]$/.test(event.key) || !open) return;
            if (event.target.closest && event.target.closest('input, textarea, select, [contenteditable="true"]')) return;
            const box = root.getBoundingClientRect();
            if (box.bottom < 0 || box.top > window.innerHeight) return;
            choose(Number(event.key) - 1);
        }, on);

        // On a phone a row of years is wider than the screen, so the year of this page comes to its middle.
        const now = root.querySelector('.llv-years__item[aria-current]');
        if (now) {
            const cell = now.parentNode, row = cell.parentNode;
            row.scrollLeft = cell.offsetLeft - (row.clientWidth - cell.offsetWidth) / 2;
        }

        /* ---- The way back --------------------------------------------- */

        const wall = root.querySelector('.llv-years') || root;
        const rows = Array.from(wall.querySelectorAll('.llv-years__row'));
        const memory = Atlas.memory('lunara-play');
        const left = memory.read(true);
        window.addEventListener('pagehide', function () {
            memory.write({ wall: wall.getBoundingClientRect().top, rows: rows.map(function (row) { return row.scrollLeft; }) });
        }, on);
        if (left.rows) rows.forEach(function (row, index) { row.scrollLeft = left.rows[index]; });

        // The ballot comes after the browser has put the page back, and the wall stands below it. A visitor who left
        // from the wall sees the same years again, also when another race stands above them now.
        function stand() {
            if (Atlas.touched()) return;
            if (left.wall < window.innerHeight) memory.stand({ top: left.top, part: left.wall }, wall); else memory.stand(left);
        }

        const ballot = Atlas.load(root.dataset.atlas).then(function (answer) {
            if (!alive) return;
            atlas = answer;
            if (number) {
                const all = Engine.ballot(atlas, atlas.ceremonies.find(function (one) { return one.number === number; }));
                races = all.main;
                more = all.rest;
            } else {
                races = Engine.daily(atlas, diary.key(today));
                answers = diary.answers(today).slice(0, races.length);
                at = answers.length;
            }
            if (!races.length) throw new Error('No race to play.');
            if (at < races.length) ask(false); else finish(false);
            stand();
        }).catch(function () {
            if (alive && !stage.querySelector('[data-llv-card]')) clear(stage).appendChild(el('p', 'llv-ballot__note', 'The ballot did not load. Please try again.'));
        });
        Atlas.first(root, ballot, controller.signal);

        return function () {
            alive = false;
            window.clearTimeout(timer);
            controller.abort();
        };
    }

    window.LunaraLedgerPlay = { create: create };
    Atlas.register('ledger-play', '[data-ledger-play]', create);
})();
