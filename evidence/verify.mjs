// Reproducible Lab 2 verification: captures the evidence screenshots and re-runs the
// responsive, keyboard, contrast and form checks reported in ../README.md.
//
// Requires Node.js 22+ and Microsoft Edge or Google Chrome.
//   node verify.mjs
//   BROWSER="C:\path\to\chrome.exe" node verify.mjs
//
// Writes screenshots and report.json into this folder. Nothing is uploaded anywhere.

import { spawn } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const HERE = path.dirname(fileURLToPath(import.meta.url));
const PAGE = pathToFileURL(path.join(HERE, '..', 'index.html')).href;
const PORT = 9333;
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

const CANDIDATES = [
  process.env.BROWSER,
  'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
  'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
  'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
  'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
  '/usr/bin/google-chrome',
  '/usr/bin/chromium',
  '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'
].filter(Boolean);

const BROWSER = CANDIDATES.find((p) => fs.existsSync(p));
if (!BROWSER) {
  console.error('No Chrome/Edge binary found. Set BROWSER to its path.');
  process.exit(2);
}

class CDP {
  constructor(ws) {
    this.ws = ws;
    this.next = 0;
    this.pending = new Map();
    ws.addEventListener('message', (event) => {
      const msg = JSON.parse(event.data);
      if (msg.id && this.pending.has(msg.id)) {
        const { resolve, reject } = this.pending.get(msg.id);
        this.pending.delete(msg.id);
        if (msg.error) reject(new Error(msg.error.message));
        else resolve(msg.result);
      }
    });
  }
  send(method, params = {}, sessionId) {
    const id = ++this.next;
    this.ws.send(JSON.stringify(sessionId ? { id, method, params, sessionId } : { id, method, params }));
    return new Promise((resolve, reject) => {
      this.pending.set(id, { resolve, reject });
      setTimeout(() => {
        if (this.pending.delete(id)) reject(new Error('timeout ' + method));
      }, 30000);
    });
  }
  async json(expression, sessionId) {
    const res = await this.send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true }, sessionId);
    if (res.exceptionDetails) throw new Error(JSON.stringify(res.exceptionDetails));
    return res.result.value;
  }
}

async function connect() {
  for (let i = 0; i < 120; i++) {
    try {
      const info = await (await fetch(`http://127.0.0.1:${PORT}/json/version`)).json();
      const ws = new WebSocket(info.webSocketDebuggerUrl);
      await new Promise((resolve, reject) => {
        ws.addEventListener('open', resolve, { once: true });
        ws.addEventListener('error', reject, { once: true });
      });
      return new CDP(ws);
    } catch {
      await sleep(150);
    }
  }
  throw new Error('browser did not start listening on ' + PORT);
}

const PROBE = `(() => {
  const de = document.documentElement;
  const wrappers = [...document.querySelectorAll('.table-responsive')];
  const cards = [...document.querySelectorAll('#events .card')];
  const tops = cards.map((c) => Math.round(c.getBoundingClientRect().top));
  const first = tops.length ? tops[0] : null;
  return {
    innerWidth: window.innerWidth,
    pageOverflow: de.scrollWidth - de.clientWidth,
    docHeight: de.scrollHeight,
    cardsPerRow: tops.filter((t) => t === first).length,
    cardCount: cards.length,
    tableWrapperScroll: wrappers.map((w) => w.scrollWidth - w.clientWidth),
    h1Count: document.querySelectorAll('h1').length,
    h2: [...document.querySelectorAll('h2')].map((h) => h.textContent.trim()),
    collapsePlugin: !!(window.bootstrap && window.bootstrap.Collapse)
  };
})()`;

const CONTRAST = `(() => {
  const lum = (rgb) => {
    const [r, g, b] = rgb.map((v) => {
      const s = v / 255;
      return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
  };
  const rgb = (c) => c.match(/[\\d.]+/g).slice(0, 3).map(Number);
  const ratio = (a, b) => {
    const l1 = lum(rgb(a)); const l2 = lum(rgb(b));
    const [hi, lo] = l1 > l2 ? [l1, l2] : [l2, l1];
    return Math.round(((hi + 0.05) / (lo + 0.05)) * 100) / 100;
  };
  const pairs = [
    ['body text', '.lead', 'body'],
    ['nav link on navy', '.portal-header .nav-link', '.portal-header'],
    ['brand button label', '.btn-brand', '.btn-brand'],
    ['success badge', '.text-bg-success', '.text-bg-success'],
    ['warning badge', '.text-bg-warning', '.text-bg-warning'],
    ['waitlist badge', '.text-bg-secondary', '.text-bg-secondary']
  ];
  return pairs.map(([name, fgSel, bgSel]) => {
    const fg = getComputedStyle(document.querySelector(fgSel)).color;
    const bg = getComputedStyle(document.querySelector(bgSel)).backgroundColor;
    return { name, ratio: ratio(fg, bg) };
  });
})()`;

