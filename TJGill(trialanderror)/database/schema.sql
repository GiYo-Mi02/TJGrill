-- ============================================================================
-- TJ GRILL — AUTHENTIC FILIPINO BBQ
-- Full-Stack MySQL Database Schema
-- ============================================================================
-- Database Name : tjgrill_db
-- Engine        : InnoDB (supports transactions and foreign keys)
-- Charset       : utf8mb4 (supports Filipino characters and emojis)
-- Collation     : utf8mb4_unicode_ci (case-insensitive Unicode sorting)
-- Author        : TJ Grill Development Team
-- Created       : 2026-02-09
-- ============================================================================


-- ============================================================================
-- SECTION 1: DATABASE CREATION
-- ============================================================================

-- Drop the database if it already exists to start fresh (development only)
DROP DATABASE IF EXISTS tjgrill_db;

-- Create a new database with full Unicode support (utf8mb4 handles
-- Filipino/Tagalog characters, emojis in reviews, and special symbols like ₱)
CREATE DATABASE tjgrill_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- Switch context to the newly created database
USE tjgrill_db;


-- ============================================================================
-- SECTION 2: USERS TABLE
-- Stores all registered customer accounts. Every customer who places an
-- order or leaves a review will have a record here. Passwords are expected
-- to be hashed with PHP's password_hash() before insertion.
-- ============================================================================

