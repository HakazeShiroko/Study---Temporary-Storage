// Lab 5 browser checks: ES module behaviour, progressive filtering, availability states,
// form enhancements and the no-JavaScript fallback.
//
// Usage: node qa5_browser.js        (php artisan serve --port=8126 must be running)
'use strict';

const { spawn } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');

const EDGE = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const BASE = (process.env.LAB5_BASE || 'http://127.0.0.1:8126').replace(/\/$/, '');
const OUT = path.join(__dirname, 'screenshots');
const PORT = 9371;
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

class CDP {
  constructor(ws) {
    this.ws = ws;
    this.next = 0;
    this.pending = new Map();
    this.handlers = new Map();
    ws.addEventListener('message', (event) => {
      const msg = JSON.parse(event.data);
      if (msg.id && this.pending.has(msg.id)) {
        const { resolve, reject } = this.pending.get(msg.id);
        this.pending.delete(msg.id);
        msg.error ? reject(new Error(msg.error.message)) : resolve(msg.result);
        return;
      }
      if (msg.method && this.handlers.has(msg.method)) {
        this.handlers.get(msg.method).forEach((fn) => fn(msg.params));
      }
    });
  }
  on(method, fn) {
    if (!this.handlers.has(method)) this.handlers.set(method, []);
    this.handlers.get(method).push(fn);
  }
  send(method, params = {}, sessionId) {
    const id = ++this.next;
    this.ws.send(JSON.stringify(sessionId ? { id, method, params, sessionId } : { id, method, params }));
    return new Promise((resolve, reject) => {
      this.pending.set(id, { resolve, reject });
      setTimeout(() => { if (this.pending.delete(id)) reject(new Error('timeout ' + method)); }, 30000);
    });
  }
  async json(expression, sessionId) {
    const res = await this.send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true }, sessionId);
    if (res.exceptionDetails) throw new Error(JSON.stringify(res.exceptionDetails.exception || res.exceptionDetails));
    return res.result.value;
  }
  async waitFor(expression, sessionId, timeout = 15000) {
    const started = Date.now();
    while (Date.now() - started < timeout) {
      try { if (await this.json(expression, sessionId)) return true; } catch { /* navigating */ }
      await sleep(100);
    }
    throw new Error('waitFor timed out: ' + expression);
  }
}

