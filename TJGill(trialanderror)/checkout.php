<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | TJ Grill — Authentic Filipino BBQ</title>
    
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
            <p class="loader-text">Preparing checkout...</p>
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
                    <a href="menu.php" class="btn-nav menu-btn">Menu</a>
                    <a href="catering.php" class="btn-nav catering-btn">Catering</a>
                    <a href="checkout.php" class="btn-nav order-btn">Checkout</a>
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

    <!-- ========== CHECKOUT HERO ========== -->
    <section class="checkout-hero">
        <!-- Animated Bubbles -->
        <div class="bubbles-container">
            <div class="bubble"></div>
            <div class="bubble"></div>
            <div class="bubble"></div>
            <div class="bubble"></div>
            <div class="bubble"></div>
        </div>
        <h1 class="checkout-hero-title"><i class="fas fa-shopping-bag"></i> Checkout</h1>
        <p class="checkout-hero-subtitle">Complete your order and we'll have it ready for you!</p>
    </section>

    <!-- ========== CHECKOUT SECTION ========== -->
    <section class="checkout-section">
        <div class="checkout-container">
            
            <!-- Order Summary -->
            <div class="checkout-summary">
                <div class="summary-card">
                    <h3><i class="fas fa-receipt"></i> Order Summary</h3>
                    
                    <div class="order-items" id="orderItems">
                        <!-- Items will be populated by JavaScript -->
                        <div class="empty-order" id="emptyOrder">
                            <i class="fas fa-shopping-basket"></i>
                            <p>Your cart is empty</p>
                            <a href="menu.php" class="btn-browse-menu">Browse Menu</a>
                        </div>
                    </div>
                    
                    <div class="order-totals" id="orderTotals" style="display: none;">
                        <div class="total-row">
                            <span>Subtotal</span>
                            <span id="subtotalAmount">₱ 0</span>
                        </div>
                        <div class="total-row">
                            <span>Delivery Fee</span>
                            <span id="deliveryFee">₱ 50</span>
                        </div>
                        <div class="total-row grand-total">
                            <span>Total</span>
                            <span id="grandTotal">₱ 0</span>
                        </div>
                    </div>
                    
                    <a href="menu.php" class="btn-add-more" id="addMoreBtn" style="display: none;">
                        <i class="fas fa-plus"></i> Add More Items
                    </a>
                </div>
            </div>
            
            <!-- Checkout Form -->
            <div class="checkout-form-container">
                <form id="checkout-form" class="checkout-form">
                    <h3><i class="fas fa-user"></i> Delivery Information</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>First Name <span class="required">*</span></label>
                            <input type="text" name="firstName" required>
                        </div>
                        <div class="form-group">
                            <label>Last Name <span class="required">*</span></label>
                            <input type="text" name="lastName" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Email Address <span class="required">*</span></label>
                        <input type="email" name="email" placeholder="your@email.com" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Contact Number <span class="required">*</span></label>
                        <input type="tel" name="phone" placeholder="(+63) 9XX XXX XXXX" required>
                    </div>
                    
                    <h3><i class="fas fa-map-marker-alt"></i> Delivery Address</h3>
                    
                    <div class="form-group">
                        <label>Street Address <span class="required">*</span></label>
                        <input type="text" name="street" placeholder="House/Unit No., Street Name" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Barangay <span class="required">*</span></label>
                            <input type="text" name="barangay" placeholder="e.g., San Antonio" required>
                        </div>
                        <div class="form-group">
                            <label>City <span class="required">*</span></label>
                            <input type="text" name="city" placeholder="e.g., Makati City" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Landmark (Optional)</label>
                        <input type="text" name="landmark" placeholder="e.g., Near 7-Eleven">
                    </div>
                    
                    <h3><i class="fas fa-clock"></i> Delivery Schedule</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Delivery Date <span class="required">*</span></label>
                            <input type="date" name="deliveryDate" id="deliveryDate" required>
                        </div>
                        <div class="form-group">
                            <label>Preferred Time <span class="required">*</span></label>
                            <select name="deliveryTime" required>
                                <option value="">Select time slot</option>
                                <option value="10:00-11:00">10:00 AM - 11:00 AM</option>
                                <option value="11:00-12:00">11:00 AM - 12:00 PM</option>
                                <option value="12:00-13:00">12:00 PM - 1:00 PM</option>
                                <option value="13:00-14:00">1:00 PM - 2:00 PM</option>
                                <option value="14:00-15:00">2:00 PM - 3:00 PM</option>
                                <option value="15:00-16:00">3:00 PM - 4:00 PM</option>
                                <option value="16:00-17:00">4:00 PM - 5:00 PM</option>
                                <option value="17:00-18:00">5:00 PM - 6:00 PM</option>
                                <option value="18:00-19:00">6:00 PM - 7:00 PM</option>
                                <option value="19:00-20:00">7:00 PM - 8:00 PM</option>
                                <option value="20:00-21:00">8:00 PM - 9:00 PM</option>
                            </select>
                        </div>
                    </div>
                    
                    <h3><i class="fas fa-credit-card"></i> Payment Method</h3>
                    
                    <div class="payment-options">
                        <label class="payment-option">
                            <input type="radio" name="payment" value="cod" checked>
                            <span class="payment-box">
                                <i class="fas fa-money-bill-wave"></i>
                                <span>Cash on Delivery</span>
                            </span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment" value="gcash">
                            <span class="payment-box">
                                <i class="fas fa-mobile-alt"></i>
                                <span>GCash</span>
                            </span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment" value="bank">
                            <span class="payment-box">
                                <i class="fas fa-university"></i>
                                <span>Bank Transfer</span>
                            </span>
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label>Special Instructions (Optional)</label>
                        <textarea name="instructions" rows="3" placeholder="Any special requests or notes for your order..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn-place-order" id="placeOrderBtn" disabled>
                        <i class="fas fa-check-circle"></i> Place Order
                    </button>
                    
                    <p class="checkout-note">
                        <i class="fas fa-info-circle"></i>
                        By placing your order, you agree to be contacted via phone/SMS for order confirmation.
                    </p>
                </form>
            </div>
            
        </div>
    </section>

    <!-- ========== ORDER SUCCESS MODAL ========== -->
    <div class="order-success-modal" id="orderSuccessModal">
        <div class="success-modal-content">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2>Order Placed Successfully!</h2>
            <p class="order-number">Order #<span id="orderNumber">TJG-000000</span></p>
            <p class="success-message">Thank you for your order! We'll contact you shortly to confirm the details.</p>
            <div class="success-details">
                <p><i class="fas fa-phone"></i> We'll call you at the number provided</p>
                <p><i class="fas fa-clock"></i> Expected delivery: <span id="expectedDelivery">-</span></p>
            </div>
            <a href="index.php" class="btn-back-home">
                <i class="fas fa-home"></i> Back to Home
            </a>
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
    <script>
        /**
         * Checkout Page — JavaScript
         * Uses localStorage cart for display and the orders API for placement.
         */
        document.addEventListener('DOMContentLoaded', () => {
            loadCheckoutItems();
            setupCheckoutForm();
            setMinDeliveryDate();
        });

        function loadCheckoutItems() {
            const cart = JSON.parse(localStorage.getItem('tjGrillCart') || '[]');
            const orderItems = document.getElementById('orderItems');
            const emptyOrder = document.getElementById('emptyOrder');
            const orderTotals = document.getElementById('orderTotals');
            const addMoreBtn = document.getElementById('addMoreBtn');
            const placeOrderBtn = document.getElementById('placeOrderBtn');

            if (cart.length === 0) {
                emptyOrder.style.display = 'flex';
                orderTotals.style.display = 'none';
                addMoreBtn.style.display = 'none';
                placeOrderBtn.disabled = true;
                return;
            }

            emptyOrder.style.display = 'none';
            orderTotals.style.display = 'block';
            addMoreBtn.style.display = 'flex';
            placeOrderBtn.disabled = false;

            // Clear existing items
            const existingItems = orderItems.querySelectorAll('.order-item');
            existingItems.forEach(item => item.remove());

            // Add cart items
            let subtotal = 0;
            cart.forEach((item, index) => {
                const itemTotal = item.price * item.quantity;
                subtotal += itemTotal;

                const itemElement = document.createElement('div');
                itemElement.className = 'order-item';
                itemElement.innerHTML = `
                    <img src="${item.image}" alt="${item.name}">
                    <div class="order-item-details">
                        <h4>${item.name}</h4>
                        <p class="item-price">₱${item.price.toLocaleString()} × ${item.quantity}</p>
                    </div>
                    <div class="order-item-total">₱${itemTotal.toLocaleString()}</div>
                    <button class="remove-item" onclick="removeCheckoutItem(${index})">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                orderItems.insertBefore(itemElement, emptyOrder);
            });

            // Update totals
            const deliveryFee = 50;
            const grandTotal = subtotal + deliveryFee;

            document.getElementById('subtotalAmount').textContent = `₱ ${subtotal.toLocaleString()}`;
            document.getElementById('deliveryFee').textContent = `₱ ${deliveryFee.toLocaleString()}`;
            document.getElementById('grandTotal').textContent = `₱ ${grandTotal.toLocaleString()}`;
        }

        function removeCheckoutItem(index) {
            let cart = JSON.parse(localStorage.getItem('tjGrillCart') || '[]');
            cart.splice(index, 1);
            localStorage.setItem('tjGrillCart', JSON.stringify(cart));
            loadCheckoutItems();
            updateCartDisplay();
            showToast('Item removed from order', 'info');
        }

        function setMinDeliveryDate() {
            const dateInput = document.getElementById('deliveryDate');
            const today = new Date();
            today.setDate(today.getDate() + 1);
            const minDate = today.toISOString().split('T')[0];
            dateInput.min = minDate;
            dateInput.value = minDate;
        }

        function setupCheckoutForm() {
            const form = document.getElementById('checkout-form');
            const modal = document.getElementById('orderSuccessModal');

            form.addEventListener('submit', (e) => {
                e.preventDefault();

                const cart = JSON.parse(localStorage.getItem('tjGrillCart') || '[]');
                if (cart.length === 0) {
                    showToast('Please add items to your cart first!', 'warning');
                    return;
                }

                // Gather form data
                const formData = new FormData(form);
                const orderPayload = {
                    first_name: formData.get('firstName'),
                    last_name: formData.get('lastName'),
                    email: formData.get('email'),
                    phone: formData.get('phone'),
                    street_address: formData.get('street'),
                    barangay: formData.get('barangay'),
                    city: formData.get('city'),
                    landmark: formData.get('landmark') || '',
                    delivery_date: formData.get('deliveryDate'),
                    delivery_time: formData.get('deliveryTime'),
                    payment_method: formData.get('payment'),
                    special_instructions: formData.get('instructions') || '',
                    items: cart.map(item => ({
                        name: item.name,
                        price: item.price,
                        quantity: item.quantity,
                        image: item.image
                    }))
                };

                // Disable button and show loading state
                const submitBtn = document.getElementById('placeOrderBtn');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Placing Order...';

                fetch('api/orders/place.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(orderPayload)
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        // Populate success modal
                        const orderNum = data.data?.order_number || 'TJG-000000';
                        document.getElementById('orderNumber').textContent = orderNum;

                        const deliveryDate = formData.get('deliveryDate');
                        const deliveryTime = formData.get('deliveryTime');
                        const formattedDate = new Date(deliveryDate).toLocaleDateString('en-US', {
                            weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
                        });
                        document.getElementById('expectedDelivery').textContent = `${formattedDate}, ${deliveryTime}`;

                        // Clear localStorage cart
                        localStorage.removeItem('tjGrillCart');
                        updateCartDisplay();

                        // Show success modal
                        modal.classList.add('active');
                        document.body.style.overflow = 'hidden';
                    } else {
                        const errMsg = data.errors?.length > 0
                            ? Object.values(data.errors[0])[0]
                            : data.message || 'Order failed. Please try again.';
                        showToast(errMsg, 'error');
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> Place Order';
                    }
                })
                .catch(() => {
                    showToast('Network error. Please try again.', 'error');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> Place Order';
                });
            });
        }
    </script>
</body>
</html>
