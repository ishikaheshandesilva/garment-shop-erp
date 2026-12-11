# Garment Factory & Retail Shop Management System (ERP)

A role-based PHP 8 & MySQL Enterprise Resource Planning (ERP) web application built to manage dual-unit operations: a **Ladies' Garment Manufacturing Unit** and a **Retail Shop**.

## Key Features
- **Garment Factory Unit:** Product categorization, daily batch tracking, scalable worker roster (supports daily, monthly, and piece-rate wages), regular hours, off/leave tracking, overtime (O/T) payroll, and separate electricity billing.
- **Retail Shop Unit:** Atomic factory-to-shop stock transfers, support for both in-house and external supplier items, daily POS sales, staff shift/O/T tracking, and separate electricity/water utility tracking.
- **Multi-Channel Revenue Tracking:** Separates sales across Retail Shop POS, Direct Wholesale Buyers, Social Media, and Website orders.
- **Security Controls:** PDO prepared statements (SQLi defense), CSRF tokens on state-changing forms, `HttpOnly` + `SameSite=Strict` session cookies, `bcrypt` password hashing, and Role-Based Access Control (RBAC).

## Local Setup (XAMPP)
1. Clone into `C:\xampp\htdocs\garment-shop-erp`.
2. Start **Apache** and **MySQL** in XAMPP.
3. Import `database/schema.sql` via phpMyAdmin (`http://localhost/phpmyadmin`).
4. Copy `.env.example` to `.env` and configure your database credentials.
5. Open `http://localhost/garment-shop-erp` in your browser.