<?php
/**
 * menu.php — TJ Grill Menu Page
 * 
 * Dynamically loads categories and menu items from the database.
 * Falls back to hardcoded menu cards if the database is unavailable.
 */

$appRoot = __DIR__;
$categories = [];
$menuItems  = [];
$dbAvailable = false;

try {
    require_once $appRoot . '/database/Database.php';
    $db = new Database();

    // Load active categories sorted by sort_order
    $categories = $db->selectAll(
        "SELECT category_id, name, slug
         FROM categories
         WHERE is_active = 1
         ORDER BY sort_order ASC"
    );

    // Load all available menu items grouped for rendering
    if (!empty($categories)) {
        $menuItems = $db->selectAll(
            "SELECT item_id, category_id, name, slug, short_description,
                    full_description, price, price_unit, image_url, thumbnail_url,
                    is_available
             FROM menu_items
             WHERE is_available = 1
             ORDER BY sort_order ASC, name ASC"
        );
        $dbAvailable = true;
    }
} catch (Exception $e) {
    $categories  = [];
    $menuItems   = [];
    $dbAvailable = false;
}

// Group items by category_id for easy rendering
$itemsByCategory = [];
foreach ($menuItems as $item) {
    $itemsByCategory[$item['category_id']][] = $item;
}

/**
 * Helper: format price display with optional unit.
 */
