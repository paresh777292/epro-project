# E-PRO E-Commerce Platform — Technical Product Requirements & Architecture Document (Developer PRD)

> [!NOTE]
> **Target Audience:** Full-stack PHP/Web developers, maintainers, and DevOps reviewers.
> **Repository:** `https://github.com/paresh777292/epro-project.git` (`main` branch)
> **Local Base URL:** `http://localhost/EPRO/` | **Production URL:** `https://epro-project.onrender.com`

---

## 1. Executive Summary & System Overview

**E-PRO** is a server-rendered PHP e-commerce web application with AJAX micro-endpoints, an Obsidian Graphite & Royal Indigo glassmorphism UI, an Amazon-style slide-out navigation drawer, passwordless-grade Email OTP Two-Factor Verification (`signup` + `login`), cart/wishlist/coupon/UPI-UTR order checkout, printable invoices, customer reviews, and an Admin analytics/catalog dashboard.

The codebase runs identically across two environments without code changes:
1. **Local Windows XAMPP:** PHP `8.0.30` + Apache + MariaDB `10.11.19` under a subpath (`/EPRO`).
2. **Production Cloud (Render + Aiven):** Dockerized `php:8.2-apache` at web root (`/`) backed by Aiven Cloud MySQL (`defaultdb`), configured solely via environment variables and self-bootstrapping database migrations.

---

## 2. Technology Stack & Runtime Environment

| Layer | Technology / Specification | Implementation Notes |
| :--- | :--- | :--- |
| **Backend Language** | PHP (`8.0.30` local / `8.2` Docker production) | Strictly mysqli prepared statements in auth, checkout, cart, wishlist, reviews, and OTP APIs; compatible with PHP `8.1+` `MYSQLI_REPORT_STRICT`. |
| **Database Engine** | MySQL `8.0` (Aiven) / MariaDB `10.11` (XAMPP) | `utf8mb4` charset, `InnoDB` storage engine, explicit `PRIMARY KEY` on every table (`sql_require_primary_key` safe). |
| **Web Server / Container** | Apache HTTP Server (`mod_rewrite` enabled) | Packaged via `Dockerfile` (`FROM php:8.2-apache`, installs `mysqli`, `pdo`, `pdo_mysql`, exposes port `80`). |
| **Frontend Styling** | Vanilla CSS3 + shared `assets/css/glass.css` | Obsidian Graphite (`#09090b`, `#111115`, `#18181b`) & Royal Indigo (`#4f46e5`, `#6366f1`, `#818cf8`, `#a5b4fc`), Amber CTAs (`#d97706` -> `#fbbf24`), Emerald prices (`#34d399`), Rose errors/hearts (`#f43f5e`). |
| **Frontend Scripting** | Vanilla ES6+ JS (`script.js`, `toast.js`, `stars.js`) | AJAX via `fetch()` + `FormData`, cursor spotlight tracking (`--x`, `--y`), image `.skeleton` loading cleanup, badge bump, Toast notifications, interactive star rating widget. |
| **Icons & Charts** | Google Fonts (`Poppins`), Font Awesome `6.4`/`6.5`, Chart.js (`sales_graph.php`) | Loaded via CDN; static product images stored locally in `assets/images/products/`. |
| **Email Transport** | Multi-provider Zero-Dependency PHP Mailer (`includes/mailer.php`) | Dispatch order: HTTPS Webhook (`MAIL_WEBHOOK_URL` e.g. Google Apps Script) -> Brevo REST API (`BREVO_API_KEY`) -> SMTP STARTTLS/SSL (`587`/`465`). |

---

## 3. Architecture & Core Request Lifecycle

### 3.1 Bootstrap & Environment Abstraction (`db_connect.php` & `includes/helpers.php`)
Every page and API endpoint enters through `db_connect.php` (directly or via `config.php`):

1. **Dynamic Environment Detection:** Checks `getenv('DB_HOST')`, `$_ENV['DB_HOST']`, and `$_SERVER['DB_HOST']`.
   - When present -> connects to Cloud MySQL (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, `DB_PORT`).
   - When absent -> connects to `127.0.0.1:3306` (`root`, empty password, DB `epro`).
