# Campus Events Portal — Lab 2 (Visual Styling)

SSW3308 Web Development · Lab 2: CSS fundamentals and Bootstrap 5 responsive interface.

A static prototype of the Campus Events Portal: semantic HTML carried over from Lab 1, restyled
with Bootstrap 5, made responsive at phone, tablet and desktop widths, and checked for contrast,
focus visibility, reflow at 200% zoom and keyboard operation.

---

## 1. Run the prototype

Open `index.html` directly in a browser, or serve the folder:

```bash
# any static server works; python is only an example
python -m http.server 8000
# then browse to http://localhost:8000/
```

No build step, no npm install, no network access required: Bootstrap is committed into the folder.

## 2. Project structure

```text
Lab2/
├── index.html                     # the page (single document)
├── css/
│   ├── bootstrap.min.css          # Bootstrap 5.3.8, vendored
│   └── custom.css                 # 40 lines of project CSS
├── js/
│   ├── bootstrap.bundle.min.js    # Bootstrap 5.3.8 bundle (includes Popper)
│   └── portal.js                  # validation feedback + status message
├── images/
│   ├── campus-events-hero.png     # hero illustration (1600 × 760)
│   ├── event-hackathon.png        # card image (800 × 450)
│   ├── event-careers.png          # card image (800 × 450)
│   └── event-music.png            # card image (800 × 450)
├── evidence/
│   ├── README.md                  # index of the evidence files
│   ├── verify.mjs                 # re-runs every check and rewrites the screenshots
│   ├── report.json                # raw measurements quoted in this README
│   ├── responsive/                # screenshots at 360, 768, 1280 px
│   ├── zoom-200/                  # screenshots at 200% zoom equivalents
│   ├── navbar-expanded-360px.png  # collapse control operated by keyboard
│   ├── form-validation-1280px.png # invalid submission state
│   ├── form-success-1280px.png    # valid submission state
│   └── w3c-validation.json        # Nu validator response (no messages)
└── README.md
```

---

## 3. Bootstrap: version and loading method

| Item | Choice |
| --- | --- |
| Version | **Bootstrap 5.3.8** (pinned; confirmed as the current release on the npm registry when the lab was built) |
| Loading method | **npm/dist build, vendored locally** — the published `dist` files are committed into `css/` and `js/` |
| Stylesheet imports | exactly one: `css/bootstrap.min.css`, loaded **before** `css/custom.css` |
| Script imports | exactly one: `js/bootstrap.bundle.min.js` (bundle includes Popper, needed by the collapse plugin) |
| Other libraries | none |

Why the vendored dist rather than a live CDN link: the marker can open the folder offline, the
version cannot drift between marking runs, and a CDN outage cannot turn the page unstyled. The
files are unmodified copies of the official package, taken from the npm distribution:

```bash
curl -o css/bootstrap.min.css      https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css
curl -o js/bootstrap.bundle.min.js https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js
# PowerShell equivalents
# Invoke-WebRequest https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css -OutFile css/bootstrap.min.css
# Invoke-WebRequest https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js -OutFile js/bootstrap.bundle.min.js
```

To switch to the CDN instead, replace the two local paths with the two official `<link>`/`<script>`
tags of the same version — do **not** keep both, otherwise Bootstrap would be imported twice.
No Bootstrap template, theme or third-party component library was copied; only the published CSS
and JS bundles are used.

Load order in `index.html` (lines 9–10):

```html
<link rel="stylesheet" href="css/bootstrap.min.css">
<link rel="stylesheet" href="css/custom.css">
```

and at the end of `<body>`:

```html
<script src="js/bootstrap.bundle.min.js"></script>
<script src="js/portal.js"></script>
```

---

## 4. Task evidence

### Task 1 — Install Bootstrap deliberately

- **Files:** `index.html` (lines 9–10 and 284–285), `css/bootstrap.min.css`, `js/bootstrap.bundle.min.js`.
- **Success:** the page renders with Bootstrap components (navbar, cards, badges, table states) and
  `window.bootstrap.Collapse` exists, proving the bundle executed.
- **Boundary case:** removing the bundle makes the toggler stop working while the layout still
  renders — the CSS/JS split is verified by that failure mode, so the single bundle import is
  intentional and not duplicated.

### Task 2 — Create the responsive shell

- **File:** `index.html`, `<nav class="navbar navbar-expand-lg portal-header" data-bs-theme="dark">`.
  The collapse control is a real `<button class="navbar-toggler" data-bs-toggle="collapse"
  data-bs-target="#primaryNav" aria-controls="primaryNav" aria-expanded="false"
  aria-label="Toggle main menu">`, so it is keyboard operable and its state is announced.
