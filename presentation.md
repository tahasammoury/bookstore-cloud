# IN401 — Lab 2: Microservices
## From Monolithic App to Cloud-Native Deployment on AWS EC2

> **How to use this document:**
> Every section shows the command(s) to run, what each one means, and a `📸 Screenshot hint` telling you exactly what to capture.

---

## Slide 1 — The Starting Point: Monolith on XAMPP

**Context:** We started with a working PHP bookstore running on XAMPP (Windows, Apache + MariaDB). All features lived in one codebase and shared one database.

**Show the monolith running locally:**
```
http://127.0.0.1/bookstore/bookstore/
```
> Opens the original bookstore in your browser using XAMPP Apache.

```
http://127.0.0.1/bookstore/bookstore/admin-panel/admins/login-admins.php
```
> Opens the monolith admin panel.

📸 **Screenshot:** Browser showing the monolith homepage + XAMPP Control Panel with Apache and MySQL both green.

---

## Slide 2 — Monolith Database: One Big Schema

**Context:** The monolith used a single `bookstore` database with 7 tables all tightly coupled together.

**Command to show the database:**
```sql
-- Open phpMyAdmin at http://127.0.0.1/phpmyadmin
-- Click the bookstore database → show all tables
SHOW TABLES;
```
> Shows all 7 tables: `users`, `admins`, `categories`, `products`, `cart`, `wishlist`, `orders` — all in one place.

📸 **Screenshot:** phpMyAdmin left panel showing `bookstore` database with all 7 tables expanded.

---

## Slide 3 — The Problem with Monoliths

**Context:** Explain why we need to transform.

| Problem | Impact |
|---|---|
| One codebase | A bug in payment breaks login too |
| One database | Can't scale products independently of users |
| One server | Upgrading PHP affects everything |
| No isolation | All features deploy together |

📸 **Screenshot:** Show the monolith folder structure in VS Code/file explorer — everything in one flat folder.

---

## Slide 4 — The Architecture Decision

**Context:** We split the app into 5 microservices + 1 web UI, each owning its data.

```
Browser
  │
  ▼
web-ui  (:8000)  ← only public port
  │
  ├──► user-service      (:8001) ── user_db       [users, admins]
  ├──► catalog-service   (:8002) ── catalog_db    [categories, products]
  ├──► cart-service      (:8003) ── cart_db       [cart, wishlist]
  ├──► order-service     (:8004) ── order_db      [orders]
  └──► notification-svc  (:8005) ── (no database) [emails only]
```

**Rule:** No service reads from another service's database. They talk via HTTP + JWT.

📸 **Screenshot:** `bookstore-cloud/` folder structure in file explorer showing `services/`, `web-ui/`, `db/`, `shared/`.

---

## Slide 5 — Database Split: 4 SQL Schema Files

**Context:** We split the original `bookstore.sql` into 4 schema files, one per service.

**Files created:**
```
bookstore-cloud/db/
├── 01_user_db.sql     ← creates user_db    (users + admins tables)
├── 02_catalog_db.sql  ← creates catalog_db (categories + products tables)
├── 03_cart_db.sql     ← creates cart_db    (cart + wishlist tables)
└── 04_order_db.sql    ← creates order_db   (orders table)
```

**Command to import them locally (XAMPP):**
```powershell
cd c:\xampp\htdocs\bookstore\bookstore-cloud
.\start-local.ps1
```
> `start-local.ps1` is our PowerShell script that automatically imports all 4 SQL files into XAMPP MariaDB using `mysql -u root < db/01_user_db.sql` for each file.

**Or import manually one by one:**
```powershell
"C:\xampp\mysql\bin\mysql.exe" -u root < db\01_user_db.sql
"C:\xampp\mysql\bin\mysql.exe" -u root < db\02_catalog_db.sql
"C:\xampp\mysql\bin\mysql.exe" -u root < db\03_cart_db.sql
"C:\xampp\mysql\bin\mysql.exe" -u root < db\04_order_db.sql
```
> Each command creates the database and its tables. `-u root` means connect as the root MySQL user. `<` feeds the SQL file as input.

