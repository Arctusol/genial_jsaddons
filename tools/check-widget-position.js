#!/usr/bin/env node
// Self-check for the widget reposition feature.
//   node tools/check-widget-position.js
// 1. Renders public/js/genial.js the way inc/addon.class.php does and syntax-checks it.
// 2. Exercises the real positionFromRect() lifted out of that file.

const assert = require('node:assert');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const SRC = path.join(__dirname, '..', 'public', 'js', 'genial.js');
const template = fs.readFileSync(SRC, 'utf8');

// Same substitution list as PluginGenialAddon::getScripts().
const VALUES = {
  '##KEY##': 'cmg5bctix01jq0dpp3wb71lwc',
  '##AUTO_OPEN_ENABLED##': '0',
  '##AUTO_OPEN_DELAY_MS##': '3000',
  '##CONTEXT_ENABLED##': '1',
  '##WIDGET_BOTTOM_OFFSET##': '60',
  '##WIDGET_SIDE_OFFSET##': '35',
  '##WIDGET_SIDE##': '"left"',
  '##REPOSITION_TOKEN##': '"deadbeef"',
};
for (const k of ['USER_ID', 'FIRSTNAME', 'LASTNAME', 'EMAIL', 'PHONE', 'MOBILE',
                 'PROFILE', 'ENTITY', 'LOCATION', 'BU', 'ASSETS']) {
  VALUES[`##CTX_${k}##`] = '1';
}

let rendered = template;
for (const [ph, v] of Object.entries(VALUES)) rendered = rendered.split(ph).join(v);

const leftover = rendered.match(/##[A-Z_]+##/g);
assert.strictEqual(leftover, null, `placeholder non substitue: ${leftover}`);

// The file is an HTML fragment; the behaviour lives in the second <script>.
const body = rendered.match(/<script>([\s\S]*)<\/script>/)[1];
new vm.Script(body, { filename: 'genial.js' }); // throws on syntax error

// Lift the pure function out and run it with the same MIN_SPACING as the file.
const MIN_SPACING = Number(body.match(/var MIN_SPACING = (\d+);/)[1]);
const fnSrc = body.match(/function positionFromRect\([\s\S]*?\n {2}}/)[0];
// Built in this realm so the returned objects compare with deepStrictEqual.
const positionFromRect = new Function(
  'MIN_SPACING', `${fnSrc}; return positionFromRect;`
)(MIN_SPACING);

const rect = (left, bottom, w = 60, h = 60) => ({
  left, right: left + w, width: w, bottom, height: h,
});

const VW = 1000;
const VH = 800;

// Dropped bottom-right at the widget's natural spot -> no extra offset.
assert.deepStrictEqual(
  positionFromRect(rect(VW - 20 - 60, VH - 20), VW, VH),
  { side: 'right', side_offset: 0, bottom_offset: 0 }
);

// Dropped bottom-left at the natural spot -> flips side, still no offset.
assert.deepStrictEqual(
  positionFromRect(rect(20, VH - 20), VW, VH),
  { side: 'left', side_offset: 0, bottom_offset: 0 }
);

// Dropped 120px in and 200px up from the right edge.
assert.deepStrictEqual(
  positionFromRect(rect(VW - 120 - 60, VH - 200), VW, VH),
  { side: 'right', side_offset: 100, bottom_offset: 180 }
);

// Side is decided by the ghost's centre, not its left edge: this one straddles
// the middle with its centre just left of it.
assert.strictEqual(positionFromRect(rect(465, VH - 20), VW, VH).side, 'left');
assert.strictEqual(positionFromRect(rect(475, VH - 20), VW, VH).side, 'right');

// Flush against an edge must never produce a negative offset.
const flush = positionFromRect(rect(0, VH), VW, VH);
assert.strictEqual(flush.side_offset, 0);
assert.strictEqual(flush.bottom_offset, 0);

// Offsets are what ajax/position.php stores, so they must be whole pixels.
const frac = positionFromRect(rect(VW - 137.6 - 60, VH - 91.4), VW, VH);
assert.ok(Number.isInteger(frac.side_offset) && Number.isInteger(frac.bottom_offset));

assert.strictEqual(MIN_SPACING, 20, 'doit rester aligne avec MIN_SPACING de ajax/position.php');

console.log('OK - genial.js valide, positionFromRect conforme');
