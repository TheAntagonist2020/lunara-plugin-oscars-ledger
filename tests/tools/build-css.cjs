'use strict';
/**
 * The small copies of the public stylesheets: assets/css/min, without comments and spaces.
 *
 *   node tests/tools/build-css.cjs           writes them
 *   node tests/tools/build-css.cjs --check   fails when a copy does not fit its source
 *
 * Run it after each change in assets/css. Pages get the copy (Academy_Awards_Table::small_stylesheet()), and
 * tests/small-css-browser.js compares the rules of both. Each rule stays on a line of its own, so that two
 * branches with changes in different rules do not meet in the copies.
 */
const fs = require('node:fs');
const path = require('node:path');

const folder = path.join(__dirname, '../../assets/css');
const target = path.join(folder, 'min');
const PRIVATE = ['admin.css'];

/** Strings and addresses stay as they are. */
const KEEP = '("(?:\\\\[\\s\\S]|[^"\\\\])*"|\'(?:\\\\[\\s\\S]|[^\'\\\\])*\'|url\\([^"\')]*\\))';

function small(css) {
    return css
        .replace(new RegExp(KEEP + '|/\\*[\\s\\S]*?\\*/', 'g'), (all, keep) => keep || ' ')
        .replace(new RegExp(KEEP + '|\\s*([{};,])\\s*|\\s+', 'g'), (all, keep, mark) => keep || mark || ' ')
        .replace(new RegExp(KEEP + '|;+(})|([{;][a-z-]+:) (?=[^;}])|(})', 'g'), (all, keep, end, name, close) => keep || name || (end || close) + '\n')
        .trim() + '\n';
}

function copies() {
    return fs.readdirSync(folder).filter(name => name.endsWith('.css') && !PRIVATE.includes(name)).map(name => ({
        name,
        source: path.join(folder, name),
        copy: path.join(target, name),
        text: small(fs.readFileSync(path.join(folder, name), 'utf8')),
    }));
}

/** @return {string[]} Names of the copies that do not fit. */
function old() {
    const all = copies();
    const extra = fs.existsSync(target) ? fs.readdirSync(target).filter(name => !all.some(one => one.name === name)) : [];
    return all.filter(one => !fs.existsSync(one.copy) || fs.readFileSync(one.copy, 'utf8') !== one.text).map(one => one.name).concat(extra);
}

module.exports = { copies, old, small };

if (require.main === module) {
    if (process.argv.includes('--check')) {
        const names = old();
        if (names.length) {
            console.error(`These small copies do not fit their source: ${names.join(', ')}. Run: node tests/tools/build-css.cjs`);
            process.exit(1);
        }
        console.log('All small copies fit.');
    } else {
        fs.rmSync(target, { recursive: true, force: true });
        fs.mkdirSync(target);
        for (const one of copies()) {
            fs.writeFileSync(one.copy, one.text);
            console.log(`${one.name}: ${fs.statSync(one.source).size} -> ${Buffer.byteLength(one.text)} bytes`);
        }
    }
}
