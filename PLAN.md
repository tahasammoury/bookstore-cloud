# Bookstore — Microservices Transformation Plan

> **Assignment:** IN401 26/27 — Lab 2 Microservices  
> **Monolith location:** `c:\xampp\htdocs\bookstore\bookstore\`  
> **Microservices location:** `c:\xampp\htdocs\bookstore\bookstore-cloud\`

---

## Architecture Decision

The monolithic PHP/MySQL application was decomposed into **5 backend microservices + 1 web-UI frontend**, each with its own database:

```
Browser
  │
  ▼
web-ui  (PHP, port 8000)
  │  server-side API calls (cURL)
  ├──► user-service      (PHP, port 8001)  ── user_db
  ├──► catalog-service   (PHP, port 8002)  ── catalog_db
  ├──► cart-service      (PHP, port 8003)  ── cart_db
  ├──► order-service     (PHP, port 8004)  ── order_db
  └──► notification-service (PHP, port 8005)  (stateless)

order-service also calls catalog-service, cart-service, notification-service
```

**Design constraints:**
- No API gateway, no Kubernetes, no message broker
- Checkout stays synchronous
- Payment mode defaults to `mock` (no Stripe call needed for demo)
- Mail mode defaults to `log` (emails written to PHP error log)
- All browser-side AJAX goes through the web-ui proxy (`/api/cart.php`) — **no CORS issues**
- Secrets live in `.env` only, never baked into Docker images

---

## Functional Decomposition

| Service | Owns | Database |
|---|---|---|
| **user-service** | Register, Login, Logout, Admin login, JWT issuance | `user_db` (users, admins) |
| **catalog-service** | Products CRUD, Categories CRUD, file/image upload, stats | `catalog_db` (products, categories) |
| **cart-service** | Cart CRUD, Wishlist CRUD | `cart_db` (cart, wishlist) |
| **order-service** | Checkout, payment (mock/Stripe), order storage, order history | `order_db` (orders) |
| **notification-service** | Contact emails, order confirmation emails | stateless (no DB) |
| **web-ui** | All HTML pages; proxies API calls to services | (session only) |

---

## Directory Structure

```
bookstore-cloud/
├── .env                        ← dev secrets (git-ignored)
├── .env.example                ← template
├── .gitignore
├── docker-compose.yml          ← full stack orchestration
├── start-local.ps1             ← start all services locally (no Docker)
├── stop-local.ps1              ← stop all local services
├── PLAN.md                     ← this file
│
├── db/
│   ├── 01_user_db.sql          ← user_db schema + seed data
│   ├── 02_catalog_db.sql       ← catalog_db schema + seed data
│   ├── 03_cart_db.sql          ← cart_db schema (empty)
│   └── 04_order_db.sql         ← order_db schema (empty)
│
├── shared/
│   ├── images/                 ← product images (bind-mounted)
│   └── books/                  ← product PDF files (bind-mounted)
│
├── services/
│   ├── user-service/
│   │   ├── src/bootstrap.php   ← env, PDO, JWT helpers
│   │   ├── index.php           ← HTTP router + handlers
│   │   ├── .htaccess
│   │   └── Dockerfile
│   ├── catalog-service/        ← (same structure)
│   ├── cart-service/           ← (same structure)
│   ├── order-service/          ← + composer.json (stripe-php)
│   └── notification-service/   ← + composer.json (phpmailer)
│
└── web-ui/
    ├── config/config.php       ← service URLs, constants
    ├── includes/
    │   ├── api_client.php      ← api_request(), api_multipart()
    │   ├── header.php
    │   └── footer.php
    ├── api/
    │   └── cart.php            ← server-side proxy for cart-service AJAX
    ├── router.php              ← PHP built-in server router (local only)
    ├── .htaccess               ← Apache rewrite rules (Docker)
    ├── Dockerfile
    ├── index.php, search.php, contact.php, ...
    ├── auth/                   ← login, register, logout
    ├── categories/
    ├── shopping/               ← single, cart, checkout, charge, wishlist
    ├── users/                  ← orders
    └── admin-panel/            ← full admin dashboard
