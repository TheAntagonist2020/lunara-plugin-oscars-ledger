'use strict';

const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const { mkdirSync, mkdtempSync, realpathSync, rmSync, writeFileSync } = require('node:fs');
const { tmpdir } = require('node:os');
const { dirname, join } = require('node:path');
const { test } = require('node:test');
const { inventory } = require('./ci-test-inventory.cjs');

/** A scratch repository holding the given files. Paths are from its root. */
function repository(t, files) {
  const tempRoot = realpathSync(tmpdir());
  const root = mkdtempSync(join(tempRoot, 'lunara-ci-inventory-'));
  t.after(() => {
    assert.equal(dirname(realpathSync(root)), tempRoot);
    rmSync(root, { recursive: true, force: true });
  });
  for (const [file, text] of Object.entries(files)) {
    mkdirSync(dirname(join(root, file)), { recursive: true });
    writeFileSync(join(root, file), text);
  }
  return root;
}

// A tree shaped like this repository: tests, helpers in subfolders and one skipped test.
const sound = {
  'tests/ci-skip.txt': '# Tests CI does not run.\ntests/needs-workbook-contract.php  needs a workbook only one machine holds\n',
  'tests/routes-runtime.php': "<?php require __DIR__ . '/fixtures/routes.php'; require __DIR__ . '/stubs.inc';",
  'tests/routes-browser.js': "require('./tools/assert-square.cjs');",
  'tests/routes-cases.php': '<?php return array();',
  'tests/cases-runtime.php': "<?php require __DIR__ . '/routes-cases.php';",
  'tests/stubs.inc': '<?php',
  'tests/fixtures/routes.php': "<?php require __DIR__ . '/shared.php';",
  'tests/fixtures/shared.php': '<?php',
  'tests/tools/assert-square.cjs': "require('./lib/measure.cjs');",
  'tests/tools/lib/measure.cjs': '',
  'tests/needs-workbook-contract.php': "<?php require __DIR__ . '/tools/read-workbook.php';",
  'tests/tools/read-workbook.php': '<?php',
};

test('a tree where every file is run, named by a test or skipped with a reason passes', (t) => {
  const result = inventory(repository(t, sound));

  assert.deepEqual(result.problems, []);
  assert.deepEqual(result.run, ['tests/cases-runtime.php', 'tests/routes-browser.js', 'tests/routes-runtime.php']);
  assert.deepEqual(result.skipped, ['tests/needs-workbook-contract.php']);
  assert.deepEqual(result.helpers, [
    'tests/fixtures/routes.php',
    'tests/fixtures/shared.php',
    'tests/routes-cases.php',
    'tests/stubs.inc',
    'tests/tools/assert-square.cjs',
    'tests/tools/lib/measure.cjs',
    'tests/tools/read-workbook.php',
  ]);
});

test('a test file CI cannot run is flagged at the top of tests/', (t) => {
  const result = inventory(repository(t, { ...sound, 'tests/orphan-browser.cjs': "require('playwright-core');" }));

  assert.equal(result.problems.length, 1);
  assert.match(result.problems[0], /^CI runs no step for tests\/orphan-browser\.cjs /);
});

test('a test file CI cannot run is flagged inside a helper folder too', (t) => {
  const result = inventory(repository(t, {
    ...sound,
    'tests/tools/orphan-browser.cjs': "require('playwright-core');",
    'tests/fixtures/deep/orphan-capture.html': '<html></html>',
  }));

  assert.deepEqual(result.problems.map((problem) => problem.split(' and no test names it')[0]), [
    'CI runs no step for tests/fixtures/deep/orphan-capture.html',
    'CI runs no step for tests/tools/orphan-browser.cjs',
  ]);
});

test('a helper that only an unseen file names is unseen as well', (t) => {
  const result = inventory(repository(t, {
    ...sound,
    'tests/tools/orphan-browser.cjs': "require('./lib/orphan-only.cjs');",
    'tests/tools/lib/orphan-only.cjs': '',
  }));

  assert.equal(result.problems.length, 2);
  assert.match(result.problems[0], /tests\/tools\/lib\/orphan-only\.cjs/);
  assert.match(result.problems[1], /tests\/tools\/orphan-browser\.cjs/);
});

