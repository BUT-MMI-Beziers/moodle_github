// Unit tests of the commit graph layout. Usage: node tests/js/gitgraph_test.js
const assert = require('assert');
let mod;
global.define = (deps, factory) => { mod = factory(); };
require(require('path').join(__dirname, '../../mod/githubsubmission/amd/src/gitgraph.js'));
const L = mod.layout;
const c = (sha, ...parents) => ({sha, parents});

// Linear history: everything in lane 0.
let rows = L([c('d','c'), c('c','b'), c('b','a'), c('a')]);
assert.deepStrictEqual(rows.map(r => r.lane), [0,0,0,0]);
assert.deepStrictEqual(rows[3].after, [null]);

// Merge commit M (parents B1 main, F1 feature), feature branched from A.
// Order newest first: M, F1, B1, A
rows = L([c('M','B1','F1'), c('F1','A'), c('B1','A'), c('A')]);
assert.deepStrictEqual(rows.map(r => r.lane), [0,1,0,0], 'lanes');
assert.deepStrictEqual(rows[0].forks, [1], 'fork opened for second parent');
assert.deepStrictEqual(rows[0].after, ['B1','F1']);
assert.deepStrictEqual(rows[1].after, ['B1','A']);
assert.deepStrictEqual(rows[2].after, ['A','A']);
assert.deepStrictEqual(rows[3].incoming, [1], 'feature lane converges into A');
assert.deepStrictEqual(rows[3].after, [null,null]);

// Second parent already tracked by another lane -> merge edge, no new lane.
rows = L([c('X','P','Q'), c('Y','Q'), c('P','Q'), c('Q')]);
// X lane0 -> after [P,Q(fork lane1)], Y not expected -> lane2? lanes: [P,Q] -> Y new lane 2
assert.strictEqual(rows[1].lane, 2);
assert.deepStrictEqual(rows[1].merges, []);
rows = L([c('Y','Q'), c('X','P','Q'), c('P','Q'), c('Q')]);
assert.deepStrictEqual(rows[1].merges, [0], 'second parent already expected in lane 0');
assert.deepStrictEqual(rows[1].forks, []);

// Parents outside the window keep their lane open until the end.
rows = L([c('b','a')]);
assert.deepStrictEqual(rows[0].after, ['a']);

// Lane reuse: freed lanes are recycled.
rows = L([c('M','B','F'), c('F','A'), c('B','A'), c('A','Z'), c('N','Z')]);
assert.strictEqual(rows[4].lane, 1, 'freed lane 1 reused');
console.log('gitgraph layout: all assertions passed');