2. **Idempotent Schema & Catalog Auto-Sync (`epro_bootstrap_database()`):**
   - Creates `epro_migrations (migration_key PRIMARY KEY)` if absent.
   - Queries marker key `full_schema_sync_2026_12_v3`. Subsequent requests return immediately after one PK lookup.
   - When unapplied on a fresh or partially rebuilt database (such as Aiven `defaultdb`):
     - Ensures all `11` tables exist via `epro_ensure_table()` (automatically strips `CONSTRAINT ... FOREIGN KEY` clauses and retries if legacy column types conflict).
     - Iterates `$column_map` via `epro_ensure_column()` (`SHOW COLUMNS` -> `ALTER TABLE ADD COLUMN` with safe defaults) so older tables missing columns like `orders.payment_status` or `users.is_verified` upgrade cleanly.
     - Seeds default `admin` user (`username='admin'`, bcrypt hash of `'admin123'`) if `admin` table is empty.
     - Executes `database/seed_products.sql` via `mysqli_multi_query` (and drains all result sets cleanly to prevent `Commands out of sync`), inserting missing catalog products with `WHERE NOT EXISTS`.
3. **Path & Cache Helpers (`includes/helpers.php`):**
   - `epro_base_url()` computes `''` at web root (Docker/Render) or `'/EPRO'` on Apache subdirectory/junction setups.
   - `epro_asset_url($rel_path)` appends `?v=<filemtime>` to `glass.css` and `script.js` links so browser caches invalidate immediately on deployment.
   - `epro_resolve_image($img_file, $mode)` resolves relative image filenames across `assets/images/`, `assets/images/products/`, and `assets/images/product1`..`4/`.
   - `epro_verify_and_upgrade_password()` verifies bcrypt hashes via `password_verify()` and transparently upgrades legacy plaintext password rows via `password_hash(..., PASSWORD_DEFAULT)`.

### 3.2 Authentication & Two-Step Email OTP Flow (`signup.php`, `login.php`, `verify_otp.php`)

```mermaid
sequenceDiagram
    participant U as User Browser
    participant S as "signup.php / login.php"
    participant M as "includes/mailer.php"
    participant DB as "MySQL (email_otps / users)"
    participant V as "verify_otp.php"

    U->>S: Submit form (email + password)
    alt Sign Up
        S->>DB: Check duplicate email in users
        S->>S: password_hash(password)
        S->>M: epro_issue_email_otp(email, name, "signup")
    else Login
        S->>DB: Fetch user by email
        S->>S: epro_verify_and_upgrade_password()
        S->>S: Clear active user session keys
        S->>M: epro_issue_email_otp(email, name, "login")
    end
    M->>DB: Invalidate unused OTPs, insert bcrypt(6-digit OTP) + 10m expiry
    M->>U: Dispatch via Webhook / Brevo HTTPS / SMTP
    S->>V: Store pending_signup or pending_login in $_SESSION & redirect
    U->>V: Enter 6-digit OTP (or Resend after 30s cooldown)
    V->>DB: Validate code (expires_at >= NOW(), attempts < 5, password_verify)
    alt Valid OTP
        V->>DB: Insert verified user (is_verified=1) or UPDATE is_verified=1
        V->>V: session_regenerate_id(true) & set $_SESSION["user_id"]
        V-->>U: Redirect to products.php or allowlisted ?redirect= target
    else Invalid / Expired
        V-->>U: Increment attempts & reject access
    end
```

### 3.3 Storefront & Order Checkout Flow

```mermaid
flowchart LR
    H["index.php (Hero + 4 Showcases)"] --> P["user/products.php (Filter & Search)"]
    P -->|"GET ?id="| PD["user/product_detail.php (Qty + Reviews)"]
    P -->|"Add / Wishlist"| API1["api/cart_handler.php / wishlist_handler.php"]
    P -->|"Buy Now"| CHK["user/payment.php (Checkout)"]
    API1 --> CD["includes/cart_drawer.php (Slide-out Cart)"]
    CD --> CHK
    CHK -->|"Validate Promo"| CPN["api/apply_coupon.php"]
    CHK -->|"Create Order + Verify UTR"| ORD["api/order_handler.php"]
    ORD -->|"Insert orders + order_items + clear cart"| INV["user/invoice.php"]
    ORD --> MO["user/my_orders.php (Filter + Cancel)"]
```

---

## 4. Complete Module & File Map

### Core Configuration & Shared Modules
- `db_connect.php` / `config.php`: DB connection factory + `epro_bootstrap_database($conn)` invocation.
- `logout.php`: Destroys user session and redirects cleanly.
- `includes/helpers.php`: `epro_base_url()`, `epro_asset_url()`, `epro_resolve_image()`, `epro_verify_and_upgrade_password()`, `epro_ensure_column()`, `epro_ensure_table()`, `epro_bootstrap_database()`.
- `includes/mail_config.php`: Loads optional gitignored `includes/mail_secrets.php`, reads `SMTP_*`, `MAIL_WEBHOOK_*`, and `BREVO_API_KEY` from `getenv()` / `$_ENV` / `$_SERVER`.
- `includes/mailer.php`: `epro_http_post_json()` (`cURL` + stream fallback supporting Google Apps Script `302` redirects), `epro_send_via_webhook()`, `epro_send_via_brevo()`, `epro_smtp_send()` (`STARTTLS` on `587` / `SSL` on `465`), `epro_issue_email_otp()`, `epro_verify_email_otp()`, `epro_is_local_request()`.
- `includes/left_sidebar.php`: Amazon-style slide-out drawer with live DB category list, order/wishlist counts, recommended products, Profile Settings, and Manage Orders links.
- `includes/cart_drawer.php`: Slide-over cart UI backed by `api/cart_handler.php`.

