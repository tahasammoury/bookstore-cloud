# 📚 Bookstore Cloud — Microservices E-Commerce Platform

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-11-003545?logo=mariadb&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Auth](https://img.shields.io/badge/Auth-JWT%20HS256-000000?logo=jsonwebtokens&logoColor=white)
![Payments](https://img.shields.io/badge/Payments-Stripe%20%2F%20Mock-635BFF?logo=stripe&logoColor=white)

A cloud-ready online bookstore decomposed from a monolithic PHP/MySQL application into **5 independent REST microservices**, **4 isolated MariaDB databases**, and a **server-rendered Web UI**, orchestrated end-to-end with **Docker Compose**.

---

## Architecture

Each business domain owns its own service container and dedicated database (Database-per-Service pattern). The Web UI communicates with backend services over an internal Docker bridge network (`bookstore_net`), proxying browser AJAX calls server-side to avoid CORS issues.

```mermaid
flowchart TB
    Browser["Browser (User & Admin)"] -->|HTTP :8000| WebUI["web-ui (PHP 8.2 / Apache)"]

    WebUI -->|REST + JWT| UserSvc["user-service :8001"]
    WebUI -->|REST + JWT| CatalogSvc["catalog-service :8002"]
    WebUI -->|REST + JWT| CartSvc["cart-service :8003"]
    WebUI -->|REST + JWT| OrderSvc["order-service :8004"]
    WebUI -->|REST| NotifySvc["notification-service :8005"]

    OrderSvc --> CatalogSvc
    OrderSvc --> CartSvc
    OrderSvc --> NotifySvc

    UserSvc --> UserDB[("user_db\nMariaDB 11")]
    CatalogSvc --> CatalogDB[("catalog_db\nMariaDB 11")]
    CartSvc --> CartDB[("cart_db\nMariaDB 11")]
    OrderSvc --> OrderDB[("order_db\nMariaDB 11")]
```

### Services Overview

| Component | Port (Local) | Database | Responsibilities |
| :--- | :---: | :---: | :--- |
| **web-ui** | `8000` | Session only | Storefront pages, Admin Panel, server-side AJAX proxy (`/api/cart.php`), PDF book downloads |
| **user-service** | `8001` | `user_db` | User registration & login, admin login, HS256 JWT issuance, admin accounts & stats |
| **catalog-service** | `8002` | `catalog_db` | Books & categories CRUD, search/filtering, multipart image & PDF uploads, catalog stats |
| **cart-service** | `8003` | `cart_db` | Shopping cart CRUD and user wishlist management |
| **order-service** | `8004` | `order_db` | Synchronous checkout orchestration, Stripe or mock payment processing, order history & stats |
| **notification-service** | `8005` | Stateless | Contact form and order confirmation emails via PHPMailer (`smtp`) or structured logging (`log`) |

---

## Features

### Customer Storefront
- Browse catalog by category, search books, and view product details
- User registration, login, and JWT-backed session authentication
- Persistent shopping cart (add, update quantity, remove, clear) and wishlist
- End-to-end checkout with **mock payment mode** (zero external keys needed) or **Stripe SDK**
- Order history and digital PDF book downloads after purchase
- Contact form routed through `notification-service`

### Admin Dashboard
- Role-protected admin panel at `/admin-panel`
- Manage products (create with cover image & PDF upload, toggle active status, delete)
- Manage categories (create, update, delete)
- View order statistics and manage administrator accounts

### Cloud & Engineering Highlights
- **Database-per-service isolation** with automated SQL schema & seed initialization
- **Healthchecks** on all MariaDB instances and `/health` endpoints across all 5 services
- **Zero hardcoded secrets** — configuration driven entirely via `.env`
- **Dual runtime modes** — run containerized with Docker Compose or locally on Windows/XAMPP without Docker

---

## Project Structure

```text
bookstore-cloud/
├── .env.example                 # Environment variables template
├── docker-compose.yml           # Full 10-container stack (4 DBs + 5 services + web-ui)
├── start-local.ps1              # Start all services locally on Windows (XAMPP, no Docker)
├── stop-local.ps1               # Stop all local PHP service processes
├── PLAN.md                      # Microservices decomposition & architecture notes
├── db/
│   ├── 01_user_db.sql           # user_db schema + seed users/admins
│   ├── 02_catalog_db.sql        # catalog_db schema + seed categories/products
│   ├── 03_cart_db.sql           # cart_db schema
│   └── 04_order_db.sql          # order_db schema
├── shared/
│   ├── images/                  # Product & category images (bind-mounted)
│   └── books/                   # Downloadable book PDFs (bind-mounted)
├── services/
│   ├── user-service/            # Dockerfile, index.php, src/bootstrap.php
│   ├── catalog-service/         # Dockerfile, index.php, src/bootstrap.php
│   ├── cart-service/            # Dockerfile, index.php, src/bootstrap.php
│   ├── order-service/           # + composer.json (stripe/stripe-php)
│   └── notification-service/    # + composer.json (phpmailer/phpmailer)
└── web-ui/                      # Storefront, admin-panel, api_client.php, Dockerfile
```

---

## Getting Started

### Option 1: Docker Compose (Recommended)

**Prerequisites:** [Docker Desktop](https://www.docker.com/products/docker-desktop/) (with Docker Compose v2).

1. **Clone the repository**
   ```bash
   git clone https://github.com/tahasammoury/bookstore-cloud.git
   cd bookstore-cloud
   ```

2. **Create your environment file**
   ```bash
   cp .env.example .env
   ```
   *(Default values work out of the box with `PAYMENT_MODE=mock` and `MAIL_MODE=log`.)*

3. **Build and start the stack**
   ```bash
   docker compose up --build
   ```
   The first run pulls MariaDB 11, builds the 6 PHP 8.2 images, installs Composer dependencies, and initializes all 4 databases.

4. **Open the application**
   - **Storefront:** http://localhost:8000
   - **Admin Panel:** http://localhost:8000/admin-panel

5. **Stop the stack**
   ```bash
   docker compose down
   # To also remove persisted database volumes:
   docker compose down -v
   ```

---

### Option 2: Local Development on Windows (No Docker)

**Prerequisites:** [XAMPP](https://www.apachefriends.org/) installed at `C:\xampp` with the **MySQL/MariaDB** service running.

1. **Clone the repository and create `.env`**
   ```powershell
   git clone https://github.com/tahasammoury/bookstore-cloud.git
   cd bookstore-cloud
   Copy-Item .env.example .env
   ```

2. **Start all services**
   ```powershell
   .\start-local.ps1
   ```
   This imports all 4 SQL schemas into XAMPP MariaDB and launches PHP built-in servers on ports `8000`–`8005`.

3. **Open the application**
   - **Storefront:** http://127.0.0.1:8000
   - **Admin Panel:** http://127.0.0.1:8000/admin-panel

4. **Stop all services**
   ```powershell
   .\stop-local.ps1
   ```

---

## Default Demo Credentials

The database seed scripts (`db/01_user_db.sql`) include sample accounts for quick testing:

| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `taha@gmail.com` | `taha123` |
| **Admin** | `jad@gmail.com` | `jad123` |
| **Customer** | `taha@gmail.com` | `taha123` |

> **Security note:** Replace `JWT_SECRET`, database passwords, and seeded credentials before deploying outside local development.

---

## Environment Variables

| Variable | Default | Description |
| :--- | :--- | :--- |
| `JWT_SECRET` | `bookstore-cloud-dev-jwt-secret-change-me` | Shared HS256 JWT signing secret |
| `DB_USER` | `bookstore` | MariaDB user (Docker Compose) |
| `DB_PASS` | `bookstore_pass` | MariaDB password (Docker Compose) |
| `DB_ROOT_PASSWORD` | `root_pass` | MariaDB root password (Docker Compose) |
| `WEB_PORT` | `8000` | Host port exposed for `web-ui` |
| `PAYMENT_MODE` | `mock` | `mock` (offline testing) or `stripe` |
| `STRIPE_SECRET_KEY` | *(empty)* | Stripe secret key (`sk_test_...`) when `PAYMENT_MODE=stripe` |
| `MAIL_MODE` | `log` | `log` (writes to service logs) or `smtp` |
| `SMTP_HOST` / `SMTP_PORT` | `smtp.gmail.com` / `587` | SMTP server settings when `MAIL_MODE=smtp` |
| `SMTP_USER` / `SMTP_PASS` | *(empty)* | SMTP credentials when `MAIL_MODE=smtp` |
| `DOCKER_USER` / `IMAGE_TAG` | `taha3133` / `1.0` | Docker image namespace and tag |

---

## REST API Reference

<details>
<summary><strong>user-service</strong> (:8001)</summary>

| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/health` | Public | Service health check |
| `POST` | `/auth/register` | Public | Register a new customer |
| `POST` | `/auth/login` | Public | Authenticate customer and issue JWT |
| `POST` | `/auth/logout` | Public | Client-side logout acknowledgment |
| `POST` | `/admin/login` | Public | Authenticate admin and issue JWT |
| `GET` | `/me` | User JWT | Fetch current user profile |
| `GET` | `/admins` | Admin JWT | List all administrators |
| `POST` | `/admins` | Admin JWT | Create a new administrator |
| `GET` | `/admins/stats` | Admin JWT | User & admin count metrics |

</details>

<details>
<summary><strong>catalog-service</strong> (:8002)</summary>

| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/health` | Public | Service health check |
| `GET` | `/products` | Public | List/search products |
| `GET` | `/products/{id}` | Public | Get product details |
| `POST` | `/products` | Admin JWT | Create product (multipart image & PDF) |
| `PATCH` | `/products/{id}/status` | Admin JWT | Toggle product active status |
| `DELETE` | `/products/{id}` | Admin JWT | Delete product |
| `GET` | `/categories` | Public | List categories |
| `GET` | `/categories/{id}` | Public | Get category and its products |
| `POST` | `/categories` | Admin JWT | Create category (multipart image) |
| `PUT` | `/categories/{id}` | Admin JWT | Update category |
| `DELETE` | `/categories/{id}` | Admin JWT | Delete category |
| `GET` | `/stats` | Admin JWT | Product & category counts |

</details>

<details>
<summary><strong>cart-service</strong> (:8003)</summary>

| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/health` | Public | Service health check |
| `GET` | `/cart` | User JWT | Get current user's cart items |
| `GET` | `/cart/check/{pro_id}` | User JWT | Check if product is in cart |
| `POST` | `/cart` | User JWT | Add product to cart |
| `PUT` | `/cart/{pro_id}` | User JWT | Update item quantity |
| `DELETE` | `/cart/{pro_id}` | User JWT | Remove item from cart |
| `DELETE` | `/cart` | User JWT | Clear entire cart |
| `GET` | `/wishlist` | User JWT | Get user wishlist |
| `GET` | `/wishlist/check/{pro_id}` | User JWT | Check if product is in wishlist |
| `POST` | `/wishlist` | User JWT | Add item to wishlist |
| `DELETE` | `/wishlist/{id}` | User JWT | Remove item from wishlist |

</details>

<details>
<summary><strong>order-service</strong> (:8004)</summary>

| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/health` | Public | Service health check |
| `POST` | `/orders/checkout` | User JWT | Execute checkout, payment, cart clear & email |
| `GET` | `/orders` | User JWT | List authenticated user's orders |
| `GET` | `/admin/orders/stats` | Admin JWT | Aggregated order statistics |

</details>

<details>
<summary><strong>notification-service</strong> (:8005)</summary>

| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/health` | Public | Service health check |
| `POST` | `/notify/contact` | Public | Send contact form inquiry |
| `POST` | `/notify/order` | Public | Send order confirmation email |

</details>
