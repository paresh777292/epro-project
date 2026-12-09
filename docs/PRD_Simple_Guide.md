# E-PRO Online Store — Simple Guide & Non-Technical PRD

> [!NOTE]
> **Who this guide is for:** Founders, clients, managers, teachers, or anyone who does **not** write code and wants to understand how E-PRO works from start to finish.

---

## 1. What Is E-PRO?

**E-PRO** is a complete modern online shopping website (built in a sleek **Obsidian Black & Royal Indigo frosted-glass style**) where:
- **Shoppers** can browse products by category, search live, save favorites to a Wishlist, sign up and log in safely using a **6-digit email verification code**, apply promo coupons, pay via UPI/UTR, download invoices, edit profile details, and cancel or track orders.
- **The Store Owner (Admin)** has a private control room to add/edit/delete products, view customer accounts, and track monthly sales charts.

---

## 2. How the Website Flows (Step by Step)

```mermaid
flowchart LR
    A["1. Home Page"] --> B["2. Browse & Search Products"]
    B --> C["3. Sign Up / Log In"]
    C -->|"6-Digit Email Code Check"| D["4. Cart, Wishlist & Coupons"]
    D --> E["5. Checkout & Pay (UPI/UTR)"]
    E --> F["6. Invoice & Manage Orders"]
```

### Step 1: Arriving at the Home Page (`index.php`)
- Visitors land on a dark frosted **Welcome Banner** with two clear buttons: **Shop Now** (takes you straight to all products) and **Browse Collections** (jumps to the 4 animated category showcases).
- Clicking the **`All`** menu button in the top-left opens an **Amazon-style Left Side Panel** showing your greeting, Profile Settings, Order Management, Wishlist count, Store Categories, and Recommended Products.

### Step 2: Exploring & Searching Products (`products.php` & `product_detail.php`)
- Shoppers can filter across categories like **Clothing, Electronics, Footwear, Accessories, Fragrance, Grooming, Appliances, Wearables, and Audio** (with `29` products and studio images).
- Typing in the top search bar immediately pops down matching products with small preview images and prices.
- Each product card lets shoppers tap a heart to **save to Wishlist**, click **Add** (cyan-indigo button) to put it in the shopping bag, or click **Buy Now** (amber gold button) to jump directly toward checkout.
- Clicking any product opens its detail page with descriptions, quantity `+ / -` buttons, and customer star reviews.

### Step 3: Safe Sign Up & Login with Email Verification (`signup.php`, `login.php`, `verify_otp.php`)
- **When someone creates a new account:**
  1. They enter their Name, Email, and Password.
  2. Their account is **paused** (not activated yet!).
  3. E-PRO generates a random **6-digit code** (valid for 10 minutes) and sends it to their **Gmail, Outlook, or other email inbox**.
  4. Only after typing the right 6 digits does E-PRO activate their account and let them in.
- **When someone logs back in later:**
  1. Even after typing the right password, E-PRO checks security by emailing them a fresh **6-digit login code**.
  2. Only after entering that code do they receive access to their orders, profile, or payment page.
  3. *(Safety protections: wrong guesses are limited to 5 tries, and users wait 30 seconds before clicking "Resend Code". When testing privately on your own laptop without live email set up, localhost shows a local preview code box — hidden from outside visitors.)*

### Step 4: Shopping Bag, Coupons & Checkout (`cart.php`, `cart_drawer.php`, `payment.php`)
- Adding an item slides out a quick **Cart Drawer** from the right without leaving the page, updates the amber bag counter at the top, and lets users change quantities.
- At Checkout, shoppers confirm their delivery address/phone, optionally apply a promo **Coupon Code**, pay, and verify their **UPI UTR reference number** to confirm the order.

### Step 5: Managing Orders, Profile & Invoices (`my_orders.php`, `invoice.php`, `profile.php`)
- Under **Manage Orders** (inside the Left Side Panel or top menu), customers filter orders (`Pending`, `Confirmed`, `Shipped`, `Delivered`, `Cancelled`), cancel pending/confirmed orders, or open a print-ready **Invoice**.
- Under **Profile Settings**, customers update their name, phone number, or password.

### Step 6: Store Owner Admin Area (`admin/dashboard.php`)
- Store owners log into the separate **Admin Portal** to see total products & users, add new items or edit prices/images, view customer accounts, and check monthly revenue graphs.

---

## 3. What Tech Stack We Use — And Where Each Part Works

Think of E-PRO like running a modern store inside a shopping mall:

