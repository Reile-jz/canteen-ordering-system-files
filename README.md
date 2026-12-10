# QCU C.O.S.T. — Canteen Ordering System

A PHP + MySQL pre-ordering system for the QCU canteens (Canteen 1 & Canteen 2).
Buyers browse stalls, build a cart, and place orders; sellers manage menus and
process orders.

---

## ⚠️ Current Status: Local Development (XAMPP) — DB connection broken

The app currently points at **InfinityFree production credentials** and fails on
every page with:

```
Warning: mysqli_connect(): php_network_getaddresses: getaddrinfo for
sql303.infinityfree.com failed: No such host is known.  (includes/dbh.php line 13)

Fatal error: Uncaught mysqli_sql_exception: php_network_getaddresses: ...
```

### Why this happens (root cause analysis)

This is **not a bug in the PHP code** and not a general internet problem.
Verified on this machine (2026-12-10):

| Test | Result |
|---|---|
| `nslookup google.com` (default DNS) | ✅ resolves — internet/DNS works |
| `nslookup sql303.infinityfree.com` (default DNS) | ❌ "No A+AAAA records available" |
| `Resolve-DnsName sql303.infinityfree.com -Server 8.8.8.8` | ❌ only the SOA of `infinityfree.com` is returned, **no A record** |

**Conclusion:** InfinityFree's `sqlXXX.infinityfree.com` MySQL hostnames only
resolve *inside InfinityFree's own network*. Free InfinityFree accounts do
**not** allow remote MySQL connections — the database can only be reached from
PHP running on their servers, or through their web-based phpMyAdmin.

Therefore `mysqli_connect('sql303.infinityfree.com', ...)` **can never succeed
from a local XAMPP machine**, no matter how DNS is configured. It fails at the
DNS-resolution stage first, which makes the error look like a network issue.

### How to run it locally (recommended fix — NOT yet applied)

Since the plan is to test and modify the app in XAMPP first, run the database
locally:

1. **Start MySQL in XAMPP** (XAMPP Control Panel → MySQL → Start).
2. **Export the production database** from InfinityFree:
   - Client Area → hosting account → **phpMyAdmin** → select
     `if0_43647853_cost_db` → **Export** → `.sql` file.
3. **Import it locally:**
   - Open `http://localhost/phpmyadmin` → create a database (e.g. `cost_db`)
     with collation `utf8mb4_unicode_ci` → **Import** the `.sql` dump.
4. **Update `includes/dbh.php`** to local credentials, e.g.:

   ```php
   $host = "localhost";          // or 127.0.0.1
   $user = "root";               // XAMPP default MySQL user
   $pass = "";                   // XAMPP default: empty
   $dbname = "cost_db";          // whatever you named it in step 3
   ```

5. Reload `http://localhost/canteen/index.php` — the app should now run.

> **Tip:** keep both credential sets (local + InfinityFree) handy in comments,
> and only switch when deploying back to InfinityFree. `sqlXXX.infinityfree.com`
> will only work again once the code is running *on* InfinityFree's servers.

### Alternative: "dual environment" pattern (for later)

A cleaner long-term setup is to auto-detect the environment in `dbh.php`
(e.g. check the hostname or an environment flag) so the same file works both
locally and on InfinityFree. Not implemented yet — `dbh.php` is currently
hardcoded to production credentials.

---

## Other observations (no changes made)

- **Hardcoded production password** — `includes/dbh.php` contains the real
  InfinityFree DB password in plain text inside the web root. Anyone who can
  reach this folder (e.g. if it's ever synced/pushed to GitHub) gets the
  credentials. Consider moving credentials out of the repo before publishing.
- **`die()` on connection failure** — `mysqli_connect_error()` output could leak
  details in production; a friendly error page is safer.
- **`BASE_URL` is `/`** — the project lives under `/canteen/` in XAMPP, so links
  built with `BASE_URL` (e.g. `/buyer/shop_menu.php`) will 404 locally. Will
  likely need to become `/canteen/` during local testing.

---

## Project Structure

```
canteen/
├── index.php                  # Landing page: stall list, live open/closed status
├── includes/
│   ├── dbh.php                # DB connection (mysqli) — ← the failing file
│   ├── navbar.php             # Shared navigation
│   └── footer.php             # Shared footer
├── buyer/
│   ├── shop_menu.php          # Menu for a given stall
│   ├── cart.php               # Shopping cart
│   ├── checkout.php           # Order checkout
│   ├── my_orders.php          # Buyer's order history
│   └── e_receipt.php          # Electronic receipt
├── seller/
│   ├── manage.php             # Manage stall menu
│   ├── orders.php             # Incoming orders
│   ├── order_receipt.php      # Order receipt (seller view)
│   └── sales.php              # Sales overview
└── actions/
    ├── auth_process.php       # Login / registration handling
    ├── cart_process.php       # Cart mutations (add/update/remove)
    ├── order_process.php      # Order placement
    ├── seller_process.php     # Seller actions (menu/order status)
    └── logout.php             # Session teardown
```

## Stack

- PHP (mysqli extension, sessions)
- MySQL / MariaDB (InfinityFree-hosted for production, XAMPP for local dev)
- Plain HTML/CSS (single styling approach, no framework)

## Running locally (XAMPP)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Project folder: `C:\xampp\htdocs\canteen` → visit
   `http://localhost/canteen/`.
3. Database: see **"Why this happens"** above — currently points at
   InfinityFree and must be repointed to local MySQL to work.