```

---

## Service API Summary

### user-service (port 8001)
| Method | Path | Auth | Description |
|---|---|---|---|
| GET | /health | — | Health check |
| POST | /auth/register | — | Register user |
| POST | /auth/login | — | Login user → JWT |
| POST | /auth/logout | — | Logout (client-side) |
| POST | /admin/login | — | Admin login → JWT |
| GET | /me | user JWT | Get current user profile |
| GET | /admins | admin JWT | List all admins |
| POST | /admins | admin JWT | Create admin |
| GET | /admins/stats | admin JWT | Total users + admins count |

### catalog-service (port 8002)
| Method | Path | Auth | Description |
|---|---|---|---|
| GET | /health | — | Health check |
| GET | /products | — | List products (filterable) |
| GET | /products/{id} | — | Get single product |
| POST | /products | admin JWT | Create product (multipart) |
| PATCH | /products/{id}/status | admin JWT | Toggle status |
| DELETE | /products/{id} | admin JWT | Delete product |
| GET | /categories | — | List categories |
| GET | /categories/{id} | — | Get category + products |
| POST | /categories | admin JWT | Create category (multipart) |
| PUT | /categories/{id} | admin JWT | Update category |
| DELETE | /categories/{id} | admin JWT | Delete category |
| GET | /stats | admin JWT | Products + categories count |

### cart-service (port 8003)
| Method | Path | Auth | Description |
|---|---|---|---|
| GET | /health | — | Health check |
| GET | /cart | user JWT | Get cart items |
| GET | /cart/check/{pro_id} | user JWT | Is product in cart? |
| POST | /cart | user JWT | Add to cart |
| PUT | /cart/{pro_id} | user JWT | Update quantity |
| DELETE | /cart/{pro_id} | user JWT | Remove item |
| DELETE | /cart | user JWT | Clear cart |
| GET | /wishlist | user JWT | Get wishlist |
| GET | /wishlist/check/{pro_id} | user JWT | Is product in wishlist? |
| POST | /wishlist | user JWT | Add to wishlist |
| DELETE | /wishlist/{id} | user JWT | Remove from wishlist |

### order-service (port 8004)
| Method | Path | Auth | Description |
|---|---|---|---|
| GET | /health | — | Health check |
| POST | /orders/checkout | user JWT | Full checkout flow |
| GET | /orders | user JWT | Get user orders |
| GET | /admin/orders/stats | admin JWT | Order statistics |

### notification-service (port 8005)
| Method | Path | Auth | Description |
|---|---|---|---|
| GET | /health | — | Health check |
| POST | /notify/contact | — | Send contact form email |
| POST | /notify/order | — | Send order confirmation email |

---

## What Was Done (Completed ✅)

- [x] Full monolith analysis (all PHP files, DB schema, composer.json)
- [x] Architecture design — 5 services split by domain
- [x] `db/01_user_db.sql` — `user_db` schema + seed admins/users
- [x] `db/02_catalog_db.sql` — `catalog_db` schema + seed categories/products
- [x] `db/03_cart_db.sql` — `cart_db` schema (empty)
- [x] `db/04_order_db.sql` — `order_db` schema (empty)
- [x] All 5 service `src/bootstrap.php` files (env, JWT HS256, PDO, cURL helpers)
- [x] All 5 service `index.php` HTTP routers + route handlers
- [x] All 5 service `.htaccess` (Apache rewrite for single entry point)
- [x] All 5 service `Dockerfile` (PHP 8.2 Apache)
- [x] `order-service/composer.json` (stripe/stripe-php)
- [x] `notification-service/composer.json` (phpmailer/phpmailer)
- [x] `web-ui/config/config.php` — service URL constants
- [x] `web-ui/includes/api_client.php` — `api_request()`, `api_multipart()`
- [x] All web-ui PHP pages (index, search, contact, auth, categories, shopping, users, admin-panel)
- [x] `web-ui/api/cart.php` — server-side proxy for cart AJAX (fixes Docker CORS)
- [x] `web-ui/router.php` — PHP built-in server router (local dev)
- [x] `web-ui/.htaccess` — Apache rewrite rules
- [x] `web-ui/Dockerfile`
- [x] `shared/images/` — product images copied from monolith
- [x] `shared/books/` — product PDFs copied from monolith
- [x] `.env` / `.env.example` — all environment variables
- [x] `.gitignore`
- [x] `docker-compose.yml` — full stack with 4 MariaDB + 5 services + web-ui
- [x] `start-local.ps1` — PowerShell script to run all services locally
- [x] `stop-local.ps1` — stop all local services

---

## Local Testing (No Docker)

> **Prerequisites:** XAMPP installed, MySQL service running

### Step 1 — Open a PowerShell terminal as Administrator

```powershell
cd c:\xampp\htdocs\bookstore\bookstore-cloud
```

### Step 2 — Start everything

```powershell
.\start-local.ps1
```

This will:
1. Import all 4 SQL schemas into XAMPP MariaDB
2. Start 5 PHP built-in servers (ports 8001–8005)
3. Start the web-UI server on port 8000

### Step 3 — Open the browser

| URL | What |
|---|---|
| http://127.0.0.1:8000 | User-facing bookstore |
| http://127.0.0.1:8000/admin-panel | Admin panel |

### Step 4 — Test the full flow

1. Register a new user at `/auth/register.php`
2. Login at `/auth/login.php`
3. Browse books at the homepage
4. Click a book → "Add to cart" and "Add to wishlist"
5. Go to Cart → update quantity → Checkout
6. Enter any card details (payment is mocked by default) → Place order
7. Check orders at `/users/orders.php`
8. Admin login at `/admin-panel/admins/login-admins.php` with:
   - Email: `taha@gmail.com` / Password: `taha123` (or any seeded admin)

### Step 5 — Stop all services

```powershell
.\stop-local.ps1
```

---

## Docker Testing

> **Prerequisites:** Docker Desktop running

### Step 1

```powershell
cd c:\xampp\htdocs\bookstore\bookstore-cloud
```

### Step 2 — Start the full stack

```powershell
docker compose up --build
```

First run takes ~3–5 minutes (builds images, pulls MariaDB, runs DB init SQL).

### Step 3 — Open the browser

- User site: http://localhost:8000
- Admin panel: http://localhost:8000/admin-panel

### Step 4 — Stop

```powershell
docker compose down
# To also delete DB data volumes:
docker compose down -v
```

---

## Default Credentials (from seed data)

| Role | Email | Password |
|---|---|---|
| Admin | taha@gmail.com | taha123 |
| Admin | jad@gmail.com | jad123 |
| User | taha@gmail.com | taha123 |

> Passwords are bcrypt-hashed in the seed data. These are the plain-text originals from the monolith.

---

## Environment Variables Reference

| Variable | Default | Description |
|---|---|---|
| `JWT_SECRET` | `bookstore-cloud-dev-jwt-secret-change-me` | HS256 JWT signing secret |
| `DB_USER` | `bookstore` | MariaDB username (Docker) |
| `DB_PASS` | `bookstore_pass` | MariaDB password (Docker) |
| `DB_ROOT_PASSWORD` | `root_pass` | MariaDB root password (Docker) |
| `PAYMENT_MODE` | `mock` | `mock` or `stripe` |
| `STRIPE_SECRET_KEY` | _(empty)_ | Required only if `PAYMENT_MODE=stripe` |
| `MAIL_MODE` | `log` | `log` (print to stderr) or `smtp` |
| `SMTP_HOST/PORT/USER/PASS` | — | Required only if `MAIL_MODE=smtp` |
| `WEB_PORT` | `8000` | Host port for web-ui in Docker |

---

## Notes

- The monolith at `c:\xampp\htdocs\bookstore\bookstore\` is **completely unchanged**
- `order-service` and `notification-service` fall back to the monolith's `vendor/autoload.php` for local testing (no `composer install` needed locally)
- For Docker, `composer install` runs inside the Dockerfile build
- Product images and books are served from `shared/` as bind mounts in Docker
- Admin passwords in seed data are from the original monolith; rotate them before any real deployment