test('a file that a visible file names only in a comment is flagged', (t) => {
  const comments = {
    'tests/history-browser.js': "/* These checks came from tests/retired-block.cjs. */\n// tests/retired-line.cjs held the rest.\nrequire('./tools/assert-square.cjs');",
    'tests/history-runtime.php': "<?php\n/** Replaces tests/tools/retired-doc.php. */\n// Was tests/tools/retired-slash.php.\n# Was tests/tools/retired-hash.php.\nrequire __DIR__ . '/stubs.inc';",
    // A helper's comment hides nothing either.
    'tests/fixtures/shared.php': '<?php // Used by tests/tools/retired-user.php.',
  };
  const retired = [
    'tests/retired-block.cjs',
    'tests/retired-line.cjs',
    'tests/tools/retired-doc.php',
    'tests/tools/retired-hash.php',
    'tests/tools/retired-slash.php',
    'tests/tools/retired-user.php',
  ];
  const result = inventory(repository(t, { ...sound, ...comments, ...Object.fromEntries(retired.map((file) => [file, ''])) }));

  assert.deepEqual(result.problems.map((problem) => problem.split(' and no test names it')[0]), retired.map((file) => `CI runs no step for ${file}`));
});

test('a name in code counts when comment marks stand inside strings or in a file that is not code', (t) => {
  const result = inventory(repository(t, {
    ...sound,
    'tests/marks-browser.js': "const page = 'https://example.test/a'; /* fixtures */ const file = `${__dirname}/fixtures/marks.html`; // done\nrequire(\"./tools/marks.cjs\");",
    'tests/marks-runtime.php': "<?php\n#[Group('marks')]\n$ink = '#111'; $note = \"it's // not a comment, nor is /* this\"; require __DIR__ . '/fixtures/marks.php';",
    'tests/tools/marks.cjs': '',
    'tests/fixtures/marks.php': '<?php',
    // Not code: a protocol-relative address is no comment here.
    'tests/fixtures/marks.html': '<script src="//cdn.example.test/a.js"></script><img src="marks-shot.png">',
    'tests/fixtures/marks-shot.png': '',
  }));

  assert.deepEqual(result.problems, []);
  for (const helper of ['tests/tools/marks.cjs', 'tests/fixtures/marks.php', 'tests/fixtures/marks.html', 'tests/fixtures/marks-shot.png']) {
    assert.ok(result.helpers.includes(helper), `${helper} is named in code`);
  }
});

test('a fixture or case table that no test names is flagged', (t) => {
  const result = inventory(repository(t, { ...sound, 'tests/forgotten-fixture.php': '<?php', 'tests/forgotten-cases.php': '<?php' }));

  assert.equal(result.problems.length, 2);
  assert.match(result.problems[0], /tests\/forgotten-cases\.php/);
  assert.match(result.problems[1], /tests\/forgotten-fixture\.php/);
});

test('a skip entry whose file is gone is flagged', (t) => {
  const files = { ...sound };
  delete files['tests/needs-workbook-contract.php'];
  const result = inventory(repository(t, files));

  assert.ok(result.problems.includes('tests/ci-skip.txt names a file that is gone: tests/needs-workbook-contract.php'));
  // The skipped test was the only file that named this helper.
  assert.ok(result.problems.some((problem) => problem.startsWith('CI runs no step for tests/tools/read-workbook.php ')));
  assert.equal(result.problems.length, 2);
});

test('listing an unseen file in the skip list is the one way to keep it', (t) => {
  const result = inventory(repository(t, {
    ...sound,
    'tests/tools/orphan-browser.cjs': '',
    'tests/ci-skip.txt': `${sound['tests/ci-skip.txt']}tests/tools/orphan-browser.cjs  reads captures only one machine holds\n`,
  }));

  assert.deepEqual(result.problems, []);
  assert.deepEqual(result.skipped, ['tests/needs-workbook-contract.php', 'tests/tools/orphan-browser.cjs']);
});

test('the command exits 1 and prints each problem, and exits 0 on a sound tree', (t) => {
  const script = join(__dirname, 'ci-test-inventory.cjs');
  const run = (root) => spawnSync(process.execPath, [script], { cwd: root, encoding: 'utf8' });

  const good = run(repository(t, sound));
  assert.equal(good.status, 0, good.stderr);
  assert.match(good.stdout, /3 tests run, 7 helpers named by a test, 1 skipped with a reason/);

  const bad = run(repository(t, { ...sound, 'tests/tools/orphan-browser.cjs': '' }));
  assert.equal(bad.status, 1);
  assert.match(bad.stderr, /CI runs no step for tests\/tools\/orphan-browser\.cjs/);
});
