<?php
/**
 * index.php — TJ Grill Homepage
 * 
 * Loads approved reviews and review stats from the database.
 * Falls back to hardcoded content if the database is unavailable.
 */

// Bootstrap the application
$appRoot = __DIR__;
$reviewsFromDB = [];
$reviewStats   = null;
$isLoggedIn    = false;

try {
    require_once $appRoot . '/classes/Auth.php';
    $authCheck = new Auth();
    $isLoggedIn = $authCheck->isLoggedIn();
} catch (Exception $e) {}


try {
    require_once $appRoot . '/database/Database.php';
    $db = new Database();

    // Fetch approved reviews (newest first, max 6)
    $reviewsFromDB = $db->selectAll(
        "SELECT reviewer_name, rating, review_text, is_verified, is_featured,
                created_at
         FROM reviews
         WHERE status = 'approved'
         ORDER BY is_featured DESC, created_at DESC
         LIMIT 6"
    );

    // Fetch aggregate stats
    $reviewStats = $db->selectOne(
        "SELECT ROUND(AVG(rating), 1) AS avg_rating,
                COUNT(*) AS total_reviews
         FROM reviews
         WHERE status = 'approved'"
    );
} catch (Exception $e) {
    // Silently fall back — hardcoded reviews will show
    $reviewsFromDB = [];
}

/**
 * Helper: output relative time string from a datetime.
 */