📸 **Screenshot:** phpMyAdmin showing 4 separate databases: `user_db`, `catalog_db`, `cart_db`, `order_db`.

---

## Slide 6 — Local Testing Without Docker

**Context:** Before containerizing, we tested every service using PHP's built-in HTTP server on XAMPP. No Docker needed at this stage.

**Command:**
```powershell
cd c:\xampp\htdocs\bookstore\bookstore-cloud
.\start-local.ps1
```
> This PowerShell script:
> 1. Imports all 4 SQL schemas into XAMPP MariaDB
> 2. Starts `user-service` on port `8001`
> 3. Starts `catalog-service` on port `8002`
> 4. Starts `cart-service` on port `8003`
> 5. Starts `order-service` on port `8004`
> 6. Starts `notification-service` on port `8005`
> 7. Starts `web-ui` on port `8000`

```powershell
.\stop-local.ps1
```
> Reads the saved process IDs and kills all 6 PHP servers cleanly.

📸 **Screenshot:** PowerShell terminal after running `start-local.ps1` — showing all 6 services started with their PIDs and ports. Then browser at `http://127.0.0.1:8000` showing the microservice bookstore.

---

## Slide 7 — Testing the Full User Flow (Local)

**Context:** Verify every feature works before moving to Docker.

**URLs to test:**
```
http://127.0.0.1:8000                              ← Homepage (books listing)
http://127.0.0.1:8000/auth/register.php            ← Register new user
http://127.0.0.1:8000/auth/login.php               ← Login
http://127.0.0.1:8000/shopping/single.php?id=1     ← Book detail + Add to cart
http://127.0.0.1:8000/shopping/cart.php            ← Cart
http://127.0.0.1:8000/shopping/checkout.php        ← Checkout form
http://127.0.0.1:8000/users/orders.php             ← Order history
http://127.0.0.1:8000/admin-panel                  ← Admin dashboard
```

**Health check each service (optional, in browser or curl):**
```
http://127.0.0.1:8001/health   ← user-service
http://127.0.0.1:8002/health   ← catalog-service
http://127.0.0.1:8003/health   ← cart-service
http://127.0.0.1:8004/health   ← order-service
http://127.0.0.1:8005/health   ← notification-service
```
> Each returns `{"status":"ok"}` if the service and its database are reachable.

📸 **Screenshot:** Browser showing the checkout success page after a mock order, then the admin dashboard showing stats.

---

## Slide 8 — Containerization: Writing Dockerfiles

**Context:** Each service has a `Dockerfile` that packages it into a self-contained image.

**Example — user-service Dockerfile:**
```dockerfile
FROM php:8.2-apache
# FROM: start from the official PHP 8.2 + Apache base image (pulled from Docker Hub)

RUN docker-php-ext-install pdo pdo_mysql \
 && a2enmod rewrite \
 && echo "ServerName localhost" >> /etc/apache2/apache2.conf
# RUN: install PHP extensions (pdo_mysql = MySQL database driver)
# a2enmod rewrite = enable Apache URL rewriting (needed for clean URLs)

WORKDIR /var/www/html
# WORKDIR: set the working directory inside the container

COPY . .
# COPY: copy all PHP files from our service folder into the container

EXPOSE 80
# EXPOSE: declare that this container listens on port 80
```

**Example — order-service Dockerfile (with Composer):**
```dockerfile
FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends unzip \
 && docker-php-ext-install pdo pdo_mysql \
 && a2enmod rewrite
# apt-get install unzip: needed by Composer to extract packages

WORKDIR /var/www/html
COPY . .

RUN if [ -f composer.json ]; then \
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer && \
    composer install --no-dev --no-interaction --prefer-dist ; \
fi
# RUN: download and install Composer (PHP package manager),
# then install dependencies from composer.json (Stripe SDK, PHPMailer)
# --no-dev: skip development-only packages
# --prefer-dist: download zip archives (faster than git clone)

EXPOSE 80
```

📸 **Screenshot:** VS Code showing `services/user-service/Dockerfile` open. Also show `services/order-service/Dockerfile`.

---

## Slide 9 — Docker Compose: Orchestrating the Stack

