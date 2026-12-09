# CanteenQ — Smart Campus Food Ordering System

*Your Campus Cravings, Just a Tap Away.*

CanteenQ lets students browse the three campus canteens (**Food Court**, **Bake n Bites** and **Kaapi Kuteera**), see how busy each one is right now, order from their phone, receive a token such as `CQ-20261209-007`, and pick up and pay at the counter when the order is ready. Canteen staff manage orders, menus and capacity from an admin panel.

Web Technology Laboratory (BCSL504) mini-project. Built only with **HTML5, CSS3, vanilla JavaScript, core PHP and MySQL** — no frameworks or libraries.

---

## Contents
1. [Features](#1-features)
2. [Run it on your computer (XAMPP)](#2-run-it-on-your-computer-xampp)
3. [Accounts](#3-accounts)
4. [Project structure](#4-project-structure)
5. [How it works (architecture)](#5-how-it-works-architecture)
6. [Database design](#6-database-design)
7. [Key logic explained](#7-key-logic-explained)
8. [Security](#8-security)
9. [Syllabus experiment mapping](#9-syllabus-experiment-mapping)
10. [Testing](#10-testing)
11. [Demo script for the practical exam](#11-demo-script-for-the-practical-exam)
12. [Troubleshooting](#12-troubleshooting)
13. [Viva questions and answers](#13-viva-questions-and-answers)

---

## 1. Features

### Students
- **Home page** — hero search, live "Right now on campus" crowd strip, "What are you craving?" shortcuts, canteen cards, popular items with working ADD buttons, how it works, why CanteenQ, about.
- **Explore Canteens** — every canteen with photo, crowd gauge, status, estimated wait, average prep time, active orders and hours; "Best pick right now"; search; sort by shortest wait / least crowded / A–Z.
- **Live crowd meter** — Low (green), Moderate (yellow), High (orange), Very Busy (red); recalculated from orders in MySQL and refreshed every 15 s by AJAX.
- **Menus** — one per canteen, loaded from MySQL: categories, veg/non-veg marks, bestseller tags, out-of-stock items, search, Veg-only switch, Bestseller filter, sort by price or name, category list that follows your scroll.
- **Cart** — ADD → − 1 + stepper, sticky "N items | ₹X — View Cart" bar, one canteen per cart with a "start fresh?" dialog, bill details, prices re-checked by the server.
- **Checkout** — estimated ready time, optional note for the kitchen, Pay at Counter, confirmation tick-box.
- **Token & confirmation** — success animation, large ticket-style token, items, quantities, prices, total, time and status.
- **My Orders & tracking** — live status updates, 5-step progress tracker, "Ready for pickup" banner + toast + vibration (and a green strip on every page), cancel within 5 minutes before preparation with a countdown, reorder.
- **Accounts** — register, sign in, log out, profile.

### Canteen administrators
- **Dashboard** — orders and sales today, orders in progress, website visits, per-canteen crowd and sales, status breakdown, best sellers, latest orders.
- **Orders board** — filter by status / canteen / date / token; one-click "Mark Accepted → Preparing → Ready → Picked up", cancel, order details; auto-refresh with "new orders" alert.
- **Menu items** — add, edit (with photo upload), delete, mark available / out of stock, create categories.
- **Canteens** — capacity and prep time (used by the crowd meter), hours, description, open/closed.

### Lab demonstrations (`/practicals/`)
Standalone pages for each prescribed experiment — see [section 9](#9-syllabus-experiment-mapping).

---

## 2. Run it on your computer (XAMPP)

1. **Install XAMPP** from apachefriends.org (any recent version with PHP 8).
2. **Copy the project** to `C:\xampp\htdocs\` so that you have `C:\xampp\htdocs\CanteenQ\index.php`.
3. **Start the servers** — XAMPP Control Panel → **Start** next to **Apache** and **MySQL**.
4. **Create the database**
   - Open http://localhost/phpmyadmin → **Import** (top menu) → **Choose File** → `CanteenQ\database\canteenq_db.sql` → **Import / Go**.
   - The file creates `canteenq_db`, every table and the starter menus by itself.
   - ⚠️ Importing it again **wipes all users and orders**.
   - **Already imported an earlier stage?** Import `database\upgrade_existing_install.sql` instead — it adds the new column/table and keeps your data.
5. **Create the administrator** (once). Open **Command Prompt** and run:
   ```
   C:\xampp\php\php.exe C:\xampp\htdocs\CanteenQ\database\create_admin.php
   ```
   (Type the whole line — `php.exe`, a space, then the script path.) Enter name, email and password when asked.
6. **Check the setup** — http://localhost/CanteenQ/database/check.php should be all green.
7. **Open the site** — http://localhost/CanteenQ/

The site works **offline**: fonts and images are inside the project.

---

## 3. Accounts

| Role | How it's created | Where it lands after login |
|---|---|---|
| Student | Anyone, on **Create account** (`register.php`) | Home / the page they were trying to open |
| Admin | Only with `database/create_admin.php` (command line) | `admin/dashboard.php` |

- No passwords are written in any file — the admin types theirs and only a hash is stored.
- Run `create_admin.php` again to add another admin or reset an admin's password (it can also promote an existing student account).
- To allow only college emails, set `COLLEGE_EMAIL_DOMAIN` (e.g. `'bmsit.in'`) in `includes/config.php`.
- Admin accounts can't place orders (they manage them).

---

## 4. Project structure

```
CanteenQ/
├── index.php            Home page
├── dashboard.php        Explore Canteens (crowd meters)
├── menu.php             One canteen's menu (?id=)
├── cart.php             Cart + bill
├── checkout.php         Checkout (login required)
├── order_success.php    Token / confirmation
├── my_orders.php        Current and past orders (live)
├── track_order.php      Track one order (live)
├── login.php  register.php  logout.php  profile.php
│
├── api/                 JSON endpoints called with fetch() (AJAX)
│   ├── crowd_status.php     GET  live crowd for every canteen
│   ├── validate_cart.php    POST real prices/availability for a cart
│   ├── place_order.php      POST place order (transaction + token)
│   ├── order_status.php     GET  statuses of the student's orders
│   └── cancel_order.php     POST student cancels (5-min rule)
│
├── admin/               Admin panel (role = admin)
│   ├── dashboard.php  orders.php  manage_menu.php
│   ├── add_item.php  edit_item.php  manage_canteens.php
│
├── practicals/          Lab demonstrations (Experiments 1–8)
│
├── includes/            Shared PHP (blocked from the browser by .htaccess)
│   ├── config.php        Settings (DB login, rules)
│   ├── db.php            PDO connection
│   ├── auth.php          Sessions, login, page guards, validation rules
│   ├── csrf.php          CSRF tokens
│   ├── functions.php     e(), url(), inr(), crowd_info()
│   ├── data.php          Queries: canteens, menus, visitor counter
│   ├── orders.php        Order statuses, pricing, tokens, cancel rule
│   ├── api.php           JSON helpers for api/
│   ├── upload.php        Safe image upload
│   ├── header.php footer.php components.php order_view.php icons.php
│   ├── auth_layout.php admin_layout.php admin_item_form.php
│
├── assets/
│   ├── css/   style.css (design system) + page CSS
│   ├── js/    main.js cart.js live_updates.js validation.js … (one job each)
│   ├── fonts/ Poppins + Inter (bundled, offline)
│   └── images/canteens (real photos)  images/food (illustrations + uploads/)
│
├── database/
│   ├── canteenq_db.sql               Schema + starter data
│   ├── upgrade_existing_install.sql  Upgrade without losing data
│   ├── create_admin.php              Command-line admin creation
│   └── check.php                     Setup check (localhost only)
├── README.md
└── CHECKLIST.md                      Requirement checklist
```

---

## 5. How it works (architecture)

CanteenQ is a classic **multi-page PHP application** with **AJAX** for the live parts.

```
Browser                                  Server (Apache + PHP)              MySQL
───────                                  ─────────────────────              ─────
page request ───────────────────────▶   page.php
                                          require includes/auth.php  (session, guards)
                                          query with PDO prepared statements ───▶
                                          print HTML (header + page + footer) ◀───
◀─────────────────────────────────────  HTML + CSS + JS

JavaScript fetch() ──────────────────▶   api/*.php  → JSON {ok, …}  ───────────▶
◀───── JSON ───────────────────────────  (no page reload)            ◀───────────
```

- **Pages** are drawn on the server by PHP (good for first load and for the viva).
- **Live things** use `fetch()` (AJAX) to small JSON endpoints in `api/`: crowd meter every 15 s, order status every 10 s, cart checks, placing and cancelling orders.
- **The cart lives in the browser** (`localStorage`) so adding items is instant, but the **server re-prices everything** from MySQL before an order is saved.
- **Forms that change data** (admin pages, login, register) use the Post → Redirect → Get pattern so refreshing never submits twice.

---

## 6. Database design

Database `canteenq_db`, InnoDB, utf8mb4.

```
users ─────────────┐
                   │1        n
canteens ──1───n── categories ──1───n── menu_items
   │1                                    │1 (SET NULL on delete)
   │n                                    │n
orders ──────────1───────────n────── order_items
   │n
users (1)
token_counters (one row per day)   site_visits   page_hits
```

| Table | Purpose | Important keys / rules |
|---|---|---|
| `users` | Students and admins | `email` UNIQUE; `password` = bcrypt hash; `role` ENUM('student','admin') |
| `canteens` | The 3 canteens | `capacity` (1–500) and `avg_prep_minutes` (1–120) feed the crowd meter; `is_open` |
| `categories` | Menu sections per canteen | UNIQUE (canteen_id, category_name); `icon` = fallback illustration |
| `menu_items` | Food | `price` > 0 (CHECK); composite FK **(category_id, canteen_id)** → an item's category must belong to the same canteen |
| `orders` | One per order | `token_id` UNIQUE; `status` ENUM of 6 states; indexes for the crowd meter (canteen_id, status) and My Orders (user_id, created_at) |
| `order_items` | Lines of an order | `item_name` and `price` are **snapshots** — later menu changes don't alter old bills; quantity 1–20 |
| `token_counters` | Last token number per day | PK `order_date` |
| `site_visits` | Visitor counter (one row per session) | stores a SHA-256 hash, not the IP |
| `page_hits` | Hit counter for the Experiment 5 page | PK `page` |

**Normalisation:** each fact is stored once (canteen details in `canteens`, item details in `menu_items`, who ordered in `orders`). The only deliberate copy is the price/name snapshot in `order_items`, which is a historical record of what was charged.

**Foreign-key actions:** deleting a canteen deletes its categories and items (CASCADE) but is **blocked** if it has orders (RESTRICT). Deleting a menu item keeps old orders (`menu_item_id` becomes NULL; the snapshot name stays).

---

## 7. Key logic explained

### Crowd meter (`crowd_info()` in `includes/functions.php`)
Calculated in PHP from **today's** orders:
```
load    = (Placed + Accepted + Preparing orders) × 1  +  (Ready for Pickup orders) × 0.5
crowd % = load ÷ capacity × 100                        (capped at 100)
wait    = avg_prep_minutes × (1 + crowd% ÷ 100)        (empty kitchen = normal time, full = double)
level   = <30 Low · 30–59 Moderate · 60–84 High · 85+ Very Busy
```
*Capacity* = orders the kitchen handles comfortably at once (admin sets it). Ready orders count half: those students are waiting at the counter, but the kitchen has finished their food. It is labelled as an **estimate from live orders** — it never shows a made-up head-count, and nothing is random.

### Token generation (`next_token_number()` in `includes/orders.php`)
```sql
INSERT INTO token_counters (order_date, last_number) VALUES (CURDATE(), LAST_INSERT_ID(1))
ON DUPLICATE KEY UPDATE last_number = LAST_INSERT_ID(last_number + 1);
SELECT LAST_INSERT_ID();
```
One atomic statement: the first order of the day creates the row with 1, every later order adds 1. `LAST_INSERT_ID(x)` remembers the number for *this* connection, so two students ordering at the same moment can never get the same token. Format: `CQ-YYYYMMDD-NNN`. The UNIQUE key on `orders.token_id` is a second safety net.

### Placing an order (`api/place_order.php`)
1. Logged-in student + valid CSRF token.
2. Clean the cart: positive whole-number ids, quantities 1–20, at most 30 lines.
3. Look up **real** prices and availability in MySQL (the browser's prices are ignored).
4. Reject: removed or sold-out items, items from two canteens, closed canteen, more than 3 orders in progress.
5. **Transaction:** token → `orders` row → `order_items` rows → `COMMIT`. Any error → `ROLLBACK`, so a half-saved order can't exist.
6. Return the token; the browser empties the cart and opens the confirmation page.

### One canteen per cart (`assets/js/cart.js`)
When you press ADD on an item from a different canteen, a dialog asks "clear your cart and start fresh?". The server enforces the same rule.

### Cancelling (`api/cancel_order.php`)
Allowed only within **5 minutes** of placing **and** before the kitchen starts preparing (status Placed or Accepted). The rule is inside the `UPDATE … WHERE` itself, so it can't be bypassed even with two requests at once.

### Order status flow
`Placed → Accepted → Preparing → Ready for Pickup → Completed`, or `Cancelled`. Admin updates use `UPDATE … WHERE id = ? AND status = ?` (the status the admin saw), so double-clicks or two admins can't skip a step.

---

## 8. Security

| Threat | Protection | Where |
|---|---|---|
| SQL injection | PDO prepared statements with real (not emulated) prepares, everywhere | `includes/db.php` and all queries |
| Stolen passwords | `password_hash()` (bcrypt, salted) + `password_verify()`; auto re-hash | `register.php`, `login.php` |
| Password guessing | 5 wrong attempts → 60-second pause; same message for wrong email or password; constant-time check for unknown emails | `login.php` |
| XSS | Every printed value goes through `e()` (`htmlspecialchars`); JS uses `CQ.esc()` or `textContent` | `includes/functions.php`, `assets/js/main.js` |
| CSRF | Random token per session on every POST form and AJAX POST (`X-CSRF-Token`) | `includes/csrf.php` |
| Session hijacking / fixation | HttpOnly + SameSite cookie, strict mode, new session ID at login, 2-hour idle timeout, logout via POST | `includes/auth.php` |
| Unauthorised pages | `require_login()` / `require_admin()` (admin role re-checked in the DB) | top of each protected page |
| Seeing others' orders | Every order query includes `user_id = <logged-in user>` | `track_order.php`, APIs |
| Tampered prices / quantities | Server re-prices from MySQL, validates ids and quantities | `api/place_order.php` |
| Open redirect | `?next=` only accepts paths inside the project | `safe_next()` |
| Malicious uploads | Size ≤ 2 MB, real image check (`getimagesize`), random file name, PHP execution disabled in `uploads/` | `includes/upload.php` |
| Leaked config / errors | `includes/` and `database/` blocked by `.htaccess`; DB errors logged, never shown | `.htaccess`, `db.php` |
| Clickjacking / sniffing | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` | `includes/auth.php` |
| Admin password in code | Created only by CLI script; nothing stored in files | `database/create_admin.php` |

---

## 9. Syllabus experiment mapping

| # | Experiment | Inside CanteenQ | Standalone demo |
|---|---|---|---|
| 1 | JavaScript calculator | Cart: price × quantity, item count, bill total (`assets/js/cart.js`, `cart_page.js`) | `practicals/js_calculator.php` |
| 2 | Text growing | Hero promo line grows in (`assets/js/text_grow.js`) | `practicals/text_grow.php` (5pt → 50pt → 5pt) |
| 3 | JavaScript form validation | Register, login, checkout note + confirmation, menu search, admin item & canteen forms (`assets/js/validation.js`, `checkout.js`, `menu.js`) — all re-validated in PHP | `register.php` |
| 4 | Structured data + CSS (HTML instead of XML, as agreed) | — | `practicals/html_css_demo.php` (MySQL → semantic HTML table, styled by CSS, theme switch) |
| 5 | PHP visitor counter | Every public page records a visit in `site_visits`; shown on the admin dashboard | `practicals/visitor_counter.php` (page hits in `page_hits`) |
| 6 | PHP calculator & matrices | — | `practicals/calculator.php`, `practicals/matrices.php` (transpose, addition, multiplication) |
| 7 | PHP associative arrays / states search | — | `practicals/states.php` (`statesList[0..3]` with `preg_match`, case-insensitive custom search, state ⇒ capital array) |
| 8 | PHP + MySQL CRUD | Admin **Menu items**: Insert (`add_item.php`), Display + Delete + availability Update (`manage_menu.php`), Update (`edit_item.php`) | `admin/manage_menu.php` |

All demos are linked from **Lab Demonstrations** (footer, About section, admin sidebar).

---

## 10. Testing

The project was tested with automated browser tests (Chrome) on every stage — **105 checks**, all passing. To re-check by hand:

**Student flow**
1. Register with a weak password → JS errors appear; fix → you're signed in.
2. Explore Canteens → sort and search; open a menu → search, Veg only, Bestseller, sort.
3. ADD items, use + / −; open another canteen and press ADD → "start fresh?" dialog.
4. Cart → change quantities, see the bill update → Proceed to checkout → try Place order without ticking the box → error → tick → Place order.
5. Note the token on the confirmation page. Cancel button counts down from 5:00.

**Admin flow** (second browser or a private window)
6. Sign in as admin → Orders → the new order is there → Mark Accepted → Preparing → Ready.
7. Back on the student window (no refresh): the status updates and "Ready for pickup!" appears.
8. Mark **Picked up** → student sees Completed and a **Reorder** button.
9. Menu items → add an item with a photo → it appears on the student menu. Toggle it out of stock → student sees SOLD OUT. Delete it.
10. Canteens → set Food Court capacity to 2 → place one order there → its crowd meter shows 50%.

**Security spot checks**
- Open `admin/dashboard.php` as a student → redirected with "administrators only".
- Change a price in the browser's localStorage → the cart and the saved order still use the real price.
- Open someone else's `track_order.php?token=…` → "We couldn't find that order".

---

## 11. Demo script for the practical exam (≈ 7 minutes)

1. **Home** (30 s) — point out the live crowd strip, cravings, popular items, the growing promo line (Exp 2).
2. **Explore** (45 s) — crowd gauges, colours, "Best pick right now"; explain the formula.
3. **Register** (45 s) — show JS validation (Exp 3), then PHP validation and `password_hash`.
4. **Menu → cart** (1 min) — filters, stepper, single-canteen dialog, bill maths (Exp 1).
5. **Checkout → token** (1 min) — transaction + token; show the row in phpMyAdmin.
6. **Admin** (1.5 min) — advance the order; student window updates by AJAX; crowd meter changes.
7. **CRUD** (1 min) — add / edit / delete an item (Exp 8).
8. **Lab Demonstrations** (1 min) — calculator, matrices, states search, visitor counter, HTML+CSS page.

---

## 12. Troubleshooting

| Problem | Fix |
|---|---|
| "We can't reach the kitchen right now" | MySQL isn't started, or the SQL file wasn't imported. |
| Import error mentioning `<?php` | You imported a `.php` file. Import `canteenq_db.sql` (type: SQL file). |
| Access denied for user 'root' | Your MySQL root has a password — put it in `DB_PASS` in `includes/config.php`. |
| MySQL won't start (port 3306 busy) | Another MySQL is running; stop it or change XAMPP's port and add `;port=XXXX` to the DSN in `includes/db.php`. |
| Command Prompt shows a blank line after `php.exe` | You ran `php.exe` without the script path. Press Ctrl+C and type the full command (step 5). |
| `Could not open input file` | The project isn't at `C:\xampp\htdocs\CanteenQ`. Check where the zip was extracted. |
| "Your session expired…" after a form | The page was open a long time or cookies are blocked — refresh and try again. |
| Links or styles broken | Set `BASE_URL_OVERRIDE` to `'/CanteenQ'` in `includes/config.php`. |
| Photo upload fails | Max 2 MB, JPG/PNG/WebP. Check that `assets/images/food/uploads/` exists and is writable. |
| A table is missing in check.php | Import `database/upgrade_existing_install.sql`. |

---

## 13. Viva questions and answers

**Project & architecture**
1. **What does CanteenQ do?** Students see live crowd levels of three campus canteens, order online, get a unique token, track the order live and pay at the counter. Admins manage orders, menus and capacity.
2. **Why no framework?** The syllabus prescribes HTML, CSS, JavaScript, PHP and MySQL. Plain code also shows we understand what frameworks normally hide (routing, sessions, CSRF, escaping).
3. **Client-side vs server-side here?** Server (PHP): pages, validation, prices, orders, tokens, crowd calculation, security. Client (JS): instant cart updates, filters, validation feedback, AJAX polling.
4. **What is AJAX and where is it used?** Fetching data from the server without reloading the page. We use `fetch()` for the crowd meter, order status, cart validation, placing and cancelling orders.
5. **What is polling?** Asking the server at fixed intervals (every 10–15 s here). It's simple and works on any server; WebSockets would push instantly but need extra server software.
6. **Why JSON for the APIs?** It's light, and both PHP (`json_encode`) and JS (`res.json()`) handle it natively.

**PHP & MySQL**
7. **What is PDO?** PHP Data Objects — a database layer with prepared statements and exceptions.
8. **What is a prepared statement and why?** The SQL is sent with `?` placeholders and the values separately, so input can never change the SQL — this prevents SQL injection.
9. **What is a transaction? Where?** A group of queries that succeed or fail together (`beginTransaction`, `commit`, `rollBack`). Used when placing an order (order row + item rows + token) and when adding an item with a new category.
10. **Why store price in `order_items` when it's in `menu_items`?** It's a snapshot of what was charged. If the menu price changes later, old bills stay correct.
11. **Primary key vs foreign key vs unique key?** PK identifies each row; FK links to another table's key and enforces the relationship; UNIQUE stops duplicates (email, token).
12. **What does the composite foreign key do?** `(category_id, canteen_id) → categories(id, canteen_id)` guarantees an item can't be placed in another canteen's category.
13. **ON DELETE CASCADE vs RESTRICT vs SET NULL?** CASCADE deletes children too; RESTRICT blocks the delete; SET NULL keeps the child but clears the link. We use all three deliberately.
14. **Why indexes on `orders(canteen_id, status)`?** The crowd meter counts orders by canteen and status every 15 s; the index makes that fast.
15. **How is the token unique even with simultaneous orders?** The counter is incremented by one atomic `INSERT … ON DUPLICATE KEY UPDATE … LAST_INSERT_ID()` inside the transaction, plus a UNIQUE key on `token_id`.
16. **Why use `DECIMAL` for price?** Floating-point types can't store money exactly; `DECIMAL(8,2)` can. In PHP we also total in paise (whole numbers).

**Sessions & security**
17. **How does login work?** Find the user by email, `password_verify()` the typed password against the stored hash, then `session_regenerate_id()` and save the user in `$_SESSION`.
18. **Why `password_hash` and not MD5?** bcrypt is salted and deliberately slow, so leaked hashes are very hard to crack; MD5 is fast and unsalted.
19. **What is a session?** Server-side storage for one visitor, linked by a cookie holding a random session ID.
20. **What is XSS and how did you stop it?** Injecting script through user input. Every output is escaped with `htmlspecialchars` (`e()`), and JS inserts text safely.
21. **What is CSRF and how did you stop it?** Another site submitting a form using your logged-in session. Each POST needs a secret per-session token that other sites can't read.
22. **Why validate on both client and server?** Client checks are fast and friendly but can be bypassed; server checks are the real protection.
23. **How do you stop a student opening admin pages?** `require_admin()` at the top of each admin page; the role is checked in the database.
24. **Can a student change the price in the browser?** They can change what they see, but the server ignores browser prices and recalculates from MySQL.

**Features**
25. **Explain the crowd formula.** Active orders ×1 plus ready orders ×½, divided by the canteen's capacity, as a percentage capped at 100. Wait = prep time × (1 + crowd%/100). It's an estimate from orders, not a head-count.
26. **Why one canteen per cart?** Each order goes to one kitchen and one counter with one token.
27. **How does the cancel rule work?** Allowed only within 5 minutes and before Preparing; enforced in the SQL `WHERE` clause.
28. **How does the student see "Ready" without refreshing?** `order_live.js` polls `api/order_status.php` every 10 s and updates the page; it shows a banner, toast and vibration.
29. **Where is the cart stored and why?** In `localStorage`, so it survives page changes and is instant. Only ids and quantities matter to the server.
30. **How is the visitor counter stored?** A row in `site_visits` for each new browser session (and `page_hits` for the demo page), so it survives server restarts unlike a PHP variable.
31. **How do image uploads stay safe?** Size limit, `getimagesize()` to confirm it's really an image, a random file name, and PHP execution disabled in the uploads folder.
32. **How is the site responsive?** Mobile-first CSS with Grid and Flexbox, `clamp()` font sizes, and media queries at 600 / 900 / 1100 px; phones get a bottom tab bar.
