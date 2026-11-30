"""
Bookstore Cloud Presentation Generator
Run: python make_pptx.py
Output: bookstore_presentation.pptx in the same folder

HOW TO ADD SCREENSHOTS LATER:
  Put screenshot files next to this script named:
    slide01.png, slide02.png, ... slide19.png
  Re-run the script — each image is placed automatically on its slide.
"""

import os
from pptx import Presentation
from pptx.util import Inches, Pt, Emu
from pptx.dml.color import RGBColor
from pptx.enum.text import PP_ALIGN

# ── Colours ──────────────────────────────────────────────────────────────────
BG_DARK    = RGBColor(0x0D, 0x1B, 0x2A)   # dark navy
ACCENT     = RGBColor(0x00, 0xB4, 0xD8)   # cyan accent
TEXT_WHITE = RGBColor(0xFF, 0xFF, 0xFF)
TEXT_LIGHT = RGBColor(0xCA, 0xE9, 0xFF)
CODE_BG    = RGBColor(0x1A, 0x2A, 0x3A)
CODE_FG    = RGBColor(0x7E, 0xFF, 0xC1)   # green mono

SLIDE_W = Inches(13.33)
SLIDE_H = Inches(7.5)

# Script directory — screenshots expected here
SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))
OUT_PATH   = os.path.join(SCRIPT_DIR, "bookstore_presentation.pptx")

# Screenshots: place slide01.png … slide19.png next to this script
# (i.e. in c:\xampp\htdocs\bookstore\bookstore-cloud\)


def prs():
    p = Presentation()
    p.slide_width  = SLIDE_W
    p.slide_height = SLIDE_H
    return p


def bg(slide, color=BG_DARK):
    """Fill slide background."""
    from pptx.oxml.ns import qn
    from lxml import etree
    bg_elem = slide.background
    fill    = bg_elem.fill
    fill.solid()
    fill.fore_color.rgb = color


def add_textbox(slide, text, left, top, width, height,
                font_size=18, bold=False, color=TEXT_WHITE,
                align=PP_ALIGN.LEFT, wrap=True):
    tb  = slide.shapes.add_textbox(left, top, width, height)
    tf  = tb.text_frame
    tf.word_wrap = wrap
    p   = tf.paragraphs[0]
    p.alignment = align
    run = p.add_run()
    run.text = text
    run.font.size  = Pt(font_size)
    run.font.bold  = bold
    run.font.color.rgb = color
    return tb


def add_code_box(slide, code, left, top, width, height, font_size=11):
    from pptx.util import Pt
    from pptx.oxml.ns import qn
    tb = slide.shapes.add_textbox(left, top, width, height)
    tf = tb.text_frame
    tf.word_wrap = False
    # Code background via shape fill
    sp = tb._element
    spPr = sp.find(qn('p:spPr'))
    if spPr is None:
        from lxml import etree
        spPr = etree.SubElement(sp, qn('p:spPr'))
    from lxml import etree
    solidFill = etree.SubElement(spPr, qn('a:solidFill'))
    srgbClr   = etree.SubElement(solidFill, qn('a:srgbClr'),
                                 val='{:02X}{:02X}{:02X}'.format(*CODE_BG))

    first = True
    for line in code.strip().split('\n'):
        if first:
            p = tf.paragraphs[0]
            first = False
        else:
            p = tf.add_paragraph()
        run = p.add_run()
        run.text = line if line else ' '
        run.font.size = Pt(font_size)
        run.font.color.rgb = CODE_FG
        run.font.name = 'Courier New'
    return tb


def add_screenshot_placeholder(slide, left, top, width, height, label="📸 Screenshot"):
    from lxml import etree
    from pptx.oxml.ns import qn
    tb = slide.shapes.add_textbox(left, top, width, height)
    tf = tb.text_frame
    tf.word_wrap = True
    p  = tf.paragraphs[0]
    p.alignment = PP_ALIGN.CENTER
    run = p.add_run()
    run.text = label
    run.font.size = Pt(14)
    run.font.color.rgb = RGBColor(0x88, 0xCC, 0xFF)
    run.font.italic = True
    # dashed border
    sp   = tb._element
    spPr = sp.find(qn('p:spPr'))
    if spPr is None:
        spPr = etree.SubElement(sp, qn('p:spPr'))
    ln = etree.SubElement(spPr, qn('a:ln'), w='12700')
    solidFill = etree.SubElement(ln, qn('a:solidFill'))
    etree.SubElement(solidFill, qn('a:srgbClr'), val='4499CC')
    prstDash = etree.SubElement(ln, qn('a:prstDash'), val='dash')
    return tb


