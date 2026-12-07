'use strict';

/**
 * Keeps tests/ci-skip.txt true and keeps every file under tests/ visible to CI.
 *
 * Run: node .github/scripts/ci-test-inventory.cjs
 *
 * CI runs the files directly in tests/: every *.php except *-fixture.php and
 * *-cases.php, and every *.js. A file anywhere else under tests/ is a helper.
 * A helper is visible when a test names it, or when a visible helper names it.
 * The name is the file's base name, for example "ledger-routes.php".
 * A name counts only in code. A comment that names a file does not make CI
 * read it, so a test that only mentions a retired file cannot hide it.
 *
 * A file fails the check when CI does not run it, no visible file names it and
 * tests/ci-skip.txt does not list it. A skip entry fails when its file is gone.
 * A skipped test keeps its helpers visible, because the skip reason covers them.
 */

const fs = require('node:fs');
const path = require('node:path');

const SKIP_LIST = 'tests/ci-skip.txt';

/** Every file under a folder, as forward-slash paths from the repository root. */
function listFiles(root, folder) {
  const found = [];
  const absolute = path.join(root, folder);
  if (!fs.existsSync(absolute)) {
    return found;
  }
  for (const entry of fs.readdirSync(absolute, { withFileTypes: true })) {
    const relative = `${folder}/${entry.name}`;
    if (entry.isDirectory()) {
      found.push(...listFiles(root, relative));
    } else {
      found.push(relative);
    }
  }
  return found.sort();
}

/** The paths tests/ci-skip.txt names: the first word of each line that is not a comment. */
function readSkipList(root) {
  const file = path.join(root, SKIP_LIST);
  if (!fs.existsSync(file)) {
    return [];
  }
  return fs.readFileSync(file, 'utf8')
    .split('\n')
    .map((line) => line.trim())
    .filter((line) => line !== '' && !line.startsWith('#'))
    .map((line) => line.split(/\s+/)[0]);
}

/** True for a file the CI workflow runs as a test. */
function isRunByCi(file) {
  if (file.split('/').length !== 2) {
    return false;
  }
  if (file.endsWith('.js')) {
    return true;
  }
  return file.endsWith('.php') && !/-(fixture|cases)\.php$/.test(file);
}

/**
 * The text of a file without its comments. Strings stay, because a test names its helper in a string.
 *
 * It reads // and block comments in PHP and JavaScript, and # comments in PHP (not a #[ attribute).
 * It knows quoted strings and nothing else of either language. Where it reads a file wrongly, for
 * example after a quote mark inside a regular expression, it keeps text it could have dropped or
 * drops code to the end of a line. The first is the plain search this check did before; the second
 * reports a helper as unseen, which a person then reads. Other file types come back whole.
 */
function withoutComments(file, text) {
  if (!/\.(php|inc|js|cjs|mjs)$/.test(file)) {
    return text;
  }
  const hashComments = /\.(php|inc)$/.test(file);
  let code = '';
  let at = 0;
  while (at < text.length) {
    const char = text[at];
    const next = text[at + 1];
    if (char === "'" || char === '"' || char === '`') {
      let end = at + 1;
      while (end < text.length && text[end] !== char) {
        end += text[end] === '\\' ? 2 : 1;
      }
      code += text.slice(at, end + 1);
      at = end + 1;
    } else if (char === '/' && next === '*') {
      const end = text.indexOf('*/', at + 2);
      code += ' ';
      at = end === -1 ? text.length : end + 2;
    } else if ((char === '/' && next === '/') || (hashComments && char === '#' && next !== '[')) {
      const end = text.indexOf('\n', at);
      at = end === -1 ? text.length : end;
    } else {
      code += char;
      at += 1;
    }
  }
  return code;
}

/**
 * Check one repository.
 *
 * @param {string} root Repository root.
 * @returns {{run: string[], skipped: string[], helpers: string[], problems: string[]}}
 */
function inventory(root) {
  const files = listFiles(root, 'tests');
  const skipped = readSkipList(root);
  const problems = [];

  for (const entry of skipped) {
    if (!files.includes(entry)) {
      problems.push(`${SKIP_LIST} names a file that is gone: ${entry}`);
    }
  }

  const run = files.filter((file) => isRunByCi(file) && !skipped.includes(file));
  const visible = new Set([...run, ...skipped.filter((file) => files.includes(file))]);
  if (files.includes(SKIP_LIST)) {
    visible.add(SKIP_LIST);
  }

  // Follow the names: a visible file makes every file it names visible too.
  const queue = [...visible].filter((file) => file !== SKIP_LIST);
  while (queue.length > 0) {
    const reader = queue.shift();
    const text = withoutComments(reader, fs.readFileSync(path.join(root, reader), 'utf8'));
    for (const file of files) {
      if (!visible.has(file) && text.includes(path.posix.basename(file))) {
        visible.add(file);
        queue.push(file);
      }
    }
  }

  for (const file of files) {
    if (!visible.has(file)) {
      problems.push(
        `CI runs no step for ${file} and no test names it. Make it a tests/*.php or tests/*.js test, delete it, or list it in ${SKIP_LIST} with the reason.`
      );
    }
  }

  const helpers = [...visible].filter((file) => file !== SKIP_LIST && !run.includes(file) && !skipped.includes(file)).sort();
  return { run, skipped, helpers, problems };
}

if (require.main === module) {
  const result = inventory(process.cwd());
  for (const problem of result.problems) {
    console.error(problem);
  }
  if (result.problems.length > 0) {
    process.exit(1);
  }
  console.log(`tests/: ${result.run.length} tests run, ${result.helpers.length} helpers named by a test, ${result.skipped.length} skipped with a reason.`);
}

module.exports = { inventory };