**Context:** `docker-compose.yml` describes all 10 containers (4 databases + 5 services + 1 web-ui), their networks, volumes, and environment variables.

**Key sections explained:**

```yaml
user-db:
  image: mariadb:11
  # image: use the official MariaDB 11 image from Docker Hub (no Dockerfile needed)
  environment:
    MYSQL_DATABASE: user_db          # create this database automatically on first start
    MYSQL_USER: ${DB_USER}           # create this user (value comes from .env)
    MYSQL_PASSWORD: ${DB_PASS}       # user password (from .env)
    MYSQL_ROOT_PASSWORD: ${DB_ROOT_PASSWORD}  # root password (from .env)
  volumes:
    - user_db_data:/var/lib/mysql
    # named volume: database files persist between container restarts
    - ./db/01_user_db.sql:/docker-entrypoint-initdb.d/01_user_db.sql:ro
    # :ro = read-only. MariaDB auto-runs any .sql file placed in initdb.d/ on first start
  healthcheck:
    test: ["CMD", "healthcheck.sh", "--connect", "--innodb_initialized"]
    # healthcheck: Docker waits until MariaDB is fully ready before starting user-service
```

```yaml
user-service:
  build: ./services/user-service
  # build: build the Docker image from the Dockerfile in this folder
  image: ${DOCKER_USER}/bookstore-user-service:${IMAGE_TAG}
  # image: tag the built image with our Docker Hub username for publishing
  environment:
    DB_HOST: user-db     # hostname = the Docker Compose service name
    DB_NAME: user_db
    DB_USER: ${DB_USER}
    DB_PASS: ${DB_PASS}
    JWT_SECRET: ${JWT_SECRET}
  depends_on:
    user-db:
      condition: service_healthy  # wait until user-db passes its healthcheck
```

```yaml
web-ui:
  ports:
    - "${WEB_PORT:-8000}:80"
  # ports: map host port 8000 to container port 80
  # This is the ONLY service with a published port — all others are internal only
```

```yaml
networks:
  bookstore_net:
    driver: bridge
# All containers share this private internal network.
# Services can reach each other by name (e.g. http://cart-service)
# but they are NOT reachable from outside Docker.
```

📸 **Screenshot:** VS Code showing `docker-compose.yml` with the services and networks visible.

---

## Slide 10 — Building Docker Images

**Context:** Before pushing to Docker Hub, we build all 6 images locally.

**Command:**
```powershell
cd c:\xampp\htdocs\bookstore\bookstore-cloud
docker compose build
```
> `docker compose build`: reads `docker-compose.yml`, finds every service with a `build:` key, and builds a Docker image for each one.
> Uses the `Dockerfile` in each service's folder.
> Result: 6 images stored in your local Docker image cache.

**Verify the images were built:**
```powershell
docker images
```
> `docker images`: lists all locally stored Docker images with their name, tag, size, and creation time.

📸 **Screenshot:** Terminal showing `docker images` output with all 6 `taha3133/bookstore-*:1.0` images listed.

---

## Slide 11 — Running with Docker Compose (Local Docker Test)

**Context:** Verify the full stack works inside Docker before publishing.

**Command:**
```powershell
cd c:\xampp\htdocs\bookstore\bookstore-cloud
docker compose up --build
```
> `docker compose up`: creates and starts all containers defined in `docker-compose.yml`.
> `--build`: rebuild images from source before starting (picks up any code changes).
> Runs in foreground — you see logs from all 10 containers in real time.

**To run in background (detached mode):**
```powershell
docker compose up -d
```
> `-d`: detached mode — runs all containers in the background, returns you to the prompt.

**Check all containers are running:**
```powershell
docker compose ps
```
> Shows each container, its status (`running` / `healthy` / `exited`), and published ports.

**Stop the stack:**
```powershell
docker compose down
```
> Stops and removes all containers and the internal network.
> Does NOT delete images or database volumes.

📸 **Screenshot:** Terminal showing `docker compose ps` with all 10 containers in `running` or `healthy` state. Then browser at `http://localhost:8000`.

---

## Slide 12 — Publishing Images to Docker Hub