function timeAgo(string $datetime): string {
    $now  = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);

    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d >= 7) {
        $weeks = floor($diff->d / 7);
        return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
    }
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    return 'Just now';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TJ Grill — Authentic Filipino BBQ</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Montserrat:wght@400;600;700;800&family=Oswald:wght@400;600;700&family=Pacifico&family=Playfair+Display:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&icon_names=shopping_cart" />
    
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
            <p class="loader-text">Preparing your feast...</p>
            <div class="loader-progress">
                <div class="progress-bar"></div>
            </div>
        </div>
    </div>

    <!-- ========== HEADER ========== -->
    <header class="site-header transparent">
        <div class="header-inner">
            <a href="index.php" class="logo">
                <img src="assets/images/TJLOGO.jpg" alt="TJ Grill Logo">
                <span class="logo-text">TJ Grill</span>
            </a>
            
            <nav class="main-nav">
                <ul class="nav-links">
                    <li><a href="#hero" class="nav-link active">Home</a></li>
                    <li><a href="#about" class="nav-link">About</a></li>
                    <li><a href="#reviews" class="nav-link">Reviews</a></li>
                    <li><a href="#location" class="nav-link">Location</a></li>
                    <li><a href="#contact" class="nav-link">Contact</a></li>
                </ul>
                <div class="nav-cta">
                    <a href="catering.php" class="btn-nav catering-btn">Catering</a>
                    <a href="checkout.php" class="btn-nav order-btn"><span class="material-symbols-outlined">shopping_cart</span></a>
                    <?php if ($isLoggedIn): ?>
                        <a href="account.php" class="btn-nav catering-btn" style="margin-left:4px;"><i class="fas fa-user" style="margin-right:4px;"></i> My Account</a>
                    <?php else: ?>
                        <a href="login.php" class="btn-nav catering-btn" style="margin-left:4px;"><i class="fas fa-sign-in-alt" style="margin-right:4px;"></i> Sign In</a>
                    <?php endif; ?>
                </div>
            </nav>
            
            <div class="mobile-toggle">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </header>

    <!-- ========== HERO SECTION ========== -->
    <section class="hero-section" id="hero">
        <div class="hero-carousel">
            <div class="hero-slides">
                <div class="hero-slide active">
                    <img src="assets/images/filipino-food-celebration-ideas-_-condo-living-min.png" alt="Filipino BBQ Feast">
                </div>
                <div class="hero-slide">
                    <img src="assets/images/maxresdefault (1).jpg" alt="Grilled Pork Skewers">
                </div>
                <div class="hero-slide">
                    <img src="assets/images/kare-kare-1-2x-1124.jpeg" alt="Kare-Kare">
                </div>
            </div>
            
            <div class="hero-content">
                <div class="hero-text active" data-slide="0">
                    <h1 class="hero-title">SARAP NA HINDI</h1>
                    <p class="hero-subtitle">WASAK!</p>
                </div>
                <div class="hero-text" data-slide="1">
                    <h1 class="hero-title">AUTHENTIC FILIPINO</h1>
                    <p class="hero-subtitle">BBQ & GRILL</p>
                </div>
                <div class="hero-text" data-slide="2">
                    <h1 class="hero-title">TASTE THE</h1>
                    <p class="hero-subtitle">TRADITION</p>
                </div>
            </div>
            
            <button class="carousel-nav prev"><i class="fas fa-chevron-left"></i></button>
            <button class="carousel-nav next"><i class="fas fa-chevron-right"></i></button>
            
            <div class="carousel-dots">
                <span class="carousel-dot active" data-slide="0"></span>
                <span class="carousel-dot" data-slide="1"></span>
                <span class="carousel-dot" data-slide="2"></span>
            </div>
        </div>
    </section>

    <!-- ========== SLANTED QUICK LINKS ========== -->
    <section class="quick-links-section">
        <div class="quick-links-inner">
            <a href="menu.php" class="quick-link-item">
                <i class="fas fa-book-open"></i>
                <span>Menu</span>
            </a>
            <a href="catering.php" class="quick-link-item">
                <i class="fas fa-utensils"></i>
                <span>Catering</span>
            </a>
            <a href="catering.php#delivery" class="quick-link-item">
                <i class="fas fa-motorcycle"></i>
                <span>Delivery</span>
            </a>
        </div>
    </section>

    <!-- ========== ABOUT SECTION ========== -->
    <section class="about-section" id="about">
        <div class="about-grid">
            <div class="about-image">
                <img src="assets/images/TJLOGO.jpg" alt="TJ Grill Logo">
            </div>
            <div class="about-content">
                <h2 class="about-title">
                    DITO KA MAKAKA-LASAP NG <span class="highlight">TUNAY NA SARAP!</span>
                </h2>
                <p class="about-text">
                    Experience the warmth, hospitality, and rich culture of the Philippines. 
                    We're glad you're here — come in, relax, and enjoy a taste of home.
                </p>
                <p class="about-tagline">TARA, KAIN TAYO!</p>
            </div>
        </div>
    </section>

    <!-- ========== REVIEWS SECTION ========== -->
    <section class="reviews-section" id="reviews">
        <div class="container">
            <div class="reviews-header">
                <h2 class="section-title">What Our Customers Say</h2>
                <p class="section-subtitle">Real reviews from real food lovers</p>
            </div>
            
            <div class="reviews-container">
                <!-- Reviews Carousel/Grid -->
                <div class="reviews-showcase">
                    <div class="reviews-grid">
                        <?php if (!empty($reviewsFromDB)): ?>
                            <?php foreach ($reviewsFromDB as $idx => $rev): ?>
                            <div class="review-card<?= $rev['is_featured'] ? ' featured' : '' ?>">
                                <div class="review-card-header">
                                    <div class="reviewer-avatar">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <div class="reviewer-info">
                                        <span class="author"><?= htmlspecialchars($rev['reviewer_name']) ?></span>
                                        <div class="stars">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <i class="<?= $s <= $rev['rating'] ? 'fas' : 'far' ?> fa-star"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <?php if ($rev['is_verified']): ?>
                                    <span class="review-badge"><i class="fas fa-check-circle"></i> Verified</span>
                                    <?php endif; ?>
                                </div>
                                <p class="review-text">"<?= htmlspecialchars($rev['review_text']) ?>"</p>
                                <span class="review-date"><i class="far fa-clock"></i> <?= timeAgo($rev['created_at']) ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <!-- Fallback hardcoded reviews (shown when DB is unavailable) -->
                            <div class="review-card featured">
                                <div class="review-card-header">
                                    <div class="reviewer-avatar"><i class="fas fa-user"></i></div>
                                    <div class="reviewer-info">
                                        <span class="author">Maria L.</span>
                                        <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                                    </div>
                                    <span class="review-badge"><i class="fas fa-check-circle"></i> Verified</span>
                                </div>
                                <p class="review-text">"The best barbecue I've had outside of Manila! The meat was incredibly tender and the marinade was perfectly balanced. Will definitely come back!"</p>
                                <span class="review-date"><i class="far fa-clock"></i> 2 weeks ago</span>
                            </div>
                            <div class="review-card">
                                <div class="review-card-header">
                                    <div class="reviewer-avatar"><i class="fas fa-user"></i></div>
                                    <div class="reviewer-info">
                                        <span class="author">John D.</span>
                                        <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                                    </div>
                                </div>
                                <p class="review-text">"'Sarap na Hindi Wasak' is real! Always fresh and delicious every single time."</p>
                                <span class="review-date"><i class="far fa-clock"></i> 1 month ago</span>
                            </div>
                            <div class="review-card">
                                <div class="review-card-header">
                                    <div class="reviewer-avatar"><i class="fas fa-user"></i></div>
                                    <div class="reviewer-info">
                                        <span class="author">Sam C.</span>
                                        <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                                    </div>
                                </div>
                                <p class="review-text">"Hindi Jollibee pero langhap sarap kapag naamoy ko ang mga pagkain!"</p>
                                <span class="review-date"><i class="far fa-clock"></i> 3 weeks ago</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Stats Bar -->
                    <div class="reviews-stats">
                        <div class="stat-item">
                            <span class="stat-number"><?= $reviewStats ? $reviewStats['avg_rating'] : '4.9' ?></span>
                            <div class="stat-stars">
                                <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                            </div>
                            <span class="stat-label">Average Rating</span>
                        </div>
                        <div class="stat-divider"></div>
                        <div class="stat-item">
                            <span class="stat-number"><?= $reviewStats ? number_format($reviewStats['total_reviews']) . '+' : '500+' ?></span>
                            <span class="stat-label">Happy Customers</span>
                        </div>
                        <div class="stat-divider"></div>
                        <div class="stat-item">
                            <span class="stat-number">98%</span>
                            <span class="stat-label">Would Recommend</span>
                        </div>
                    </div>
                </div>
                
                <!-- Review Form -->
                <div class="review-form-wrapper">
                    <div class="form-header">
                        <h3><i class="fas fa-pen"></i> Share Your Experience</h3>
                        <p class="subtitle">We'd love to hear from you!</p>
                    </div>
                    
                    <form class="review-form">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Your Name</label>
                            <input type="text" placeholder="Enter your name" required>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-comment"></i> Your Review</label>
                            <textarea placeholder="Tell us about your experience..." rows="4" required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-star"></i> Your Rating</label>
                            <div class="star-rating">
                                <i class="far fa-star" data-value="1"></i>
                                <i class="far fa-star" data-value="2"></i>
                                <i class="far fa-star" data-value="3"></i>
                                <i class="far fa-star" data-value="4"></i>
                                <i class="far fa-star" data-value="5"></i>
                                <span class="rating-text">Click to rate</span>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-submit">
                            <i class="fas fa-paper-plane"></i> Post Review
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- ========== LOCATION SECTION ========== -->
    <section class="location-section" id="location">
        <h2 class="section-title container">Where to Find Us</h2>
        
        <div class="map-container container">
            <iframe 
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3861.629700439494!2d121.0091833!3d14.5634216!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3397c9bdc9dc32f5%3A0x5a631f8d4403377!2s7624%20Guijo%2C%20San%20Antonio%20Village%2C%20Makati%2C%20Metro%20Manila!5e0!3m2!1sen!2sph!4v1620000000000!5m2!1sen!2sph" 
                allowfullscreen="" 
                loading="lazy">
            </iframe>
            
            <div class="location-card">
                <h4><i class="fas fa-map-marker-alt"></i> TJ GRILL</h4>
                <p>123 Grill St., Food City, Philippines</p>
                <a href="https://maps.google.com" target="_blank" class="btn-directions">Get Directions</a>
            </div>
        </div>
    </section>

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
