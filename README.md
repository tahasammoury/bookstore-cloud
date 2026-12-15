# 📚 Bookstore Cloud — Microservices E-Commerce Platform

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-11-003545?logo=mariadb&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Docker Hub](https://img.shields.io/badge/Docker%20Hub-taha3133-2496ED?logo=docker&logoColor=white)
![AWS EC2](https://img.shields.io/badge/Deployed%20on-AWS%20EC2-FF9900?logo=amazonec2&logoColor=white)
![Auth](https://img.shields.io/badge/Auth-JWT%20HS256-000000?logo=jsonwebtokens&logoColor=white)
![Payments](https://img.shields.io/badge/Payments-Stripe%20%2F%20Mock-635BFF?logo=stripe&logoColor=white)

A cloud-native online bookstore decomposed from a monolithic PHP/MySQL application into **5 independent REST microservices**, **4 isolated MariaDB databases**, and a **server-rendered Web UI** — containerized with **Docker Compose**, published to **Docker Hub** (`taha3133/bookstore-*:1.0`), verified cross-platform on **Windows & Kali Linux**, and deployed live on **AWS EC2**.

> 📑 **Full Slide Deck:** View or download the complete 22-page presentation in [`docs/Bookstore-Cloud-Presentation.pdf`](docs/Bookstore-Cloud-Presentation.pdf).

![Bookstore Cloud Live Storefront on AWS EC2](docs/images/01-storefront-live.png)

---

## Architecture

Each business domain owns its own service container and dedicated database (**Database-per-Service** pattern). Only `web-ui` publishes an external port (`8000`); all 5 backend services and 4 MariaDB databases communicate privately over the `bookstore_net` bridge network.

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

| Component | Port (Local) | Database | Docker Hub Image | Responsibilities |
| :--- | :---: | :---: | :--- | :--- |
| **web-ui** | `8000` | Session only | `taha3133/bookstore-web-ui:1.0` | Storefront pages, Admin Panel, server-side AJAX proxy (`/api/cart.php`), PDF book downloads |
| **user-service** | `8001` | `user_db` | `taha3133/bookstore-user-service:1.0` | User registration & login, admin login, HS256 JWT issuance, admin accounts & stats |
| **catalog-service** | `8002` | `catalog_db` | `taha3133/bookstore-catalog-service:1.0` | Books & categories CRUD, search/filtering, multipart image & PDF uploads, catalog stats |
| **cart-service** | `8003` | `cart_db` | `taha3133/bookstore-cart-service:1.0` | Shopping cart CRUD and user wishlist management |
| **order-service** | `8004` | `order_db` | `taha3133/bookstore-order-service:1.0` | Synchronous checkout orchestration, Stripe or mock payment processing, order history & stats |
| **notification-service** | `8005` | Stateless | `taha3133/bookstore-notification-service:1.0` | Contact form and order confirmation emails via PHPMailer (`smtp`) or structured logging (`log`) |

---

## Presentation & Deployment Walkthrough

A visual tour of the full migration pipeline from XAMPP monolith to cloud deployment on AWS EC2 (see the full deck in [`docs/Bookstore-Cloud-Presentation.pdf`](docs/Bookstore-Cloud-Presentation.pdf)):

| Stage | Preview |
| :--- | :---: |
| **1. Starting Point — Monolith & Admin Panel**<br>Single PHP codebase + 7-table schema on XAMPP | ![Monolith and Admin Login](docs/images/02-monolith-and-admin.png) |
| **2. Database Decomposition**<br>Split into 4 isolated SQL schemas (`user_db`, `catalog_db`, `cart_db`, `order_db`) | ![Database Split](docs/images/03-database-split.png) |
| **3. Docker Compose Stack Running**<br>All 10 containers started with MariaDB healthchecks | ![Docker Compose Running](docs/images/04-docker-compose-running.png) |
| **4. Published Images on Docker Hub**<br>All 6 service images pushed under `taha3133/bookstore-*:1.0` | ![Docker Hub Repositories](docs/images/05-docker-hub-images.png) |
| **5. Cross-Platform Verification (Kali Linux VM)**<br>Zero-build pull & run directly from Docker Hub | ![Kali Linux VM Deployment](docs/images/06-kali-linux-vm-test.png) |
| **6. AWS EC2 Deployment (`Ubuntu 24.04` / `t3.small`)**<br>Pulled & launched all 10 containers on AWS EC2 | ![AWS EC2 Deployment Terminal](docs/images/07-aws-ec2-deploy.png) |
| **7. AWS EC2 Instance Console**<br>Running `t3.small` instance serving port `8000` | ![AWS EC2 Instance Summary](docs/images/08-aws-ec2-console.png) |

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
- **Multi-environment portability** — verified identically on Windows (Docker & XAMPP), Kali Linux VM, and AWS EC2

---

## Project Structure

```text
bookstore-cloud/
├── .env.example                 # Environment variables template
├── docker-compose.yml           # Full 10-container stack (4 DBs + 5 services + web-ui)
├── start-local.ps1              # Start all services locally on Windows (XAMPP, no Docker)
├── stop-local.ps1               # Stop all local PHP service processes
├── PLAN.md                      # Microservices decomposition & architecture notes
├── docs/
│   ├── Bookstore-Cloud-Presentation.pdf  # Complete 22-page project presentation
│   └── images/                  # Deployment & architecture walkthrough screenshots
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

### Option 1: Quick Deploy from Docker Hub (Linux / AWS EC2 / No Build Needed)

**Prerequisites:** Docker Engine + Docker Compose v2 (`docker-compose-v2`).

```bash
git clone https://github.com/tahasammoury/bookstore-cloud.git
cd bookstore-cloud
cp .env.example .env

# On Linux/EC2, allow Apache (www-data) to write uploaded book covers & PDFs:
chmod -R 777 shared/

# Pull pre-built images from Docker Hub and start all 10 containers:
docker compose pull
docker compose up -d --no-build
docker compose ps
```

Open **http://localhost:8000** (or `http://<EC2_PUBLIC_IP>:8000` with inbound TCP port `8000` open in the AWS Security Group).

---

### Option 2: Build Locally with Docker Compose

**Prerequisites:** [Docker Desktop](https://www.docker.com/products/docker-desktop/) (with Docker Compose v2).

```bash
git clone https://github.com/tahasammoury/bookstore-cloud.git
cd bookstore-cloud
cp .env.example .env
docker compose up --build
```

- **Storefront:** http://localhost:8000
- **Admin Panel:** http://localhost:8000/admin-panel
- **Stop:** `docker compose down` (or `docker compose down -v` to also wipe database volumes)

---

### Option 3: Local Development on Windows (XAMPP, No Docker)

**Prerequisites:** [XAMPP](https://www.apachefriends.org/) installed at `C:\xampp` with the **MySQL/MariaDB** service running.

```powershell
git clone https://github.com/tahasammoury/bookstore-cloud.git
cd bookstore-cloud
Copy-Item .env.example .env
.\start-local.ps1
```

- **Storefront:** http://127.0.0.1:8000
- **Admin Panel:** http://127.0.0.1:8000/admin-panel
- **Stop all services:** `.\stop-local.ps1`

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
| `DOCKER_USER` / `IMAGE_TAG` | `taha3133` / `1.0` | Docker Hub namespace and image tag |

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