function formatPrice(array $item): string {
    $formatted = '₱ ' . number_format($item['price'], 0);
    if (!empty($item['price_unit'])) {
        $formatted .= $item['price_unit'];
    }
    return $formatted;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu | TJ Grill — Authentic Filipino BBQ</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Oswald:wght@400;600;700&family=Pacifico&family=Playfair+Display:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <!-- Stylesheet -->
    <link rel="stylesheet" href="css/main.css">
</head>
<body>
    <!-- ========== LOADING SCREEN ========== -->
    <div class="loading-screen" id="loadingScreen">
        <div class="loader-content">
            <div class="loader-logo">
                <img src="assets/images/TJLOGO.jpg" alt="TJ Grill Logo">
            </div>
            <div class="loader-spinner">
                <div class="spinner-ring"></div>
                <div class="spinner-ring"></div>
                <div class="spinner-ring"></div>
            </div>
            <p class="loader-text">Loading menu...</p>
            <div class="loader-progress">
                <div class="progress-bar"></div>
            </div>
        </div>
    </div>

    <!-- ========== HEADER ========== -->
    <header class="site-header light-bg">
        <div class="header-inner">
            <a href="index.php" class="logo">
                <img src="assets/images/TJLOGO.jpg" alt="TJ Grill Logo">
                <span class="logo-text">TJ Grill</span>
            </a>
            
            <nav class="main-nav">
                <ul class="nav-links">
                    <li><a href="index.php" class="nav-link">Home</a></li>
                    <li><a href="index.php#about" class="nav-link">About</a></li>
                    <li><a href="index.php#reviews" class="nav-link">Reviews</a></li>
                    <li><a href="index.php#location" class="nav-link">Location</a></li>
                    <li><a href="index.php#contact" class="nav-link">Contact</a></li>
                </ul>
                <div class="nav-cta">
                    <a href="catering.php" class="btn-nav catering-btn">Catering</a>
                </div>
            </nav>
            
            <!-- Cart Icon -->
            <div class="floating-cart" id="cartToggle">
                <i class="fas fa-shopping-cart"></i>
                <span class="cart-count" id="cartCount">0</span>
            </div>
            
            <div class="mobile-toggle">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </header>

    <!-- ========== MENU HERO ========== -->
    <section class="menu-hero">
        <!-- Animated Bubbles -->
        <div class="bubbles-container menu-bubbles">
            <div class="bubble"></div>
            <div class="bubble"></div>
            <div class="bubble"></div>
            <div class="bubble"></div>
            <div class="bubble"></div>
        </div>
        <h1 class="menu-hero-title">Our Authentic Filipino BBQ Menu</h1>
        <p class="menu-hero-subtitle">Sarap na Hindi Wasak! Freshly grilled over charcoal, Everyday!</p>
    </section>

    <!-- ========== MENU SECTION ========== -->
    <section class="menu-section">
        <?php if ($dbAvailable && !empty($categories)): ?>
        <!-- ═══ Dynamic tabs from database ═══ -->
        <div class="menu-tabs">
            <?php foreach ($categories as $ci => $cat): ?>
            <button class="tab-btn<?= $ci === 0 ? ' active' : '' ?>" data-tab="<?= htmlspecialchars($cat['slug']) ?>"><?= htmlspecialchars($cat['name']) ?></button>
            <?php endforeach; ?>
        </div>

        <?php foreach ($categories as $ci => $cat): ?>
        <div id="<?= htmlspecialchars($cat['slug']) ?>" class="menu-tab-pane<?= $ci === 0 ? ' active' : '' ?>">
            <div class="menu-grid">
                <?php
                $catItems = $itemsByCategory[$cat['category_id']] ?? [];
                foreach ($catItems as $item):
                    $priceDisplay = formatPrice($item);
                    $imgUrl       = $item['image_url'] ?: 'assets/images/placeholder.jpg';
                    $thumbUrl     = $item['thumbnail_url'] ?: $imgUrl;
                    $itemName     = htmlspecialchars($item['name']);
                    $shortDesc    = htmlspecialchars($item['short_description'] ?? '');
                    $fullDesc     = htmlspecialchars($item['full_description'] ?? '');
                ?>
                <div class="menu-card"
                     data-item-id="<?= $item['item_id'] ?>"
                     data-title="<?= $itemName ?>"
                     data-price="<?= htmlspecialchars($priceDisplay) ?>"
                     data-price-value="<?= $item['price'] ?>"
                     data-description="<?= $fullDesc ?>"
                     data-image="<?= htmlspecialchars($imgUrl) ?>">
                    <div class="menu-card-content">
                        <h3><?= $itemName ?></h3>
                        <p class="description"><?= $shortDesc ?></p>
                        <p class="price"><?= htmlspecialchars($priceDisplay) ?></p>
                        <button class="add-to-cart-btn"
                                onclick="event.stopPropagation(); addToCart('<?= addslashes($item['name']) ?>', <?= $item['price'] ?>, '<?= addslashes($thumbUrl) ?>')">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <p class="view-more"><i class="fas fa-eye"></i> Click to view details</p>
                    </div>
                    <div class="menu-card-image">
                        <img src="<?= htmlspecialchars($thumbUrl) ?>" alt="<?= $itemName ?>" loading="lazy">
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if (empty($catItems)): ?>
                <p style="text-align:center; color:#888; padding:40px;">No items available in this category right now.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <?php else: ?>
            <div class="menu-grid">
                <div class="menu-card" data-title="Pork BBQ Skewers" data-price="₱ 45/pc" data-price-value="45" data-description="Our signature dish! Tender pork cuts marinated overnight in our secret family recipe - a perfect balance of sweet, salty, and savory flavors with a hint of garlic and lemongrass. Each skewer is carefully grilled over natural charcoal, giving it that authentic smoky flavor and caramelized char that Filipinos love. Best enjoyed with a side of garlic rice and our special spiced vinegar dip." data-image="https://images.unsplash.com/photo-1555939594-58d7cb561ad1?w=800&auto=format&fit=crop">
                    <div class="menu-card-content">
                        <h3>Pork BBQ Skewers</h3>
                        <p class="description">Marinated in our special sweet, salty, and savory sauce. Grilled to perfection.</p>
                        <p class="price">₱ 45/pc</p>
                        <button class="add-to-cart-btn" onclick="event.stopPropagation(); addToCart('Pork BBQ Skewers', 45, 'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?w=400&auto=format&fit=crop')">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <p class="view-more"><i class="fas fa-eye"></i> Click to view details</p>
                    </div>
                    <div class="menu-card-image">
                        <img src="https://images.unsplash.com/photo-1555939594-58d7cb561ad1?w=400&auto=format&fit=crop" alt="Pork BBQ Skewers">
                    </div>
                </div>
                
                <div class="menu-card" data-title="Pork Liempo" data-price="₱ 180" data-price-value="180" data-description="Thick-cut pork belly slab, marinated in a blend of soy sauce, calamansi, garlic, and black pepper. Slow-grilled to achieve the perfect balance of crispy skin and juicy, tender meat. The fat renders beautifully, creating layers of flavor in every bite. Served with steamed rice and atchara (pickled papaya) on the side." data-image="https://images.unsplash.com/photo-1544025162-d76694265947?w=800&auto=format&fit=crop">
                    <div class="menu-card-content">
                        <h3>Pork Liempo</h3>
                        <p class="description">Thick, juicy pork belly slab seasoned traditionally and grilled crispy.</p>
                        <p class="price">₱ 180</p>
                        <button class="add-to-cart-btn" onclick="event.stopPropagation(); addToCart('Pork Liempo', 180, 'https://images.unsplash.com/photo-1544025162-d76694265947?w=400&auto=format&fit=crop')">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <p class="view-more"><i class="fas fa-eye"></i> Click to view details</p>
                    </div>
                    <div class="menu-card-image">
                        <img src="https://images.unsplash.com/photo-1544025162-d76694265947?w=400&auto=format&fit=crop" alt="Pork Liempo">
                    </div>
                </div>
                
                <div class="menu-card" data-title="Isaw" data-subtitle="Pork Intestine" data-price="₱ 30/pc" data-price-value="30" data-description="A beloved Filipino street food delicacy! Pork intestines meticulously cleaned multiple times and boiled until tender, then marinated in a mixture of vinegar, garlic, and spices. Grilled over charcoal until slightly crispy on the outside while remaining chewy inside. Served with our signature spiced vinegar sawsawan (dipping sauce). A must-try for adventurous food lovers!" data-image="https://images.unsplash.com/photo-1529193591184-b1d58069ecdd?w=800&auto=format&fit=crop">
                    <div class="menu-card-content">
                        <h3>Isaw <span>(Pork Intestine)</span></h3>
                        <p class="description">Grilled pork intestine, cleaned thoroughly and marinated in vinegar and spices.</p>
                        <p class="price">₱ 30/pc</p>
                        <button class="add-to-cart-btn" onclick="event.stopPropagation(); addToCart('Isaw', 30, 'https://images.unsplash.com/photo-1529193591184-b1d58069ecdd?w=400&auto=format&fit=crop')">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <p class="view-more"><i class="fas fa-eye"></i> Click to view details</p>
                    </div>
                    <div class="menu-card-image">
                        <img src="https://images.unsplash.com/photo-1529193591184-b1d58069ecdd?w=400&auto=format&fit=crop" alt="Isaw">
                    </div>
                </div>
            </div>
        </div>
        
        <!-- CHICKEN TAB -->
        <div id="chicken" class="menu-tab-pane">
            <div class="menu-grid">
                <div class="menu-card" data-title="Chicken Inasal" data-price="₱ 150" data-price-value="150" data-description="Originating from Bacolod City, our Chicken Inasal is marinated for 24 hours in a special blend of annatto (achuete) oil, calamansi juice, lemongrass, garlic, ginger, and native vinegar. The chicken is then grilled slowly over coconut husk charcoal, basted continuously with the marinade and annatto oil for that signature golden-orange color and incredible depth of flavor. Served with unlimited garlic rice and chicken oil!" data-image="https://images.unsplash.com/photo-1598103442097-8b74394b95c6?w=800&auto=format&fit=crop">
                    <div class="menu-card-content">
                        <h3>Chicken Inasal</h3>
                        <p class="description">Marinated in annatto, calamansi & lemongrass. Served with garlic rice.</p>
                        <p class="price">₱ 150</p>
                        <button class="add-to-cart-btn" onclick="event.stopPropagation(); addToCart('Chicken Inasal', 150, 'https://images.unsplash.com/photo-1598103442097-8b74394b95c6?w=400&auto=format&fit=crop')">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <p class="view-more"><i class="fas fa-eye"></i> Click to view details</p>
                    </div>
                    <div class="menu-card-image">
                        <img src="https://images.unsplash.com/photo-1598103442097-8b74394b95c6?w=400&auto=format&fit=crop" alt="Chicken Inasal">
                    </div>
                </div>
                
                <div class="menu-card" data-title="Beef Tapa Skewers" data-price="₱ 80/pc" data-price-value="80" data-description="Premium beef slices cured in a traditional Filipino tapa style - marinated in a mixture of soy sauce, garlic, brown sugar, and black pepper for at least 12 hours. The curing process tenderizes the meat while infusing it with sweet and savory flavors. Threaded onto bamboo skewers and grilled to your preference. Each bite offers a perfect balance of slightly sweet, garlicky, and smoky goodness." data-image="https://images.unsplash.com/photo-1432139555190-58524dae6a55?w=800&auto=format&fit=crop">
                    <div class="menu-card-content">
                        <h3>Beef Tapa Skewers</h3>
                        <p class="description">Cured beef marinated in garlic & soy. Tender and flavorful.</p>
                        <p class="price">₱ 80/pc</p>
                        <button class="add-to-cart-btn" onclick="event.stopPropagation(); addToCart('Beef Tapa Skewers', 80, 'https://images.unsplash.com/photo-1432139555190-58524dae6a55?w=400&auto=format&fit=crop')">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <p class="view-more"><i class="fas fa-eye"></i> Click to view details</p>
                    </div>
                    <div class="menu-card-image">
                        <img src="https://images.unsplash.com/photo-1432139555190-58524dae6a55?w=400&auto=format&fit=crop" alt="Beef Tapa Skewers">
                    </div>
                </div>
            </div>
        </div>
        
        <!-- SIDES TAB -->
        <div id="sides" class="menu-tab-pane">
            <div class="menu-grid">
                <div class="menu-card" data-title="Plain Rice" data-price="₱ 25" data-price-value="25" data-description="Freshly steamed premium quality white rice, cooked to perfection - fluffy, slightly sticky, and never mushy. The perfect canvas to complement all our flavorful grilled dishes. We use locally sourced rice that's known for its subtle sweetness and pleasant aroma." data-image="https://images.unsplash.com/photo-1536304993881-ff6e9eefa2a6?w=800&auto=format&fit=crop">
                    <div class="menu-card-content">
                        <h3>Plain Rice</h3>
                        <p class="description">Steamed white rice, perfectly cooked.</p>
                        <p class="price">₱ 25</p>
                        <button class="add-to-cart-btn" onclick="event.stopPropagation(); addToCart('Plain Rice', 25, 'https://images.unsplash.com/photo-1536304993881-ff6e9eefa2a6?w=400&auto=format&fit=crop')">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <p class="view-more"><i class="fas fa-eye"></i> Click to view details</p>
                    </div>
                    <div class="menu-card-image">
                        <img src="https://images.unsplash.com/photo-1536304993881-ff6e9eefa2a6?w=400&auto=format&fit=crop" alt="Plain Rice">
                    </div>
                </div>
                
                <div class="menu-card" data-title="Garlic Rice" data-price="₱ 35" data-price-value="35" data-description="A Filipino dining staple! Day-old rice sautéed in generous amounts of garlic fried until golden and crispy, mixed with a touch of butter and seasoned with salt. The result is aromatic, slightly crunchy garlic bits throughout fluffy, flavorful rice. This sinangag (garlic rice) perfectly complements all our BBQ offerings and is a must for the complete Filipino BBQ experience." data-image="https://images.unsplash.com/photo-1603133872878-684f208fb84b?w=800&auto=format&fit=crop">
                    <div class="menu-card-content">
                        <h3>Garlic Rice</h3>
                        <p class="description">Sautéed with crispy fried garlic bits.</p>
                        <p class="price">₱ 35</p>
                        <button class="add-to-cart-btn" onclick="event.stopPropagation(); addToCart('Garlic Rice', 35, 'https://images.unsplash.com/photo-1603133872878-684f208fb84b?w=400&auto=format&fit=crop')">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <p class="view-more"><i class="fas fa-eye"></i> Click to view details</p>
                    </div>
                    <div class="menu-card-image">
                        <img src="https://images.unsplash.com/photo-1603133872878-684f208fb84b?w=400&auto=format&fit=crop" alt="Garlic Rice">
                    </div>
                </div>
                
                <div class="menu-card" data-title="Pancit Bihon" data-price="₱ 120" data-price-value="120" data-description="A classic Filipino noodle dish made with thin rice vermicelli (bihon) stir-fried with a colorful medley of julienned vegetables including cabbage, carrots, and green beans. Tossed with tender slices of pork and seasoned with soy sauce and a splash of calamansi. Topped with crispy chicharon (pork cracklings) and served with calamansi wedges. Perfect for sharing or as a satisfying solo meal!" data-image="https://images.unsplash.com/photo-1612929633738-8fe44f7ec841?w=800&auto=format&fit=crop">
                    <div class="menu-card-content">
                        <h3>Pancit Bihon</h3>
                        <p class="description">Stir-fried rice noodles with vegetables and pork.</p>
                        <p class="price">₱ 120</p>
                        <button class="add-to-cart-btn" onclick="event.stopPropagation(); addToCart('Pancit Bihon', 120, 'https://images.unsplash.com/photo-1612929633738-8fe44f7ec841?w=400&auto=format&fit=crop')">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <p class="view-more"><i class="fas fa-eye"></i> Click to view details</p>
                    </div>
                    <div class="menu-card-image">
                        <img src="https://images.unsplash.com/photo-1612929633738-8fe44f7ec841?w=400&auto=format&fit=crop" alt="Pancit Bihon">
                    </div>
                </div>
            </div>
        </div>
        
        <!-- DRINKS TAB -->
        <div id="drinks" class="menu-tab-pane">
            <div class="menu-grid">
                <div class="menu-card" data-title="Sago't Gulaman" data-price="₱ 50" data-price-value="50" data-description="The ultimate Filipino refreshment! A sweet, ice-cold drink featuring chewy tapioca pearls (sago) and cubes of dark brown grass jelly (gulaman) swimming in a caramelized brown sugar syrup. Served over crushed ice, this drink is the perfect way to cool down on a hot day or to balance the savory richness of our BBQ dishes. A nostalgic taste of Philippine street-side vendors!" data-image="https://images.unsplash.com/photo-1544145945-f90425340c7e?w=800&auto=format&fit=crop">
                    <div class="menu-card-content">
                        <h3>Sago't Gulaman</h3>
                        <p class="description">Cold refreshing drink with tapioca pearls and jelly.</p>
                        <p class="price">₱ 50</p>
                        <button class="add-to-cart-btn" onclick="event.stopPropagation(); addToCart('Sago\'t Gulaman', 50, 'https://images.unsplash.com/photo-1544145945-f90425340c7e?w=400&auto=format&fit=crop')">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <p class="view-more"><i class="fas fa-eye"></i> Click to view details</p>
                    </div>
                    <div class="menu-card-image">
                        <img src="https://images.unsplash.com/photo-1544145945-f90425340c7e?w=400&auto=format&fit=crop" alt="Sago't Gulaman">
                    </div>
                </div>
                
                <div class="menu-card" data-title="Softdrinks" data-price="₱ 40" data-price-value="40" data-description="Ice-cold carbonated beverages to complement your meal. Choose from classic favorites: Coca-Cola for that timeless refreshment, Sprite for a crisp lemon-lime taste, or Royal (Orange) for a fruity Filipino favorite. All served chilled in a bottle or over ice. The perfect fizzy companion to cut through the richness of our grilled meats!" data-image="https://images.unsplash.com/photo-1581636625402-29b2a704ef13?w=800&auto=format&fit=crop">
                    <div class="menu-card-content">
                        <h3>Softdrinks</h3>
                        <p class="description">Coke, Sprite, or Royal.</p>
                        <p class="price">₱ 40</p>
                        <button class="add-to-cart-btn" onclick="event.stopPropagation(); addToCart('Softdrinks', 40, 'https://images.unsplash.com/photo-1581636625402-29b2a704ef13?w=400&auto=format&fit=crop')">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <p class="view-more"><i class="fas fa-eye"></i> Click to view details</p>
                    </div>
                    <div class="menu-card-image">
                        <img src="https://images.unsplash.com/photo-1581636625402-29b2a704ef13?w=400&auto=format&fit=crop" alt="Softdrinks">
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </section>

    <!-- ========== MENU MODAL ========== -->
    <div class="menu-modal" id="menuModal">
        <div class="modal-content">
            <div class="modal-image">
                <button class="modal-close"><i class="fas fa-times"></i></button>
                <img src="" alt="" id="modalImage">
            </div>
            <div class="modal-body">
                <h2 id="modalTitle"></h2>
                <p class="modal-price" id="modalPrice"></p>
                <p class="modal-description" id="modalDescription"></p>
                <div class="modal-details">
                    <div class="modal-detail-item">
                        <i class="fas fa-fire"></i>
                        <span>Freshly Grilled</span>
                    </div>
                    <div class="modal-detail-item">
                        <i class="fas fa-leaf"></i>
                        <span>Made to Order</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== CART SIDEBAR ========== -->
    <div class="cart-overlay" id="cartOverlay"></div>
    <div class="cart-sidebar" id="cartSidebar">
        <div class="cart-header">
            <h3><i class="fas fa-shopping-cart"></i> Your Cart</h3>
            <button class="cart-close" id="cartClose"><i class="fas fa-times"></i></button>
        </div>
        <div class="cart-items" id="cartItems">
            <!-- Cart items will be dynamically added here -->
            <div class="cart-empty" id="cartEmpty">
                <i class="fas fa-shopping-basket"></i>
                <p>Your cart is empty</p>
                <span>Add some delicious items!</span>
            </div>
        </div>
        <div class="cart-footer" id="cartFooter">
            <div class="cart-total">
                <span>Total:</span>
                <span id="cartTotal">₱ 0</span>
            </div>
            <button class="checkout-btn" id="checkoutBtn">
                <i class="fas fa-credit-card"></i> Proceed to Checkout
            </button>
            <button class="clear-cart-btn" id="clearCartBtn">
                <i class="fas fa-trash"></i> Clear Cart
            </button>
        </div>
    </div>

    <!-- ========== TOAST NOTIFICATIONS ========== -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- ========== FOOTER ========== -->
    <footer class="site-footer" id="contact">
        <div class="footer-grid">
            <div class="footer-logo">
                <img src="assets/images/TJLOGO.jpg" alt="TJ Grill Logo">
                <span class="footer-logo-text">TJ<br>GRILL</span>
            </div>
            
            <div class="footer-contact">
                <p><i class="fas fa-map-marker-alt"></i> 7624 Guijo St. San Antonio Village, Makati City</p>
                <p><i class="fas fa-envelope"></i> rickleyjoaquin@gmail.com</p>
                <p><i class="fas fa-phone"></i> (+63) 917 980 7269</p>
            </div>
            
            <div class="footer-hours">
                <h4>Opening Hours</h4>
                <div class="hours-table">
                    <div class="hours-row">
                        <span>Monday to Friday</span>
                        <span>10:00 AM to 9:00 PM</span>
                    </div>
                    <div class="hours-row">
                        <span>Saturday to Sunday</span>
                        <span>10:00 AM to 11:00 PM</span>
                    </div>
                </div>
            </div>
            
            <div class="footer-social">
                <h4>Follow Us</h4>
                <a href="https://www.facebook.com/share/1Jie2WwxU7/" target="_blank" class="social-link">
                    <i class="fab fa-facebook-f"></i>
                </a>
            </div>
        </div>
    </footer>

    <script src="js/main.js"></script>
</body>
</html>
