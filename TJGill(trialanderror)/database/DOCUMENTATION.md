# 📦 TJ Grill — Database Schema Documentation

## Complete Line-by-Line Explanation of `schema.sql`

> **Author:** TJ Grill Development Team  
> **Database:** MySQL 8.0+ (via XAMPP)  
> **Engine:** InnoDB  
> **Created:** February 9, 2026

---

## 📋 Table of Contents

1. [Overview & Architecture](#1-overview--architecture)
2. [Entity Relationship Diagram (Text)](#2-entity-relationship-diagram-text)
3. [Section 1 — Database Creation](#3-section-1--database-creation)
4. [Section 2 — Users Table](#4-section-2--users-table)
5. [Section 3 — Admins Table](#5-section-3--admins-table)
6. [Section 4 — Categories Table](#6-section-4--categories-table)
7. [Section 5 — Menu Items Table](#7-section-5--menu-items-table)
8. [Section 6 — Orders Table](#8-section-6--orders-table)
9. [Section 7 — Order Items Table](#9-section-7--order-items-table)
10. [Section 8 — Cart Table](#10-section-8--cart-table)
11. [Section 9 — Cart Items Table](#11-section-9--cart-items-table)
12. [Section 10 — Catering Inquiries Table](#12-section-10--catering-inquiries-table)
13. [Section 11 — Reviews Table](#13-section-11--reviews-table)
14. [Section 12 — Contact Messages Table](#14-section-12--contact-messages-table)
15. [Section 13 — Store Settings Table](#15-section-13--store-settings-table)
16. [Section 14 — Performance Indexes](#16-section-14--performance-indexes)
17. [Section 15-18 — Seed Data](#17-sections-15-18--seed-data)
18. [Section 19 — Default Admin](#18-section-19--default-admin)
19. [How to Run This Schema](#19-how-to-run-this-schema)
20. [Quick Reference — All Tables Summary](#20-quick-reference--all-tables-summary)

---

## 1. Overview & Architecture

The TJ Grill database (`tjgrill_db`) is designed to convert the current static frontend website into a **full-stack PHP + MySQL** application. It supports:

| Feature | Source Page | Tables Involved |
|---|---|---|
| User registration & login | All pages | `users`, `admins` |
| Dynamic menu display | `menu.php` | `categories`, `menu_items` |
| Shopping cart (server-side) | `menu.php` | `cart`, `cart_items` |
| Order placement & tracking | `checkout.php` | `orders`, `order_items` |
| Catering inquiry form | `catering.php` | `catering_inquiries` |
| Customer reviews | `index.php` | `reviews` |
| Contact messages | `index.php` | `contact_messages` |
| Configurable store info | Footer/all pages | `store_settings` |

### Why InnoDB?

Every table uses `ENGINE=InnoDB` because:
- ✅ **Foreign key support** — enforces referential integrity between related tables
- ✅ **ACID transactions** — ensures order placement is atomic (all-or-nothing)
- ✅ **Row-level locking** — better concurrent performance for a web application
- ✅ **Crash recovery** — automatic recovery after unexpected shutdowns

### Why utf8mb4?

Every table uses `CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci` because:
- ✅ Supports **Filipino/Tagalog** characters and diacritics
- ✅ Supports **emojis** in reviews and messages (e.g., 🔥🍖)
- ✅ Supports the **₱ (Philippine Peso)** symbol in text fields
- ✅ `unicode_ci` provides **case-insensitive** sorting and searching

---

## 2. Entity Relationship Diagram (Text)

```
┌──────────────┐       ┌──────────────────┐       ┌──────────────┐
│    users     │       │    categories     │       │    admins    │
│──────────────│       │──────────────────│       │──────────────│
│ PK user_id   │       │ PK category_id   │       │ PK admin_id  │
│    first_name│       │    name           │       │    full_name │
│    last_name │       │    slug           │       │    email     │
│    email     │       │    sort_order     │       │    password  │
│    password  │       └────────┬─────────┘       │    role      │
│    phone     │                │ 1:N              └──────────────┘
└──┬───┬───┬───┘                │
   │   │   │           ┌───────┴──────────┐
   │   │   │           │   menu_items     │
   │   │   │           │─────────────────│
   │   │   │           │ PK item_id       │
   │   │   │           │ FK category_id   │
   │   │   │           │    name, price   │
   │   │   │           └──┬────────┬──────┘
   │   │   │              │        │
   │   │   │    ┌─────────┘        └─────────┐
   │   │   │    │                            │
   │   │  1:N  1:N                          1:N
   │   │   │    │                            │
   │   │   ▼    ▼                            ▼
   │   │ ┌──────────────┐          ┌──────────────────┐
   │   │ │  cart_items   │          │  order_items     │
   │   │ │──────────────│          │──────────────────│
   │   │ │ FK cart_id    │          │ FK order_id      │
   │   │ │ FK item_id    │          │ FK item_id       │
   │   │ │    quantity   │          │    quantity       │
   │   │ └──────┬───────┘          │    unit_price     │
   │   │        │ N:1              └────────┬─────────┘
   │   │        ▼                           │ N:1
   │   │ ┌──────────────┐                  ▼
   │   │ │    cart       │          ┌──────────────────┐
   │   │ │──────────────│          │    orders         │
   │   │ │ PK cart_id    │          │──────────────────│
   │   │ │ FK user_id    │◄─┐      │ PK order_id      │
   │   │ └──────────────┘  │      │ FK user_id        │◄─┐
   │   │                    │      │    order_number   │  │
   │   └────────────────────┘      │    total_amount   │  │
   │          1:1                  └──────────────────┘  │
   │                                                      │
   ├──────────────────────────────────────────────────────┘
   │           1:N
   │
   ├──► ┌──────────────────────┐
   │    │  catering_inquiries  │
   │    │──────────────────────│
   │    │ PK inquiry_id        │
   │    │ FK user_id (optional)│
   │    │    event_type, date  │
   │    └──────────────────────┘
   │
   └──► ┌──────────────────┐
        │    reviews        │
        │──────────────────│
        │ PK review_id     │
        │ FK user_id (opt) │
        │    rating, text  │
        └──────────────────┘

┌──────────────────┐       ┌──────────────────┐
│ contact_messages │       │  store_settings  │
│──────────────────│       │──────────────────│
│ PK message_id   │       │ PK setting_id    │
│    full_name     │       │    setting_key   │
│    email, msg    │       │    setting_value │
└──────────────────┘       └──────────────────┘
```

---

## 3. Section 1 — Database Creation

```sql
DROP DATABASE IF EXISTS tjgrill_db;
```
**Line explanation:** Drops (deletes) the database if it already exists. This ensures a clean slate when running the schema during development. **⚠️ Remove this line in production** — it will destroy all data.

```sql
CREATE DATABASE tjgrill_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```
**Line-by-line:**
- `CREATE DATABASE tjgrill_db` — Creates a new database named `tjgrill_db`.
- `CHARACTER SET utf8mb4` — Sets the default character encoding to **utf8mb4**, which supports all Unicode characters including emojis and the ₱ symbol. Standard `utf8` in MySQL only supports up to 3-byte characters; `utf8mb4` supports the full 4-byte range.
- `COLLATE utf8mb4_unicode_ci` — Sets the collation (sorting/comparison rules). `unicode_ci` means **case-insensitive** comparisons using Unicode rules, so searching for "pork" will also match "Pork" and "PORK".

```sql
USE tjgrill_db;
```
**Line explanation:** Switches the active database context to `tjgrill_db` so all subsequent `CREATE TABLE` and `INSERT` statements execute within this database.

---

## 4. Section 2 — Users Table

**Purpose:** Stores customer accounts for everyone who registers on the website.

```sql
CREATE TABLE users (
```
**Line explanation:** Begins the definition of the `users` table.

### Column Breakdown

| Line | Column | Type | Explanation |
|---|---|---|---|
| `user_id INT AUTO_INCREMENT PRIMARY KEY` | `user_id` | `INT` | Unique numeric ID for each user. `AUTO_INCREMENT` means MySQL automatically assigns the next number (1, 2, 3...). `PRIMARY KEY` makes this the main lookup column with a clustered index. |
| `first_name VARCHAR(100) NOT NULL` | `first_name` | `VARCHAR(100)` | Stores up to 100 characters for the first name. `NOT NULL` means this field is required — a user cannot be created without a first name. Maps to the "First Name" field in `checkout.php`. |
| `last_name VARCHAR(100) NOT NULL` | `last_name` | `VARCHAR(100)` | Same as above but for the last name. Matches the "Last Name" checkout field. |
| `email VARCHAR(255) NOT NULL UNIQUE` | `email` | `VARCHAR(255)` | Email address used for login and communication. `NOT NULL` = required. `UNIQUE` = no two users can register with the same email. 255 chars covers the maximum email length per RFC 5321. |
| `password VARCHAR(255) NOT NULL` | `password` | `VARCHAR(255)` | Stores the **hashed** password (never plaintext). PHP's `password_hash()` with `PASSWORD_DEFAULT` (bcrypt) outputs a 60-character string, but 255 chars provides headroom for future algorithms like Argon2 which produce longer hashes. |
| `phone VARCHAR(20) DEFAULT NULL` | `phone` | `VARCHAR(20)` | Philippine phone number (e.g., "+639171234567"). `DEFAULT NULL` means it's optional — users can add it later. 20 chars accommodates international formats with country codes. |
| `avatar VARCHAR(500) DEFAULT NULL` | `avatar` | `VARCHAR(500)` | File path to the user's profile image. Optional (NULL by default). Stored as a relative path like `assets/images/users/avatar_123.jpg`. |
| `is_verified TINYINT(1) DEFAULT 0` | `is_verified` | `TINYINT(1)` | Boolean flag (0 or 1) indicating if the user verified their email. `TINYINT(1)` is MySQL's convention for boolean. Default `0` = not verified. |
| `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP` | `created_at` | `TIMESTAMP` | Automatically records the exact date and time when the user registered. `CURRENT_TIMESTAMP` means MySQL fills this in automatically on `INSERT`. |
| `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | `updated_at` | `TIMESTAMP` | Records when the user profile was last modified. `ON UPDATE CURRENT_TIMESTAMP` means MySQL automatically updates this value whenever any column in the row changes. |

```sql
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```
**Line explanation:** Closes the table definition. `ENGINE=InnoDB` enables foreign keys and transactions. The charset/collation is repeated at table level to ensure consistency regardless of database-level defaults.

---

## 5. Section 3 — Admins Table

**Purpose:** Stores admin/staff accounts for the backend dashboard. Kept **separate from `users`** for security — if the users table is compromised, admin credentials remain safe.

### Key Column Explanations

| Column | Explanation |
|---|---|
| `admin_id INT AUTO_INCREMENT PRIMARY KEY` | Same concept as `user_id` — auto-incrementing unique identifier. |
| `full_name VARCHAR(200) NOT NULL` | Admin's display name for the dashboard (e.g., "TJ Grill Admin"). |
| `email VARCHAR(255) NOT NULL UNIQUE` | Admin login email. `UNIQUE` prevents duplicate admin accounts. |
| `password VARCHAR(255) NOT NULL` | Bcrypt-hashed password, same strategy as the users table. |
| `role ENUM('super_admin', 'staff') DEFAULT 'staff'` | **ENUM** restricts the value to exactly two options. `super_admin` has full access (can manage other admins, delete data). `staff` has limited access (can view orders, update statuses). Default is `staff` for safety — new admins start with minimal permissions. |

---

## 6. Section 4 — Categories Table

**Purpose:** Represents the **menu tabs** on `menu.php`. Currently there are 4: "Pork BBQ", "Chicken & Beef", "Sides & Rice", and "Drinks".

### Key Column Explanations

| Column | Explanation |
|---|---|
| `name VARCHAR(100) NOT NULL` | The display name shown on the tab button (e.g., "Pork BBQ"). |
| `slug VARCHAR(100) NOT NULL UNIQUE` | URL-friendly identifier. Must be unique. Maps directly to the `data-tab` attributes in `menu.php` (e.g., `data-tab="pork"` → `slug="pork"`). Used in API endpoints like `/api/menu?category=pork`. |
| `description TEXT DEFAULT NULL` | Optional long description for admin reference or SEO `<meta>` tags. `TEXT` type supports up to 65,535 characters. |
| `sort_order INT DEFAULT 0` | Controls which tab appears first. Lower numbers appear first. Pork=1, Chicken=2, Sides=3, Drinks=4. Allows reordering tabs without changing code. |
| `is_active TINYINT(1) DEFAULT 1` | Boolean to show/hide an entire category. Set to `0` to temporarily hide a tab (e.g., during seasonal changes). Default `1` = visible. |

---

## 7. Section 5 — Menu Items Table

**Purpose:** Stores every food/drink item shown on the menu page. This is the **core product table** of the application.

### Key Column Explanations

| Column | Explanation |
|---|---|
| `category_id INT NOT NULL` | **Foreign key** linking to `categories.category_id`. Determines which tab this item appears under. `NOT NULL` means every item must belong to a category. |
| `name VARCHAR(200) NOT NULL` | Display name (e.g., "Pork BBQ Skewers"). Maps to the `data-title` attribute on each `.menu-card` in `menu.php`. |
| `slug VARCHAR(200) NOT NULL UNIQUE` | URL-friendly name (e.g., "pork-bbq-skewers"). `UNIQUE` prevents duplicate slugs. Used for SEO-friendly URLs like `/menu/pork-bbq-skewers`. |
| `short_description VARCHAR(500)` | Brief text shown on the menu card (the `<p class="description">` element). Limited to 500 chars to keep cards compact. |
| `full_description TEXT` | Detailed text shown in the modal popup when the user clicks "Click to view details". Maps to `data-description` attribute. `TEXT` type allows rich, detailed descriptions. |
| `price DECIMAL(10, 2) NOT NULL` | Price in Philippine Pesos. `DECIMAL(10,2)` means up to 10 digits total with 2 decimal places (max ₱99,999,999.99). **DECIMAL is used instead of FLOAT/DOUBLE** because floating-point types can introduce rounding errors in financial calculations (e.g., ₱45.00 might store as ₱44.999999...). |
| `price_unit VARCHAR(20) DEFAULT NULL` | Optional unit label appended to price display. `'/pc'` for per-piece items (Skewers at ₱45/pc, Isaw at ₱30/pc). `NULL` for flat-price items (Pork Liempo at ₱180). |
| `image_url VARCHAR(500)` | Full-size image URL for the modal popup and card background. Currently uses Unsplash URLs. Can be changed to local paths when images are self-hosted. |
| `thumbnail_url VARCHAR(500)` | Smaller image version for cart sidebar and checkout display. Reduces bandwidth by loading smaller images where full resolution isn't needed. |
| `is_available TINYINT(1) DEFAULT 1` | Boolean to toggle item availability. Set to `0` when an item is sold out. The menu page queries `WHERE is_available = 1` to only show purchasable items. |
| `is_featured TINYINT(1) DEFAULT 0` | Boolean to highlight special items on the homepage or top of menu. Set to `1` for signature dishes like Pork BBQ Skewers and Chicken Inasal. |
| `sort_order INT DEFAULT 0` | Display order within a category. Lower = shown first. Allows drag-and-drop reordering in an admin panel. |

### Foreign Key Constraint

```sql
CONSTRAINT fk_menu_category
    FOREIGN KEY (category_id) REFERENCES categories(category_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
```
- `FOREIGN KEY (category_id) REFERENCES categories(category_id)` — Enforces that every `category_id` in `menu_items` must exist in the `categories` table. Prevents orphaned items.
- `ON DELETE CASCADE` — If a category is deleted, **all its menu items are automatically deleted too**. This prevents orphaned records.
- `ON UPDATE CASCADE` — If a `category_id` is changed in `categories`, it's automatically updated in all related `menu_items` rows.

---

## 8. Section 6 — Orders Table

**Purpose:** Records every order placed through `checkout.php`. This is the **most critical table** — it captures the complete snapshot of a purchase including delivery info, payment, and lifecycle status.

### Delivery Information Columns

These columns mirror the checkout form fields exactly:

| Column | Maps to Checkout Field | Explanation |
|---|---|---|
| `first_name` | "First Name *" | Stored separately from user account because a customer may order for someone else. |
| `last_name` | "Last Name *" | Same as above. |
| `email` | "Email Address *" | Used for order confirmation emails. |
| `phone` | "Contact Number *" | Used by delivery rider for coordination. |
| `street_address` | "Street Address *" | Full street address for delivery. |
| `barangay` | "Barangay *" | Philippine-specific subdivision for precise location. |
| `city` | "City *" | City name for the delivery area. |
| `landmark` | "Landmark (Optional)" | Helps riders find the exact location. `DEFAULT NULL` = optional. |

### Scheduling Columns

| Column | Explanation |
|---|---|
| `delivery_date DATE NOT NULL` | The `DATE` type stores only the date (no time). Maps to the date picker in checkout. Minimum is tomorrow (enforced by PHP, not SQL). |
| `delivery_time VARCHAR(20) NOT NULL` | Stores the selected time slot string (e.g., "10:00-11:00"). Matches the `<select>` options in `checkout.php`. |

### Financial Columns

| Column | Explanation |
|---|---|
| `subtotal DECIMAL(10,2) NOT NULL` | Sum of all (unit_price × quantity) before fees. Calculated by PHP during order placement. |
| `delivery_fee DECIMAL(10,2) DEFAULT 50.00` | Currently fixed at ₱50.00 (matching the hardcoded value in `checkout.php`). Can be made dynamic via `store_settings`. |
| `total_amount DECIMAL(10,2) NOT NULL` | `subtotal + delivery_fee`. The final amount the customer pays. |
| `payment_method ENUM('cod','gcash','bank') NOT NULL DEFAULT 'cod'` | Maps to the 3 radio buttons in checkout: Cash on Delivery, GCash, Bank Transfer. `ENUM` restricts to only valid options. |
| `payment_status ENUM('pending','paid','failed','refunded') DEFAULT 'pending'` | Tracks payment lifecycle. `pending` = awaiting payment/COD. Changes to `paid` when confirmed. |

### Order Lifecycle Status

```sql
order_status ENUM('pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled')
             DEFAULT 'pending'
```

This column tracks the order through its fulfillment pipeline:

```
pending → confirmed → preparing → out_for_delivery → delivered
    └──────────────────────────────────────────────→ cancelled
```

| Status | Meaning |
|---|---|
| `pending` | Just placed, awaiting admin confirmation |
| `confirmed` | Admin has acknowledged the order |
| `preparing` | Kitchen is actively making the food |
| `out_for_delivery` | Rider has picked up the order |
| `delivered` | Successfully delivered to customer |
| `cancelled` | Order was cancelled at any stage |

### Foreign Key

```sql
CONSTRAINT fk_order_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE SET NULL
```
- `ON DELETE SET NULL` — If a user deletes their account, their orders **are preserved** (for business records) but `user_id` becomes `NULL`. This differs from `CASCADE` because we never want to lose order history.

---

## 9. Section 7 — Order Items Table

**Purpose:** Stores each individual line item within an order. One order has many order items (one-to-many).

### Why Store Price Snapshots?

```sql
item_name  VARCHAR(200) NOT NULL,
unit_price DECIMAL(10,2) NOT NULL,
```

These columns store **copies** of the item name and price **at the time of ordering**. This is critical because:
- Menu prices may increase/decrease over time
- Items may be renamed or deleted
- Historical orders must always show what the customer actually paid

Without snapshots, if "Pork BBQ Skewers" price changes from ₱45 to ₱55, all old orders would incorrectly show ₱55.

### Line Total

```sql
line_total DECIMAL(10,2) NOT NULL
```
Pre-calculated `unit_price × quantity`. Stored to avoid recalculating on every query. The order's `subtotal` is the sum of all `line_total` values.

---

## 10. Section 8 — Cart Table

**Purpose:** Replaces the current `localStorage` (`tjGrillCart`) approach with a **server-side database-backed cart**.

### Why Server-Side Cart?

| localStorage (Current) | Database Cart (New) |
|---|---|
| Lost when browser data is cleared | Persists permanently |
| Only on one device | Accessible from any device |
| No analytics possible | Admin can see abandoned carts |
| No capacity for guest → user migration | Cart survives login/logout |

```sql
user_id INT NOT NULL UNIQUE
```
`UNIQUE` ensures **one cart per user**. If you try to create a second cart for the same user, MySQL will reject it.

---

## 11. Section 9 — Cart Items Table

**Purpose:** Individual items inside a user's shopping cart. This is the database equivalent of each object in the `tjGrillCart` localStorage array.

### Unique Constraint

```sql
UNIQUE KEY unique_cart_item (cart_id, item_id)
```
This **composite unique key** prevents the same item from appearing twice in a cart. Instead of inserting a duplicate, PHP should use:
```sql
INSERT INTO cart_items (cart_id, item_id, quantity) VALUES (?, ?, 1)
ON DUPLICATE KEY UPDATE quantity = quantity + 1;
```

---

## 12. Section 10 — Catering Inquiries Table

**Purpose:** Stores every catering form submission from `catering.php`. Maps 1:1 to the form fields.

### Form Field Mapping

| Form Field | Database Column | Notes |
|---|---|---|
| "Full Name" | `full_name` | |
| "Email Address" | `email` | |
| "Contact Number" | `phone` | |
| "Type of Event" dropdown | `event_type` | ENUM matching the 5 `<option>` values exactly |
| "Preferred Event Date" | `event_date` | `DATE` type |
| "Number of Guests" | `guest_count` | `INT`, minimum 10 (validated by HTML `min="10"` and PHP) |
| "Event Location" | `event_location` | |
| "Specific Needs/Menu Requests" | `special_requests` | Optional `TEXT` field |

### Inquiry Lifecycle Status

```
new → reviewed → quoted → confirmed
                    └───→ declined
```

| Status | Meaning |
|---|---|
| `new` | Just submitted, admin hasn't seen it |
| `reviewed` | Admin has read the inquiry |
| `quoted` | A price was sent to the customer (`quoted_price` column filled) |
| `confirmed` | Customer accepted, event is booked |
| `declined` | Cancelled by either party |

### Admin-Only Columns

| Column | Explanation |
|---|---|
| `admin_notes TEXT` | Internal notes visible only to admins (e.g., "Spoke with customer, prefers seafood menu"). |
| `quoted_price DECIMAL(12,2)` | The catering quote amount. `DECIMAL(12,2)` supports up to ₱9,999,999,999.99 — sufficient for large events. `NULL` until a quote is generated. |

---

## 13. Section 11 — Reviews Table

**Purpose:** Stores customer reviews displayed in the reviews section on `index.php`. Replaces the currently hardcoded HTML review cards.

### Key Columns

| Column | Explanation |
|---|---|
| `reviewer_name VARCHAR(200) NOT NULL` | Display name (e.g., "Maria L."). Maps to the "Your Name" field in the review form. |
| `review_text TEXT NOT NULL` | The actual review content. `TEXT` supports reviews of any length. |
| `rating TINYINT NOT NULL` | Star rating from 1 to 5. `TINYINT` is the smallest integer type (1 byte, range 0-255), perfect for a 1-5 scale. |
| `is_verified TINYINT(1) DEFAULT 0` | Controls the "✓ Verified" badge shown on the review card. Set by admin to confirm the reviewer is a real customer. |
| `is_featured TINYINT(1) DEFAULT 0` | Controls whether the review appears in the larger "featured" card style. Currently, Maria L.'s review is featured. |

### CHECK Constraint

```sql
CONSTRAINT chk_rating CHECK (rating >= 1 AND rating <= 5)
```
This **CHECK constraint** ensures the rating is always between 1 and 5 at the database level. Even if PHP validation fails, MySQL will reject invalid ratings. This is a defense-in-depth strategy.

### Moderation Status

```sql
status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending'
```
- `pending` — New reviews are hidden from the public until admin approves them
- `approved` — Visible on the homepage (`WHERE status = 'approved'`)
- `rejected` — Hidden permanently (spam/inappropriate content)

This prevents spam, fake, or offensive reviews from appearing on the website.

---

## 14. Section 12 — Contact Messages Table

**Purpose:** Provides a database inbox for customer messages. The current website has contact info in the footer but no submission form — this table is **future-ready** for when a contact form is added.

### Columns

| Column | Explanation |
|---|---|
| `full_name VARCHAR(200) NOT NULL` | Sender's name. |
| `email VARCHAR(255) NOT NULL` | Reply-to email address. |
| `subject VARCHAR(300) DEFAULT NULL` | Optional message subject line. |
| `message TEXT NOT NULL` | The full message body. |
| `is_read TINYINT(1) DEFAULT 0` | Boolean flag for admin inbox. `0` = unread (highlighted), `1` = read. |

This table intentionally has **no foreign key to users** because anyone (registered or not) should be able to send a message.

---

## 15. Section 13 — Store Settings Table

**Purpose:** A **key-value store** for all configurable restaurant information. This allows admins to update business details (address, hours, delivery fee) from a dashboard without editing PHP/HTML files.

### How It Works

```sql
setting_key   VARCHAR(100) NOT NULL UNIQUE,
setting_value TEXT NOT NULL,
```

Each row is a name-value pair:

| setting_key | setting_value | Used In |
|---|---|---|
| `store_name` | `TJ Grill` | Header logo text |
| `store_tagline` | `Authentic Filipino BBQ` | Page `<title>` tags |
| `store_address` | `7624 Guijo St. San Antonio Village, Makati City` | Footer |
| `store_email` | `rickleyjoaquin@gmail.com` | Footer |
| `store_phone` | `(+63) 917 980 7269` | Footer |
| `hours_weekday` | `10:00 AM to 9:00 PM` | Footer hours table |
| `hours_weekend` | `10:00 AM to 11:00 PM` | Footer hours table |
| `delivery_fee` | `50.00` | Checkout calculation |
| `catering_min_guests` | `10` | Catering form validation |
| `social_facebook` | `https://www.facebook.com/...` | Footer social link |
| `google_maps_embed` | Full embed URL | Location section iframe |
| `currency_symbol` | `₱` | Price display formatting |

### PHP Usage Example

```php
// Fetch a setting
$stmt = $pdo->prepare("SELECT setting_value FROM store_settings WHERE setting_key = ?");
$stmt->execute(['delivery_fee']);
$deliveryFee = (float) $stmt->fetchColumn();
```

---

## 16. Section 14 — Performance Indexes

**Purpose:** Indexes are data structures that speed up data retrieval. Without indexes, MySQL must scan every row in a table (full table scan). With indexes, it can jump directly to matching rows.

### Index Explanations

| Index | Table.Column | Query It Speeds Up |
|---|---|---|
| `idx_menu_category` | `menu_items.category_id` | "Get all items in the Pork BBQ category" — runs on every menu page load |
| `idx_menu_available` | `menu_items.is_available` | "Get only available items" — used alongside the category filter |
| `idx_order_user` | `orders.user_id` | "Get all orders for user #42" — used in order history page |
| `idx_order_status` | `orders.order_status` | "Get all pending orders" — used constantly in admin dashboard |
| `idx_order_number` | `orders.order_number` | "Find order TJG-123456" — used for order tracking lookup |
| `idx_order_delivery_date` | `orders.delivery_date` | "Get all orders for February 15" — used for daily delivery planning |
| `idx_orderitems_order` | `order_items.order_id` | "Get all items in order #100" — used on every order detail page |
| `idx_review_status` | `reviews.status` | "Get all approved reviews" — runs on every homepage load |
| `idx_review_featured` | `reviews.is_featured` | "Get the featured review" — used to render the large review card |
| `idx_catering_status` | `catering_inquiries.status` | "Get all new inquiries" — used in admin inbox |
| `idx_catering_date` | `catering_inquiries.event_date` | "Get upcoming events" — used for catering calendar |

### Why Not Index Everything?

Indexes speed up reads but **slow down writes** (INSERT, UPDATE, DELETE) because MySQL must update the index structure. The indexes above are chosen for columns that are:
1. Frequently used in `WHERE` clauses
2. Used in `JOIN` conditions
3. Used in `ORDER BY` clauses

---

## 17. Sections 15-18 — Seed Data

### Categories Seed (Section 15)

Inserts 4 rows matching the current menu tabs:

| category_id | name | slug | sort_order |
|---|---|---|---|
| 1 | Pork BBQ | pork | 1 |
| 2 | Chicken & Beef | chicken | 2 |
| 3 | Sides & Rice | sides | 3 |
| 4 | Drinks | drinks | 4 |

The `slug` values match the `data-tab` attributes in `menu.php`.

### Menu Items Seed (Section 16)

Inserts all 10 menu items currently on the website:

| # | Name | Category | Price | Unit |
|---|---|---|---|---|
| 1 | Pork BBQ Skewers | Pork BBQ | ₱45.00 | /pc |
| 2 | Pork Liempo | Pork BBQ | ₱180.00 | — |
| 3 | Isaw | Pork BBQ | ₱30.00 | /pc |
| 4 | Chicken Inasal | Chicken & Beef | ₱150.00 | — |
| 5 | Beef Tapa Skewers | Chicken & Beef | ₱80.00 | /pc |
| 6 | Plain Rice | Sides & Rice | ₱25.00 | — |
| 7 | Garlic Rice | Sides & Rice | ₱35.00 | — |
| 8 | Pancit Bihon | Sides & Rice | ₱120.00 | — |
| 9 | Sago't Gulaman | Drinks | ₱50.00 | — |
| 10 | Softdrinks | Drinks | ₱40.00 | — |

### Reviews Seed (Section 17)

Inserts 6 reviews matching the hardcoded HTML:

| Reviewer | Rating | Featured | Verified |
|---|---|---|---|
| Maria L. | ⭐⭐⭐⭐⭐ | ✅ Yes | ✅ Yes |
| John D. | ⭐⭐⭐⭐⭐ | No | No |
| Sam C. | ⭐⭐⭐⭐⭐ | No | No |
| Mike M. | ⭐⭐⭐⭐⭐ | No | No |
| Sarah R. | ⭐⭐⭐⭐⭐ | No | No |
| Diego Z. | ⭐⭐⭐⭐⭐ | No | No |

### Store Settings Seed (Section 18)

Inserts 12 key-value pairs covering all configurable store info (see Section 13 table above).

---

## 18. Section 19 — Default Admin

```sql
INSERT INTO admins (full_name, email, password, role) VALUES
    ('TJ Grill Admin', 'admin@tjgrill.com', '$2y$10$kJShQLefVgIwuXj7UOQnS.Pxsq3hgt/RLH4NaMTYPp28SQmF25FbC', 'super_admin');
```

Creates one initial admin account:
- **Email:** `admin@tjgrill.com`
- **Password:** The `$2y$10$placeholder...` is a placeholder. In production, generate a real hash using:
  ```php
  echo password_hash('YourSecurePassword', PASSWORD_DEFAULT);
  ```
- **Role:** `super_admin` (full access)
- **⚠️ IMPORTANT:** Change this password immediately after first setup!

---

## 19. How to Run This Schema

### Option A: phpMyAdmin (GUI)

1. Start XAMPP → Start **Apache** and **MySQL**
2. Open browser → `http://localhost/phpmyadmin`
3. Click **"Import"** tab at the top
4. Click **"Choose File"** → select `database/schema.sql`
5. Click **"Go"** to execute
6. You should see `tjgrill_db` in the left sidebar with all 12 tables

### Option B: MySQL Command Line

```bash
# Navigate to the project folder
cd C:\xampp\htdocs\TJGill(trialanderror) (2)\TJGill(trialanderror)

# Run the schema file using MySQL CLI
C:\xampp\mysql\bin\mysql.exe -u root -p < database/schema.sql
```

### Option C: PHP Script

```php
<?php
$host = 'localhost';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass);
$sql = file_get_contents(__DIR__ . '/schema.sql');
$conn->multi_query($sql);
echo "Database created successfully!";
?>
```

---

## 20. Quick Reference — All Tables Summary

| # | Table | Rows (Seed) | Primary Key | Foreign Keys | Purpose |
|---|---|---|---|---|---|
| 1 | `users` | 0 | `user_id` | — | Customer accounts |
| 2 | `admins` | 1 | `admin_id` | — | Admin/staff accounts |
| 3 | `categories` | 4 | `category_id` | — | Menu tab categories |
| 4 | `menu_items` | 10 | `item_id` | `category_id` → `categories` | Food & drink items |
| 5 | `orders` | 0 | `order_id` | `user_id` → `users` | Customer orders |
| 6 | `order_items` | 0 | `order_item_id` | `order_id` → `orders`, `item_id` → `menu_items` | Items per order |
| 7 | `cart` | 0 | `cart_id` | `user_id` → `users` | Persistent carts |
| 8 | `cart_items` | 0 | `cart_item_id` | `cart_id` → `cart`, `item_id` → `menu_items` | Items per cart |
| 9 | `catering_inquiries` | 0 | `inquiry_id` | `user_id` → `users` (optional) | Catering requests |
| 10 | `reviews` | 6 | `review_id` | `user_id` → `users` (optional) | Customer reviews |
| 11 | `contact_messages` | 0 | `message_id` | — | Contact inbox |
| 12 | `store_settings` | 12 | `setting_id` | — | Config key-value store |

### Total Database Objects
- **12 tables** created
- **11 indexes** for query optimization
- **8 foreign key** constraints for referential integrity
- **1 CHECK** constraint for data validation
- **33 seed records** pre-loaded (4 categories + 10 items + 6 reviews + 12 settings + 1 admin)

---

> **Next Steps:** With the schema in place, the next phase is creating the PHP backend API layer (`api/` folder), the database connection config (`database/config.php`), and refactoring the `.php` pages to fetch data dynamically from MySQL instead of hardcoded HTML.