const KEY_EVENT = (type, extra) => ({ type, key: ' ', code: 'Space', windowsVirtualKeyCode: 32, nativeVirtualKeyCode: 32, ...extra });

async function main() {
  const profile = path.join(os.tmpdir(), 'lab2-verify-profile');
  fs.rmSync(profile, { recursive: true, force: true });
  const proc = spawn(BROWSER, [
    '--headless=new', '--disable-gpu', '--hide-scrollbars', '--no-first-run',
    '--no-default-browser-check', '--disable-extensions',
    `--user-data-dir=${profile}`, `--remote-debugging-port=${PORT}`, 'about:blank'
  ], { stdio: 'ignore' });

  try {
    const cdp = await connect();
    const { targetId } = await cdp.send('Target.createTarget', { url: 'about:blank' });
    const { sessionId } = await cdp.send('Target.attachToTarget', { targetId, flatten: true });
    await cdp.send('Page.enable', {}, sessionId);
    await cdp.send('Runtime.enable', {}, sessionId);

    const resize = (w, h = 900) => cdp.send('Emulation.setDeviceMetricsOverride',
      { width: w, height: h, deviceScaleFactor: 1, mobile: false }, sessionId);

    const load = async (w) => {
      await resize(w);
      await cdp.send('Page.navigate', { url: PAGE }, sessionId);
      for (let i = 0; i < 100; i++) {
        try {
          if (await cdp.json('document.readyState', sessionId) === 'complete') { await sleep(250); return; }
        } catch {}
        await sleep(100);
      }
      throw new Error('page did not finish loading');
    };

    const shot = async (file) => {
      const { data } = await cdp.send('Page.captureScreenshot',
        { format: 'png', captureBeyondViewport: true, fromSurface: true }, sessionId);
      fs.writeFileSync(file, Buffer.from(data, 'base64'));
    };

    const measure = async (label, widths, dir) => {
      const rows = [];
      fs.mkdirSync(dir, { recursive: true });
      for (const w of widths) {
        await load(w);
        const probe = await cdp.json(PROBE, sessionId);
        const file = path.join(dir, `${w}px.png`);
        await shot(file);
        rows.push({ label, width: w, ...probe });
        console.log(`${label} ${w}px: overflow=${probe.pageOverflow} cards/row=${probe.cardsPerRow} ` +
          `tableScroll=${probe.tableWrapperScroll} height=${probe.docHeight}`);
      }
      return rows;
    };

    const responsive = await measure('viewport', [360, 768, 1280], path.join(HERE, 'responsive'));
    // 200% zoom halves the CSS viewport: 360/768/1280 physical px behave like 180/384/640.
    const zoom = await measure('zoom-200', [180, 384, 640], path.join(HERE, 'zoom-200'));

    await load(1280);
    const contrast = await cdp.json(CONTRAST, sessionId);

    // Keyboard: record the Tab order at phone width.
    await load(360);
    const focusOrder = [];
    for (let i = 0; i < 14; i++) {
      await cdp.send('Input.dispatchKeyEvent', { type: 'rawKeyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9, nativeVirtualKeyCode: 9 }, sessionId);
      await cdp.send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9, nativeVirtualKeyCode: 9 }, sessionId);
      await sleep(60);
      focusOrder.push(await cdp.json(`(() => {
        const el = document.activeElement;
        if (!el || el === document.body) return { tag: 'body' };
        const cs = getComputedStyle(el);
        return {
          tag: el.tagName.toLowerCase(), id: el.id || '',
          text: (el.textContent || el.value || '').trim().slice(0, 40),
          outline: cs.outlineStyle + ' ' + cs.outlineWidth + ' ' + cs.outlineColor,
          boxShadow: cs.boxShadow === 'none' ? 'none' : 'set'
        };
      })()`, sessionId));
    }

    // Keyboard: operate the collapse control with Space.
    const togglerState = `(() => ({
      expanded: document.querySelector('.navbar-toggler').getAttribute('aria-expanded'),
      shown: document.querySelector('#primaryNav').classList.contains('show'),
      focusOnToggler: document.activeElement === document.querySelector('.navbar-toggler')
    }))()`;
    const before = await cdp.json(togglerState, sessionId);
    let opened = null;
    let reclosed = null;
    for (const pass of ['open', 'close']) {
      await cdp.json(`document.querySelector('.navbar-toggler').focus()`, sessionId);
      await cdp.send('Input.dispatchKeyEvent', KEY_EVENT('rawKeyDown'), sessionId);
      await cdp.send('Input.dispatchKeyEvent', KEY_EVENT('char', { text: ' ' }), sessionId);
      await cdp.send('Input.dispatchKeyEvent', KEY_EVENT('keyUp'), sessionId);
      await sleep(700);
      if (pass === 'open') {
        opened = await cdp.json(togglerState, sessionId);
        await shot(path.join(HERE, 'navbar-expanded-360px.png'));
      } else {
        reclosed = await cdp.json(togglerState, sessionId);
      }
    }

    // Form: invalid then valid submission.
    await load(1280);
    await cdp.json(`document.querySelector('#registrationForm button[type="submit"]').click()`, sessionId);
    await sleep(300);
    const invalidSubmit = await cdp.json(`(() => {
      const form = document.querySelector('#registrationForm');
      const fb = document.querySelector('#fullName ~ .invalid-feedback');
      return {
        validated: form.classList.contains('was-validated'),
        feedbackVisible: fb.getBoundingClientRect().height > 0,
        invalidFields: form.querySelectorAll(':invalid').length,
        focusMovedTo: document.activeElement.id,
        statusEmpty: document.querySelector('#formStatus').textContent.trim() === ''
      };
    })()`, sessionId);
    await shot(path.join(HERE, 'form-validation-1280px.png'));

    await cdp.json(`(() => {
      const f = document.querySelector('#registrationForm');
      f.elements.fullName.value = 'Aisha Rahman';
      f.elements.email.value = 'aisha.rahman@campus.edu';
      f.elements.eventId.value = 'autumn-careers-fair';
      f.querySelector('button[type="submit"]').click();
    })()`, sessionId);
    await sleep(400);
    const validSubmit = await cdp.json(`(() => {
      const s = document.querySelector('#formStatus');
      return {
        alertShown: !!s.querySelector('.alert-success'),
        role: s.querySelector('.alert-success')?.getAttribute('role') || null,
        text: s.textContent.trim().slice(0, 140)
      };
    })()`, sessionId);
    await shot(path.join(HERE, 'form-success-1280px.png'));

    // Boundary: markup typed into a field must stay text.
    await cdp.json(`(() => {
      const f = document.querySelector('#registrationForm');
      f.elements.fullName.value = '<img src=x onerror=alert(1)>';
      f.querySelector('button[type="submit"]').click();
    })()`, sessionId);
    await sleep(300);
    const injection = await cdp.json(`(() => {
      const s = document.querySelector('#formStatus');
      return { elementInjected: !!s.querySelector('img'), shownAsText: s.textContent.includes('<img src=x') };
    })()`, sessionId);

    const report = {
      generatedAt: new Date().toISOString(),
      page: PAGE,
      userAgent: await cdp.json('navigator.userAgent', sessionId),
      responsive, zoom, contrast, focusOrder,
      navbar: { before, opened, reclosed }, form: { invalidSubmit, validSubmit, injection }
    };
    fs.writeFileSync(path.join(HERE, 'report.json'), JSON.stringify(report, null, 2));

    const failures = [
      ...responsive.filter((r) => r.pageOverflow !== 0),
      ...zoom.filter((r) => r.pageOverflow !== 0),
      ...contrast.filter((c) => c.ratio < 4.5)
    ];
    console.log('\nreport.json written. Failures:', failures.length);
    process.exitCode = failures.length === 0 ? 0 : 1;
  } finally {
    try { proc.kill(); } catch {}
  }
}

main().catch((err) => {
  console.error('verification failed:', err.message);
  process.exit(1);
});