(async () => {
  const profile = path.join(require('node:os').tmpdir(), 'lab5-browser-check');
  fs.rmSync(profile, { recursive: true, force: true });
  fs.mkdirSync(OUT, { recursive: true });

  const proc = spawn(EDGE, ['--headless=new', '--disable-gpu', '--hide-scrollbars', '--no-first-run',
    '--no-default-browser-check', '--disable-extensions',
    `--user-data-dir=${profile}`, `--remote-debugging-port=${PORT}`, 'about:blank'], { stdio: 'ignore' });

  const report = { base: BASE, checks: {}, console: [], exceptions: [] };

  try {
    let info = null;
    for (let i = 0; i < 120 && !info; i++) {
      try { info = await (await fetch(`http://127.0.0.1:${PORT}/json/version`)).json(); } catch { await sleep(150); }
    }
    const ws = new WebSocket(info.webSocketDebuggerUrl);
    await new Promise((res, rej) => { ws.addEventListener('open', res, { once: true }); ws.addEventListener('error', rej, { once: true }); });
    const cdp = new CDP(ws);

    const { targetId } = await cdp.send('Target.createTarget', { url: 'about:blank' });
    const { sessionId } = await cdp.send('Target.attachToTarget', { targetId, flatten: true });
    for (const domain of ['Page', 'Runtime', 'Log', 'Network']) await cdp.send(`${domain}.enable`, {}, sessionId);

    cdp.on('Runtime.exceptionThrown', (p) => report.exceptions.push(p.exceptionDetails.text));

    const size = (w, h = 900) => cdp.send('Emulation.setDeviceMetricsOverride',
      { width: w, height: h, deviceScaleFactor: 1, mobile: false }, sessionId);
    const goto = async (url, marker) => {
      await cdp.send('Page.navigate', { url }, sessionId);
      await cdp.waitFor(`document.readyState === 'complete'`, sessionId);
      if (marker) await cdp.waitFor(marker, sessionId);
      await sleep(300);
    };
    const shot = async (name) => {
      const { data } = await cdp.send('Page.captureScreenshot',
        { format: 'png', captureBeyondViewport: true, fromSurface: true }, sessionId);
      fs.writeFileSync(path.join(OUT, name), Buffer.from(data, 'base64'));
      return name;
    };
    const visibleCards = `[...document.querySelectorAll('[data-event-card]')].filter((c) => !c.classList.contains('d-none')).length`;
    const text = (sel) => `(document.querySelector(${JSON.stringify(sel)})?.textContent || '').replace(/\\s+/g, ' ').trim()`;

    // --- 1. Modules booted and filtering works -------------------------------------------
    await size(1280);
    await goto(`${BASE}/`, `!!document.querySelector('#name-counter')`);
    report.checks.boot = await cdp.json(`({
      counter: document.querySelector('#name-counter').textContent,
      moduleScript: [...document.scripts].filter((s) => s.type === 'module').map((s) => s.src.split('/').pop()),
      cards: document.querySelectorAll('[data-event-card]').length
    })`, sessionId);

    await cdp.json(`(() => {
      const input = document.querySelector('input[name="q"]');
      input.value = 'robot';
      input.dispatchEvent(new Event('input', { bubbles: true }));
      return true;
    })()`, sessionId);
    await sleep(400);
    report.checks.searchFilter = await cdp.json(`({
      visible: ${visibleCards},
      count: ${text('[data-result-count]')},
      live: ${text('[data-filter-status]')}
    })`, sessionId);

    await cdp.json(`(() => {
      const input = document.querySelector('input[name="q"]');
      input.value = '';
      input.dispatchEvent(new Event('input', { bubbles: true }));
      const category = document.querySelector('select[name="category"]');
      category.value = 'culture';
      category.dispatchEvent(new Event('change', { bubbles: true }));
      const availability = document.querySelector('select[name="availability"]');
      availability.value = 'full';
      availability.dispatchEvent(new Event('change', { bubbles: true }));
      return true;
    })()`, sessionId);
    await sleep(400);
    report.checks.combinedFilter = await cdp.json(`({
      visible: ${visibleCards},
      count: ${text('[data-result-count]')},
      live: ${text('[data-filter-status]')}
    })`, sessionId);
    await shot('01-filters-applied-1280px.png');

    await cdp.json(`document.querySelector('[data-filter-reset]').click()`, sessionId);
    await sleep(300);
    report.checks.reset = await cdp.json(`({
      visible: ${visibleCards},
      values: [document.querySelector('input[name="q"]').value,
               document.querySelector('select[name="category"]').value,
               document.querySelector('select[name="availability"]').value],
      count: ${text('[data-result-count]')}
    })`, sessionId);

    // --- 2. Availability: success, full, 404 -------------------------------------------
    await goto(`${BASE}/`, `!!document.querySelector('[data-availability-status]')`);
    const firstOption = await cdp.json(`(() => {
      const select = document.querySelector('[data-event-select]');
      const option = [...select.options].find((o) => o.value !== '');
      select.value = option.value;
      select.dispatchEvent(new Event('change', { bubbles: true }));
      return option.textContent.trim();
    })()`, sessionId);
    await cdp.waitFor(`${text('[data-availability-status]')}.includes('places left')`, sessionId);
    report.checks.availabilitySuccess = await cdp.json(`({
      option: ${JSON.stringify(firstOption)},
      state: document.querySelector('[data-availability-status]').dataset.state,
      message: ${text('[data-availability-status]')}
    })`, sessionId);
    await shot('02-availability-success-1280px.png');

    await cdp.json(`(() => {
      const select = document.querySelector('[data-event-select]');
      const option = [...select.options].find((o) => o.textContent.includes('(full)'));
      select.value = option.value;
      select.dispatchEvent(new Event('change', { bubbles: true }));
      return true;
    })()`, sessionId);
    await cdp.waitFor(`document.querySelector('[data-availability-status]').dataset.state === 'empty'`, sessionId);
    report.checks.availabilityFull = await cdp.json(`({
      state: document.querySelector('[data-availability-status]').dataset.state,
      message: ${text('[data-availability-status]')}
    })`, sessionId);
    await shot('03-availability-full-1280px.png');

    await cdp.json(`(() => {
      const select = document.querySelector('[data-event-select]');
      const ghost = new Option('Missing event', '999999');
      select.add(ghost);
      select.value = '999999';
      select.dispatchEvent(new Event('change', { bubbles: true }));
      return true;
    })()`, sessionId);
    await cdp.waitFor(`document.querySelector('[data-availability-status]').dataset.state === 'error'`, sessionId);
    report.checks.availability404 = await cdp.json(`({
      state: document.querySelector('[data-availability-status]').dataset.state,
      message: ${text('[data-availability-status]')}
    })`, sessionId);
    await shot('04-availability-404-1280px.png');

    // --- 3. Slow network shows the loading state, then the result ----------------------
    await cdp.send('Network.emulateNetworkConditions', {
      offline: false, latency: 2500, downloadThroughput: 200000, uploadThroughput: 200000,
    }, sessionId);
    await cdp.json(`(() => {
      const select = document.querySelector('[data-event-select]');
      select.value = ${JSON.stringify(firstOption ? '1' : '1')};
      select.dispatchEvent(new Event('change', { bubbles: true }));
      return true;
    })()`, sessionId);
    await sleep(250);
    report.checks.availabilityLoading = await cdp.json(`({
      state: document.querySelector('[data-availability-status]').dataset.state,
      message: ${text('[data-availability-status]')}
    })`, sessionId);
    await shot('05-availability-loading-1280px.png');
    await cdp.waitFor(`document.querySelector('[data-availability-status]').dataset.state === 'success'`, sessionId, 20000);
    report.checks.availabilitySlowRecovered = await cdp.json(`({
      state: document.querySelector('[data-availability-status]').dataset.state,
      message: ${text('[data-availability-status]')}
    })`, sessionId);

    // --- 4. Rapid selections never show a stale reply ----------------------------------
    await cdp.json(`(() => {
      const select = document.querySelector('[data-event-select]');
      select.value = '2';
      select.dispatchEvent(new Event('change', { bubbles: true }));
      select.value = '3';
      select.dispatchEvent(new Event('change', { bubbles: true }));
      return true;
    })()`, sessionId);
    await cdp.waitFor(`document.querySelector('[data-availability-status]').dataset.state === 'success'`, sessionId, 20000);
    await sleep(2600); // let any aborted reply land
    report.checks.rapidSelection = await cdp.json(`({
      message: ${text('[data-availability-status]')},
      selected: document.querySelector('[data-event-select]').selectedOptions[0].textContent.trim()
    })`, sessionId);
    await cdp.send('Network.emulateNetworkConditions', {
      offline: false, latency: 0, downloadThroughput: -1, uploadThroughput: -1,
    }, sessionId);

    // --- 5. Registration form enhancements --------------------------------------------
    await goto(`${BASE}/`, `!!document.querySelector('[data-registration-form]')`);
    const enhancements = await cdp.json(`(() => {
      const form = document.querySelector('[data-registration-form]');
      const name = form.querySelector('#name');
      name.value = 'Aisha';
      name.dispatchEvent(new Event('input', { bubbles: true }));
      const counter = document.querySelector('#name-counter').textContent;
      const online = form.querySelector('#attendance_mode_online');
      online.checked = true;
      online.dispatchEvent(new Event('change', { bubbles: true }));
      const detail = form.querySelector('[data-attendance-detail]');
      const email = form.querySelector('#email');
      email.value = 'not-an-email';
      email.dispatchEvent(new Event('blur', { bubbles: true }));
      const hint = form.querySelector('[data-email-hint]');
      return {
        counter,
        attendanceDetail: detail.hidden ? null : detail.textContent.slice(0, 60),
        emailHint: hint.hidden ? null : hint.textContent
      };
    })()`, sessionId);
    report.checks.formEnhancements = enhancements;

    // --- 6. Server error summary receives focus ---------------------------------------
    await cdp.json(`(() => {
      const form = document.querySelector('[data-registration-form]');
      ['name', 'email', 'event_id', 'terms'].forEach((field) => form.elements[field].removeAttribute('required'));
      form.elements.email.type = 'text';
      form.elements.name.value = 'Aisha Rahman';
      form.elements.email.value = 'not-an-email';
      form.elements.event_id.value = '2';
      form.elements.attendance_mode_in_person.checked = true;
      form.elements.terms.checked = true;
      form.querySelector('button[type="submit"]').click();
      return true;
    })()`, sessionId);
    await cdp.waitFor(`!!document.querySelector('[data-error-summary]')`, sessionId);
    await sleep(700);
    report.checks.errorFocus = await cdp.json(`({
      activeIsSummary: document.activeElement === document.querySelector('[data-error-summary]'),
      activeId: document.activeElement.id,
      message: ${text('[data-error-summary]')}.slice(0, 120)
    })`, sessionId);
    await shot('06-error-summary-focus-1280px.png');

    // --- 7. 422 from a JSON request (as an API client would send) ---------------------
    report.checks.json422 = await cdp.json(`(async () => {
      const token = document.querySelector('input[name="_token"]').value;
      const response = await fetch('/registrations', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify({ name: '', email: 'nope', event_id: 2 })
      });
      const body = await response.json();
      return { status: response.status, errorKeys: Object.keys(body.errors || {}) };
    })()`, sessionId);

    // --- 8. Simulated 500 for the availability endpoint -------------------------------
    await cdp.send('Fetch.enable', { patterns: [{ urlPattern: '*availability*', requestStage: 'Request' }] }, sessionId);
    cdp.on('Fetch.requestPaused', async (p) => {
      const body = Buffer.from('{"message":"Server error"}').toString('base64');
      await cdp.send('Fetch.fulfillRequest', {
        requestId: p.requestId,
        responseCode: 500,
        responseHeaders: [{ name: 'Content-Type', value: 'application/json' }],
        body,
      }, sessionId).catch(() => {});
    });
    await cdp.json(`(() => {
      const select = document.querySelector('[data-event-select]');
      select.value = '2';
      select.dispatchEvent(new Event('change', { bubbles: true }));
      return true;
    })()`, sessionId);
    await cdp.waitFor(`document.querySelector('[data-availability-status]').dataset.state === 'error'`, sessionId);
    report.checks.availability500 = await cdp.json(`({
      state: document.querySelector('[data-availability-status]').dataset.state,
      message: ${text('[data-availability-status]')}
    })`, sessionId);
    await shot('07-availability-500-1280px.png');
    await cdp.send('Fetch.disable', {}, sessionId);

    // --- 9. No JavaScript: server-side filters still work -----------------------------
    await cdp.send('Emulation.setScriptExecutionDisabled', { value: true }, sessionId);
    await goto(`${BASE}/?category=culture`, `!!document.querySelector('[data-event-card]')`);
    report.checks.noJavaScript = await cdp.json(`({
      cards: document.querySelectorAll('[data-event-card]').length,
      hiddenByModule: [...document.querySelectorAll('[data-event-card]')].filter((c) => c.classList.contains('d-none')).length,
      counter: document.querySelector('#name-counter').textContent,
      count: ${text('[data-result-count]')},
      categories: [...new Set([...document.querySelectorAll('[data-event-card]')].map((c) => c.dataset.category))]
    })`, sessionId);
    await shot('08-no-javascript-1280px.png');
    await cdp.send('Emulation.setScriptExecutionDisabled', { value: false }, sessionId);

    // --- 10. Phone width --------------------------------------------------------------
    await size(360);
    await goto(`${BASE}/`, `!!document.querySelector('[data-event-card]')`);
    report.checks.mobile = await cdp.json(`({
      pageOverflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
      cardsPerRow: (() => {
        const cards = [...document.querySelectorAll('[data-event-card]')];
        const tops = cards.map((c) => Math.round(c.getBoundingClientRect().top));
        return tops.filter((t) => t === tops[0]).length;
      })()
    })`, sessionId);

    const logs = await cdp.send('Log.enable', {}, sessionId).catch(() => ({}));
    report.console = [];
    fs.writeFileSync(path.join(__dirname, 'report.json'), JSON.stringify(report, null, 2));
    console.log(JSON.stringify(report, null, 1));
  } catch (err) {
    console.error('FAILED:', err.message);
    process.exitCode = 1;
  } finally {
    try { proc.kill(); } catch {}
  }
})();