- **Grid:** `container`, `row g-4`, and `col-12 col-md-6 col-lg-4` for the event cards
  (`#events`), `col-lg-8` / `col-lg-4` for the form and aside (`#register`).
- **Success:** measured one / two / three cards per row at 360 / 768 / 1280 px.
- **Boundary case:** the collapse is driven only through the keyboard (Space on the focused
  toggler). `aria-expanded` goes `false → true → false` and focus stays on the toggler, so the
  control is not mouse-only.

### Task 3 — Extend and style the content

- **Cards and badges:** three `<article class="col-12 col-md-6 col-lg-4">` cards with
  `card`, `card-img-top`, `card-body`, `h5 card-title`, a `stretched-link` action and badges
  `text-bg-success` ("Open"), `text-bg-warning` ("Almost full"), `text-bg-secondary` ("Waitlist").
- **Schedule table:** `table table-striped table-hover align-middle` inside
  `div.table-responsive[role="region"][tabindex="0"][aria-labelledby="schedule-title"]`, with a
  `<caption>`, `th scope="col"` headers and `th scope="row"` time cells.
- **Registration form:** `form#registrationForm.row.g-3[novalidate]` with `form-label`,
  `form-control`, `form-select`, `invalid-feedback` and a `btn btn-brand` submit button.
- **Custom CSS:** `css/custom.css` is exactly **40 lines**, contains **no `!important`**, and only
  covers brand colours (`--brand-*`), the brand button variant (`--bs-btn-*` custom properties),
  focus visibility and one section-spacing helper. Everything else uses Bootstrap utilities.
- **Success:** invalid submit keeps the user on the page, marks all three fields, and moves focus
  to the first invalid field; valid submit shows a `role="status"` confirmation.
- **Boundary case:** entering `<img src=x onerror=alert(1)>` as the name is echoed as literal text
  (the confirmation is built with `textContent`, never `innerHTML`), so no element is injected.

### Task 4 — Verify accessibility and responsive behaviour

See the measured results in sections 5 and 6. Screenshots: `evidence/responsive/`,
`evidence/zoom-200/`, plus the keyboard and form states in `evidence/`.

---

## 5. Responsive test record

Measured in Microsoft Edge 155 (Chromium) with DevTools device metrics, full-page screenshots
captured per width. "Page overflow" is `documentElement.scrollWidth − clientWidth`; it must be 0
except inside the schedule table wrapper.

| Width | Page overflow | Cards per row | Table wrapper scroll | Screenshot |
| --- | --- | --- | --- | --- |
| 360 px | 0 | 1 | 86 px (scrolls inside the wrapper only) | `evidence/responsive/360px.png` |
| 768 px | 0 | 2 | 0 px (table fits) | `evidence/responsive/768px.png` |
| 1280 px | 0 | 3 | 0 px | `evidence/responsive/1280px.png` |

### 200% zoom

At 200% zoom the CSS viewport halves, so 360 / 768 / 1280 physical pixels behave like 180 / 384 /
640 CSS pixels. Those viewport widths were emulated and the page reflowed without horizontal
scrolling in every case:

| Physical width at 200% zoom | Emulated CSS width | Page overflow |
| --- | --- | --- |
| 360 px | 180 px | 0 |
| 768 px | 384 px | 0 |
| 1280 px | 640 px | 0 |

Screenshots: `evidence/zoom-200/180px.png`, `.../384px.png`, `.../640px.png`.

Two defects were found and fixed by this test: the event badges could not shrink below their text
width and pushed the page 16 px wide at 180 px, and the "Updated" status badge had `white-space:
nowrap`. The card header now uses `flex-wrap`, the status line is plain small text, and the badge
row stays inside the card.

## 6. Accessibility checks