**Context:** Docker Hub is a public image registry. We push our 6 built images there so any machine can pull them without building from source.

**Step 1 — Login:**
```powershell
docker login
```
> Opens a browser or prompts for Docker Hub username + password/token.
> After login, Docker stores credentials locally.

**Step 2 — Build with Docker Hub tags:**
```powershell
docker compose build
```
> With `DOCKER_USER=taha3133` in `.env`, images are tagged as `taha3133/bookstore-*:1.0`.

**Step 3 — Push all 6 images:**
```powershell
docker compose push
```
> `docker compose push`: uploads every service image to Docker Hub.
> MariaDB containers are skipped (they use the official `mariadb:11` image, not ours).

**Verify — pull an image without building (anyone can do this):**
```powershell
docker pull taha3133/bookstore-web-ui:1.0
```
> `docker pull`: downloads a specific image from Docker Hub to local cache.
> Since our repositories are public, no login required to pull.

📸 **Screenshot:** Docker Hub dashboard at `hub.docker.com` showing all 6 `taha3133/bookstore-*` repositories with "less than a minute ago" push time.

---

## Slide 13 — Source Control: GitHub

**Context:** We put the full project (source code + config files) on GitHub so it can be cloned on any machine for deployment.

**Initialize and commit:**
```powershell
cd c:\xampp\htdocs\bookstore\bookstore-cloud
git init -b main
# git init: create a new local git repository
# -b main: set the default branch name to "main"

git add .
# git add .: stage ALL files for commit (respects .gitignore)

git commit -m "Initial bookstore microservices architecture"
# git commit: save a snapshot of all staged files with a message
# -m: inline commit message
```

**Connect to GitHub and push:**
```powershell
git remote add origin https://github.com/tahasammoury/bookstore-cloud.git
# git remote add origin: tell git where the remote repository lives
# origin: the conventional name for the main remote

git push -u origin main
# git push: upload commits to GitHub
# -u origin main: set "origin main" as the default upstream for future pushes
```

**What is tracked vs ignored:**
```
# .gitignore says:
.env              ← NEVER committed (contains passwords)
.local-pids       ← local dev runtime file
vendor/           ← Composer packages (too large, re-installed on deploy)
```

📸 **Screenshot:** GitHub repository page `tahasammoury/bookstore-cloud` showing the file tree with `docker-compose.yml`, `db/`, `services/`, `web-ui/`.

---

## Slide 14 — Cross-Platform Test: Kali Linux VM

**Context:** Before going to AWS, we proved the app is truly portable by deploying it on a Kali Linux virtual machine — with **no source code compilation**, just pulling the pre-built images from Docker Hub.

**Step 1 — Install Docker & Git on Kali:**
```bash
sudo apt update && sudo apt install -y docker.io docker-compose-v2 git
sudo systemctl enable --now docker
sudo usermod -aG docker $USER
newgrp docker
```
> Same install steps as EC2 — proves Docker makes deployments identical across Linux distros.

**Step 2 — Clone the project from GitHub:**
```bash
git clone https://github.com/tahasammoury/bookstore-cloud.git
cd bookstore-cloud
```
> `git clone`: downloads the full project (source code + config) from GitHub.
> No need to copy files manually — the repo has everything needed to run.

**Step 3 — Create the environment file:**
```bash
cp .env.example .env
```
> `.env.example` ships with safe defaults and `DOCKER_USER=taha3133`.
> Secrets (passwords, JWT key) are set here — never committed to git.

**Step 4 — Pull images from Docker Hub (no build needed):**
```bash
docker compose pull
```
> `docker compose pull`: downloads all 6 `taha3133/bookstore-*:1.0` images from Docker Hub directly.
> Since images are already built and published, Kali doesn't need PHP, Composer, or any build tools.
> Also pulls `mariadb:11` (the official database image).

**Step 5 — Start the full stack:**
```bash
docker compose up -d --no-build
```
> `docker compose up -d`: starts all 10 containers in the background.
> `--no-build`: explicitly skip building from source — use the pulled images only.
> MariaDB containers auto-import the SQL schemas from `db/*.sql` on first start.