### Customer Pages (`index.php` & `user/*`)
- `index.php`: Hero banner (`Shop Now`, `Browse Collections`), 4 animated collection showcase cards, navbar (`Login` ghost + `Sign Up` primary).
- `user/products.php`: Category pills, live search suggestions (`api/search_suggest.php`), product grid with discount badges, wishlist hearts, dual **Add** / **Buy Now** CTAs.
- `user/product_detail.php`: Single-product gallery, quantity selector, **Add to Cart** & **Buy Now**, star rating summary + review submission form.
- `user/product1.php`..`product4.php`: Interactive variant galleries.
- `user/signup.php`, `user/login.php`, `user/verify_otp.php`: Auth forms + 6-digit OTP verification screen.
- `user/profile.php`: Name/phone update + verified password change.
- `user/cart.php`, `user/wishlist.php`, `user/payment.php`, `user/my_orders.php`, `user/invoice.php`, `user/feedback.php`: Full post-browse commerce flows.

### JSON APIs (`api/*`)
| Endpoint | Actions / Inputs | Responsibilities |
| :--- | :--- | :--- |
| `api/cart_handler.php` | `add_item`, `get_cart`, `update_quantity`, `remove_item`, `clear_cart` | Prepared cart CRUD scoped by `$user_id` (or guest `user_id IS NULL`). |
| `api/wishlist_handler.php` | `add_to_wishlist`, `remove_from_wishlist`, `get_wishlist`, `toggle_wishlist`, `is_in_wishlist` | Toggles `product_reactions` rows (`reaction_type='wishlist'`) by `user_id` or `user_ip`. |
| `api/apply_coupon.php` | `code`, `subtotal` | Validates active coupon, expiry date, and min cart value; calculates percent/fixed discount. |
| `api/order_handler.php` | `create_order`, `verify_utr` | Creates `orders` + `order_items`, increments `coupons.usage_count`, clears cart on UTR confirm. |
| `api/product_reviews.php` | `get_reviews`, `submit_review`, `get_average_rating` | Reads/inserts `product_reviews` and aggregates star rating counts. |
| `api/search_suggest.php` | `q`, `limit` | Returns instant JSON product autocomplete results with resolved image URLs. |

### Admin Portal (`admin/*`)
- `admin/admin_login.php`: Authenticates against `admin` table using `epro_verify_and_upgrade_password()` + handles `?logout=1`.
- `admin/dashboard.php`: Protected by `$_SESSION['admin']`; shows total products, total users, and navigation tiles.
- `admin/add_product.php`, `admin/edit_product.php`, `admin/view_products.php`, `admin/delete_product.php`: Catalog CRUD.
- `admin/view_users.php`: Registered user listing.
- `admin/sales_graph.php`: Chart.js monthly revenue and category distribution analytics queried from `orders` and `products`.

---

## 5. Database Schema Reference (`database/epro.sql` & Runtime Sync)

| Table | Purpose | Key Columns |
| :--- | :--- | :--- |
| `users` | Customer accounts | `id` (PK), `name`, `email` (Unique), `phone`, `is_verified`, `password` (bcrypt) |
| `admin` | Store admin accounts | `id` (PK), `username`, `password` (bcrypt) |
| `products` | Product catalog (`29` seeded items) | `id` (PK), `name`, `price`, `mrp`, `image`, `category`, `is_special` |
| `cart` | Shopping cart lines | `id` (PK), `user_id` (FK), `product_id` (FK), `quantity`, `added_at` |
| `orders` | Order headers & UTR tracking | `id` (PK), `user_id` (FK), `total_amount`, `subtotal`, `discount_amount`, `tax_amount`, `coupon_code`, `payment_status`, `utr_number`, `payment_method`, `order_status`, `delivery_address`, `order_date` |
| `order_items` | Line-item snapshots per order | `id` (PK), `order_id` (FK), `product_id` (FK), `product_name`, `product_price`, `quantity`, `subtotal` |
| `coupons` | Promo codes | `id` (PK), `code` (Unique), `discount_type`, `discount_value`, `min_order`, `max_discount`, `usage_limit`, `usage_count`, `expiry_date`, `status` |
| `product_reactions` | Likes & wishlists | `id` (PK), `product_id` (FK), `user_id` (FK), `user_ip`, `reaction_type` |
| `product_reviews` | Customer ratings & reviews | `id` (PK), `product_id` (FK), `user_name`, `email`, `rating`, `review_text` |
| `feedback` | Public store feedback wall | `id` (PK), `user_name`, `message`, `created_at` |
| `email_otps` | 6-digit OTP verification store | `id` (PK), `email`, `otp_hash`, `purpose` (`signup`\|`login`), `attempts`, `is_used`, `expires_at` |
| `epro_migrations` | Idempotent bootstrap version lock | `migration_key` (PK), `applied_at` |

