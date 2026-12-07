// Repeats the Lab 4 browser evidence: php artisan serve --port=8125 then
//   LAB4_BASE=http://127.0.0.1:8125 node evidence/browser-check.cjs
//
// Captures CRUD and registration evidence, HTTP statuses, console errors and exceptions.
//
// Usage: node qa4_browser.js
'use strict';

const { spawn } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');

const EDGE = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const BASE = (process.env.LAB4_BASE || 'http://127.0.0.1:8125').replace(/\/$/, '');
const OUT = path.join(__dirname, 'screenshots');
const PORT = 9361;
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

class CDP {
  constructor(ws) {
    this.ws = ws;
    this.next = 0;
    this.pending = new Map();
    this.events = [];
    ws.addEventListener('message', (event) => {
      const msg = JSON.parse(event.data);
      if (msg.id && this.pending.has(msg.id)) {
        const { resolve, reject } = this.pending.get(msg.id);
        this.pending.delete(msg.id);
        msg.error ? reject(new Error(msg.error.message)) : resolve(msg.result);
        return;
      }
      if (msg.method) this.events.push(msg);
    });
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
  async waitFor(expression, sessionId, timeout = 20000) {
    const started = Date.now();
    while (Date.now() - started < timeout) {
      try { if (await this.json(expression, sessionId)) return true; } catch { /* navigating */ }
      await sleep(120);
    }
    throw new Error('waitFor timed out: ' + expression);
  }
}

(async () => {
  const profile = path.join(require('node:os').tmpdir(), 'lab4-browser-check');
  fs.rmSync(profile, { recursive: true, force: true });
  fs.mkdirSync(OUT, { recursive: true });

  const proc = spawn(EDGE, ['--headless=new', '--disable-gpu', '--hide-scrollbars', '--no-first-run',
    '--no-default-browser-check', '--disable-extensions',
    `--user-data-dir=${profile}`, `--remote-debugging-port=${PORT}`, 'about:blank'], { stdio: 'ignore' });

  const report = { base: BASE, steps: [], console: [], exceptions: [], http: [] };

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

    // 1. Public list.
    await size(1280);
    await goto(`${BASE}/`, `!!document.querySelector('#event-list')`);
    const list = await cdp.json(`({
      cards: document.querySelectorAll('[data-event-card]').length,
      resultText: document.querySelector('[data-result-count]').textContent.replace(/\\s+/g, ' ').trim(),
      firstLink: document.querySelector('[data-event-card] a').getAttribute('href'),
      badges: [...document.querySelectorAll('[data-event-card] .badge')].map((b) => b.textContent.trim())
    })`, sessionId);
    report.steps.push({ step: 'public-list', ...list, shot: await shot('01-public-list-1280px.png') });

    // 2. Event detail.
    const detailUrl = new URL(list.firstLink, BASE).href;
    await goto(detailUrl, `!!document.querySelector('#event-title')`);
    const detail = await cdp.json(`({
      h1: document.querySelector('h1').textContent.trim(),
      places: document.querySelector('[data-places-left]').textContent.replace(/\\s+/g, ' ').trim(),
      form: !!document.querySelector('[data-registration-form]')
    })`, sessionId);
    report.steps.push({ step: 'event-detail', ...detail, shot: await shot('02-event-detail-1280px.png') });

    // 3. Valid registration -> PRG confirmation.
    const email = `aisha.rahman+${Date.now()}@campus.edu`;
    await cdp.json(`(() => {
      const form = document.querySelector('[data-registration-form]');
      form.querySelector('#name').value = 'Aisha Rahman';
      form.querySelector('#email').value = ${JSON.stringify(email)};
      form.querySelector('#attendance_mode_online').checked = true;
      form.querySelector('#terms').checked = true;
      form.querySelector('button[type="submit"]').click();
      return true;
    })()`, sessionId);
    await cdp.waitFor(`document.body.textContent.includes('Registration confirmed')`, sessionId);
    await sleep(300);
    const confirmed = await cdp.json(`({
      path: location.pathname,
      reference: document.querySelector('.alert-success strong')?.textContent || null,
      email: [...document.querySelectorAll('dd')].map((d) => d.textContent.trim()).find((t) => t.includes('@')) || null
    })`, sessionId);
    report.steps.push({ step: 'registration-confirmed', ...confirmed, shot: await shot('03-confirmation-1280px.png') });

    // 4. Organizer index.
    await goto(`${BASE}/organizer/events`, `!!document.querySelector('table')`);
    const organizer = await cdp.json(`({
      rows: document.querySelectorAll('tbody tr').length,
      total: document.querySelector('p.text-body-secondary') ? document.querySelector('p.text-body-secondary').textContent.replace(/\\s+/g, ' ').trim() : null,
      paginated: !!document.querySelector('.pagination')
    })`, sessionId);
    report.steps.push({ step: 'organizer-index', ...organizer, shot: await shot('04-organizer-index-1280px.png') });

    // 5. Create form: remove the browser constraints, then submit an empty form.
    await goto(`${BASE}/organizer/events/create`, `!!document.querySelector('#title')`);
    await cdp.json(`(() => {
      const form = document.querySelector('form[action$="/organizer/events"]');
      ['title', 'description', 'category', 'starts_at', 'venue', 'capacity', 'status'].forEach((name) => {
        const el = form.elements[name];
        if (!el) return;
        ['required', 'minlength', 'min', 'max'].forEach((attr) => el.removeAttribute(attr));
      });
      form.querySelector('button[type="submit"]').click();
      return true;
    })()`, sessionId);
    await cdp.waitFor(`!!document.querySelector('#validation-summary')`, sessionId);
    await sleep(300);
    const invalidCreate = await cdp.json(`({
      summary: document.querySelector('#validation-summary').textContent.replace(/\\s+/g, ' ').trim().slice(0, 160),
      invalidFields: [...document.querySelectorAll('.is-invalid')].map((el) => el.getAttribute('name'))
    })`, sessionId);
    report.steps.push({ step: 'create-validation', ...invalidCreate, shot: await shot('05-create-validation-1280px.png') });

    // 6. Create a valid event.
    await cdp.json(`(() => {
      const form = document.querySelector('form[action$="/organizer/events"]');
      const set = (sel, value) => { const el = form.querySelector(sel); el.value = value; };
      set('#title', 'Design Systems Workshop');
      set('#description', 'A hands-on workshop about building a small design system with accessible components and clear documentation.');
      set('#category', 'technology');
      set('#starts_at', '2027-04-15T10:00');
      set('#venue', 'Engineering Hub, Level 2');
      set('#capacity', '40');
      set('#status', 'published');
      form.querySelector('button[type="submit"]').click();
      return true;
    })()`, sessionId);
    await cdp.waitFor(`location.pathname.startsWith('/organizer/events/') && !!document.querySelector('#organizer-show-title')`, sessionId);
    await sleep(300);
    const created = await cdp.json(`({
      path: location.pathname,
      title: document.querySelector('#organizer-show-title').textContent.trim(),
      flash: document.querySelector('.alert-success')?.textContent.trim() || null
    })`, sessionId);
    const createdId = created.path.split('/').pop();
    report.steps.push({ step: 'created', ...created, shot: await shot('06-organizer-show-new-1280px.png') });

    // 7. Update it.
    await goto(`${BASE}/organizer/events/${createdId}/edit`, `!!document.querySelector('#capacity')`);
    await cdp.json(`(() => {
      const form = document.querySelector('form[action$="/edit"], form');
      form.querySelector('#capacity').value = '55';
      form.querySelector('#title').value = 'Design Systems Workshop (evening)';
      form.querySelector('button[type="submit"]').click();
      return true;
    })()`, sessionId);
    await cdp.waitFor(`!!document.querySelector('.alert-success') || document.body.textContent.includes('updated')`, sessionId);
    await sleep(300);
    const updated = await cdp.json(`({
      path: location.pathname,
      title: document.querySelector('#organizer-show-title')?.textContent.trim() || null,
      flash: document.querySelector('.alert-success')?.textContent.trim() || null,
      capacity: [...document.querySelectorAll('dd')].map((d) => d.textContent.trim()).find((t) => t.includes('places')) || null
    })`, sessionId);
    report.steps.push({ step: 'updated', ...updated, shot: await shot('07-organizer-updated-1280px.png') });

    // 8. Delete confirmation modal, then delete.
    await goto(`${BASE}/organizer/events`, `!!document.querySelector('table')`);
    await cdp.json(`(() => {
      const target = [...document.querySelectorAll('tbody tr')].find((tr) =>
        tr.textContent.includes('Design Systems Workshop'));
      target.querySelector('button[data-bs-toggle="modal"]').click();
      return true;
    })()`, sessionId);
    await cdp.waitFor(`document.querySelector('.modal.show') !== null`, sessionId);
    await sleep(500);
    report.steps.push({ step: 'delete-modal', shot: await shot('08-delete-confirmation-1280px.png') });

    await cdp.json(`(() => {
      const modal = document.querySelector('.modal.show');
      modal.querySelector('form button[type="submit"]').click();
      return true;
    })()`, sessionId);
    await cdp.waitFor(`location.pathname === '/organizer/events' && !!document.querySelector('.alert-success')`, sessionId);
    await sleep(300);
    const deleted = await cdp.json(`({
      flash: document.querySelector('.alert-success').textContent.replace(/\\s+/g, ' ').trim(),
      stillListed: document.querySelector('tbody').textContent.includes('Design Systems Workshop')
    })`, sessionId);
    report.steps.push({ step: 'deleted', ...deleted, shot: await shot('09-deleted-1280px.png') });

    // 9. Server rejects a full event.
    await goto(`${BASE}/`, `!!document.querySelector('#event_id')`);
    const fullOption = await cdp.json(`(() => {
      const select = document.querySelector('#event_id');
      const option = [...select.options].find((o) => o.textContent.includes('(full)'));
      if (!option) return null;
      select.value = option.value;
      const form = document.querySelector('[data-registration-form]');
      form.querySelector('#name').value = 'Waitlist Tester';
      form.querySelector('#email').value = 'waitlist.tester@campus.edu';
      form.querySelector('#attendance_mode_in_person').checked = true;
      form.querySelector('#terms').checked = true;
      form.querySelector('button[type="submit"]').click();
      return option.textContent.trim();
    })()`, sessionId);
    await cdp.waitFor(`!!document.querySelector('#validation-summary')`, sessionId);
    await sleep(300);
    const full = await cdp.json(`({
      option: ${JSON.stringify(fullOption)},
      messages: [...document.querySelectorAll('#validation-summary li')].map((li) => li.textContent.trim()),
      path: location.pathname
    })`, sessionId);
    report.steps.push({ step: 'full-event-rejected', ...full, shot: await shot('10-full-event-error-1280px.png') });

    // 10. Phone width.
    await size(360);
    await goto(`${BASE}/`, `!!document.querySelector('#event-list')`);
    const mobile = await cdp.json(`({
      pageOverflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
      cardsPerRow: (() => {
        const cards = [...document.querySelectorAll('[data-event-card]')];
        const tops = cards.map((c) => Math.round(c.getBoundingClientRect().top));
        return tops.filter((t) => t === tops[0]).length;
      })()
    })`, sessionId);
    report.steps.push({ step: 'mobile', ...mobile, shot: await shot('11-public-list-360px.png') });

    for (const ev of cdp.events) {
      if (ev.method === 'Network.responseReceived' && ev.params.type === 'Document') {
        report.http.push({ url: ev.params.response.url, status: ev.params.response.status });
      }
      if (ev.method === 'Runtime.exceptionThrown') report.exceptions.push(ev.params.exceptionDetails.text);
      if (ev.method === 'Log.entryAdded' && ['error', 'warning'].includes(ev.params.entry.level)) {
        report.console.push({ level: ev.params.entry.level, text: ev.params.entry.text });
      }
    }

    fs.writeFileSync(path.join(__dirname, 'browser-report.json'), JSON.stringify(report, null, 2));
    console.log(JSON.stringify(report.steps, null, 1));
    console.log('console errors:', JSON.stringify(report.console));
    console.log('exceptions:', JSON.stringify(report.exceptions));
  } catch (err) {
    console.error('FAILED:', err.message);
    process.exitCode = 1;
  } finally {
    try { proc.kill(); } catch {}
  }
})();