**Step 6 — Verify everything is healthy:**
```bash
docker compose ps
```
> Shows all 10 containers with status `running` or `healthy`.

**Access the app from the Kali browser:**
```
http://localhost:8000
```
> The full bookstore is live — same as on Windows — running purely from Docker Hub images.

**Key takeaway:** The app ran identically on:
- ✅ Windows (XAMPP local)
- ✅ Windows (Docker Desktop)
- ✅ Kali Linux VM (Docker, images from Hub)
- ✅ AWS EC2 Ubuntu (Docker, images from Hub)

📸 **Screenshot:** Kali Linux terminal showing `docker compose pull` downloading images, then `docker compose ps` with all 10 containers healthy. Then Firefox on Kali at `http://localhost:8000` showing the bookstore.

---

## Slide 15 — AWS EC2: Launching the Instance



**Context:** EC2 (Elastic Compute Cloud) is AWS's virtual machine service. We deploy our stack on a Linux VM in the cloud.

**Launch settings used:**
- **AMI:** Ubuntu Server 24.04 LTS *(free, stable, widely supported)*
- **Instance type:** `t3.small` (2 vCPU, 2 GB RAM) *(enough for 10 containers)*
- **Key pair:** `.pem` file downloaded for SSH access
- **Security Group inbound rules:**

| Type | Port | Source | Why |
|---|---|---|---|
| SSH | 22 | My IP | Remote terminal access |
| Custom TCP | 8000 | 0.0.0.0/0 | Public access to the bookstore |

📸 **Screenshot:** AWS Console → EC2 Instances page showing the instance `running` with its Public IPv4. Also show Security Group inbound rules.

---

## Slide 16 — AWS EC2: Installing Docker

**Context:** A fresh Ubuntu EC2 has no Docker. We install it once after SSH-ing in.

**Connect via SSH (from Windows PowerShell):**
```powershell
ssh -i C:\path\to\your-key.pem ubuntu@<EC2_PUBLIC_IP>
```
> `ssh`: Secure Shell — opens an encrypted terminal session to the remote VM.
> `-i`: specify the private key file for authentication.
> `ubuntu@<IP>`: the default username for Ubuntu AMIs.

**Install Docker and Git:**
```bash
sudo apt update
```
> `apt update`: refresh the package list from Ubuntu's servers.

```bash
sudo apt install -y docker.io docker-compose-v2 git
```
> `apt install`: install software packages.
> `docker.io`: the Docker engine.
> `docker-compose-v2`: the `docker compose` plugin.
> `git`: for cloning our repository.
> `-y`: auto-confirm all prompts.

```bash
sudo systemctl enable --now docker
```
> `systemctl enable`: configure Docker to start automatically on VM reboot.
> `--now`: also start it immediately.

```bash
sudo usermod -aG docker ubuntu
newgrp docker
```
> `usermod -aG docker ubuntu`: add the `ubuntu` user to the `docker` group so we don't need `sudo` for every docker command.
> `newgrp docker`: apply the group change to the current session.

📸 **Screenshot:** Terminal showing `docker --version` and `docker compose version` both returning version numbers after installation.

---

## Slide 17 — AWS EC2: Deploying the App

**Context:** Clone from GitHub, configure `.env`, pull images from Docker Hub, start everything.

**Step 1 — Clone the repository:**
```bash
git clone https://github.com/tahasammoury/bookstore-cloud.git
```
> `git clone`: download the full project from GitHub to the EC2 VM.
> Creates a `bookstore-cloud/` folder with all files.

```bash
cd bookstore-cloud
```
> Navigate into the project folder.

**Step 2 — Configure environment variables:**
```bash
cp .env.example .env
```
> `cp`: copy the template file to `.env`.
> `.env.example` has all variable names with safe defaults (already has `DOCKER_USER=taha3133`).

```bash
nano .env
```
> `nano`: simple text editor. Change `JWT_SECRET`, `DB_PASS`, and `DB_ROOT_PASSWORD` to strong values for production.
> Press `Ctrl+X` → `Y` → `Enter` to save.

**Step 3 — Set shared folder permissions:**
```bash
chmod -R 777 shared/
```
> `chmod -R 777`: give read+write+execute to all users recursively on `shared/`.
> Needed so the `catalog-service` Apache process (`www-data`) can write uploaded images and books.