---

## 6. Security & Production Hardening Controls

- **Password Storage:** All user passwords hashed with `password_hash(..., PASSWORD_DEFAULT)`. Legacy plaintext passwords in `users` or `admin` auto-upgrade on successful login.
- **OTP Abuse Protections:**
  - `6`-digit codes stored hashed (`password_hash`) — never plaintext.
  - Database-clock comparison `(expires_at < NOW())` prevents PHP-vs-MySQL timezone drift.
  - Previous unused codes invalidated when a new OTP issues; max `5` wrong guesses invalidates the active code; `30`s session cooldown on resend.
  - Local Dev Preview OTP code is rendered **only** when `$mail_mode === 'unconfigured'` AND `epro_is_local_request()` is true (`REMOTE_ADDR` in `127.0.0.1` / `::1` AND no `HTTP_X_FORWARDED_FOR` / `HTTP_CF_CONNECTING_IP` / `HTTP_X_REAL_IP` proxy headers).
- **SQL Injection Prevention:** Auth, OTP, cart, wishlist, order, profile, coupon, review, and search endpoints use parameterized `mysqli` prepared statements.
- **Open Redirect Prevention:** `login.php` and `verify_otp.php` validate post-login redirects strictly against an explicit page allowlist (`products.php`, `my_orders.php`, `payment.php`, `wishlist.php`, `cart.php`, `profile.php`).
- **Secret Isolation:** `includes/mail_secrets.php` is listed in `.gitignore`. Production credentials rely on Render Environment Variables (`DB_*`, `MAIL_WEBHOOK_URL` / `MAIL_WEBHOOK_SECRET`, or `BREVO_API_KEY`).

---

## 7. Cloud Deployment Notes (Render + Aiven)

- **Render Free Tier Outbound SMTP Restriction:** Render blocks outbound TCP connections to ports `25`, `465`, and `587` on Free Web Services (`Connection timed out (110)`). Production email delivery therefore routes over HTTPS (`443`) using either `MAIL_WEBHOOK_URL` (e.g., Google Apps Script `doPost`) or `BREVO_API_KEY` + `SMTP_FROM_EMAIL`.
- **Docker Build (`Dockerfile`):** Builds `php:8.2-apache`, enables `mysqli`, `pdo`, `pdo_mysql`, and `a2enmod rewrite`, and copies the repository into `/var/www/html/`.
- **Zero-Touch Database Upgrades:** Deploying new schema requirements only requires adding DDL/DML to `epro_bootstrap_database()` and incrementing `$migration_key` in `includes/helpers.php`.

---

## 8. Adding New Features (Developer Extension Checklist)

1. **Database Changes:** Update `database/epro.sql` (for clean reference dumps), add idempotent table/column definitions to `$tables` / `$column_map` in `includes/helpers.php`, and bump `$migration_key` (e.g., `full_schema_sync_2026_12_v4`).
2. **Backend API / Controller:** Include `../db_connect.php`, check `$_SESSION['user_id']` or `$_SESSION['admin']`, use `$conn->prepare(...)` for all user inputs, return clean JSON (`header('Content-Type: application/json')`) or safe HTML output (`htmlspecialchars()`).
3. **Frontend UI:** Include `epro_asset_url('assets/css/glass.css')` and `epro_asset_url('assets/js/script.js')`, set `<body class="glass-page">`, include `includes/left_sidebar.php`, and reuse `.glass-card`, `.btn-primary`, `.btn-buy`, `.btn-ghost`.
4. **Assets & Linux Safety:** Verify exact filename case matches under `assets/images/`, resolve URLs through `epro_resolve_image()` / `epro_base_url()`, keep private credentials in gitignored `includes/mail_secrets.php` or env vars.
5. **Pre-Push Verification:** Syntax-check every `.php` file (`php -l`), verify HTTP `200` + expected redirects/APIs, test DB migrations under `MYSQLI_REPORT_STRICT`, and push `main` for Render auto-deploy.
