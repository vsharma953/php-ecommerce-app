# NovaCart — Full-Stack PHP & MySQL E-Commerce Web Application

A complete, production-structured full-stack E-Commerce web application built with **PHP 8+**, **MySQL (PDO)**, **Bootstrap 5**, and **RESTful JSON APIs**. Designed to fulfill all core e-commerce requirements including product catalog management, shopping cart, multi-gateway payment checkout, role-based access control (Admin/User), and real-time order tracking.

---

## Key Features

### 1. Customer Storefront & Shopping Experience
- **Product Catalog & Filtering:** Browse products with real-time keyword search and category filtering.
- **AJAX Shopping Cart (`api/cart.php`):** Instant add-to-cart without page reloads, quantity adjustments, stock validation, and session persistence.
- **Multi-Method Checkout (`checkout.php`):** Supports 5 payment methods with dynamic validation and transaction ID generation:
  - **UPI Instant Pay** (Google Pay, PhonePe, Paytm, BHIM)
  - **Credit / Debit Cards** (Visa, Mastercard, RuPay, Amex)
  - **Net Banking** (HDFC, ICICI, SBI, Axis)
  - **Digital Wallets** (Amazon Pay, PayPal, Paytm Wallet)
  - **Cash on Delivery (COD)**
- **Live Order Tracking (`orders.php`):** Visual 4-stage progress tracker (`Pending` -> `Processing` -> `Shipped` -> `Delivered`) paired with a timestamped shipment timeline.

### 2. Role-Based Access Control (Admin & User)
- **Secure Authentication:** Password hashing with `PASSWORD_BCRYPT` and session-based role enforcement (`requireLogin()` and `requireAdmin()`).
- **Admin Control Panel (`admin/index.php`):**
  - **Revenue & KPI Dashboard:** Live revenue totals, order counts, catalog stats, and user counts.
  - **Product & Category CRUD:** Add, edit, feature, restock, or delete products and categories.
  - **Order & Payment Management:** Update order fulfillment statuses, verify/refund payment statuses, and push custom courier tracking notes to customers.
  - **User Role Management:** Promote customers to `Admin` or demote to `User`.

### 3. Backend REST APIs (`/api`)
- `GET /api/products.php` & `GET /api/products.php?id=1` — Fetch product catalog or single item JSON.
- `POST /api/products.php` — Create a new product (Admin authenticated).
- `POST /api/cart.php` — Add/fetch session cart items asynchronously.
- `GET /api/orders.php` — Retrieve user or admin orders with full `tracking_history`.
- `PUT /api/orders.php` — Update order status and append tracking events (Admin authenticated).

---

## Project Structure

```text
php_ecommerce_app/
├── admin/
│   └── index.php          # Admin dashboard, Product CRUD, Order/Payment & User Role manager
├── api/
│   ├── cart.php           # JSON Cart API
│   ├── orders.php         # JSON Orders & Tracking API
│   └── products.php       # JSON Products API
├── assets/
│   ├── css/style.css      # Custom styling
│   └── js/app.js          # AJAX cart & dynamic payment method switcher
├── includes/
│   ├── config.php         # PDO MySQL connection & RBAC helper functions
│   ├── header.php         # Responsive navigation bar
│   └── footer.php         # Global footer & scripts
├── cart.php               # Shopping cart management page
├── checkout.php           # Multi-payment checkout processor
├── database.sql           # MySQL schema & seed data
├── index.php              # Storefront product catalog
├── login.php              # Role-aware login page
├── logout.php             # Session destroyer
├── orders.php             # Customer order history & visual tracking timeline
├── register.php           # Customer registration page
├── setup.php              # One-click database & demo user installer
└── README.md              # Project documentation
```

---

## Installation & Setup Guide

1. **Prerequisites:** Install **XAMPP**, **WAMP**, **Laragon**, or **PHP 8.0+ with MySQL/MariaDB**.
2. **Place Files:** Extract the `php_ecommerce_app` folder into your web server root (e.g., `C:\xampp\htdocs\php_ecommerce_app` or `/var/www/html/php_ecommerce_app`).
3. **Configure Database (Optional):** Open `includes/config.php` if your MySQL username/password differs from `root` / `""` (empty password).
4. **Run One-Click Installer:** Start Apache and MySQL, then visit:
   ```text
   http://localhost/php_ecommerce_app/setup.php
   ```
   *(Alternatively, import `database.sql` directly via phpMyAdmin.)*
5. **Launch Storefront:** Open `http://localhost/php_ecommerce_app/index.php`.

---

## Demo Login Credentials

| Role | Email | Password | Access Scope |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@shop.com` | `admin123` | Full Admin Panel, Product CRUD, Payment/Order Updates, User Roles |
| **Customer** | `user@shop.com` | `user123` | Catalog, Cart, Multi-Payment Checkout, Order Tracking |