**Step 4 — Pull images from Docker Hub:**
```bash
docker compose pull
```
> `docker compose pull`: download all 6 `taha3133/bookstore-*:1.0` images from Docker Hub.
> MariaDB 11 is also downloaded here.
> No build from source needed — we use the pre-built images.

**Step 5 — Start the full stack:**
```bash
docker compose up -d --no-build
```
> `docker compose up`: create and start all 10 containers.
> `-d`: detached (background) — terminal is free after start.
> `--no-build`: skip building from source, use the pulled images.

**Verify everything is running:**
```bash
docker compose ps
```
> Shows all containers, their status, and port mappings.
> All should show `running` or `healthy`.

📸 **Screenshot:** EC2 terminal showing `docker compose ps` with all 10 containers healthy. Then browser (from your Windows PC) at `http://<EC2_IP>:8000` showing the live bookstore.

---

## Slide 18 — Full Deployment Pipeline Summary

```
1. MONOLITH (XAMPP)
   └── PHP + 1 database (bookstore.sql)

2. SPLIT INTO MICROSERVICES
   └── 5 services + web-ui
   └── 4 separate SQL schemas

3. LOCAL TEST (PHP built-in server)
   └── .\start-local.ps1
   └── http://127.0.0.1:8000

4. CONTAINERIZE
   └── Dockerfile per service
   └── docker compose up --build

5. LOCAL DOCKER TEST
   └── docker compose ps
   └── http://localhost:8000

6. PUBLISH TO DOCKER HUB
   └── docker compose push
   └── taha3133/bookstore-*:1.0

7. PUSH TO GITHUB
   └── git push origin main
   └── github.com/tahasammoury/bookstore-cloud

8. KALI LINUX VM TEST
   └── git clone → cp .env.example .env
   └── docker compose pull   (no build!)
   └── docker compose up -d --no-build
   └── http://localhost:8000  ✅ LIVE (Kali)

9. DEPLOY ON AWS EC2 (Ubuntu)
   └── git clone → cp .env.example .env
   └── docker compose pull
   └── docker compose up -d --no-build
   └── http://<EC2_IP>:8000  ✅ LIVE (Cloud)
```

---

## Slide 19 — Commands Quick Reference

| Command | Where | What it does |
|---|---|---|
| `.\start-local.ps1` | Windows / bookstore-cloud | Start all 6 services locally (no Docker) |
| `.\stop-local.ps1` | Windows / bookstore-cloud | Stop all local services |
| `docker compose build` | Windows / bookstore-cloud | Build all 6 Docker images from Dockerfiles |
| `docker compose up` | Windows / bookstore-cloud | Start all 10 containers (foreground) |
| `docker compose up -d` | Windows or EC2 | Start all 10 containers (background) |
| `docker compose ps` | Windows or EC2 | List container status |
| `docker compose down` | Windows or EC2 | Stop and remove containers |
| `docker compose stop` | Windows or EC2 | Pause containers (keep them, keep images) |
| `docker compose start` | Windows or EC2 | Resume paused containers |
| `docker images` | Anywhere | List local Docker images |
| `docker compose push` | Windows / bookstore-cloud | Push images to Docker Hub |
| `docker compose pull` | EC2 / any machine | Pull images from Docker Hub |
| `git init -b main` | Windows / bookstore-cloud | Initialize a git repository |
| `git add .` | Windows / bookstore-cloud | Stage all files for commit |
| `git commit -m "..."` | Windows / bookstore-cloud | Save a commit snapshot |
| `git remote add origin <url>` | Windows / bookstore-cloud | Link to GitHub repository |
| `git push -u origin main` | Windows / bookstore-cloud | Upload to GitHub |
| `git clone <url>` | EC2 | Download project from GitHub |
| `cp .env.example .env` | EC2 | Create environment config from template |
| `chmod -R 777 shared/` | EC2 | Allow Apache to write uploaded files |
| `ssh -i key.pem ubuntu@<IP>` | Windows PowerShell | Connect to EC2 via SSH |
