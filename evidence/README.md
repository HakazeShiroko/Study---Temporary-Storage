# Evidence index

Everything here was produced from the submitted folder, not from a live server. Screenshots are
full-page captures in Microsoft Edge 155 (Chromium) with `--hide-scrollbars`.

| File | What it proves |
| --- | --- |
| `responsive/360px.png` | Phone layout: one event card per row, collapsed navbar, schedule table scrolls inside its wrapper |
| `responsive/768px.png` | Tablet layout: two cards per row, table still fits without page scrolling |
| `responsive/1280px.png` | Desktop layout: three cards per row, two-column form section |
| `zoom-200/180px.png` | Content reflows at 200% zoom on a 360 px screen (180 CSS px) with no horizontal page scroll |
| `zoom-200/384px.png` | 200% zoom on a 768 px screen (384 CSS px) |
| `zoom-200/640px.png` | 200% zoom on a 1280 px screen (640 CSS px) |
| `navbar-expanded-360px.png` | Navbar opened with the Space key on the focused toggler; light theme icon visible on the navy bar |
| `form-validation-1280px.png` | Invalid submit: per-field messages, red controls, focus moved to "Full name" |
| `form-success-1280px.png` | Valid submit: `role="status"` confirmation, no page reload |
| `w3c-validation.json` | W3C Nu validator response for `index.html` — `{"messages": []}` |
| `report.json` | Raw measurements behind every claim in `../README.md` |

## Re-running the checks

```bash
cd evidence
node verify.mjs          # writes the screenshots and report.json again
```

The script needs Node.js 22+ and Microsoft Edge or Google Chrome (set `BROWSER` if the browser is
installed somewhere unusual). It drives the browser over the DevTools Protocol, so it checks the
real rendered page: layout widths, page overflow, Tab order, focus outlines, computed contrast
ratios, the keyboard-driven collapse and both form states. It exits non-zero if any width
overflows horizontally or any measured contrast ratio falls below 4.5:1.

Nothing in this folder is uploaded anywhere; the form never sends data.