def try_add_screenshot(slide, slide_num, left, top, width, height):
    fname = os.path.join(SCRIPT_DIR, f"slide{slide_num:02d}.png")
    if not os.path.exists(fname):
        # try .jpg too
        fname = os.path.join(SCRIPT_DIR, f"slide{slide_num:02d}.jpg")
    if os.path.exists(fname):
        slide.shapes.add_picture(fname, left, top, width, height)
        return True
    add_screenshot_placeholder(slide, left, top, width, height)
    return False


def accent_bar(slide):
    """Thin cyan bar at the top."""
    bar = slide.shapes.add_shape(1,  # MSO_SHAPE_TYPE.RECTANGLE
                                 0, 0, SLIDE_W, Inches(0.07))
    bar.fill.solid()
    bar.fill.fore_color.rgb = ACCENT
    bar.line.fill.background()


# ── Slide definitions ─────────────────────────────────────────────────────────

SLIDES = [
    # (slide_num, title, bullets, code, screenshot_hint)
    # bullets = list of strings   code = string or None
    (1,
     "Slide 1 — The Starting Point: Monolith on XAMPP",
     [
         "Started with a working PHP bookstore on XAMPP (Windows, Apache + MariaDB).",
         "All features (auth, catalog, cart, orders, admin) in ONE codebase, ONE database.",
         "URLs:",
         "  http://127.0.0.1/bookstore/bookstore/",
         "  http://127.0.0.1/bookstore/bookstore/admin-panel/admins/login-admins.php",
     ],
     None,
     "📸 Browser showing monolith homepage + XAMPP Control Panel (Apache & MySQL green)"),

    (2,
     "Slide 2 — Monolith Database: One Big Schema",
     [
         "Single bookstore database with 7 tightly coupled tables.",
         "All data in one place — no isolation between domains.",
     ],
     "-- Open phpMyAdmin at http://127.0.0.1/phpmyadmin\n"
     "-- Click bookstore database → show all tables\n"
     "SHOW TABLES;\n"
     "-- Returns: users, admins, categories, products, cart, wishlist, orders",
     "📸 phpMyAdmin left panel showing bookstore DB with all 7 tables expanded"),

    (3,
     "Slide 3 — The Problem with Monoliths",
     [
         "One codebase    → a bug in payment breaks login too",
         "One database    → can't scale products independently of users",
         "One server      → upgrading PHP affects everything",
         "No isolation    → all features deploy together",
         "",
         "Solution: Split into microservices — each owning its data.",
     ],
     None,
     "📸 Monolith folder structure in file explorer — everything in one flat folder"),

    (4,
     "Slide 4 — The Architecture Decision",
     [
         "5 microservices + 1 web-ui. Each service owns its database.",
         "Only the web-ui is reachable from the internet (port 8000).",
         "Services communicate internally via HTTP + JWT tokens.",
     ],
     "Browser\n"
     "  │\n"
     "  ▼\n"
     "web-ui  (:8000)  ← only public port\n"
     "  │\n"
     "  ├──► user-service      (:8001) ── user_db\n"
     "  ├──► catalog-service   (:8002) ── catalog_db\n"
     "  ├──► cart-service      (:8003) ── cart_db\n"
     "  ├──► order-service     (:8004) ── order_db\n"
     "  └──► notification-svc  (:8005) ── (no DB)",
     "📸 bookstore-cloud/ folder structure in file explorer"),

    (5,
     "Slide 5 — Database Split: 4 SQL Schema Files",
     [
         "Split the original bookstore.sql into 4 schema files, one per service.",
         "db/01_user_db.sql     → user_db    (users + admins)",
         "db/02_catalog_db.sql  → catalog_db (categories + products)",
         "db/03_cart_db.sql     → cart_db    (cart + wishlist)",
         "db/04_order_db.sql    → order_db   (orders)",
     ],
     'C:\\xampp\\mysql\\bin\\mysql.exe -u root < db\\01_user_db.sql\n'
     'C:\\xampp\\mysql\\bin\\mysql.exe -u root < db\\02_catalog_db.sql\n'
     'C:\\xampp\\mysql\\bin\\mysql.exe -u root < db\\03_cart_db.sql\n'
     'C:\\xampp\\mysql\\bin\\mysql.exe -u root < db\\04_order_db.sql\n'
     '\n'
     '# -u root     : connect as MySQL root user\n'
     '# <           : feed the SQL file as input (runs all CREATE/INSERT statements)',
     "📸 phpMyAdmin showing 4 separate databases: user_db, catalog_db, cart_db, order_db"),

    (6,
     "Slide 6 — Local Testing Without Docker",
     [
         "Before containerizing, tested every service with PHP's built-in HTTP server.",
         "One PowerShell script starts all 6 services on their ports.",
     ],
     ".\\start-local.ps1\n"
     "# Imports all 4 SQL schemas into XAMPP MariaDB\n"
     "# Starts user-service      on :8001\n"
     "# Starts catalog-service   on :8002\n"
     "# Starts cart-service      on :8003\n"
     "# Starts order-service     on :8004\n"
     "# Starts notification-svc  on :8005\n"
     "# Starts web-ui            on :8000\n"
     "\n"
     ".\\stop-local.ps1\n"
     "# Reads saved PIDs and kills all 6 PHP servers cleanly",
     "📸 PowerShell after start-local.ps1 — 6 services with PIDs. Browser at http://127.0.0.1:8000"),

    (7,
     "Slide 7 — Testing the Full User Flow (Local)",
     [
         "http://127.0.0.1:8000                           ← Homepage",
         "http://127.0.0.1:8000/auth/register.php         ← Register",
         "http://127.0.0.1:8000/auth/login.php            ← Login",
         "http://127.0.0.1:8000/shopping/single.php?id=1  ← Book + Add to cart",
         "http://127.0.0.1:8000/shopping/cart.php         ← Cart",
         "http://127.0.0.1:8000/shopping/checkout.php     ← Checkout",
         "http://127.0.0.1:8000/users/orders.php          ← Order history",
         "http://127.0.0.1:8000/admin-panel               ← Admin dashboard",
     ],
     "# Health check each service:\n"
     "http://127.0.0.1:8001/health   → {\"status\":\"ok\"}  (user-service)\n"
     "http://127.0.0.1:8002/health   → {\"status\":\"ok\"}  (catalog-service)\n"
     "http://127.0.0.1:8003/health   → {\"status\":\"ok\"}  (cart-service)\n"
     "http://127.0.0.1:8004/health   → {\"status\":\"ok\"}  (order-service)\n"
     "http://127.0.0.1:8005/health   → {\"status\":\"ok\"}  (notification-service)",
     "📸 Browser on checkout success page, then admin dashboard showing stats"),

    (8,
     "Slide 8 — Containerization: Writing Dockerfiles",
     [
         "Each service has a Dockerfile — packages it into a self-contained image.",
         "FROM php:8.2-apache   → start from official PHP 8.2 + Apache base image",
         "RUN docker-php-ext-install pdo pdo_mysql   → install MySQL driver",
         "RUN a2enmod rewrite   → enable Apache URL rewriting",
         "WORKDIR /var/www/html → set working directory inside container",
         "COPY . .              → copy all PHP files into the container",
         "EXPOSE 80             → declare container listens on port 80",
     ],
     "FROM php:8.2-apache\n"
     "RUN docker-php-ext-install pdo pdo_mysql \\\n"
     " && a2enmod rewrite \\\n"
     " && echo \"ServerName localhost\" >> /etc/apache2/apache2.conf\n"
     "WORKDIR /var/www/html\n"
     "COPY . .\n"
     "EXPOSE 80",
     "📸 VS Code showing services/user-service/Dockerfile"),

    (9,
     "Slide 9 — Docker Compose: Orchestrating the Stack",
     [
         "docker-compose.yml describes all 10 containers (4 DBs + 5 services + web-ui).",
         "image: mariadb:11      → official DB image, no Dockerfile needed",
         "volumes: initdb.d/     → MariaDB auto-runs *.sql files on first start",
         "depends_on: service_healthy → wait for DB to be ready before starting service",
         "ports: 8000:80         → ONLY the web-ui publishes a port (all others internal)",
         "networks: bookstore_net → private bridge; services reach each other by name",
     ],
     "web-ui:\n"
     "  ports:\n"
     "    - \"${WEB_PORT:-8000}:80\"\n"
     "  # Only published port — all others are internal\n"
     "\n"
     "user-service:\n"
     "  depends_on:\n"
     "    user-db:\n"
     "      condition: service_healthy\n"
     "  # Waits for MariaDB healthcheck before starting\n"
     "\n"
     "networks:\n"
     "  bookstore_net:\n"
     "    driver: bridge",
     "📸 VS Code showing docker-compose.yml with services and networks visible"),

    (10,
     "Slide 10 — Building Docker Images",
     [
         "docker compose build reads docker-compose.yml, finds every service with build:,",
         "  and builds a Docker image from its Dockerfile.",
         "Result: 6 images stored in local Docker image cache.",
         "docker images lists all locally stored images with name, tag, size, date.",
     ],
     "cd c:\\xampp\\htdocs\\bookstore\\bookstore-cloud\n"
     "docker compose build\n"
     "# Builds all 6 images from their Dockerfiles\n"
     "\n"
     "docker images\n"
     "# Lists images:\n"
     "# taha3133/bookstore-web-ui:1.0\n"
     "# taha3133/bookstore-user-service:1.0\n"
     "# taha3133/bookstore-catalog-service:1.0\n"
     "# taha3133/bookstore-cart-service:1.0\n"
     "# taha3133/bookstore-order-service:1.0\n"
     "# taha3133/bookstore-notification-service:1.0",
     "📸 Terminal showing docker images output — all 6 taha3133/bookstore-*:1.0 listed"),

    (11,
     "Slide 11 — Running with Docker Compose (Local Docker Test)",
     [
         "docker compose up        → creates & starts all containers (foreground, see logs)",
         "docker compose up -d     → detached mode — background, terminal stays free",
         "--build                  → rebuild images before starting (picks up code changes)",
         "docker compose ps        → shows each container, status, and published ports",
         "docker compose down      → stops & removes containers (keeps images & volumes)",
         "docker compose stop      → pause containers without removing them",
     ],
     "docker compose up --build\n"
     "# or background:\n"
     "docker compose up -d\n"
     "\n"
     "docker compose ps\n"
     "# NAME                    STATUS      PORTS\n"
     "# bookstore-web-ui-1      healthy     0.0.0.0:8000->80/tcp\n"
     "# bookstore-user-svc-1    running\n"
     "# bookstore-user-db-1     healthy\n"
     "# ... (10 containers total)\n"
     "\n"
     "docker compose down   # stop (keeps images & volumes)",
     "📸 docker compose ps with all 10 containers healthy. Browser at http://localhost:8000"),

    (12,
     "Slide 12 — Publishing Images to Docker Hub",
     [
         "Docker Hub is a public image registry — any machine can pull our images.",
         "docker login       → authenticate with Docker Hub credentials",
         "docker compose build → with DOCKER_USER=taha3133 in .env, images tagged correctly",
         "docker compose push  → uploads all 6 service images to Docker Hub",
         "docker pull <image>  → anyone can download without building from source",
     ],
     "docker login\n"
     "# Prompts for Docker Hub username + password/token\n"
     "\n"
     "docker compose build\n"
     "# Tags images as taha3133/bookstore-*:1.0\n"
     "\n"
     "docker compose push\n"
     "# Uploads all 6 images to hub.docker.com\n"
     "\n"
     "docker pull taha3133/bookstore-web-ui:1.0\n"
     "# Anyone can pull — no build tools needed",
     "📸 Docker Hub showing all 6 taha3133/bookstore-* repositories pushed"),

    (13,
     "Slide 13 — Source Control: GitHub",
     [
         "Put the full project on GitHub — cloneable on any machine for deployment.",
         "git init -b main     → create local repo, branch named 'main'",
         "git add .            → stage all files (respects .gitignore)",
         "git commit -m '...'  → save a snapshot with a message",
         "git remote add origin → link to GitHub repository",
         "git push -u origin main → upload commits to GitHub",
         ".gitignore excludes: .env (passwords), vendor/ (Composer packages)",
     ],
     "git init -b main\n"
     "git add .\n"
     "git commit -m \"Initial bookstore microservices architecture\"\n"
     "git remote add origin https://github.com/tahasammoury/bookstore-cloud.git\n"
     "git push -u origin main\n"
     "# -u: sets origin main as default upstream for future pushes\n"
     "\n"
     "# .gitignore protects:\n"
     ".env          ← NEVER committed (contains passwords)\n"
     "vendor/       ← Composer packages (reinstalled on deploy)",
     "📸 GitHub repo tahasammoury/bookstore-cloud showing file tree"),

    (14,
     "Slide 14 — Cross-Platform Test: Kali Linux VM",
     [
         "Proved portability: deployed on Kali Linux VM with NO source compilation.",
         "Only needed: Docker + git clone + docker compose pull.",
         "git clone          → download project from GitHub",
         "cp .env.example .env → create config file (passwords stay local)",
         "docker compose pull  → download all 6 pre-built images from Docker Hub",
         "docker compose up -d --no-build → start 10 containers, skip build step",
         "✅ App ran identically on Windows, Kali VM, and AWS EC2",
     ],
     "sudo apt install -y docker.io docker-compose-v2 git\n"
     "sudo systemctl enable --now docker\n"
     "sudo usermod -aG docker $USER && newgrp docker\n"
     "\n"
     "git clone https://github.com/tahasammoury/bookstore-cloud.git\n"
     "cd bookstore-cloud\n"
     "cp .env.example .env\n"
     "\n"
     "docker compose pull           # download images from Docker Hub\n"
     "docker compose up -d --no-build  # start (no source build needed)\n"
     "docker compose ps             # verify all 10 containers healthy",
     "📸 Kali terminal: docker compose pull downloading images, then docker compose ps healthy. Firefox at http://localhost:8000"),

    (15,
     "Slide 15 — AWS EC2: Launching the Instance",
     [
         "EC2 (Elastic Compute Cloud) = AWS virtual machine service.",
         "AMI:           Ubuntu Server 24.04 LTS (free, stable)",
         "Instance type: t3.small — 2 vCPU, 2 GB RAM (enough for 10 containers)",
         "Key pair:      .pem file downloaded for SSH access",
         "Security Group inbound rules:",
         "  SSH port 22    → remote terminal access",
         "  TCP port 8000  → public access to the bookstore",
     ],
     "# Security Group Inbound Rules:\n"
     "Type        Port   Source      Purpose\n"
     "SSH          22    My IP       Remote terminal access\n"
     "Custom TCP  8000   0.0.0.0/0   Public bookstore access",
     "📸 AWS Console → EC2 Instances: instance running with Public IPv4. Security Group inbound rules."),

    (16,
     "Slide 16 — AWS EC2: Installing Docker",
     [
         "Fresh Ubuntu EC2 has no Docker — install once after SSH.",
         "ssh -i key.pem ubuntu@<IP>  → open encrypted terminal to EC2",
         "apt update                   → refresh Ubuntu package list",
         "apt install docker.io        → install Docker engine",
         "systemctl enable --now docker → start Docker + auto-start on reboot",
         "usermod -aG docker ubuntu    → run docker without sudo",
     ],
     "ssh -i C:\\path\\to\\key.pem ubuntu@<EC2_PUBLIC_IP>\n"
     "\n"
     "sudo apt update\n"
     "sudo apt install -y docker.io docker-compose-v2 git\n"
     "# docker.io       = Docker engine\n"
     "# docker-compose-v2 = docker compose plugin\n"
     "# -y              = auto-confirm all prompts\n"
     "\n"
     "sudo systemctl enable --now docker\n"
     "sudo usermod -aG docker ubuntu\n"
     "newgrp docker\n"
     "\n"
     "docker --version\n"
     "docker compose version",
     "📸 Terminal showing docker --version and docker compose version after install"),

    (17,
     "Slide 17 — AWS EC2: Deploying the App",
     [
         "git clone       → download project from GitHub to EC2",
         "cp .env.example .env → create config (set strong passwords)",
         "chmod -R 777 shared/ → allow Apache (www-data) to write uploaded files",
         "docker compose pull  → download 6 pre-built images from Docker Hub",
         "docker compose up -d --no-build → start all 10 containers in background",
         "docker compose ps    → verify all containers healthy",
     ],
     "git clone https://github.com/tahasammoury/bookstore-cloud.git\n"
     "cd bookstore-cloud\n"
     "cp .env.example .env\n"
     "nano .env               # set JWT_SECRET, DB_PASS, DB_ROOT_PASSWORD\n"
     "                        # Ctrl+X → Y → Enter to save\n"
     "\n"
     "chmod -R 777 shared/    # allow Apache to write images/books\n"
     "\n"
     "docker compose pull     # download taha3133/bookstore-*:1.0\n"
     "docker compose up -d --no-build\n"
     "docker compose ps       # all 10 containers: running / healthy",
     "📸 EC2 terminal: docker compose ps all healthy. Browser at http://<EC2_IP>:8000 showing live bookstore"),

    (18,
     "Slide 18 — Full Deployment Pipeline Summary",
     [],
     "1. MONOLITH (XAMPP)\n"
     "   └── PHP + 1 database (bookstore.sql)\n"
     "\n"
     "2. SPLIT INTO MICROSERVICES\n"
     "   └── 5 services + web-ui + 4 SQL schemas\n"
     "\n"
     "3. LOCAL TEST (PHP built-in server)\n"
     "   └── .\\start-local.ps1  →  http://127.0.0.1:8000\n"
     "\n"
     "4. CONTAINERIZE\n"
     "   └── Dockerfile per service  →  docker compose up --build\n"
     "\n"
     "5. PUBLISH TO DOCKER HUB\n"
     "   └── docker compose push  →  taha3133/bookstore-*:1.0\n"
     "\n"
     "6. PUSH TO GITHUB\n"
     "   └── git push origin main  →  github.com/tahasammoury/bookstore-cloud\n"
     "\n"
     "7. KALI LINUX VM TEST\n"
     "   └── git clone → docker compose pull → up -d --no-build  ✅\n"
     "\n"
     "8. DEPLOY ON AWS EC2 (Ubuntu)\n"
     "   └── git clone → docker compose pull → up -d --no-build\n"
     "   └── http://<EC2_IP>:8000  ✅ LIVE",
     "📸 Final live bookstore at http://<EC2_IP>:8000 from your Windows browser"),

    (19,
     "Slide 19 — Commands Quick Reference",
     [],
     ".\\start-local.ps1          # Start all 6 services locally (no Docker)\n"
     ".\\stop-local.ps1           # Stop all local services\n"
     "docker compose build       # Build all 6 images from Dockerfiles\n"
     "docker compose up -d       # Start all 10 containers (background)\n"
     "docker compose ps          # List container status\n"
     "docker compose down        # Stop & remove containers (keep images)\n"
     "docker compose stop        # Pause containers\n"
     "docker compose start       # Resume paused containers\n"
     "docker images              # List local Docker images\n"
     "docker compose push        # Push images to Docker Hub\n"
     "docker compose pull        # Pull images from Docker Hub\n"
     "git init -b main           # Initialize git repo\n"
     "git add .                  # Stage all files\n"
     "git commit -m '...'        # Save commit snapshot\n"
     "git push -u origin main    # Upload to GitHub\n"
     "git clone <url>            # Download project from GitHub\n"
     "cp .env.example .env       # Create environment config\n"
     "chmod -R 777 shared/       # Allow Apache to write files\n"
     "ssh -i key.pem ubuntu@<IP> # Connect to EC2 via SSH",
     None),
]


