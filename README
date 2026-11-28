# Marvin's Coffee

A full-stack e-commerce web app for a small-batch coffee shop, built with PHP and PostgreSQL.

**Live site:** https://marvins-coffee.onrender.com
*(Free hosting: if the site has been idle, the first load can take up to a minute while the server wakes up.)*

---

## Overview
This project started as an original idea from a coffee lover. Marvin's Coffee is an online coffee shop where customers can browse single-origin coffees and blends, filter and sort the catalog, and check out, while the owner manages products and orders from an admin dashboard and gets an email for every new order. I wanted to build something that would not only complete my software engineering project, but could grow into a real online store for other coffee lovers, and eventually sell my own coffee line.

---

## Features

### Requirements from the project brief

| Requirement | How it's implemented |
|---|---|
| Product catalog with images, descriptions, prices and stock | Product grid on the home page, each card showing image, category, roast level, price and live stock badges ("Only 3 left", "Out of stock") |
| Sort and filter products | Category navigation in the header and a Sort dropdown (featured, price low→high, price high→low, name, roast light→dark), with the choice kept in the URL |
| Admin can add and remove products | Admin dashboard to add, edit and delete products, including image upload |
| Cart with quantities, subtotal, tax and total | Session-based cart; quantities and removals update totals live without reloading (JavaScript `fetch` to a JSON endpoint) |
| Automated email to the owner on purchase | Every completed order sends an email with the order details to the store owner through the EmailJS REST API |

### Additional features
- **Checkout with server-side validation** and a database transaction that locks product rows (`SELECT ... FOR UPDATE`) so two customers can't buy the last item at the same time
- **Stock decreases automatically** when an order is placed; the whole order is rolled back if anything fails
- **Admin order management:** list of all orders with items, and status updates (pending, shipped, completed, cancelled)
- **Homepage redesign:** responsive 4-column grid, mobile menu, and an auto-playing, infinite-loop hero carousel
- **Responsive design** for desktop, tablet and phone

---

## Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.3 (no framework), PDO |
| Database | PostgreSQL |
| Frontend | HTML, CSS (custom, no framework), vanilla JavaScript |
| Email | EmailJS REST API, called server-side with cURL |
| Config | `vlucas/phpdotenv` (Composer) |
| Hosting | Render (Docker web service + managed PostgreSQL) |

---

## Project structure

```
├── public/                 Web root (the only folder visitors can reach)
│   ├── index.php           Shop home: hero, sort, product grid
│   ├── product.php         Single product page
│   ├── cart.php            Cart page
│   ├── checkout.php        Checkout form and order placement
│   ├── order-success.php   Confirmation page
│   ├── api/cart.php        JSON endpoint for add / update / remove
│   ├── admin/              Login, logout, orders, products, product form
│   └── assets/             CSS, JavaScript, product images
├── src/
│   ├── bootstrap.php       Loads config, session, models and services
│   ├── config.php          Reads environment variables
│   ├── db.php              Shared PDO connection
│   ├── helpers.php         e(), money(), requireAdmin(), CSRF helpers
│   ├── models/             Product.php, Order.php (all SQL lives here)
│   └── services/           Cart.php, Pricing.php, Mailer.php
├── templates/              header, footer, product card, hero, roast meter
├── sql/                    schema.sql, seed.sql, roast_levels.sql
├── scripts/                create-admin.php (command line only)
├── Dockerfile              Production image for Render
└── .env.example            Template for local settings
```

---

## Running it locally

**Requirements:** PHP 8.2+ with the `pdo_pgsql` and `curl` extensions, Composer, PostgreSQL.

1. **Clone and install dependencies**
   ```bash
   git clone <repo-url>
   cd <repo-folder>
   composer install
   ```

2. **Create the database and load the tables and sample data**
   ```bash
   createdb -U postgres ecommerce
   psql -U postgres -d ecommerce -f sql/schema.sql
   psql -U postgres -d ecommerce -f sql/seed.sql
   psql -U postgres -d ecommerce -f sql/roast_levels.sql
   ```

