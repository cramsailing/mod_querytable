'use strict';

const test = require('node:test');
const assert = require('node:assert');
const { toNumber, compare, matches } = require('../../src/mod_querytable/media/js/table.js');

test('numbers and money are recognised', () => {
  assert.strictEqual(toNumber('$ 1,250.50'), 1250.5);
  assert.strictEqual(toNumber(' 42 '), 42);
  assert.strictEqual(toNumber('2026-05-01'), null);
  assert.strictEqual(toNumber('555-010-0100'), null);
  assert.strictEqual(toNumber(''), null);
});

test('sorting', () => {
  assert.deepStrictEqual(['$ 1,000.00', '$ 25.00', '$ 150.00'].sort(compare), ['$ 25.00', '$ 150.00', '$ 1,000.00']);
  assert.deepStrictEqual(['101', '9', '24'].sort(compare), ['9', '24', '101']);
  assert.deepStrictEqual(['smith', 'Adams', 'baker'].sort(compare), ['Adams', 'baker', 'smith']);
  assert.deepStrictEqual(['2026-10-02', '2026-02-11'].sort(compare), ['2026-02-11', '2026-10-02']);
});

test('search needs every word, in any column', () => {
  const row = ['Atlas 17', 'Sample, Pat', 'AB 123'];
  assert.ok(matches(row, ''));
  assert.ok(matches(row, 'pat atlas'));
  assert.ok(!matches(row, 'pat globe'));
});
