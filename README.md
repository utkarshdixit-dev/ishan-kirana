# Ishan Kirana — General Store Management and Online Ordering System

A complete, full-stack, responsive web application and enterprise analytics utility developed for a Computer Science & Engineering (CSE) college project.

---

## 1. System Overview

**Ishan Kirana** provides an online retail presence and inventory management system for a daily general grocery store in Lucknow. The system features two interoperable engines working on a shared MySQL database:

1. **PHP Web Application (Primary Backend)**: Handles customer-facing e-commerce operations, session-based role authentication, product browsing, dynamic cart calculations, transactional order placement with ACID compliance, order tracking, and administrative store management.
2. **Java JDBC Utility (Enterprise Analytics)**: An independent standalone command-line application built in **Java 17+** that connects to the same MySQL database via JDBC to perform low-stock audits, compute inventory valuations, and generate sales analytics reports.

---

## 2. Technology Stack Breakdown

| Layer | Technologies Used | Purpose |
| :--- | :--- | :--- |
| **Frontend** | HTML5, CSS3, JavaScript (ES6+), Bootstrap 5.3, Bootstrap Icons | Responsive UI, mobile navigation, client validation, interactive quantity steppers, star rating widgets |
| **Web Backend** | PHP 8.2+ (ZTS / CLI) | Server-side routing, business rules, session authentication, CSRF tokens, image upload validation |
| **Database** | MySQL 8.0 / MariaDB 10.4+ | Normalized relational schema with foreign key constraints, indexes, timestamps, and transactions |
| **DB Connectivity (Web)** | PHP Data Objects (PDO) | Secure parameter binding, SQL injection prevention, exception-based error handling, row-level locks |
| **DB Connectivity (Java)** | Java Database Connectivity (JDBC 4.3) | Compiled enterprise auditing, prepared statements, low-stock alerts |
| **Development Environment** | Apache (XAMPP), VS Code | Local server hosting and development |

---

## 3. Project Directory Structure

```text
ishan-kirana/
├── index.php                 # Home page (Hero banner, categories, featured items, offers)
├── products.php              # Product catalogue (Search, category filter, price sorting)
├── product-details.php       # Product view (Stock status, quantity stepper, customer reviews)
├── register.php              # Customer registration (Validation, duplicate email rejection)
├── login.php                 # Customer & Admin login (Session regeneration, demo auto-fill)
├── cart.php                  # Shopping basket (Quantity updates, coupon codes, stock checks)
├── checkout.php              # Order placement (Pessimistic lock, stock check, PDO transaction)
├── order-success.php         # Order confirmation invoice view
├── my-orders.php             # Customer order history & cancellation with stock restoration
├── track-order.php           # Visual stage-by-stage order tracker (Pending -> Delivered)
├── profile.php               # Customer profile management & password change
├── feedback.php              # Customer reviews and ratings submission
├── offers.php                # Active discount coupons and deals
├── about.php                 # Store story and academic technical description
├── contact.php               # Physical store location, phone numbers, inquiry form
├── logout.php                # Secure session logout
├── database.sql              # MySQL schema creation, relationships, and initial seed data
├── .gitignore                # Version control exclusions
├── README.md                 # Master documentation
├── config/
│   ├── database.php          # Reusable PDO connection with environment & local config fallback
│   └── config.sample.php     # Local credentials template
├── includes/
│   ├── header.php            # Shared HTML header & flash alert renderer
│   ├── navbar.php            # Responsive navbar with search bar and live cart count
│   ├── footer.php            # Multi-column footer with contact and copyright info
│   ├── functions.php         # Utility helpers (formatPrice, escape, getCartSummary, uploadImage)
│   ├── auth.php              # Session security (isLoggedIn, isAdmin, requireLogin, requireAdmin)
│   └── csrf.php              # Anti-CSRF token generator and validator
├── admin/
│   ├── dashboard.php         # Admin metrics (Sales, orders, customers, low-stock warnings)
│   ├── products.php          # Product catalog management (Add, edit, toggle visibility, delete)
│   ├── add-product.php       # Add new product form with image upload
│   ├── edit-product.php      # Edit product details and image
│   ├── categories.php        # Category management with product dependency safeguards
│   ├── inventory.php         # Stock adjustment module with quick restock (+10, +25) buttons
│   ├── orders.php            # All customer orders with status filter tabs
│   ├── order-details.php     # Order items review, status advancement, invoice print
│   ├── customers.php         # Registered customers directory and account access controls
│   ├── offers.php            # Promotional discount coupon creator
│   ├── feedback.php          # Customer review moderation (Approve, reject, delete)
│   ├── reports.php           # Category revenue breakdowns & Java report integration
│   ├── login.php             # Dedicated admin login
│   ├── logout.php            # Secure admin sign-out
│   └── includes/
│       ├── admin-header.php  # Admin navigation header with low-stock badges
│       └── admin-footer.php  # Admin footer scripts
├── assets/
│   ├── css/style.css         # Kirana green-and-white custom stylesheet
│   ├── js/script.js          # Quantity controls, validation, auto-dismiss alerts
│   └── images/
│       ├── logo.svg          # Ishan Kirana brand SVG logo
│       └── default-product.svg # Default item placeholder image
├── uploads/products/         # Directory for uploaded product packaging images (17 SVGs bundled)
└── java/
    ├── InventoryReport.java  # Java 17+ JDBC Inventory & Sales Analytics Engine
    ├── InventoryReport.class # Compiled bytecode
    ├── db.sample.properties  # JDBC credentials template
    ├── run_report.bat        # Windows 1-click batch runner
    ├── run_report.ps1        # Windows PowerShell runner
    ├── README.md             # Java module setup and execution documentation
    └── lib/
        └── mysql-connector-j-8.3.0.jar # MySQL Connector/J driver
```