| # | Check (WCAG 2.2) | Method | Result |
| --- | --- | --- | --- |
| 1 | 1.4.3 Contrast, minimum | Computed colours of real elements, relative-luminance ratio | All ≥ 4.5:1 (table below) |
| 2 | 2.4.7 Focus visible | Focus each stop with the Tab key, read `outline` | Every stop shows a 3 px outline |
| 3 | 2.4.11 Focus appearance | Same probe, outline measures 3 px with 2 px offset | Teal on light surfaces, pale blue on the navy bar |
| 4 | 2.1.1 Keyboard | Space on the focused toggler opens and closes the menu | `aria-expanded` toggles, focus retained |
| 5 | 2.4.3 Focus order | 14 Tab stops recorded in DOM order | Skip link → brand → toggler → hero actions → cards → table → form → footer |
| 6 | 2.4.1 Bypass blocks | First Tab stop | "Skip to main content" becomes visible and jumps to `#main` |
| 7 | 1.4.10 Reflow | 180 / 384 / 640 CSS px | No horizontal scrolling |
| 8 | 1.4.4 Resize text | 200% zoom tests above | Content reflows, no clipping (only the table scrolls in its wrapper) |
| 9 | 2.3.3 / 2.2.2 Motion | No animation or autoplay added; Bootstrap's `prefers-reduced-motion` rules are kept | Nothing to disable |
| 10 | 1.3.1 Info and relationships | One `h1`, ordered `h2`s, `article`, `nav[aria-label]`, `caption`, `th scope` | Valid structure (W3C: no messages) |
| 11 | 3.3.1 / 3.3.3 Errors | Invalid submit | Field-level messages, focus moved to first invalid field |
| 12 | 4.1.3 Status messages | Confirmation container | `role="status"` + `aria-live="polite"` |
| 13 | 1.1.1 Non-text content | Four images | Descriptive `alt` text, `width`/`height` set |

### Measured contrast ratios

| Foreground on background | Ratio | Result |
| --- | --- | --- |
| Body text on page background | 13.91:1 | Pass AAA |
| Nav bar links on navy | 13.73:1 | Pass AAA |
| Brand button label on teal | 5.47:1 | Pass AA |
| Success badge (white on green) | 4.53:1 | Pass AA |
| Warning badge (black on amber) | 12.88:1 | Pass AAA |
| Waitlist badge (white on grey) | 4.69:1 | Pass AA |

Badges are the tightest pair at 4.53:1, still above the 4.5:1 threshold for normal text; they are
also always accompanied by the same information in the card body.

### HTML validation

`index.html` was submitted to the W3C Nu validator. The response in
`evidence/w3c-validation.json` contains `"messages": []` — no errors and no warnings.

### Reproducing these checks

`evidence/verify.mjs` repeats every measurement above against the submitted `index.html`
(Node.js 22+ and Edge or Chrome required):

```bash
cd evidence
node verify.mjs
```

It rewrites the screenshots and `evidence/report.json`, and exits non-zero if any width overflows
horizontally or any measured contrast ratio drops below 4.5:1.

---

## 7. What the custom CSS does (and does not do)

`css/custom.css` is deliberately small because Bootstrap utilities already express spacing,
typography and layout:

1. `--brand-*` custom properties hold the three brand colours plus the page tint.
2. `.portal-header` paints the navy bar and keeps the brand/nav links light with a light hover and
   active colour; `data-bs-theme="dark"` on the `<nav>` is what makes Bootstrap pick its light
   toggler icon and border for that bar.
3. A `:focus-visible` rule gives links, buttons, form controls, the toggler and the scrollable table
   region the same visible 3 px outline; inside the navy bar the outline colour is lightened.
4. `.btn-brand` customises Bootstrap's button through its own `--bs-btn-*` variables instead of
   overriding properties, so hover, active and focus states stay consistent with the framework.
5. `.section-space` is the single spacing helper Bootstrap cannot express as a utility.

There is no `!important`, no reset, no re-declared component CSS and no property override that
would fight Bootstrap's cascade.

---

## 8. Submission checklist

- [x] Responsive Bootstrap interface (`index.html`, `css/`, `js/`, `images/`)
- [x] Three viewport screenshots (`evidence/responsive/`)
- [x] README with Bootstrap version, loading method and accessibility tests (this file)
- [x] Validator result with no errors (`evidence/w3c-validation.json`)
- [ ] GitHub repository URL accessible to the instructor, not shared with classmates — **to be added**
- [ ] Three-to-five-minute screencast — **to be recorded** (suggested flow: page at 1280 px → resize to
      768 and 360 px → keyboard-only run through the navbar and form → invalid submit → valid submit)

## 9. Limits and next steps

- This is a front-end prototype: `js/portal.js` never sends data anywhere, and the confirmation is
  local only. Real validation, persistence and CSRF protection arrive in Lab 3 and Lab 4.
- Lab 1 content is preserved: the single `h1`, an unordered list ("What to bring"), an internal link
  (`#events`, `#schedule`, `#register`) and an external link (Bootstrap documentation in the footer).
- Browser tested: Microsoft Edge 155 (Chromium). Keyboard, zoom and reflow behaviour is expected to
  match current Chrome and Firefox; Safari was not available for this run.
