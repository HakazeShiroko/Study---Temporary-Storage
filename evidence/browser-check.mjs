// Reproduces the browser evidence in this folder against a running Laravel dev server.
//
//   php artisan serve --port=8123        (in another terminal)
//   LAB3_BASE=http://127.0.0.1:8123 node evidence/browser-check.mjs
//
// Requires Node.js 22+ and Microsoft Edge or Google Chrome (set BROWSER to its path).
// Writes screenshots/01..06 and report.json next to this file.

import { spawn } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const HERE = path.dirname(fileURLToPath(import.meta.url));
const BASE = (process.env.LAB3_BASE || 'http://127.0.0.1:8000').replace(/\/$/, '');
const OUT = path.join(HERE, 'screenshots');
const PORT = 9351;
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

const BROWSER = [
  process.env.BROWSER,
  'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
  'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
  'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
  '/usr/bin/google-chrome',
  '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
].filter(Boolean).find((p) => fs.existsSync(p));

if (!BROWSER) {
  console.error('No Chrome/Edge binary found. Set BROWSER to its path.');
  process.exit(2);
}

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

const profile = path.join(os.tmpdir(), 'lab3-browser-check');
fs.rmSync(profile, { recursive: true, force: true });
fs.mkdirSync(OUT, { recursive: true });

const proc = spawn(BROWSER, ['--headless=new', '--disable-gpu', '--hide-scrollbars', '--no-first-run',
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
    await sleep(350);
  };

  const shot = async (name) => {
    const { data } = await cdp.send('Page.captureScreenshot',
      { format: 'png', captureBeyondViewport: true, fromSurface: true }, sessionId);
    fs.writeFileSync(path.join(OUT, name), Buffer.from(data, 'base64'));
    return name;
  };

  await size(1280);
  await goto(`${BASE}/`, `!!document.querySelector('h1')`);
  report.steps.push({
    step: 'index',
    ...(await cdp.json(`({
      title: document.title,
      h1: document.querySelector('h1').textContent.trim(),
      cards: document.querySelectorAll('#events .card').length,
      badges: [...document.querySelectorAll('#events .badge')].map((b) => b.textContent.trim()),
      formAction: document.querySelector('form').getAttribute('action'),
      csrf: !!document.querySelector('input[name="_token"]')
    })`, sessionId)),
    shot: await shot('01-events-index-1280px.png'),
  });

  await goto(`${BASE}/events/2`, `!!document.querySelector('#event-title')`);
  report.steps.push({
    step: 'detail',
    ...(await cdp.json(`({
      h1: document.querySelector('h1').textContent.trim(),
      preselectedEvent: document.querySelector('select[name="event_id"]').value,
      rows: document.querySelectorAll('dl dd').length
    })`, sessionId)),
    shot: await shot('02-event-detail-1280px.png'),
  });

  await cdp.send('Page.navigate', { url: `${BASE}/events/999` }, sessionId);
  await cdp.waitFor(`document.body.textContent.includes('We could not find that event')`, sessionId);
  await sleep(300);
  report.steps.push({
    step: 'unknown-event',
    ...(await cdp.json(`({
      title: document.title,
      h1: document.querySelector('h1').textContent.trim(),
      links: document.querySelectorAll('main a').length
    })`, sessionId)),
    shot: await shot('03-unknown-event-404.png'),
  });

  // Remove the client-side constraints, then post a value only the server rejects.
  await goto(`${BASE}/`, `document.querySelectorAll('form').length === 1`);
  const prepared = await cdp.json(`(() => {
    const form = document.querySelector('form[action$="/registrations"]');
    if (!form) return { error: 'no registration form' };
    ['name', 'email', 'event_id', 'terms'].forEach((field) => form.elements[field].removeAttribute('required'));
    form.elements.email.type = 'text';
    form.elements.name.value = 'Aisha Rahman';
    form.elements.email.value = 'not-an-email';
    form.elements.event_id.value = '2';
    form.elements.attendance_mode_in_person.checked = true;
    form.elements.terms.checked = true;
    form.querySelector('button[type="submit"]').click();
    return { submitted: true };
  })()`, sessionId);
  if (prepared.error) throw new Error(prepared.error);
  await cdp.waitFor(`!!document.querySelector('#validation-summary')`, sessionId);
  await sleep(400);
  report.steps.push({
    step: 'server-validation',
    ...(await cdp.json(`({
      path: location.pathname,
      summary: !!document.querySelector('#validation-summary'),
      messages: [...document.querySelectorAll('#validation-summary li')].map((li) => li.textContent.trim()),
      invalidFields: [...document.querySelectorAll('.is-invalid')].map((el) => el.getAttribute('name')),
      preservedName: document.querySelector('#name').value,
      emailAriaInvalid: document.querySelector('#email').getAttribute('aria-invalid')
    })`, sessionId)),
    shot: await shot('04-validation-errors-1280px.png'),
  });

  await cdp.json(`(() => {
    const form = document.querySelector('form[action$="/registrations"]');
    form.elements.email.value = 'aisha.rahman@campus.edu';
    form.querySelector('button[type="submit"]').click();
    return true;
  })()`, sessionId);
  await cdp.waitFor(`document.body.textContent.includes('Registration confirmed')`, sessionId);
  await sleep(400);
  report.steps.push({
    step: 'confirmation',
    ...(await cdp.json(`({
      path: location.pathname,
      h1: document.querySelector('h1').textContent.trim(),
      values: [...document.querySelectorAll('dl dd')].map((d) => d.textContent.trim()),
      statusRole: !!document.querySelector('[role="status"]')
    })`, sessionId)),
    shot: await shot('05-confirmation-1280px.png'),
  });

  await size(360);
  await goto(`${BASE}/`, `!!document.querySelector('h1')`);
  report.steps.push({
    step: 'mobile',
    ...(await cdp.json(`({
      pageOverflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
      cardsPerRow: (() => {
        const cards = [...document.querySelectorAll('#events .card')];
        const tops = cards.map((c) => Math.round(c.getBoundingClientRect().top));
        return tops.filter((t) => t === tops[0]).length;
      })()
    })`, sessionId)),
    shot: await shot('06-events-index-360px.png'),
  });

  for (const ev of cdp.events) {
    if (ev.method === 'Network.responseReceived' && ev.params.type === 'Document') {
      report.http.push({ url: ev.params.response.url, status: ev.params.response.status });
    }
    if (ev.method === 'Runtime.exceptionThrown') report.exceptions.push(ev.params.exceptionDetails.text);
    if (ev.method === 'Log.entryAdded' && ['error', 'warning'].includes(ev.params.entry.level)) {
      report.console.push({ level: ev.params.entry.level, text: ev.params.entry.text });
    }
  }

  fs.writeFileSync(path.join(HERE, 'report.json'), JSON.stringify(report, null, 2));
  console.log(JSON.stringify({ steps: report.steps.map((s) => s.step), http: report.http, console: report.console, exceptions: report.exceptions }, null, 1));
  const failed = report.steps.some((s) => s.step === 'server-validation' && !s.summary)
    || report.steps.some((s) => s.step === 'unknown-event' && !s.h1);
  process.exitCode = failed ? 1 : 0;
} catch (err) {
  console.error('browser check failed:', err.message);
  process.exitCode = 1;
} finally {
  try { proc.kill(); } catch {}
}
