# 🛒 Cure Grocery & Sales Inventory Management System

A production-ready, cloud-optimized Web Application for Grocery and Sales Inventory Management, fully upgraded for **PHP 8.2**, **Render Docker Web Services**, and **Aiven Cloud MySQL (SSL Enforced)**.

---

## 🚀 Quick Reference & Default Credentials

| Role | Username | Password | Access URL |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin` | `admin123` | `/pages/index.php` (Admin Tab) |
| **Cashier** | `cashier` | `12345` | `/pages/index.php` (Cashier Tab) |
| **Database Installer** | N/A | N/A | `/db_setup.php` |
| **Health Check (JSON)**| N/A | N/A | `/db_setup.php?json=1` |

---

## 🌐 Live Cloud Deployment Architecture

- **Deployment Platform:** Render Docker Web Service (`php:8.2-apache`)
- **Database Engine:** Aiven Cloud MySQL with SSL Encryption (`require_secure_transport=ON`)
- **Reverse Proxy Protection:** Configured with `UseCanonicalName Off`, `UseCanonicalPhysicalPort Off`, dynamic `$PORT` binding, and `.htaccess` internal port stripping to prevent port `:10000` redirect loops.

---

## ⚙️ Environment Variables (Render & Aiven Cloud)

Configure the following environment variables in your Render Dashboard (`Environment` tab):

| Variable Name | Description | Pre-configured Aiven Value |
| :--- | :--- | :--- |
| `DB_SERVER` | Aiven MySQL Service Host | `mysql-32d19a6e-abadhbihari-33eb.f.aivencloud.com` |
| `DB_PORT` | Aiven Cloud Custom 5-digit Port | `12893` |
| `DB_USERNAME` | Database User | `avnadmin` |
| `DB_PASSWORD` | Database Password | *(Your Aiven Cloud Password)* |
| `DB_NAME` | Database Name | `inventory` |
| `DB_SSL` | Enforce SSL encryption flag | `true` |
| `BASE_URL` | Application root URL (optional) | `https://your-app.onrender.com` |

---

## 🛠️ 1-Click Database Setup (`db_setup.php`)

This repository includes a visual web installer and health checker at `/db_setup.php`:
1. **Live Diagnostics:** Tests both **PDO** and **MySQLi** connectivity with SSL cipher reporting.
2. **1-Click SQL Importer:** Automatically loads `db/inventory.sql` with `FOREIGN_KEY_CHECKS=0` and initializes all 11 tables.
3. **Account Verification:** Confirms that `admin` and `cashier` users are active and ready.
4. **Direct Login:** One-click transition to the login dashboard.

---

## 📦 How to Deploy on Render

1. Log into your [Render Dashboard](https://dashboard.render.com/).
2. Click **New +** &rarr; **Web Service**.
3. Select **Build and deploy from a Git repository** and connect:
   ```
   https://github.com/abadhbiharisd-98/-Store-Grocery-and-Sales-Inventory-System-
   ```
4. Configure service settings:
   - **Environment:** `Docker`
   - **Region:** `Oregon (US West)` or preferred region
   - **Branch:** `main`
   - **Health Check Path:** `/pages/index.php`
5. In the **Environment Variables** section, add your Aiven MySQL credentials:
   - `DB_SERVER`: *Your Aiven MySQL host*
   - `DB_PORT`: *Your Aiven MySQL port (e.g. 26284)*
   - `DB_USERNAME`: *avnadmin*
   - `DB_PASSWORD`: *Your Aiven password*
   - `DB_NAME`: *defaultdb* (or *inventory*)
   - `DB_SSL`: `true`
6. Click **Create Web Service**.
7. Once deployed, visit:
   ```
   https://<your-service-name>.onrender.com/db_setup.php
   ```
   Click **"1-Click Import Database"**, then click **"Go to Login Page"**.

---

## 🔒 PHP 8.x & Reverse Proxy Compatibility Details

1. **PHP 8.2 Compatibility:**
   - Database class properties initialized in constructor (`__construct`) avoiding PHP 8.x property declaration errors.
   - Deprecated `mysql_*` functions removed; replaced with modern PDO and secure MySQLi prepared statements.
   - Null-safety checks added for query results (`mysqli_result` inspection) and session initialization.

2. **Render Reverse Proxy & Port 10000 Fixes:**
   - Dynamic port binding in `start.sh` using `${PORT:-10000}`.
   - Apache configured with `ServerName localhost`, `UseCanonicalName Off`, and `UseCanonicalPhysicalPort Off` to prevent internal port leakage.
   - `.htaccess` rule strips `:10000` port redirects behind TLS termination proxies.
   - Direct file routing (`pages/index.php` and `pages/home.php`) prevents missing-slash redirect issues.
