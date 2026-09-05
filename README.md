# Library / Laravel 11 + Blade

[Leia em português](./README.pt-BR.md)

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](./LICENSE) ![Free](https://img.shields.io/badge/price-free-brightgreen)

A public library with both of its sides, built with Laravel 11, Blade, Alpine.js and Tailwind CSS v4: the catalogue where readers search and reserve, and the desk where the librarian lends, takes returns and settles fines. Availability is never a stored flag — it is the count of copies not currently on loan, so a return changes the catalogue on the spot. Loan terms come from the reader's profile, renewal is refused while someone is waiting in the hold queue, the fine is worked out at the moment you look at it with its arithmetic shown line by line, and a returned copy promotes the next reader in the queue automatically. Sixty works, a hundred and forty-four copies, forty-five readers and two hundred and twenty loans ship as seed data, rendered from PHP and persisted to `localStorage`, so nothing needs a database.

Live preview: https://template.dev.br/preview/library-laravel/

## Pages included

17 screens, covering the public catalogue and the authenticated area:

- Home: search, new arrivals, most borrowed, featured collections, opening hours and branches
- Catalogue: search by title, author or ISBN with filters for subject, language, year and available-only
- Work: the record, synopsis, subjects, **every copy with its accession number and state**, a reserve button and related works
- My shelf: active loans with due dates and lateness, queued holds with your position, history and outstanding fines
- How it works: terms per profile, renewal rules, the fine table and an FAQ accordion
- Login and Register: standalone auth screens
- Dashboard: loans today, returns, overdue, outstanding fines, a circulation-per-day chart, most borrowed works and critical overdues
- Circulation: three tabs — **Lend** (reader → copy, applying the profile's term), **Return** (works out the fine and promotes the queue) and **Renew** (refuses when a hold is waiting)
- Collection: CRUD for works — ISBN, title, authors, publisher, year, subjects, language, replacement value
- Work admin: tabs for the record, the copies (accession number, state, write-off) and the circulation history
- Readers: CRUD with profile, standing, items on hand and debt
- Holds: the queue per work, position, pick-up deadline and expiry
- Fines: open, paid and waived, each with the arithmetic behind it and a settle action
- Reports: circulation by month, subject and profile; average lateness; shelf-sitters
- Settings: profile, library, rules (terms, fine per day, hold validity), theme and language
- 404

## What makes it a library rather than a generic admin

- **Work × copy.** The work (ISBN) is the bibliographic record; the copy is the physical object, with its own accession number and state — on the shelf, on loan, in repair, lost. Availability is derived from the count of free copies, never from a stored field.
- **Terms per reader profile.** Student 7 days / 2 renewals, teacher 21 / 4, community 14 / 1. The desk sees which rule produced the due date, not just the date. A due date that lands on a Sunday moves to Monday, and the screen says so.
- **Renewal blocked by a hold.** If the work has a queue, renewal is refused and the message says how many readers are waiting.
- **Derived fine.** `days late × rate`, capped at the work's replacement value and waived for exempt profiles. Never stored — recomputed on the date you ask, with the arithmetic line by line.
- **Hold queue with an expiry.** When a copy comes back, the first hold in the queue becomes "ready for pick-up" for N days; once it lapses it expires and the turn passes to the next reader. It is a pure function of the date it receives, so the same return always reproduces the same queue.

## Tech stack

- Laravel 11 on PHP 8.2+, with Blade components and layouts
- Alpine.js 3 (plus the collapse plugin) for the interactive parts
- Tailwind CSS v4 compiled by Vite 6
- Server-side routing with named routes and mock auth middleware
- Client-side i18n with three locales (en, es, pt-BR)
- ApexCharts 5
- Web app manifest and service worker for the installable PWA

## Requirements

- PHP 8.2 or newer with Composer
- Node.js 18 or newer
- npm

## Getting started

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run dev
php artisan serve
```

No database is required: the seed data lives in `app/Support/` and the session-based auth is simulated by middleware. Demo credentials:

- `bibliotecario@acervo.com` / `demo123`

Any non-empty email and password logs in; the pair above is the account suggested on the login screen and the one the seed data belongs to.

## Build for production

```bash
npm run build
```

Compiles the assets into `public/build`. Serve the app with any PHP-capable web server.

## Project structure

```
app/
├── Http/Controllers/  SiteController, AppController, AuthController
├── Http/Middleware/   AuthenticateMock, RedirectIfAuthenticated
└── Support/           LbData (the seed data) and MockUsers
resources/
├── js/                app.js (Alpine stores, derived queries and magics), i18n.js, locales/
└── views/{layouts,components,pages}/
routes/web.php
```

`LbData` builds works, copies, readers, loans, holds and fines in PHP and hands them to the page as JSON. Everything derived — availability, lateness, the fine and its arithmetic, the hold queue — lives in `LBQ` inside `resources/js/app.js` as pure functions that take the current time as a parameter, so the whole page is computed at the same instant.

## Theming and customization

Tailwind CSS v4 is configured in CSS, not in a JavaScript config file. The stylesheet imports Tailwind, declares the dark variant and defines the design tokens inside `@theme`: the Outfit font family, extra breakpoints and the brand color ramp (`--color-brand-25` through `--color-brand-950`). Semantic surface tokens use the `--tx-` prefix. Dark mode is a class on the root element, toggled at runtime and persisted. Subject colours and icons are data, so adding a subject is a data change rather than a template change.

## Internationalization

Three locales ship with the template: English, Spanish and Brazilian Portuguese. The browser language is detected on first load and the header switcher persists the choice. Plurals use the CLDR rules of the active language, so counts read correctly in all three. Dates, currency and durations are formatted per locale.

## The same system in other stacks

The same system exists in five stacks, all sharing the screens and the visual identity, and all of them are free:

- React 19: https://github.com/danilo62x/library-react
- Vue 3.5: https://github.com/danilo62x/library-vue3
- Angular 19: https://github.com/danilo62x/library-angular
- Static HTML: https://github.com/danilo62x/library-html

The full catalog of free and paid templates is at https://template.dev.br

## Support this project

This template is free and MIT licensed. If it saves you time, you can support the work with a donation at https://template.dev.br/doar?template=library-laravel

## License

[MIT](./LICENSE), copyright 2026 Danilo Quinelato.
