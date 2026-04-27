# TJ Grill — Backend Setup Guide

## Prerequisites

- **XAMPP** (Apache + MySQL) — PHP 7.4+ required
- MySQL 8.0+ (included with XAMPP)

---

## Quick Setup

### 1. Database

1. Start **Apache** and **MySQL** in XAMPP Control Panel.
2. Open phpMyAdmin → http://localhost/phpmyadmin
3. Import the schema file:
   - Click **Import** → select `database/schema.sql` → click **Go**
   - This creates the `tjgrill_db` database with all 13 tables and seed data.

### 2. Configuration

1. Copy the environment template:
   ```
   cp config/.env.example config/.env
   ```
2. Edit `config/.env` with your settings:
   ```ini
   DB_HOST=localhost
   DB_NAME=tjgrill_db
   DB_USER=root
   DB_PASS=
   ```
   The defaults work with a standard XAMPP installation.

### 3. Access the Site

Navigate to: `http://localhost/TJGill(trialanderror) (2)/TJGill(trialanderror)/`

---

## Project Structure

```
TJGill(trialanderror)/
├── index.php              # Homepage (reviews from DB)
├── menu.php               # Menu page (items from DB)
├── checkout.php           # Checkout (orders via API)
├── catering.php           # Catering form (via API)
├── .htaccess              # Security headers & access rules
│
├── api/                   # RESTful API endpoints
│   ├── auth/              # register, login, logout, profile
│   ├── menu/              # categories, items, item
│   ├── cart/              # get, add, update, remove, clear
│   ├── orders/            # place, history, details, track
│   ├── reviews/           # list, submit, stats
│   ├── catering/          # submit, availability
│   ├── contact/           # submit
│   ├── settings/          # public
│   └── admin/             # dashboard, orders, menu, reviews,
│                          # catering, messages, settings, users
│
├── classes/               # Domain logic classes
│   ├── Auth.php           # Authentication & sessions
│   ├── Cart.php           # Cart management
│   ├── Mailer.php         # Email notifications
│   ├── MenuItem.php       # Menu CRUD
│   ├── Order.php          # Order processing
│   ├── Response.php       # JSON response helper
│   ├── Review.php         # Review moderation
│   ├── User.php           # User profiles
│   └── Validator.php      # Input validation
│
├── config/                # Configuration
│   ├── app.php            # Central config loader
│   ├── .env               # Environment variables (not committed)
│   └── .env.example       # Template
│
├── database/              # Database layer
│   ├── config.php         # PDO connection singleton
│   ├── Database.php       # Query helper class
│   └── schema.sql         # Full MySQL schema
│
├── middleware/             # Request middleware
│   ├── cors.php           # CORS headers
│   ├── auth.php           # User authentication check
│   └── admin.php          # Admin authorization check
│
├── logs/                  # Error & mail logs (auto-created)
├── css/main.css           # Stylesheet
├── js/main.js             # Frontend JavaScript
└── assets/images/         # Static images
```

---

## API Reference

All API endpoints return JSON in this format:
```json
{
  "success": true,
  "message": "...",
  "data": { ... },
  "errors": []
}
```

### Public Endpoints (no auth required)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/menu/categories.php` | List active categories |
| GET | `/api/menu/items.php?category=slug` | Items by category |
| GET | `/api/menu/items.php?featured=true` | Featured items |
| GET | `/api/menu/item.php?id=1` | Single item details |
| GET | `/api/reviews/list.php` | Approved reviews |
| GET | `/api/reviews/stats.php` | Review statistics |
| POST | `/api/reviews/submit.php` | Submit a review |
| POST | `/api/catering/submit.php` | Submit catering inquiry |
| GET | `/api/catering/availability.php?date=YYYY-MM-DD` | Check date availability |
| POST | `/api/contact/submit.php` | Send contact message |
| GET | `/api/settings/public.php` | Public store settings |
| GET | `/api/orders/track.php?order_number=TJG-XXXXXX` | Track order |
| POST | `/api/orders/place.php` | Place an order |

### Auth Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/auth/register.php` | Register new user |
| POST | `/api/auth/login.php` | Login (user or admin) |
| POST | `/api/auth/logout.php` | Logout |
| GET/PUT | `/api/auth/profile.php` | Get/update profile |

### Cart Endpoints (session-based)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/cart/get.php` | Get current cart |
| POST | `/api/cart/add.php` | Add item to cart |
| PUT | `/api/cart/update.php` | Update item quantity |
| DELETE | `/api/cart/remove.php` | Remove item |
| DELETE | `/api/cart/clear.php` | Clear entire cart |

### Admin Endpoints (require admin login)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/admin/dashboard.php` | Dashboard overview stats |
| GET/PUT | `/api/admin/orders.php` | Manage orders |
| GET/POST/PUT/DELETE | `/api/admin/menu.php` | Manage menu items |
| GET/PUT | `/api/admin/reviews.php` | Moderate reviews |
| GET/PUT | `/api/admin/catering.php` | Manage catering inquiries |
| GET/PUT | `/api/admin/messages.php` | Manage contact messages |
| GET/PUT | `/api/admin/settings.php` | Manage store settings |
| GET | `/api/admin/users.php` | List registered users |

---

## Security Features

- **SQL Injection**: All queries use PDO prepared statements
- **XSS**: All output escaped with `htmlspecialchars()`
- **CSRF**: Token-based protection on authenticated endpoints
- **Password Hashing**: bcrypt with cost factor 12
- **Rate Limiting**: Login attempts (5 per 15 min), reviews (1 per 24h per IP)
- **Session Security**: HttpOnly cookies, strict mode, periodic ID regeneration
- **Security Headers**: X-Content-Type-Options, X-Frame-Options, CSP, XSS-Protection
- **Directory Protection**: `.htaccess` blocks access to config, classes, logs

---

## Default Admin Account

After importing `schema.sql`, the default admin credentials are:

- **Email**: `admin@tjgrill.com`
- **Password**: `admin123` (bcrypt hashed in the seed data)

**Important**: Change this password immediately in production.

---

## Development Notes

- Emails are **logged** to `logs/mail.log` instead of sent (dev mode)
- Set `APP_ENV=production` in `.env` to enable real email sending
- The frontend uses **localStorage** for cart and the API for order placement
- Reviews go through **admin moderation** before appearing on the site
- Menu items and categories are loaded from the database with a static fallback
