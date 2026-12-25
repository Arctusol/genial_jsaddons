#!/usr/bin/env node
// Self-check for public/js/genial.js with a fake page: node tools/check-widget-events.js
// 1. A chat frame that only starts listening after its load event still gets the context.
// 2. Auto-open opens a closed chat and leaves an open one alone.
const assert = require('node:assert');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const template = fs.readFileSync(path.join(__dirname, '..', 'public', 'js', 'genial.js'), 'utf8');
const code = template.split('<script>')[1].split('</script>')[0]
  .replace('##WIDGET_SIDE##', '"right"').replace('##REPOSITION_TOKEN##', '""')
  .replace(/##WIDGET_\w+##/g, '0').replace('##AUTO_OPEN_DELAY_MS##', '0').replace(/##\w+##/g, '1');

async function run(alreadyOpen) {
  const received = [], windowListeners = [], frameListeners = {};
  let frameListens = false, clicks = 0;
  const frameWindow = { postMessage: (m) => { if (frameListens) received.push(m); } };
  const iframe = { contentWindow: frameWindow, dataset: {}, addEventListener: (t, f) => { frameListeners[t] = f; } };
  const button = { classList: { contains: (c) => c === 'is-open' && alreadyOpen }, click: () => { clicks++; } };
  const window = { addEventListener: (t, f) => { if (t === 'message') windowListeners.push(f); } };
  const document = { readyState: 'complete', querySelector: (s) => (s.includes('iframe') ? iframe : button) };
  const fetch = async () => ({ ok: true, json: async () => ({ firstname: 'Ada' }) });
  vm.runInNewContext(code, { window, document, fetch, console, setTimeout });
  await new Promise((r) => setTimeout(r, 20));
  frameListeners.load();
  frameListens = true;
  const ready = { data: { type: 'chatbotReady' } };
  windowListeners.forEach((f) => f({ ...ready, source: {} }));
  assert.strictEqual(received.length, 0, 'another window must not trigger a send');
  windowListeners.forEach((f) => f({ ...ready, source: frameWindow }));
  return { received, clicks };
}

(async () => {
  const closed = await run(false);
  assert.strictEqual(closed.received.length, 1, 'context lost when the chat frame starts listening after load');
  assert.strictEqual(JSON.parse(closed.received[0].payload).firstname, 'Ada');
  assert.strictEqual(closed.clicks, 1, 'auto-open must open a closed chat');
  assert.strictEqual((await run(true)).clicks, 0, 'auto-open must not close an open chat');
  console.log('OK');
})().catch((e) => { console.error('FAIL:', e.message); process.exit(1); });
