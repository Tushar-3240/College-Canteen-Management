# CanteenQ — Development Checklist

Legend: [x] done · [ ] to do · (S#) = stage where it's built

## Decisions agreed
- [x] Photos: real canteen photos (Food Court, Bake n Bites, Kaapi Kuteera); illustrated food art as fallback
- [x] Fonts: Poppins (headings) + Inter (body), bundled locally — works offline
- [x] Students can cancel within 5 minutes of placing (if not yet being prepared) (S7)
- [x] No XML — Experiment 4 is shown with HTML + CSS instead (S8)
- [x] Swiggy-style features (see list below)

## Stage 1 — UI foundation ✅
- [x] Colour system, typography, spacing, shadows (CSS variables in style.css)
- [x] Sticky header: logo, Home, Explore Canteens, My Orders, About, Sign In, cart with item count
- [x] Mobile bottom tab bar (phones/tablets)
- [x] Footer
- [x] Landing: hero ("Good Food. Less Waiting. More Living."), search, Explore button, promo text
- [x] Landing: live crowd strip, "What are you craving?", canteen cards, popular items, how it works, why CanteenQ, about
- [x] Canteen card: photo, name, description, categories, crowd %, status, est. wait, avg prep, active orders, hours, View Menu
- [x] Crowd gauge + colours (Low / Moderate / High / Very Busy) using the real formula
- [x] Explore Canteens: best-pick banner, search, sort (wait / crowd / A–Z), empty state
- [x] Experiment 2 text-growing on the hero promo line
- [x] Image fallbacks, toasts, reduced-motion support
- [x] Tested at 1366 / 820 / 390 px — no overflow, no console errors

## Stage 2 — Database & backend ✅
- [x] `canteenq_db` schema: users, canteens, categories, menu_items, orders, order_items, token_counters, site_visits
- [x] Primary keys, foreign keys, unique keys, CHECK constraints, indexes
- [x] Composite FK: an item's category must belong to the same canteen
- [x] Price/name snapshots in order_items
- [x] Starter data: 3 canteens, 15 categories, 65 items (3 marked out of stock to demo it)
- [x] PDO connection (`includes/db.php`): exceptions, real prepared statements, utf8mb4, IST time zone
- [x] Friendly "can't reach the kitchen" page when MySQL is off (no error details leaked)
- [x] Data functions (`includes/data.php`); landing, dashboard, footer now read MySQL
- [x] Crowd meter computed from today's orders in the DB (verified: 35% / 75% / 20% with test orders)
- [x] Canteen "Closed now" state (is_open)
- [x] Setup check page `database/check.php` (localhost only); `database/` folder blocked from the web
- [x] `sample_data.php` removed

## Stage 3 — Authentication ✅
- [x] Register: full name, college email, password, confirm — JS validation + PHP re-validation
- [x] Email uniqueness (case-insensitive; DB unique key as backstop)
- [x] Password rules: 8–72 chars, a letter, a number; live strength meter
- [x] password_hash() / password_verify(); auto re-hash
- [x] Login with generic error (doesn't reveal which emails exist), timing-safe for unknown emails
- [x] 5 wrong attempts → 60-second pause
- [x] Secure sessions: HttpOnly + SameSite cookie, strict mode, new session ID on login, 2-hour idle timeout
- [x] CSRF token on every POST form (register, login, logout)
- [x] Logout via POST only
- [x] Protected pages: my_orders.php, profile.php (login), admin/dashboard.php (admin, role re-checked in DB)
- [x] Return to the requested page after login (?next=), open-redirect safe
- [x] Account dropdown in header; mobile tab bar Account → profile
- [x] Flash messages as toasts (welcome, logged out, access denied, session timed out)
- [x] Admin created by CLI script `database/create_admin.php` — no password in any file; blocked from browser
- [x] Security headers: X-Frame-Options, X-Content-Type-Options, Referrer-Policy
- [x] 29 automated checks passed (UI flows, server-only POSTs, CSRF, XSS escaping)

## Stage 4 — Menus & cart ✅
- [x] Menu per canteen from MySQL (`menu.php?id=`), invalid id → friendly 404
- [x] Item rows: photo/illustration, name, description, ₹ price, veg mark, bestseller, availability
- [x] Search, Veg-only switch, Bestseller filter, sort (relevance / price ↑↓ / A–Z), category list with scroll-spy
- [x] ADD → − 1 + stepper; max 20 per item; sticky "View Cart" bar; header + tab-bar badges
- [x] One canteen per cart with "start fresh?" dialog (native `<dialog>`)
- [x] Cart page: lines, quantities, subtotals, bill; server re-check of prices/availability (`api/validate_cart.php`)
- [x] Cart persists in localStorage; popular items on Home can be added directly

## Stage 5 — Checkout, orders, tokens ✅
- [x] Checkout (login required): pickup canteen + estimated ready time, note for kitchen, Pay at Counter, confirm box
- [x] `api/place_order.php`: CSRF, login, cleaned input, server pricing, one-canteen, open canteen, ≤3 active orders
- [x] Transaction: token → order → items; rollback on error
- [x] Token CQ-YYYYMMDD-NNN, atomic daily counter + UNIQUE key
- [x] Confirmation page: success animation, big ticket token, items, qty, prices, total, time, status

## Stage 6 — Live crowd meter ✅
- [x] `api/crowd_status.php` from today's orders + capacity (documented formula)
- [x] AJAX polling every 15 s on Home strip, Explore cards, menu header; pauses in background tabs
- [x] Explore re-sorts live; "Updated hh:mm:ss" indicator

## Stage 7 — Tracking & admin ✅
- [x] My Orders (in progress / past), track page, 5-step progress tracker
- [x] Live status polling every 10 s; Ready banner + toast + vibration + tab title; green "ready" strip on every page
- [x] Cancel within 5 min and before Preparing (countdown; rule enforced in SQL)
- [x] Reorder (re-priced by server)
- [x] Admin layout with sidebar; role re-checked in DB
- [x] Dashboard: today's orders/sales/in-progress/visits, per-canteen crowd & sales, status breakdown, best sellers, latest orders
- [x] Orders board: filters, details, advance status, cancel, stale-update protection, auto-refresh + new-order alert
- [x] Menu CRUD: add (with new category + photo upload), edit, delete, availability toggle, duplicate-name check
- [x] Canteens: capacity, prep time, hours, tagline, description, open/closed

## Stage 8 — Lab demonstrations ✅
- [x] Hub `practicals/index.php`
- [x] Exp 1 JS calculator (no eval) · Exp 2 text growing 5→50→5pt · Exp 3 → register/login
- [x] Exp 4 HTML + CSS structured data (no XML, as agreed) · Exp 5 visitor counter (DB)
- [x] Exp 6 PHP calculator + matrices (transpose, add, multiply, dimension checks)
- [x] Exp 7 states search (statesList[0..3], case-insensitive custom search, associative array)
- [x] Exp 8 CRUD → admin Menu items

## Stage 9 — Testing & docs ✅
- [x] 105 automated browser checks (auth 30, ordering 38, admin 37) — all pass
- [x] Every page checked at 390 / 820 / 1366 px: no horizontal overflow, no JS errors
- [x] README: setup, accounts, structure, architecture, schema, logic, security, syllabus mapping, testing, demo script, troubleshooting, 32 viva Q&A
- [x] `database/upgrade_existing_install.sql` for installs from earlier stages

## Swiggy-style features
- [x] Hero search · craving circles · restaurant-style cards with wait time on photo
- [x] Veg-only toggle, bestseller tags, ADD → − 1 + stepper
- [x] Sticky "N items | ₹X — View Cart" bar
- [x] "Items already in cart — start fresh?" dialog
- [x] Bill details card
- [x] Live order tracker + "Ready for pickup" alert
- [x] Cancel with countdown · Reorder