| Technology | Everyday Analogy | Exactly Where & How It Works in E-PRO |
| :--- | :--- | :--- |
| **HTML** | The **bricks & rooms** of the store | Builds the structure of every page — text boxes, menus, product cards, checkout forms, and buttons. |
| **CSS** *(Glassmorphism)* | The **paint, glass walls, & lighting** | Gives the dark **Obsidian Graphite** background, glowing **Royal Indigo** borders, amber **Buy Now** buttons, frosted glass blur cards (`glass.css`), and smooth hover animations. |
| **JavaScript (JS)** | The **automatic doors & bells** | Makes actions happen without refreshing the whole page: live search dropdown, sliding left menu, slide-out cart drawer, mouse-following glow on cards, wishlist hearts, and star ratings. |
| **PHP** *(Version `8.0` / `8.2`)* | The **brain / store manager** | Runs behind the scenes on the server: checks passwords, creates & checks 6-digit email codes, saves cart items/orders, calculates coupons, and keeps pages safe from tampering. |
| **MySQL / MariaDB** *(Database)* | The **filing cabinet / memory notebook** | Stores permanent records: user accounts, products, images, prices, orders, cart items, wishlists, reviews, feedback, coupons, and 6-digit OTP codes (`11` main tables + migration tracker). |
| **XAMPP** *(On your laptop)* | Your **private rehearsal studio** | Runs Apache + PHP + MariaDB right on your Windows PC (`localhost/EPRO`) so you can build and test offline for free before putting changes online. |
| **GitHub** | The **master blueprint vault** | Keeps a safe version-controlled backup of every code change and image (`paresh777292/epro-project`), tracking history commit-by-commit. |
| **Docker** | A **pre-packed shipping container** | Packages the exact PHP `8.2` + Apache settings (`Dockerfile`) so the website runs the exact same way on the cloud as on your laptop. |
| **Render** *(Cloud Web Host)* | The **public storefront building on the internet** | Pulls code directly from GitHub whenever you push updates and hosts your live URL (`epro-project.onrender.com`) for anyone in the world to visit. |
| **Aiven Cloud MySQL** | Your **online cloud filing cabinet** | Hosts the live `defaultdb` MySQL database on the internet so Render saves every real customer, product, and order online. |
| **Brevo / Google Apps Script / Gmail SMTP** | Your **store's post office** | On your laptop, Gmail sends verification codes over standard mail ports (`587`). Because Render's free plan blocks mail ports (`587`/`465`), E-PRO automatically switches to **HTTPS web mail (`Brevo API` or `Google Apps Script`)** on Render so 6-digit codes still land in Gmail and Outlook inboxes! |

---

## 4. How We Added Recent Features (Real Examples)

Every major improvement we added followed a clear pattern:
1. **Amazon-Style Left Side Menu (`includes/left_sidebar.php`):** Built once as a reusable drawer file and plugged into every storefront page so customers get Profile Settings, Order Management, Categories, and Recommended Items from anywhere.
2. **More Product Sections & Images (`assets/images/products/` + `seed_products.sql`):** Created clean dark-studio product photos across Clothing, Electronics, Footwear, Accessories, Fragrance, Grooming, and Appliances, saved them in the `products` database table, and updated the catalog view.
3. **Email Verification Codes (`verify_otp.php` + `mailer.php`):** Added a checkpoint step between entering signup/login details and entering the store, stored timed hashed codes in an `email_otps` database table, and connected an automated email sender.
4. **Zero-Error Cloud Sync (`epro_bootstrap_database`):** Whenever Render connects to a fresh or partially rebuilt Aiven database, PHP checks a small checklist table (`epro_migrations`) once and automatically builds any missing tables or columns (`feedback`, `orders.payment_status`, `products`, etc.) so the live site won't crash.
5. **Unified Obsidian Graphite + Royal Indigo Theme (`glass.css` + `epro_asset_url`):** Replaced inconsistent purple/pink/cyan styles across all pages with one cohesive color palette and added automatic `?v=` link numbers so browsers never show stale cached buttons after updates.

---

## 5. How We Add Any New Feature in the Future

Whenever you want to add something brand new (for example: **Order Tracking Notifications**, **Product Size Selector**, or **UPI QR Display**), developers follow **4 simple steps**:

1. **Step 1 — Plan What Information Needs Saving:** Decide if the database needs a new box or column (for example, adding a `size` column to cart items and orders).
2. **Step 2 — Update the Brain (PHP):** Write the server rules to save, check, and protect that new data safely (never trusting unverified browser input).
3. **Step 3 — Design the Screen (HTML/CSS/JS):** Add the visual button, box, or popup matching the Obsidian Graphite + Royal Indigo glass design so it looks built-in.
4. **Step 4 — Test Locally, Then Push to Live:** Test on your laptop (`http://localhost/EPRO`), run automated checks to verify nothing old broke, then push to **GitHub** — and **Render** automatically updates your live public website within ~1–2 minutes!
