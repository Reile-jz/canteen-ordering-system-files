# QCU C.O.S.T. — Canteen Ordering System

A PHP + MySQL pre-ordering system for the QCU canteens (Canteen 1 & Canteen 2).
Buyers browse stalls, build a cart, and place orders; sellers manage menus and
process orders.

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
