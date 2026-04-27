<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catering & Checkout | TJ Grill — Authentic Filipino BBQ</title>
    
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
            <p class="loader-text">Loading catering...</p>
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

    <!-- ========== CATERING SECTION ========== -->
    <section class="service-split-section catering-only">
        <!-- Animated Bubbles -->
        <div class="bubbles-container">
            <div class="bubble"></div>
            <div class="bubble"></div>
            <div class="bubble"></div>
            <div class="bubble"></div>
            <div class="bubble"></div>
            <div class="bubble"></div>
            <div class="bubble"></div>
            <div class="bubble"></div>
        </div>
        
        <!-- CATERING VIEW -->
        <div class="service-view active" id="catering-view">
            <!-- Left Side - CTA -->
            <div class="service-cta-side">
                <div class="service-cta-content">
                    <h2 class="service-cta-title">Catering Service</h2>
                    <p class="service-cta-subtitle">Fill out the form to book us for your next event!</p>
                    <div class="catering-features">
                        <div class="catering-feature">
                            <i class="fas fa-utensils"></i>
                            <span>Full Menu Selection</span>
                        </div>
                        <div class="catering-feature">
                            <i class="fas fa-users"></i>
                            <span>Events of Any Size</span>
                        </div>
                        <div class="catering-feature">
                            <i class="fas fa-truck"></i>
                            <span>Delivery Included</span>
                        </div>
                        <div class="catering-feature">
                            <i class="fas fa-fire"></i>
                            <span>Freshly Grilled</span>
                        </div>
                    </div>
                    <div class="service-cta-switch">
                        <p>Want to order individual items?</p>
                        <a href="menu.php" class="btn-switch">Browse Our Menu</a>
                    </div>
                </div>
            </div>
            
            <!-- Right Side - Form -->
            <div class="service-form-side">
                <form id="catering-form" class="service-form-card">
                    <h2 class="form-title">CATERING INQUIRY</h2>
                    <p class="form-subtitle">Let us handle the food for your next event! Please provide details below, and we'll send you a customized quote.</p>
                    
                    <div class="form-group">
                        <label>Full Name:</label>
                        <input type="text" name="name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Email Address:</label>
                        <input type="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Contact Number:</label>
                        <input type="tel" name="phone" placeholder="(+63) 9XX XXX XXXX" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Type of Event</label>
                        <select name="event-type" required>
                            <option value="">Select event type</option>
                            <option value="birthday">Birthday Party</option>
                            <option value="wedding">Wedding Reception</option>
                            <option value="corporate">Corporate Event</option>
                            <option value="fiesta">Fiesta / Celebration</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Preferred Event Date:</label>
                            <input type="date" name="date" required>
                        </div>
                        <div class="form-group">
                            <label>Number of Guests:</label>
                            <input type="number" name="guests" min="10" placeholder="e.g., 50" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Event Location:</label>
                        <input type="text" name="location" placeholder="Full address of the venue" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Specific Needs/Menu Requests:</label>
                        <textarea name="requests" rows="4" placeholder="e.g., We prefer a Filipino-themed buffet menu with both meat and seafood dishes. Please provide vegetarian options for some guests."></textarea>
                    </div>
                    
                    <button type="submit" class="btn-form-submit">
                        <i class="fas fa-paper-plane"></i> Request Catering Quote
                    </button>
                </form>
            </div>
        </div>
        
    </section>

    <!-- ========== CART SIDEBAR ========== -->
    <div class="cart-overlay" id="cartOverlay"></div>
    <div class="cart-sidebar" id="cartSidebar">
        <div class="cart-header">
            <h3><i class="fas fa-shopping-cart"></i> Your Cart</h3>
            <button class="cart-close" id="cartClose"><i class="fas fa-times"></i></button>
        </div>
        <div class="cart-items" id="cartItems">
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