# ── Build the presentation ────────────────────────────────────────────────────

def make_slide(prs_obj, slide_data):
    slide_num, title, bullets, code, screenshot_hint = slide_data

    blank_layout = prs_obj.slide_layouts[6]  # completely blank
    slide = prs_obj.slides.add_slide(blank_layout)
    bg(slide)
    accent_bar(slide)

    # ── Title ──────────────────────────────────────────────────────────────
    add_textbox(slide, title,
                left=Inches(0.3), top=Inches(0.1),
                width=Inches(12.7), height=Inches(0.65),
                font_size=22, bold=True, color=ACCENT)

    has_code    = code is not None
    has_bullets = len(bullets) > 0

    # Layout decision
    if has_code and has_bullets:
        # Left: bullets  |  Right: code  |  Bottom: screenshot
        bullet_text = '\n'.join(bullets)
        add_textbox(slide, bullet_text,
                    left=Inches(0.3), top=Inches(0.85),
                    width=Inches(5.0), height=Inches(3.8),
                    font_size=13, color=TEXT_LIGHT)
        add_code_box(slide, code,
                     left=Inches(5.5), top=Inches(0.85),
                     width=Inches(7.5), height=Inches(3.8))
        # Screenshot bottom
        if screenshot_hint:
            try_add_screenshot(slide, slide_num,
                               left=Inches(0.3), top=Inches(4.8),
                               width=Inches(12.7), height=Inches(2.5))
        else:
            pass

    elif has_code and not has_bullets:
        # Code top, screenshot bottom
        code_height = Inches(4.0) if screenshot_hint else Inches(6.4)
        add_code_box(slide, code,
                     left=Inches(0.3), top=Inches(0.85),
                     width=Inches(12.7), height=code_height)
        if screenshot_hint:
            try_add_screenshot(slide, slide_num,
                               left=Inches(0.3), top=Inches(5.0),
                               width=Inches(12.7), height=Inches(2.3))

    elif has_bullets and not has_code:
        # Bullets left, screenshot right
        bullet_text = '\n'.join(bullets)
        add_textbox(slide, bullet_text,
                    left=Inches(0.3), top=Inches(0.85),
                    width=Inches(6.0), height=Inches(5.8),
                    font_size=14, color=TEXT_LIGHT)
        if screenshot_hint:
            try_add_screenshot(slide, slide_num,
                               left=Inches(6.5), top=Inches(0.85),
                               width=Inches(6.5), height=Inches(5.8))

    # Slide number bottom-right
    add_textbox(slide, f"{slide_num} / {len(SLIDES)}",
                left=Inches(11.8), top=Inches(7.1),
                width=Inches(1.4), height=Inches(0.35),
                font_size=10, color=RGBColor(0x55, 0x88, 0xAA),
                align=PP_ALIGN.RIGHT)

    return slide


