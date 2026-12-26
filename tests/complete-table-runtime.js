/* The complete table of the ledger: the word that stands beside each row. DataTables comes from
 * another server, so a stand-in for jQuery keeps the options that the script gives to it. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

test('the table says who won, who was nominated and who was never an official nominee', () => {
    let options;
    const jQuery = new Proxy(function () {}, {
        get: (_target, name) => name === 'DataTable' ? given => { options = given; return jQuery; } : jQuery,
        apply: () => jQuery,
    });
    const window = {};
    vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../assets/js/academy-awards-table.js'), 'utf8'), { window, jQuery, document: {}, aatData: {} });
    window.AcademyAwardsTable.applyFilters = () => {};
    window.AcademyAwardsTable.initDataTableServerSide();

    const status = options.columns.find(column => column.title === 'Status');
    const said = row => status.render(row[status.data], 'display', row).replace(/<[^>]+>/g, '');
    assert.deepEqual([{ winner: '1', official: true }, { winner: '0', official: true }, { winner: '0', official: false }].map(said), ['Winner', 'Nominee', 'Not official']);
    assert.match(options.language.info, / records$/);
});
