# TRAMANN LINGUA

**TRAMANN LINGUA** is a small language–learning website designed to run off
ordinary PHP hosting. It presents vocabulary and sentences in multiple ways
so that learners stay engaged: multiple‑choice translations, free typing,
emoji‑based guessing, sentence re‑ordering and matching pairs. A modern,
mobile‑friendly layout keeps the interface clean and intuitive, while a
persistent points system and level progression encourage regular practice.

The application can be accessed at [www.tnxapi.com/TRAMANNLINGUA/](http://www.tnxapi.com/TRAMANNLINGUA/) (replace the domain
with your own when deploying). It is entirely self‑contained – everything
lives under the `LINGUA/` directory and can be uploaded as‑is to a web
server with PHP support.

## Folder structure

```
LINGUA/
├── header.php            # HTML head section with meta tags, stylesheet and Chart.js
├── index.php             # Main application controller and UI
├── README.md             # This document
├── style.css             # Shared styles for light/dark themes and layout
├── TranslationsContent.php # Database of words and sentences with levels
└── TranslationsUI.php     # UI translation strings and helper function
```

### `header.php`
This file declares the document head and begins the `<body>` element. It
includes a favicon, links `style.css`, loads Chart.js from a CDN and sets a
`dark` class on the `<body>` when the dark mode preference is stored in a
cookie. Chart.js requires only a `<canvas>` element and is responsive by
default, filling its container【957139356931088†L107-L110】.

### `style.css`
Contains CSS variables and rules to deliver a premium look. Colours are
defined using CSS custom properties for the light and dark themes. The menu
slides in from the left, game content is centered, and an overlay is used
for displaying the points chart. A simple confetti effect is implemented
with CSS animations to celebrate level‑ups.

### `TranslationsUI.php`
Defines the `getUIString($key, $lang)` function. It returns translated UI
labels for English (`en`), German (`de`), Latin (`la`), Spanish (`es`) and
French (`fr`). If a translation is missing, the English version is used.

### `TranslationsContent.php`
Provides arrays of words and sentences. Each entry includes translations for
the supported languages, a numeric `level` between 0 and 100 describing
difficulty or rarity, and, for words, a list of emoji associated with the
concept. About 30 % of the items have level 0 so that beginners always
have enough material. To scale to thousands of terms, simply append more
entries to the arrays. The file returns a two‑element array with `words`
and `sentences` keys for inclusion.

### `index.php`
The main entry point drives the application. It:

1. Includes the header and translation files.
2. Reads a single cookie named `settings` (JSON encoded) containing the
   learner’s mother tongue (`own_language`), a map of target languages with
   their levels (`levels`), and the dark mode preference. The cookie is
   created or updated via JavaScript for a ten‑year lifetime using
   `document.cookie` with an expiry far in the future (the PHP `setcookie()`
   function accepts an `expire` parameter measured in seconds since the Unix
   epoch – e.g. `time()+86400*30` sets a 30‑day expiry【605210038913774†L1199-L1203】; the script
   multiplies this formula accordingly for ten years). When no cookie is
   present, the menu is shown immediately so the learner can set their
   preferences.
3. Renders a side menu with cards for selecting the own language and the
   languages to learn (each with a number input for the current level). A
   dark/light mode switch and a *START* button complete the menu. Footer
   links provide access to a mailto contact, the open‑source code
   repository, and legal pages.
4. Displays the game area when settings are available. The top bar shows a
   hamburger icon to reopen the menu and a points indicator. Clicking the
   points indicator opens an overlay where a Chart.js line chart visualises
   the learner’s progress over the last 30 days. Chart.js charts are
   responsive and automatically scale with their container【957139356931088†L107-L110】.
5. Implements the exercise logic on the client using JavaScript. The
   different modes appear with weighted probabilities:
   - **A (simple words):** highest probability. When the learner’s level is
     below 20 the chance increases even more.
   - **B (sentences):** less common.
   - **C (emoji guessing):** less common.
   - **D (typed translation):** moderate probability; slightly reduced for
     beginners.
   - **E (order the sentence):** moderate probability.
   - **F (matching pairs):** least common.

   A random choice also determines whether to translate from the own language
   to the target (typically 70 %) or vice versa. For learners under level
   40 this ratio shifts to 60:40, and under level 30 to 50:50. Only words
   or sentences with a difficulty level not exceeding the learner’s current
   level are shown.

6. Records answers. Points are stored per language in `localStorage`, which
   persists across browser sessions and has no expiration date【662084273262997†L210-L217】. The
   daily totals are used to build the progress chart. For every 100 points
   earned in a language the level increases by one (capped at 100). When a
   new level is achieved a full‑screen “LEVEL UP!” message appears and a
   confetti animation plays; clicking anywhere or waiting a couple of
   seconds resumes play.
7. Tracks wrong answers. Incorrect words or sentences are stored in
   `localStorage` with a timestamp. During subsequent practice sessions
   they have a higher chance of reappearing until answered correctly twice
   or more. Entries older than 30 days are purged automatically.

## Game logic principles

* **Multiple representations:** Learners encounter vocabulary both in
  isolation (modes A, C and D) and in context (modes B, E and F). This
  mixture aids memorisation.
* **Adaptive difficulty:** The current level controls which items can
  appear. Beginners see mostly low‑level words and sentences, while
  advanced users gradually unlock more complex material.
* **Bidirectional translation:** Translating in both directions reinforces
  understanding. Ratios adjust depending on the learner’s progress.
* **Encouragement through rewards:** A visible points counter and
  occasional level‑up celebrations maintain motivation.
* **Persistent storage:** Cookies keep high‑level preferences (mother
  tongue, target languages and levels, theme) for ten years. `localStorage`
  records progress and wrong answers across sessions, and because
  `localStorage` has no built‑in expiration【662084273262997†L210-L217】, the script enforces a 30‑day
  retention policy manually.

Feel free to extend the vocabulary, adjust probabilities or customise
the interface. The code is open source and can be adapted for your own
language‑learning projects.
