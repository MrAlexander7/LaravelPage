# Flow 2 — Style Control Panel

Archetype strategy: Frontend application (start from the five controls inside `<section class="control-panel">` in `resources/views/pages/home.blade.php` and trace through inline DOM handlers to `public/scripts/script.js` and live DOM style updates). Diagram: [style-control-panel.mmd](./style-control-panel.mmd)

```mermaid
sequenceDiagram
    actor User
    participant DOM as "home.blade.php Controls"
    participant Script as "public/scripts/script.js"
    participant MainEl as "article.Main DOM Node"
    participant Head as "document.head"

    alt Click red text button
        User->>DOM: click button
        DOM->>Script: onclick changeTextColor('red')
        Script->>MainEl: set style.color, --text-primary, --text-secondary = 'red'
    else Select font size (16px, 18px, or 20px)
        User->>DOM: change select#font-size-selector
        DOM->>Script: onchange changeFontSize()
        Script->>DOM: read #font-size-selector.value
        Script->>MainEl: set style.fontSize = value
    else Drag range slider (300 to 800)
        User->>DOM: change input#width-slider
        DOM->>Script: onchange changeWidth()
        Script->>DOM: read #width-slider.value + 'px'
        Script->>MainEl: set style.width = width
    else Click background toggle button
        User->>DOM: click toggle button
        DOM->>Script: onclick toggleBackgroundColor()
        Script->>MainEl: check style.backgroundColor === 'lightgray'
        Script->>MainEl: set '' or 'lightgray'
    else Type into custom CSS input
        User->>DOM: type in input#custom-css
        DOM->>Script: oninput applyCustomCSS()
        Script->>DOM: read #custom-css.value
        Script->>Head: reuse or create style#user-custom-style and set textContent
    end
```

## Trigger

User interaction with any of the five controls inside `<section class="control-panel">` on the home page (`resources/views/pages/home.blade.php:91-119`):

- `onclick="changeTextColor('red')"` (`home.blade.php:97`)
- `onclick="toggleBackgroundColor()"` (`home.blade.php:98`)
- `onchange="changeFontSize()"` on `#font-size-selector` (`home.blade.php:103`)
- `onchange="changeWidth()"` on `#width-slider` (`home.blade.php:112`)
- `oninput="applyCustomCSS()"` on `#custom-css` (`home.blade.php:117`)

## Path — [CONFIRMED unless labelled]

1. `resources/views/layouts/app.blade.php:56` loads `public/scripts/script.js` at the end of `<body>`, registering five global functions (`public/scripts/script.js:15-69`).
2. **Text color**: Clicking the first button calls `changeTextColor('red')` (`script.js:15-24`). If `document.querySelector('.Main')` exists, it sets `mainElement.style.color = color` and overrides CSS custom properties `--text-primary` and `--text-secondary` on `.Main` so child `<h3>` and `<p>` elements also change color (`public/styles/style.css:495,502`).
3. **Font size**: Changing `#font-size-selector` (`16px`, `18px`, `20px` at `home.blade.php:103-107`) calls `changeFontSize()` (`script.js:26-34`), setting `mainElement.style.fontSize = fontSizeSelector.value`.
4. **Width**: Releasing `#width-slider` (`min="300" max="800" value="600"` at `home.blade.php:112`) calls `changeWidth()` (`script.js:36-44`), setting `mainElement.style.width = "${widthSlider.value}px"`.
5. **Background color**: Clicking the toggle button calls `toggleBackgroundColor()` (`script.js:46-53`), alternating `mainElement.style.backgroundColor` between `'lightgray'` and `''` (restoring `--bg-card`).
6. **Custom CSS**: Typing into `#custom-css` (`home.blade.php:117`) calls `applyCustomCSS()` (`script.js:55-69`). It looks up `document.getElementById('user-custom-style')`, creates that `<style>` element inside `document.head` only once if absent (`script.js:61-66`), and updates `styleElement.textContent = customCSSInput.value` (`script.js:68`).

## Data touched

| Value | Where it is stored | Which flow writes it |
| --- | --- | --- |
| Inline style properties (`color`, `--text-primary`, `--text-secondary`, `fontSize`, `width`, `backgroundColor`) | `style` attribute on `<article class="Main">` (`home.blade.php:67`) | `changeTextColor`, `changeFontSize`, `changeWidth`, `toggleBackgroundColor` (`public/scripts/script.js:21-52`) |
| Single `<style id="user-custom-style">` text node | Child node of `document.head` | `applyCustomCSS()` (`public/scripts/script.js:61-68`) |

## Failure modes — [CONFIRMED from code, not observed]

| Failure | What the code does | What the user sees |
| --- | --- | --- |
| Any of the five functions is invoked on a page without `.Main` or without the control element (e.g., `/contact` or `/login` via DevTools) | Early guard (`if (!mainElement) return;`, `if (!customCSSInput) return;` at `script.js:17-59`) exits cleanly | Silent no-op; no uncaught `TypeError` |
| User clicks red text button (`changeTextColor('red')`) expecting a toggle | Hardcoded `'red'` argument (`home.blade.php:97`) has no toggle or reset button | Text turns red until reload or manual override in `#custom-css` |
| User slides `#width-slider` above container width on small viewports (`<= 768px`) | `public/styles/style.css:476` sets `max-width: 100%` on `.Main` | `.Main` stays bounded by its grid track (`max-width: 100%`) instead of overflowing horizontally |
| User enters invalid CSS syntax into `#custom-css` | `styleElement.textContent` updates cleanly in place (`script.js:68`); browser ignores invalid rules | Invalid text has no visual effect, and clearing the input removes earlier custom rules |

## What is NOT in this flow

- **Persistence across reloads or routes**: No `localStorage`, session storage, cookie, or backend endpoint stores style preferences. Reloading `/` or visiting `/about` resets all styles.
- **Per-keystroke `<style>` accumulation or `innerHTML`**: Unlike the earlier static prototype, `applyCustomCSS()` reuses `#user-custom-style` and assigns `textContent` (`script.js:61-68`), preventing tag accumulation and HTML injection inside `<style>`.
- **Control panel on `/about`, `/contact`, or `/login`**: Only `home.blade.php:91-119` renders `.control-panel` (`about.blade.php` has `.Main` at line 7, without controls).

## Observations — [INFERRED, not verified at runtime]

- `changeWidth()` uses `onchange` (`home.blade.php:112`), so width updates after releasing the slider thumb rather than continuously during dragging.
- Because `home.blade.php:67` places `.Main` inside `.article-controls-grid` (`minmax(0, 1fr) 320px` at `style.css:469`) with `max-width: 100%` (`style.css:476`), setting `width` larger than the grid column via `#width-slider` is clamped by `max-width: 100%`, while smaller values (such as `300px`) shrink `<article class="Main">`.

## Where the trace stops

The trace ends inside `public/scripts/script.js:15-69` and browser CSSOM style recalculation; no network calls or Laravel endpoints participate.