def make_title_slide(prs_obj):
    blank_layout = prs_obj.slide_layouts[6]
    slide = prs_obj.slides.add_slide(blank_layout)
    bg(slide)
    accent_bar(slide)

    add_textbox(slide, "IN401 — Lab 2: Microservices",
                left=Inches(1), top=Inches(1.8),
                width=Inches(11), height=Inches(1),
                font_size=36, bold=True, color=ACCENT, align=PP_ALIGN.CENTER)

    add_textbox(slide,
                "From Monolithic App to Cloud-Native Deployment on AWS EC2",
                left=Inches(1), top=Inches(2.9),
                width=Inches(11), height=Inches(0.8),
                font_size=20, color=TEXT_LIGHT, align=PP_ALIGN.CENTER)

    add_textbox(slide,
                "PHP Microservices  ·  Docker  ·  Docker Hub  ·  GitHub  ·  AWS EC2",
                left=Inches(1), top=Inches(3.8),
                width=Inches(11), height=Inches(0.6),
                font_size=15, color=RGBColor(0x88, 0xCC, 0xFF),
                align=PP_ALIGN.CENTER)

    add_textbox(slide, "tahasammoury / taha3133",
                left=Inches(1), top=Inches(6.5),
                width=Inches(11), height=Inches(0.5),
                font_size=13, color=RGBColor(0x55, 0x88, 0xAA),
                align=PP_ALIGN.CENTER)
    return slide


def main():
    p = prs()
    make_title_slide(p)
    for s in SLIDES:
        make_slide(p, s)
    p.save(OUT_PATH)
    print(f"✅  Saved: {OUT_PATH}")
    print(f"\nTo add screenshots, place files named slide01.png … slide19.png")
    print(f"next to this script and re-run it.")


if __name__ == "__main__":
    main()