---

## 4. Quick Start Installation Guide (XAMPP)

### Step 1: Start XAMPP Services
1. Open the **XAMPP Control Panel**.
2. Click **Start** for both **Apache** and **MySQL**.

### Step 2: Import Database Schema
1. Open your browser and navigate to `http://localhost/phpmyadmin/`.
2. Click on the **Databases** tab, or navigate to the **Import** tab.
3. Choose the file `database.sql` located inside the project directory and click **Import** (or run `CREATE DATABASE ishan_kirana;` and import).
4. Alternatively, using MySQL Command Line:
   ```cmd
   mysql -u root -p < "C:\xampp\htdocs\ishan-kirana\database.sql"
   ```

### Step 3: Configure Database Credentials (If Needed)
- If your local MySQL `root` user has **no password** on port `3306` (standard XAMPP default), **no configuration is needed** — the project connects automatically out of the box!
- If your MySQL has a password or custom port, create a file named `config/config.local.php`:
  ```php
  <?php
  return [
      'host' => '127.0.0.1',
      'port' => '3306',
      'name' => 'ishan_kirana',
      'user' => 'root',
      'pass' => 'YOUR_MYSQL_PASSWORD'
  ];
  ```

### Step 4: Access the Website
Open your browser and navigate to:
- **Public Customer Store**: [`http://localhost/ishan-kirana/`](http://localhost/ishan-kirana/)
- **Store Owner / Admin Panel**: [`http://localhost/ishan-kirana/admin/`](http://localhost/ishan-kirana/admin/)

---

## 5. Default Demonstration Accounts

The database comes pre-seeded with tested accounts and passwords:

| Role | Email Address | Password | Privileges |
| :--- | :--- | :--- | :--- |
| **Store Owner (Admin)** | `admin@ishankirana.com` | `Admin@123` | Full administrative dashboard, product CRUD, inventory adjustments, order fulfillment, coupon creation, review moderation |
| **Customer (Aarav Gupta)** | `customer@gmail.com` | `Customer@123` | Browsing catalogue, shopping cart, placing orders with COD, tracking delivery, order cancellation, submitting reviews |
| **Customer (Priya Verma)** | `priya@gmail.com` | `Customer@123` | Sample customer account with previous order history |

> *Tip: Both login pages have quick auto-fill buttons so evaluators can test instantly without manual typing.*

---

## 6. How to Run the Java JDBC Utility

The Java module can be executed independently from the terminal or directly triggered from inside the Admin Panel (**Reports -> Run Java Report Now**).

### Running via Terminal:
1. Open a command prompt or PowerShell inside `ishan-kirana/java/`:
   ```powershell
   cd C:\xampp\htdocs\ishan-kirana\java
   ```
2. Double click `run_report.bat` or run:
   ```powershell
   .\run_report.ps1
   ```
3. Or manually using Java:
   ```cmd
   java -cp ".;lib\mysql-connector-j-8.3.0.jar" InventoryReport
   ```

---

## 7. Key Features & Business Rules Implemented

1. **Transactional Order Integrity (ACID)**:
   - When placing an order, `checkout.php` uses `BEGIN TRANSACTION` and locks inventory rows with `SELECT ... FOR UPDATE`.
   - Prices are strictly recalculated using verified database prices to prevent browser tampering.
   - If stock is insufficient for any item, the entire transaction rolls back cleanly with user notification.
2. **Atomic Inventory Restocking on Cancellation**:
   - Customers may cancel orders that are in `Pending` or `Confirmed` status.
   - The system restores inventory quantities for each item in the cancelled order in a single transaction and marks `cancelled_at = NOW()`.
   - Double-restocking is strictly prevented by verifying the row lock.
3. **Low-Stock Alerting**:
   - Each product has a configurable `min_stock_threshold` (default 5 or 10).
   - If `stock_quantity <= min_stock_threshold`, visual warning badges appear on the storefront, admin header, and Java audit report.
4. **Promotion Coupon Engine**:
   - Validates coupon codes (`WELCOME50`, `KIRANA10`, `FESTIVE100`) against current date range and minimum order thresholds.
   - Calculates percentage or flat rupee discounts dynamically.
5. **CSRF & Security Protections**:
   - All state-changing forms (cart updates, checkouts, product edits, cancellations) enforce unique CSRF tokens.
   - Session fixation protection via `session_regenerate_id(true)`.
   - Passwords hashed using standard PHP `PASSWORD_BCRYPT`.

---

## 8. Troubleshooting Common Issues

1. **"Database Connection Notice" appears on screen**:
   - Check that MySQL is started in XAMPP.
   - Verify `database.sql` has been imported and database `ishan_kirana` exists.
   - Check if your MySQL user requires a password, and create `config/config.local.php`.
2. **Images not displaying**:
   - Ensure the directory `uploads/products/` is accessible. Default SVG icons are bundled in the folder.
3. **Java JDBC "Communications link failure"**:
   - Confirm MySQL is listening on port `3306`.
   - If MySQL has a custom password, create `java/db.properties` with `db.password=YourPassword`.
