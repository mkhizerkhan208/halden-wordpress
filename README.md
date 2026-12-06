# Halden: fine-dining WordPress build

A website for a wood-fire tasting restaurant, built as a **custom WordPress block theme and companion plugin**. It was written from scratch, with no page builder and no premium plugins. It is a showcase by [Axelink Systems](https://axelinksystems.com). *Halden, its team and Port Wren, Maine are fictional.*

▶ **[Open the live site](https://halden.axelinksystems.com/)**. It opens instantly: a static snapshot of the WordPress front end on Cloudflare, with the forms answered by a small Worker using the plugin's rules (`static-demo/`).

▶ **[Try it with wp-admin](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/mkhizerkhan208/halden-wordpress/main/blueprint-live.json)**. The whole site runs in your browser through WordPress Playground, wp-admin included. The first load takes 1–2 minutes while WordPress boots and imports the demo content.

## What's inside

### Front end
- **Real-time 3D signature dish**
  - The plate of seared scallops was modelled in **Blender** (`blender/build_dish.py`) and exported to GLB.
  - It renders in Three.js with a flickering hearth light, rising steam and spark particles, and bloom.
  - Scrolling orbits the camera down to the plate while the three steps of the dish (Fire, Butter, Smoke) play out. You can drag to turn the plate.
  - The Blender still is used as the poster, as the fallback when WebGL is unavailable, and as the reduced-motion view.
- **Cinematic hero**
  - Three photographs crossfade with a slow push-in, and embers drift across a canvas.
  - The headline assembles character by character.
  - A live "Tables tonight · 7:30 pm" pill reads from the reservations API.
- **Menu**
  - Sticky course navigation with scroll-spy.
  - Dietary filters (V, VG, GF, DF, nut, shellfish) that combine with AND logic.
  - On desktop, a photo of each dish follows the cursor as you hover the line.
- **Hearth tasting menu**: an eight-course scroll story with a pinned image and a wine-pairing toggle.
- **Signatures reel**: pinned horizontal scroll on desktop and swipeable on phones.
- **Gallery**: masonry layout with a lightbox that supports keyboard and swipe and traps focus.
- **Private dining**: room cards that prefill the enquiry form.
- **Visit page**: Leaflet + OpenStreetMap map and live open/closed status.
- **Journal**: posts written in the standard editor.
- **Motion system**
  - Lenis smooth scroll synced to GSAP ScrollTrigger.
  - Preloader shown once per session, plus a page-transition curtain.
  - Line-by-line headline reveals and statement text that lights up word by word.
  - Scrambled eyebrow labels, a marquee that speeds up with scroll velocity, and film grain.
  - Custom cursor with contextual labels, and magnetic buttons.
  - Everything respects `prefers-reduced-motion`.
- **Responsive** from 360 px phones to 4K. Focus states, skip link, ARIA and keyboard support throughout.

### Reservations (Halden Core plugin)
- **Four-step booking flow**: guests → calendar → time → details.
  - The calendar marks each day as available, few tables, fully booked or closed.
  - Times show live remaining capacity.
  - After booking, the guest gets a confirmation code, a `.ics` file and a Google Calendar link.
  - Deep links such as `?party=4&date=2026-12-18` open the flow at that step.
- **A real capacity engine, not fixed slots**
  - Each table is held for a set time (120 minutes by default), and covers in the room never exceed capacity.
  - Kitchen pacing caps the covers that arrive in each seating.
  - It also handles open days, closed dates, a booking window and a minimum notice period.
  - An atomic per-date lock prevents double-booking under concurrent requests.
- **Guest self-cancel** using the confirmation code and email.
- **Spam protection**: honeypot plus rate limiting. Confirmation emails go to the guest and notifications to the restaurant.
- **wp-admin**
  - **Schedule**: a 14-day strip, covers and peak-occupancy KPIs, and a room-occupancy curve. Arrivals are grouped by seating, each with a live status change (confirmed / seated / completed / no-show / cancelled). A **phone and walk-in booking** dialog goes through the same capacity check.
  - **Inbox**: a sortable list with status pills, "new" badges, an unread menu badge, Upcoming and status views, and bulk confirm, cancel and mark-read.
  - **Event enquiries** inbox with inline status.
  - **Settings**: capacity, pacing, hold time, seating hours, open days, closed dates and restaurant details. There is also a one-click demo importer.
  - **Dashboard widget**: tonight at a glance.
- **Menu manager**: a `Dish` post type with Course and Dietary taxonomies, and price, unit, origin, signature, tasting-course and pairing fields. List columns show the thumbnail, price and flags.
- **REST API** (`halden/v1`): `menu`, `availability`, `calendar`, `status`, `reservations`, `reservations/cancel` and `enquiries`, plus staff-only `admin/*` routes.
- **14 dynamic Gutenberg blocks**, all editable in the Site Editor with live server-rendered previews.
- **Structured data**: `Restaurant` JSON-LD with opening hours and `hasMenu`.

### Theme (Halden)
- A Full Site Editing block theme. `theme.json` holds the design tokens: a palette of soot, ember and bone, fluid Fraunces and Instrument Sans type, and spacing.
- Templates, template parts and 12 patterns. Every page can be edited in **Appearance → Editor**.
- Block styles: heading reveal, statement, eyebrow, parallax image and ghost button.

### Performance
- Fonts, Leaflet and all theme images are served from the site itself; the two main fonts are preloaded.
- Images are WebP; WordPress builds responsive sizes for the media library. Three.js loads as a minified ES module.

## Run it locally

```bash
npm install
npx @wp-playground/cli server --port 9402 \
  --mount-dir plugin/halden-core /wordpress/wp-content/plugins/halden-core \
  --mount-dir theme/halden /wordpress/wp-content/themes/halden \
  --blueprint blueprint.json --login
```

Then open http://127.0.0.1:9402.

To rebuild the instant static preview (with the server running): `cd static-demo`, `node export.mjs http://127.0.0.1:9402 public`, `npx wrangler deploy`. To install on a normal WordPress site, upload `plugin/halden-core` and `theme/halden` (zips are in `dist/`). Activate both, then go to **Reservations → Settings → Import demo content**.

## Honest notes
- The reviews in the "Kind words" section are **placeholders** and are labelled as such on the page.
- Email delivery depends on the host's mail setup. WordPress Playground does not send mail.
- The map shows a stand-in harbor on the Maine coast, and a note on the page says so.

## Credits
Photography from Unsplash (Unsplash License). The 3D dish is original work made in Blender. The full list is in [CREDITS.md](CREDITS.md).

---
Design and build: **Muhammad Khizr Khan · [Axelink Systems](https://axelinksystems.com)**