3. **Create your `.env` file**
   ```bash
   cp .env.example .env
   ```
   Then fill in your database password and EmailJS keys. `.env` is gitignored and must never be committed.

4. **Create an admin account**
   ```bash
   php scripts/create-admin.php
   ```

5. **Start the server**
   ```bash
   php -S localhost:8000 -t public
   ```
   Shop: http://localhost:8000 · Admin: http://localhost:8000/admin/login.php

---

## Environment variables

| Variable | Purpose |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | PostgreSQL connection |
| `DB_SSLMODE` | Optional, defaults to `prefer` |
| `TAX_RATE` | Sales tax as a decimal (NJ: `0.06625`) |
| `EMAILJS_SERVICE_ID`, `EMAILJS_TEMPLATE_ID` | EmailJS service and template |
| `EMAILJS_PUBLIC_KEY`, `EMAILJS_PRIVATE_KEY` | EmailJS keys (private key stays server-side) |
| `ADMIN_EMAIL` | Where order notifications are sent |

Locally these come from `.env`. On Render they are set in the service's Environment settings.

---

## Database design

Four tables:

- **products** — id, product_name, description, price, stock, category, image_path, roast_level
- **orders** — id, firstname, lastname, customer_email, subtotal, tax, total, status, created_at
- **order_items** — id, order_id → orders, product_id → products, product_name, quantity, unit_price
- **admins** — id, email (unique), password_hash, created_at

**Relationships:** an order has one or more order items (deleting an order deletes its items). A product can appear in many order items; if a product is deleted, `product_id` is set to NULL but the order history is kept.

**Normalization:** the schema is in Third Normal Form (3NF), with intentional denormalization to keep an accurate record of each sale:
- `order_items.product_name` and `unit_price` are a snapshot at the time of purchase, so later price changes or deleted products don't change past orders.
- `orders.subtotal`, `tax` and `total` are stored rather than recalculated, so a future tax-rate change doesn't alter past orders.

---

## Security

| Risk | Protection |
|---|---|
| SQL injection | Every query with user input uses PDO prepared statements; the sort option is a whitelisted key, never raw SQL |
| Cross-site scripting (XSS) | All output is escaped with `htmlspecialchars` through the `e()` helper |
| Cross-site request forgery (CSRF) | Every admin form carries a random token checked with `hash_equals` |
| Password theft | Admin passwords are stored only as bcrypt hashes (`password_hash` / `password_verify`) |
| Unauthorized admin access | `requireAdmin()` guard on every admin page, followed by `exit` so no content leaks |
| Session fixation | `session_regenerate_id(true)` on login and logout |
| Malicious file uploads | File type checked from the real bytes (`finfo`), 2 MB limit, random filenames, `move_uploaded_file` |
| Price tampering | Prices always come from the database, never from the browser |
| Overselling | Row locking inside a transaction during checkout |
| Leaking server details | Production PHP settings: errors go to logs, not to visitors |
| Secrets in the repo | Keys live in environment variables; `.env` is gitignored |

---

## Deployment

The app runs on Render as a Docker web service (see `Dockerfile`) connected to a Render PostgreSQL database. Every push to `main` triggers an automatic redeploy.

**Free-tier limits:** the web service sleeps after 15 minutes without traffic, the free database expires after 30 days, and images uploaded through the live admin are lost on redeploy (images committed to Git are kept).

---

## What I learned and what I'd improve

This project has been a great learning experience, letting me practice both front-end and back-end development. The real hustle was figuring out how to reduce stock safely while customers purchase. I used a database transaction that locks each product row, so two people can't buy the last bag at the same time, and the whole order is cancelled if there isn't enough stock. Integrating an email API was the other big challenge: after SendGrid restricted my sign-up, I switched to EmailJS and called it from PHP, making sure a failed email can never cancel an order. Next, I'd love to add customer accounts so shoppers can sign in and see their order history.

Possible future work:
- Customer accounts with sign-up, login and order history
- Customer confirmation emails
- Restocking items automatically when an order is cancelled
- A separate `categories` table instead of free-text categories
- Cloud storage for uploaded images

---

## Author
Marvin Nyakina