CREATE TABLE users (
    -- Primary key: auto-incrementing unique identifier for each user
    user_id         INT             AUTO_INCREMENT PRIMARY KEY,

    -- Customer's first name (required, max 100 characters)
    first_name      VARCHAR(100)    NOT NULL,

    -- Customer's last name (required, max 100 characters)
    last_name       VARCHAR(100)    NOT NULL,

    -- Email address used for login and order confirmation (must be unique)
    email           VARCHAR(255)    NOT NULL UNIQUE,

    -- Bcrypt-hashed password string (PHP password_hash output is 60 chars,
    -- but 255 allows for future algorithm changes)
    password        VARCHAR(255)    NOT NULL,

    -- Philippine mobile number format: +639XXXXXXXXX (max 20 chars for intl)
    phone           VARCHAR(20)     DEFAULT NULL,

    -- Profile avatar image path stored in assets/images/users/ (nullable)
    avatar          VARCHAR(500)    DEFAULT NULL,

    -- Soft-flag to check if the email has been verified (0=no, 1=yes)
    is_verified     TINYINT(1)      DEFAULT 0,

    -- Timestamp when the account was created (auto-set on INSERT)
    created_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,

    -- Timestamp updated automatically whenever the row is modified
    updated_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECTION 3: ADMINS TABLE
-- Stores administrator accounts for managing the backend dashboard.
-- Admins can manage menu items, view orders, handle catering inquiries,
-- and moderate reviews. Separate from the users table for security isolation.
-- ============================================================================

CREATE TABLE admins (
    -- Primary key: unique identifier for each admin
    admin_id        INT             AUTO_INCREMENT PRIMARY KEY,

    -- Admin's full display name shown in the dashboard
    full_name       VARCHAR(200)    NOT NULL,

    -- Admin login email (must be unique across all admins)
    email           VARCHAR(255)    NOT NULL UNIQUE,

    -- Bcrypt-hashed password (same hashing strategy as users table)
    password        VARCHAR(255)    NOT NULL,

    -- Role-based access: 'super_admin' has full access, 'staff' has limited
    role            ENUM('super_admin', 'staff') DEFAULT 'staff',

    -- Timestamp when the admin account was created
    created_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,

    -- Timestamp updated automatically on every modification
    updated_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECTION 4: CATEGORIES TABLE
-- Represents the menu tabs on the website: "Pork BBQ", "Chicken & Beef",
-- "Sides & Rice", and "Drinks". Each menu item belongs to exactly one
-- category. The slug field is used for URL-friendly identifiers.
-- ============================================================================

CREATE TABLE categories (
    -- Primary key: unique identifier for each category
    category_id     INT             AUTO_INCREMENT PRIMARY KEY,

    -- Display name shown on the website tabs (e.g., "Pork BBQ")
    name            VARCHAR(100)    NOT NULL,

    -- URL-friendly version of the name (e.g., "pork-bbq"), used in the
    -- frontend tab data attributes and API endpoints
    slug            VARCHAR(100)    NOT NULL UNIQUE,

    -- Optional description of the category for admin/SEO purposes
    description     TEXT            DEFAULT NULL,

    -- Controls the display order of tabs on the menu page (lower = first)
    sort_order      INT             DEFAULT 0,

    -- Soft-flag to show/hide an entire category (1=visible, 0=hidden)
    is_active       TINYINT(1)      DEFAULT 1,

    -- Timestamp when the category was created
    created_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,

    -- Timestamp updated automatically on every modification
    updated_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECTION 5: MENU ITEMS TABLE
-- Stores every food and drink item displayed on the menu page. Each item
-- is linked to a category via foreign key. Prices are stored in Philippine
-- Pesos (₱) using DECIMAL for financial precision. The description field
-- holds the detailed modal popup text.
-- ============================================================================

CREATE TABLE menu_items (
    -- Primary key: unique identifier for each menu item
    item_id         INT             AUTO_INCREMENT PRIMARY KEY,

    -- Foreign key linking this item to its parent category
    category_id     INT             NOT NULL,

    -- Display name of the item (e.g., "Pork BBQ Skewers")
    name            VARCHAR(200)    NOT NULL,

    -- URL-friendly slug for the item (e.g., "pork-bbq-skewers")
    slug            VARCHAR(200)    NOT NULL UNIQUE,

    -- Short description shown on the menu card (max 500 chars)
    short_description VARCHAR(500)  DEFAULT NULL,

    -- Full detailed description shown in the modal popup when user clicks
    -- "Click to view details" (supports long rich text)
    full_description TEXT           DEFAULT NULL,

    -- Price in Philippine Pesos; DECIMAL(10,2) supports up to ₱99,999,999.99
    -- which is more than sufficient for menu items
    price           DECIMAL(10, 2)  NOT NULL,

    -- Unit label displayed alongside price (e.g., "/pc" for per-piece items,
    -- NULL for flat-price items like "Pork Liempo" at ₱180)
    price_unit      VARCHAR(20)     DEFAULT NULL,

    -- URL or local path to the menu item image (used in cards and modals)
    image_url       VARCHAR(500)    DEFAULT NULL,

    -- Thumbnail version of the image for cart sidebar and checkout display
    thumbnail_url   VARCHAR(500)    DEFAULT NULL,

    -- Whether the item is currently available for ordering (1=yes, 0=no)
    -- Used to temporarily disable sold-out items without deleting them
    is_available     TINYINT(1)     DEFAULT 1,

    -- Whether this item should be highlighted/featured on the homepage
    is_featured      TINYINT(1)     DEFAULT 0,

    -- Controls display order within its category (lower number = shown first)
    sort_order       INT            DEFAULT 0,

    -- Timestamp when the item was added to the menu
    created_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,

    -- Timestamp updated automatically whenever the item is modified
    updated_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- Foreign key constraint: every item must belong to a valid category.
    -- CASCADE on delete means if a category is removed, all its items go too.
    CONSTRAINT fk_menu_category
        FOREIGN KEY (category_id) REFERENCES categories(category_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECTION 6: ORDERS TABLE
-- Represents a single customer order placed through the checkout page.
-- Contains delivery info, payment method, scheduling, and order status.
-- The order_number field stores the human-readable ID (e.g., "TJG-123456")
-- shown to the customer in the success modal.
-- ============================================================================

CREATE TABLE orders (
    -- Primary key: internal unique identifier for each order
    order_id         INT            AUTO_INCREMENT PRIMARY KEY,

    -- Foreign key linking the order to the customer who placed it.
    -- SET NULL on delete preserves order history even if user account is removed.
    user_id          INT            DEFAULT NULL,

    -- Human-readable order number displayed to the customer (e.g., "TJG-123456")
    -- Generated by PHP and guaranteed unique
    order_number     VARCHAR(50)    NOT NULL UNIQUE,

    -- ---- DELIVERY INFORMATION (from the checkout form) ----

    -- Customer's first name for this specific order (may differ from account)
    first_name       VARCHAR(100)   NOT NULL,

    -- Customer's last name for this specific order
    last_name        VARCHAR(100)   NOT NULL,

    -- Email for order confirmation and receipts
    email            VARCHAR(255)   NOT NULL,

    -- Contact phone number for delivery coordination
    phone            VARCHAR(20)    NOT NULL,

    -- Full street address (e.g., "House/Unit No., Street Name")
    street_address   VARCHAR(500)   NOT NULL,

    -- Barangay (Philippine subdivision) for precise delivery
    barangay         VARCHAR(200)   NOT NULL,

    -- City name (e.g., "Makati City")
    city             VARCHAR(200)   NOT NULL,

    -- Optional landmark to help the rider locate the address
    landmark         VARCHAR(500)   DEFAULT NULL,

    -- ---- DELIVERY SCHEDULING ----

    -- Requested delivery date chosen by the customer (minimum: next day)
    delivery_date    DATE           NOT NULL,

    -- Preferred delivery time slot (e.g., "10:00-11:00", "18:00-19:00")
    delivery_time    VARCHAR(20)    NOT NULL,

    -- ---- FINANCIAL INFORMATION ----

    -- Sum of all item prices × quantities (before delivery fee)
    subtotal         DECIMAL(10, 2) NOT NULL,

    -- Fixed delivery fee (currently ₱50.00)
    delivery_fee     DECIMAL(10, 2) DEFAULT 50.00,

    -- Grand total: subtotal + delivery_fee
    total_amount     DECIMAL(10, 2) NOT NULL,

    -- Payment method selected by the customer at checkout
    payment_method   ENUM('cod', 'gcash', 'bank') NOT NULL DEFAULT 'cod',

    -- Current status of the payment for this order
    payment_status   ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',

    -- ---- ORDER LIFECYCLE STATUS ----

    -- Tracks the order through its fulfillment pipeline:
    --   pending     = just placed, awaiting confirmation
    --   confirmed   = staff has acknowledged and confirmed the order
    --   preparing   = kitchen is actively preparing the food
    --   out_for_delivery = rider has picked up the order
    --   delivered   = successfully delivered to customer
    --   cancelled   = order was cancelled before delivery
    order_status     ENUM('pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled')
                     DEFAULT 'pending',

    -- Optional special instructions from the customer (e.g., "Extra sauce please")
    special_instructions TEXT       DEFAULT NULL,

    -- Timestamp when the order was placed
    created_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,

    -- Timestamp updated automatically when order status or details change
    updated_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- Foreign key constraint: links order to a registered user.
    -- SET NULL preserves order records if the user deletes their account.
    CONSTRAINT fk_order_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECTION 7: ORDER ITEMS TABLE
-- Junction/detail table that stores each individual item within an order.
-- One order can have many items (one-to-many relationship).
-- Stores a snapshot of the price at the time of ordering so that future
-- menu price changes do not retroactively affect historical orders.
-- ============================================================================

CREATE TABLE order_items (
    -- Primary key: unique identifier for each line item
    order_item_id    INT            AUTO_INCREMENT PRIMARY KEY,

    -- Foreign key linking this line item to its parent order
    order_id         INT            NOT NULL,

    -- Foreign key linking to the menu item that was ordered.
    -- SET NULL preserves order history if a menu item is later deleted.
    item_id          INT            DEFAULT NULL,

    -- Snapshot of the item name at time of order (in case item is renamed/deleted)
    item_name        VARCHAR(200)   NOT NULL,

    -- Snapshot of the unit price at time of order (protects against price changes)
    unit_price       DECIMAL(10, 2) NOT NULL,

    -- How many of this item the customer ordered
    quantity         INT            NOT NULL DEFAULT 1,

    -- Computed line total: unit_price × quantity (stored for fast queries)
    line_total       DECIMAL(10, 2) NOT NULL,

    -- Snapshot of the item image URL for the order confirmation display
    image_url        VARCHAR(500)   DEFAULT NULL,

    -- Timestamp when this line item was created (same as parent order)
    created_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,

    -- Foreign key: links to the parent order. CASCADE deletes items if order is deleted.
    CONSTRAINT fk_orderitem_order
        FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    -- Foreign key: links to the menu item. SET NULL keeps history if item is removed.
    CONSTRAINT fk_orderitem_item
        FOREIGN KEY (item_id) REFERENCES menu_items(item_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECTION 8: CART TABLE
-- Persistent server-side shopping cart for logged-in users. Replaces the
-- current localStorage approach with a database-backed solution so that
-- cart contents survive across devices and browser sessions.
-- ============================================================================

CREATE TABLE cart (
    -- Primary key: unique identifier for each cart
    cart_id          INT            AUTO_INCREMENT PRIMARY KEY,

    -- Foreign key linking the cart to its owner (one cart per user)
    user_id          INT            NOT NULL UNIQUE,

    -- Timestamp when the cart was first created
    created_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,

    -- Timestamp updated whenever items are added/removed/modified
    updated_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- Foreign key: links to the user. CASCADE removes cart if user is deleted.
    CONSTRAINT fk_cart_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECTION 9: CART ITEMS TABLE
-- Stores individual items inside a user's cart. Each row represents one
-- menu item with a specific quantity. This is the server-side equivalent
-- of the tjGrillCart localStorage array used in the current frontend.
-- ============================================================================

CREATE TABLE cart_items (
    -- Primary key: unique identifier for each cart line item
    cart_item_id     INT            AUTO_INCREMENT PRIMARY KEY,

    -- Foreign key linking to the parent cart
    cart_id          INT            NOT NULL,

    -- Foreign key linking to the menu item in the cart
    item_id          INT            NOT NULL,

    -- Number of this particular item in the cart (minimum 1)
    quantity         INT            NOT NULL DEFAULT 1,

    -- Timestamp when the item was added to the cart
    created_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,

    -- Timestamp updated when quantity changes
    updated_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- Prevent duplicate items in the same cart — use UPDATE quantity instead
    UNIQUE KEY unique_cart_item (cart_id, item_id),

    -- Foreign key: links to parent cart. CASCADE removes items if cart is deleted.
    CONSTRAINT fk_cartitem_cart
        FOREIGN KEY (cart_id) REFERENCES cart(cart_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    -- Foreign key: links to the menu item. CASCADE removes from cart if item is deleted.
    CONSTRAINT fk_cartitem_item
        FOREIGN KEY (item_id) REFERENCES menu_items(item_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECTION 10: CATERING INQUIRIES TABLE
-- Stores all catering form submissions from the catering.php page.
-- Each row represents one catering request with event details and customer
-- info. Admins will review these from the backend dashboard.
-- ============================================================================

CREATE TABLE catering_inquiries (
    -- Primary key: unique identifier for each catering inquiry
    inquiry_id       INT            AUTO_INCREMENT PRIMARY KEY,

    -- Optional: link to a registered user if they are logged in when submitting
    user_id          INT            DEFAULT NULL,

    -- Full name entered in the catering form
    full_name        VARCHAR(200)   NOT NULL,

    -- Email address for sending the catering quote
    email            VARCHAR(255)   NOT NULL,

    -- Contact phone number (Philippine format)
    phone            VARCHAR(20)    NOT NULL,

    -- Type of event selected from the dropdown:
    -- birthday, wedding, corporate, fiesta, other
    event_type       ENUM('birthday', 'wedding', 'corporate', 'fiesta', 'other') NOT NULL,

    -- Preferred date for the catering event
    event_date       DATE           NOT NULL,

    -- Estimated number of guests (minimum 10 as enforced by the form)
    guest_count      INT            NOT NULL,

    -- Full address of the event venue
    event_location   VARCHAR(500)   NOT NULL,

    -- Optional special requests or menu preferences from the textarea
    special_requests TEXT           DEFAULT NULL,

    -- Tracks the inquiry through the response pipeline:
    --   new       = just received, not yet reviewed
    --   reviewed  = admin has seen it
    --   quoted    = a price quote has been sent to the customer
    --   confirmed = customer accepted the quote and event is booked
    --   declined  = customer or admin declined/cancelled
    status           ENUM('new', 'reviewed', 'quoted', 'confirmed', 'declined')
                     DEFAULT 'new',

    -- Internal notes by admin staff (not visible to customer)
    admin_notes      TEXT           DEFAULT NULL,

    -- Quoted price sent to the customer (NULL until a quote is generated)
    quoted_price     DECIMAL(12, 2) DEFAULT NULL,

    -- Timestamp when the inquiry was submitted
    created_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,

    -- Timestamp updated when status or notes change
    updated_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- Foreign key: optionally links to a registered user.
    -- SET NULL preserves inquiry if user deletes their account.
    CONSTRAINT fk_catering_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECTION 11: REVIEWS TABLE
-- Stores customer reviews displayed on the homepage reviews section.
-- Supports star ratings (1-5), verification badges, and admin moderation.
-- Reviews can be linked to registered users or submitted by guests.
-- ============================================================================

CREATE TABLE reviews (
    -- Primary key: unique identifier for each review
    review_id        INT            AUTO_INCREMENT PRIMARY KEY,

    -- Optional: link to a registered user who wrote the review
    user_id          INT            DEFAULT NULL,

    -- Reviewer's display name (shown as "Maria L.", "John D.", etc.)
    reviewer_name    VARCHAR(200)   NOT NULL,

    -- The review text/comment (supports long detailed reviews)
    review_text      TEXT           NOT NULL,

    -- Star rating: integer from 1 to 5 (validated by CHECK constraint)
    rating           TINYINT        NOT NULL,

    -- Whether this review shows the "Verified" badge (set by admin)
    is_verified      TINYINT(1)     DEFAULT 0,

    -- Whether this review is highlighted as "featured" (larger card on homepage)
    is_featured      TINYINT(1)     DEFAULT 0,

    -- Moderation status:
    --   pending  = awaiting admin approval before public display
    --   approved = visible on the website
    --   rejected = hidden from public view (spam/inappropriate)
    status           ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',

    -- Timestamp when the review was submitted
    created_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,

    -- Timestamp updated when review is moderated
    updated_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- Ensure rating is always between 1 and 5
    CONSTRAINT chk_rating CHECK (rating >= 1 AND rating <= 5),

    -- Foreign key: optionally links to a user. SET NULL keeps review if user is deleted.
    CONSTRAINT fk_review_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECTION 12: CONTACT MESSAGES TABLE
-- Stores messages submitted through the contact section on the homepage.
-- Provides a future-ready inbox for customer inquiries and feedback
-- that isn't related to orders or catering.
-- ============================================================================

CREATE TABLE contact_messages (
    -- Primary key: unique identifier for each message
    message_id       INT            AUTO_INCREMENT PRIMARY KEY,

    -- Sender's full name
    full_name        VARCHAR(200)   NOT NULL,

    -- Sender's email address for reply
    email            VARCHAR(255)   NOT NULL,

    -- Subject/topic of the message
    subject          VARCHAR(300)   DEFAULT NULL,

    -- The full message body
    message          TEXT           NOT NULL,

    -- Whether the message has been read by an admin (0=unread, 1=read)
    is_read          TINYINT(1)     DEFAULT 0,

    -- Timestamp when the message was sent
    created_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECTION 13: STORE SETTINGS TABLE
-- Key-value store for configurable restaurant information such as address,
-- phone number, email, opening hours, delivery fee, and social media links.
-- This allows admins to update store info without modifying source code.
-- ============================================================================

CREATE TABLE store_settings (
    -- Primary key: unique identifier for each setting
    setting_id       INT            AUTO_INCREMENT PRIMARY KEY,

    -- The setting key (e.g., "store_address", "delivery_fee", "opening_hours_weekday")
    setting_key      VARCHAR(100)   NOT NULL UNIQUE,

    -- The setting value stored as text (parsed by PHP as needed)
    setting_value    TEXT           NOT NULL,

    -- Human-readable description of what this setting controls
    description      VARCHAR(500)   DEFAULT NULL,

    -- Timestamp when the setting was last modified
    updated_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SECTION 14: PERFORMANCE INDEXES
-- Indexes speed up frequently used queries. Each index is chosen based on
-- the columns most commonly used in WHERE, JOIN, and ORDER BY clauses
-- throughout the application's API endpoints.
-- ============================================================================

-- Index on menu_items.category_id: speeds up "get all items in a category" queries
-- Used every time the menu page loads and filters by tab (pork, chicken, etc.)
CREATE INDEX idx_menu_category ON menu_items(category_id);

-- Index on menu_items.is_available: speeds up filtering for only available items
-- Used to exclude sold-out items from the menu display
CREATE INDEX idx_menu_available ON menu_items(is_available);

-- Index on orders.user_id: speeds up "get all orders for a user" queries
-- Used in the customer's order history page
CREATE INDEX idx_order_user ON orders(user_id);

-- Index on orders.order_status: speeds up filtering orders by status
-- Used heavily in the admin dashboard (e.g., show all "pending" orders)
CREATE INDEX idx_order_status ON orders(order_status);

-- Index on orders.order_number: speeds up lookup by human-readable order number
-- Used when customers check their order status
CREATE INDEX idx_order_number ON orders(order_number);

-- Index on orders.delivery_date: speeds up queries for orders on a specific date
-- Used by admin to plan daily deliveries
CREATE INDEX idx_order_delivery_date ON orders(delivery_date);

-- Index on order_items.order_id: speeds up "get all items in an order" queries
-- Used every time an order detail page is loaded
CREATE INDEX idx_orderitems_order ON order_items(order_id);

-- Index on reviews.status: speeds up filtering reviews by moderation status
-- Used on homepage to show only 'approved' reviews
CREATE INDEX idx_review_status ON reviews(status);

-- Index on reviews.is_featured: speeds up fetching the featured review card
-- Used to quickly find the highlighted review on the homepage
CREATE INDEX idx_review_featured ON reviews(is_featured);

-- Index on catering_inquiries.status: speeds up filtering inquiries by status
-- Used in admin dashboard to prioritize new inquiries
CREATE INDEX idx_catering_status ON catering_inquiries(status);

-- Index on catering_inquiries.event_date: speeds up queries for upcoming events
-- Used by admin to view catering schedule
CREATE INDEX idx_catering_date ON catering_inquiries(event_date);


-- ============================================================================
-- SECTION 15: SEED DATA — CATEGORIES
-- Pre-populates the four menu tabs that match the current website design.
-- Sort order matches the tab display order on menu.php.
-- ============================================================================

INSERT INTO categories (name, slug, description, sort_order, is_active) VALUES

    -- First tab: Pork BBQ — the signature section of TJ Grill
    ('Pork BBQ',         'pork',    'Signature pork BBQ items grilled over charcoal',                1, 1),

    -- Second tab: Chicken & Beef — alternative protein options
    ('Chicken & Beef',   'chicken', 'Chicken inasal, beef tapa, and other grilled meats',            2, 1),

    -- Third tab: Sides & Rice — accompaniments and noodle dishes
    ('Sides & Rice',     'sides',   'Rice, pancit, and other Filipino side dishes',                  3, 1),

    -- Fourth tab: Drinks — refreshments and beverages
    ('Drinks',           'drinks',  'Cold refreshments and beverages to complement your meal',       4, 1);


-- ============================================================================
-- SECTION 16: SEED DATA — MENU ITEMS
-- Pre-populates all menu items currently displayed on the website.
-- Prices are in Philippine Pesos (₱). Each item maps to its category
-- via the category_id foreign key.
-- ============================================================================

INSERT INTO menu_items (category_id, name, slug, short_description, full_description, price, price_unit, image_url, thumbnail_url, is_available, is_featured, sort_order) VALUES

    -- ==================== PORK BBQ (category_id = 1) ====================

    -- Pork BBQ Skewers: The flagship item, priced per piece
    (1, 'Pork BBQ Skewers', 'pork-bbq-skewers',
     'Marinated in our special sweet, salty, and savory sauce. Grilled to perfection.',
     'Our signature dish! Tender pork cuts marinated overnight in our secret family recipe - a perfect balance of sweet, salty, and savory flavors with a hint of garlic and lemongrass. Each skewer is carefully grilled over natural charcoal, giving it that authentic smoky flavor and caramelized char that Filipinos love. Best enjoyed with a side of garlic rice and our special spiced vinegar dip.',
     45.00, '/pc',
     'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?w=800&auto=format&fit=crop',
     'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?w=400&auto=format&fit=crop',
     1, 1, 1),

    -- Pork Liempo: Thick-cut belly slab, flat price
    (1, 'Pork Liempo', 'pork-liempo',
     'Thick, juicy pork belly slab seasoned traditionally and grilled crispy.',
     'Thick-cut pork belly slab, marinated in a blend of soy sauce, calamansi, garlic, and black pepper. Slow-grilled to achieve the perfect balance of crispy skin and juicy, tender meat. The fat renders beautifully, creating layers of flavor in every bite. Served with steamed rice and atchara (pickled papaya) on the side.',
     180.00, NULL,
     'https://images.unsplash.com/photo-1544025162-d76694265947?w=800&auto=format&fit=crop',
     'https://images.unsplash.com/photo-1544025162-d76694265947?w=400&auto=format&fit=crop',
     1, 0, 2),

    -- Isaw: Street food classic, priced per piece
    (1, 'Isaw', 'isaw',
     'Grilled pork intestine, cleaned thoroughly and marinated in vinegar and spices.',
     'A beloved Filipino street food delicacy! Pork intestines meticulously cleaned multiple times and boiled until tender, then marinated in a mixture of vinegar, garlic, and spices. Grilled over charcoal until slightly crispy on the outside while remaining chewy inside. Served with our signature spiced vinegar sawsawan (dipping sauce). A must-try for adventurous food lovers!',
     30.00, '/pc',
     'https://images.unsplash.com/photo-1529193591184-b1d58069ecdd?w=800&auto=format&fit=crop',
     'https://images.unsplash.com/photo-1529193591184-b1d58069ecdd?w=400&auto=format&fit=crop',
     1, 0, 3),

    -- ==================== CHICKEN & BEEF (category_id = 2) ====================

    -- Chicken Inasal: Bacolod-style grilled chicken, flat price
    (2, 'Chicken Inasal', 'chicken-inasal',
     'Marinated in annatto, calamansi & lemongrass. Served with garlic rice.',
     'Originating from Bacolod City, our Chicken Inasal is marinated for 24 hours in a special blend of annatto (achuete) oil, calamansi juice, lemongrass, garlic, ginger, and native vinegar. The chicken is then grilled slowly over coconut husk charcoal, basted continuously with the marinade and annatto oil for that signature golden-orange color and incredible depth of flavor. Served with unlimited garlic rice and chicken oil!',
     150.00, NULL,
     'https://images.unsplash.com/photo-1598103442097-8b74394b95c6?w=800&auto=format&fit=crop',
     'https://images.unsplash.com/photo-1598103442097-8b74394b95c6?w=400&auto=format&fit=crop',
     1, 1, 1),

    -- Beef Tapa Skewers: Cured beef on skewers, priced per piece
    (2, 'Beef Tapa Skewers', 'beef-tapa-skewers',
     'Cured beef marinated in garlic & soy. Tender and flavorful.',
     'Premium beef slices cured in a traditional Filipino tapa style - marinated in a mixture of soy sauce, garlic, brown sugar, and black pepper for at least 12 hours. The curing process tenderizes the meat while infusing it with sweet and savory flavors. Threaded onto bamboo skewers and grilled to your preference. Each bite offers a perfect balance of slightly sweet, garlicky, and smoky goodness.',
     80.00, '/pc',
     'https://images.unsplash.com/photo-1432139555190-58524dae6a55?w=800&auto=format&fit=crop',
     'https://images.unsplash.com/photo-1432139555190-58524dae6a55?w=400&auto=format&fit=crop',
     1, 0, 2),

    -- ==================== SIDES & RICE (category_id = 3) ====================

    -- Plain Rice: Basic steamed rice, flat price
    (3, 'Plain Rice', 'plain-rice',
     'Steamed white rice, perfectly cooked.',
     'Freshly steamed premium quality white rice, cooked to perfection - fluffy, slightly sticky, and never mushy. The perfect canvas to complement all our flavorful grilled dishes. We use locally sourced rice that''s known for its subtle sweetness and pleasant aroma.',
     25.00, NULL,
     'https://images.unsplash.com/photo-1536304993881-ff6e9eefa2a6?w=800&auto=format&fit=crop',
     'https://images.unsplash.com/photo-1536304993881-ff6e9eefa2a6?w=400&auto=format&fit=crop',
     1, 0, 1),

    -- Garlic Rice: Sinangag, flat price
    (3, 'Garlic Rice', 'garlic-rice',
     'Sautéed with crispy fried garlic bits.',
     'A Filipino dining staple! Day-old rice sautéed in generous amounts of garlic fried until golden and crispy, mixed with a touch of butter and seasoned with salt. The result is aromatic, slightly crunchy garlic bits throughout fluffy, flavorful rice. This sinangag (garlic rice) perfectly complements all our BBQ offerings and is a must for the complete Filipino BBQ experience.',
     35.00, NULL,
     'https://images.unsplash.com/photo-1603133872878-684f208fb84b?w=800&auto=format&fit=crop',
     'https://images.unsplash.com/photo-1603133872878-684f208fb84b?w=400&auto=format&fit=crop',
     1, 0, 2),

    -- Pancit Bihon: Stir-fried noodles, flat price
    (3, 'Pancit Bihon', 'pancit-bihon',
     'Stir-fried rice noodles with vegetables and pork.',
     'A classic Filipino noodle dish made with thin rice vermicelli (bihon) stir-fried with a colorful medley of julienned vegetables including cabbage, carrots, and green beans. Tossed with tender slices of pork and seasoned with soy sauce and a splash of calamansi. Topped with crispy chicharon (pork cracklings) and served with calamansi wedges. Perfect for sharing or as a satisfying solo meal!',
     120.00, NULL,
     'https://images.unsplash.com/photo-1612929633738-8fe44f7ec841?w=800&auto=format&fit=crop',
     'https://images.unsplash.com/photo-1612929633738-8fe44f7ec841?w=400&auto=format&fit=crop',
     1, 0, 3),

    -- ==================== DRINKS (category_id = 4) ====================

    -- Sago't Gulaman: Traditional Filipino drink, flat price
    (4, 'Sago''t Gulaman', 'sagot-gulaman',
     'Cold refreshing drink with tapioca pearls and jelly.',
     'The ultimate Filipino refreshment! A sweet, ice-cold drink featuring chewy tapioca pearls (sago) and cubes of dark brown grass jelly (gulaman) swimming in a caramelized brown sugar syrup. Served over crushed ice, this drink is the perfect way to cool down on a hot day or to balance the savory richness of our BBQ dishes. A nostalgic taste of Philippine street-side vendors!',
     50.00, NULL,
     'https://images.unsplash.com/photo-1544145945-f90425340c7e?w=800&auto=format&fit=crop',
     'https://images.unsplash.com/photo-1544145945-f90425340c7e?w=400&auto=format&fit=crop',
     1, 0, 1),

    -- Softdrinks: Carbonated beverages, flat price
    (4, 'Softdrinks', 'softdrinks',
     'Coke, Sprite, or Royal.',
     'Ice-cold carbonated beverages to complement your meal. Choose from classic favorites: Coca-Cola for that timeless refreshment, Sprite for a crisp lemon-lime taste, or Royal (Orange) for a fruity Filipino favorite. All served chilled in a bottle or over ice. The perfect fizzy companion to cut through the richness of our grilled meats!',
     40.00, NULL,
     'https://images.unsplash.com/photo-1581636625402-29b2a704ef13?w=800&auto=format&fit=crop',
     'https://images.unsplash.com/photo-1581636625402-29b2a704ef13?w=400&auto=format&fit=crop',
     1, 0, 2);


-- ============================================================================
-- SECTION 17: SEED DATA — REVIEWS
-- Pre-populates the reviews currently hardcoded on the homepage.
-- All seeded reviews are set to 'approved' status so they display immediately.
-- ============================================================================

INSERT INTO reviews (reviewer_name, review_text, rating, is_verified, is_featured, status) VALUES

    -- Featured review: Maria L. — displayed in the larger "featured" card
    ('Maria L.',
     'The best barbecue I''ve had outside of Manila! The meat was incredibly tender and the marinade was perfectly balanced. Will definitely come back!',
     5, 1, 1, 'approved'),

    -- Regular review: John D.
    ('John D.',
     '''Sarap na Hindi Wasak'' is real! Always fresh and delicious every single time.',
     5, 0, 0, 'approved'),

    -- Regular review: Sam C. — Tagalog language review
    ('Sam C.',
     'Hindi Jollibee pero langhap sarap kapag naamoy ko ang mga pagkain!',
     5, 0, 0, 'approved'),

    -- Regular review: Mike M.
    ('Mike M.',
     'Great vibe and even better food. The staff is super friendly. Will come back!',
     5, 0, 0, 'approved'),

    -- Regular review: Sarah R.
    ('Sarah R.',
     'Adobo skewers were incredibly flavorful. Reminded me of home cooking!',
     5, 0, 0, 'approved'),

    -- Regular review: Diego Z.
    ('Diego Z.',
     'Perfect balance of sweet and savory on the pork BBQ. 10/10!',
     5, 0, 0, 'approved');


-- ============================================================================
-- SECTION 18: SEED DATA — STORE SETTINGS
-- Pre-populates the configurable store information that appears in the
-- footer and throughout the website. Admins can update these values
-- from the dashboard without touching any PHP/HTML code.
-- ============================================================================

INSERT INTO store_settings (setting_key, setting_value, description) VALUES

    -- Store name displayed in the header and footer
    ('store_name',             'TJ Grill',                                         'Business name displayed across the website'),

    -- Store tagline used in the hero section and meta tags
    ('store_tagline',          'Authentic Filipino BBQ',                            'Tagline shown under the logo and in page titles'),

    -- Physical address displayed in the footer and location section
    ('store_address',          '7624 Guijo St. San Antonio Village, Makati City',   'Physical store address for footer and map'),

    -- Contact email for customer inquiries
    ('store_email',            'rickleyjoaquin@gmail.com',                          'Primary contact email address'),

    -- Contact phone number
    ('store_phone',            '(+63) 917 980 7269',                               'Primary contact phone number'),

    -- Weekday operating hours
    ('hours_weekday',          '10:00 AM to 9:00 PM',                              'Monday to Friday opening hours'),

    -- Weekend operating hours
    ('hours_weekend',          '10:00 AM to 11:00 PM',                             'Saturday to Sunday opening hours'),

    -- Standard delivery fee in pesos (parsed as number by PHP)
    ('delivery_fee',           '50.00',                                            'Standard delivery fee in Philippine Pesos'),

    -- Minimum guests for catering (parsed as integer by PHP)
    ('catering_min_guests',    '10',                                               'Minimum number of guests for catering orders'),

    -- Facebook page URL for the social media link in the footer
    ('social_facebook',        'https://www.facebook.com/share/1Jie2WwxU7/',       'Facebook page URL'),

    -- Google Maps embed URL for the location section
    ('google_maps_embed',      'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3861.629700439494!2d121.0091833!3d14.5634216!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3397c9bdc9dc32f5%3A0x5a631f8d4403377!2s7624%20Guijo%2C%20San%20Antonio%20Village%2C%20Makati%2C%20Metro%20Manila!5e0!3m2!1sen!2sph!4v1620000000000!5m2!1sen!2sph', 'Google Maps embed URL for the location section'),

    -- Currency symbol used across the website
    ('currency_symbol',        '₱',                                                'Currency symbol for price display');


-- ============================================================================
-- SECTION 19: DEFAULT ADMIN ACCOUNT
-- Creates an initial super_admin account for first-time dashboard access.
-- PASSWORD: The value below is the bcrypt hash of "TJGrill@Admin2026"
-- generated by PHP's password_hash('TJGrill@Admin2026', PASSWORD_DEFAULT).
-- IMPORTANT: Change this password immediately after first login!
-- ============================================================================

INSERT INTO admins (full_name, email, password, role) VALUES
    ('TJ Grill Admin', 'admin@tjgrill.com', '$2y$10$kJShQLefVgIwuXj7UOQnS.Pxsq3hgt/RLH4NaMTYPp28SQmF25FbC', 'super_admin');


-- ============================================================================
-- END OF SCHEMA
-- ============================================================================
-- Total Tables Created: 11
--   1.  users               — Customer accounts
--   2.  admins              — Admin/staff accounts
--   3.  categories          — Menu tab categories
--   4.  menu_items          — Food and drink items
--   5.  orders              — Customer orders
--   6.  order_items         — Individual items within orders
--   7.  cart                — Persistent shopping carts
--   8.  cart_items          — Items within carts
--   9.  catering_inquiries  — Catering form submissions
--   10. reviews             — Customer reviews and ratings
--   11. contact_messages    — Contact form messages
--   12. store_settings      — Configurable store information
--
-- Total Indexes Created: 11
-- Total Seed Records: 4 categories + 10 menu items + 6 reviews + 12 settings + 1 admin
-- ============================================================================
