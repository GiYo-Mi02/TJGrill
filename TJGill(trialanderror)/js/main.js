/**
 * TJ GRILL - Main JavaScript
 * Handles all interactive functionality
 */

// =========================================
// LOADING SCREEN
// =========================================
window.addEventListener("load", () => {
  const loadingScreen = document.getElementById("loadingScreen");

  if (loadingScreen) {
    // Minimum display time for loading screen (2 seconds)
    setTimeout(() => {
      loadingScreen.classList.add("hidden");

      // Remove from DOM after transition
      setTimeout(() => {
        loadingScreen.remove();
      }, 500);
    }, 2000);
  }
});

document.addEventListener("DOMContentLoaded", () => {
  // =========================================
  // 1. HEADER SCROLL EFFECT
  // =========================================
  const header = document.querySelector(".site-header");

  if (header) {
    window.addEventListener("scroll", () => {
      if (window.scrollY > 50) {
        header.classList.add("scrolled");
      } else {
        header.classList.remove("scrolled");
      }
    });
  }

  // =========================================
  // 2. HERO CAROUSEL (Fade Effect)
  // =========================================
  const heroCarousel = document.querySelector(".hero-carousel");

  if (heroCarousel) {
    const slides = heroCarousel.querySelectorAll(".hero-slide");
    const dots = heroCarousel.querySelectorAll(".carousel-dot");
    const prevBtn = heroCarousel.querySelector(".carousel-nav.prev");
    const nextBtn = heroCarousel.querySelector(".carousel-nav.next");
    const heroTexts = heroCarousel.querySelectorAll(".hero-text");

    let currentIndex = 0;
    const totalSlides = slides.length;
    let autoSlideInterval;

    function showSlide(index) {
      // Handle wrap-around
      if (index < 0) index = totalSlides - 1;
      if (index >= totalSlides) index = 0;

      // Update slides
      slides.forEach((slide, i) => {
        slide.classList.toggle("active", i === index);
      });

      // Update dots
      dots.forEach((dot, i) => {
        dot.classList.toggle("active", i === index);
      });

      // Update hero text
      heroTexts.forEach((text, i) => {
        text.classList.toggle("active", i === index);
      });

      currentIndex = index;
    }

    function nextSlide() {
      showSlide(currentIndex + 1);
    }

    function prevSlide() {
      showSlide(currentIndex - 1);
    }

    function startAutoSlide() {
      autoSlideInterval = setInterval(nextSlide, 8000);
    }

    function resetAutoSlide() {
      clearInterval(autoSlideInterval);
      startAutoSlide();
    }

    // Event Listeners
    if (nextBtn) {
      nextBtn.addEventListener("click", () => {
        nextSlide();
        resetAutoSlide();
      });
    }

    if (prevBtn) {
      prevBtn.addEventListener("click", () => {
        prevSlide();
        resetAutoSlide();
      });
    }

    dots.forEach((dot, index) => {
      dot.addEventListener("click", () => {
        showSlide(index);
        resetAutoSlide();
      });
    });

    // Initialize
    showSlide(0);
    startAutoSlide();
  }

  // =========================================
  // 3. MOBILE MENU TOGGLE
  // =========================================
  const mobileToggle = document.querySelector(".mobile-toggle");
  const mainNav = document.querySelector(".main-nav");

  if (mobileToggle && mainNav) {
    mobileToggle.addEventListener("click", () => {
      mainNav.classList.toggle("active");
      mobileToggle.classList.toggle("active");
      document.body.classList.toggle("menu-open");
    });

    // Close menu when clicking on a link
    const navLinks = mainNav.querySelectorAll(".nav-link, .btn-nav");
    navLinks.forEach((link) => {
      link.addEventListener("click", () => {
        mainNav.classList.remove("active");
        mobileToggle.classList.remove("active");
        document.body.classList.remove("menu-open");
      });
    });

    // Close menu when clicking outside
    document.addEventListener("click", (e) => {
      if (
        mainNav.classList.contains("active") &&
        !mainNav.contains(e.target) &&
        !mobileToggle.contains(e.target)
      ) {
        mainNav.classList.remove("active");
        mobileToggle.classList.remove("active");
        document.body.classList.remove("menu-open");
      }
    });
  }

  // =========================================
  // 4. SMOOTH SCROLL FOR NAV LINKS
  // =========================================
  document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
    anchor.addEventListener("click", function (e) {
      const targetId = this.getAttribute("href");
      if (targetId === "#") return;

      const targetElement = document.querySelector(targetId);
      if (targetElement) {
        e.preventDefault();
        const headerHeight = header ? header.offsetHeight : 0;
        const targetPosition = targetElement.offsetTop - headerHeight - 20;

        window.scrollTo({
          top: targetPosition,
          behavior: "smooth",
        });

        // Close mobile menu if open
        if (mainNav) mainNav.classList.remove("active");
        if (mobileToggle) mobileToggle.classList.remove("active");
      }
    });
  });

  // =========================================
  // 5. ACTIVE NAV LINK ON SCROLL
  // =========================================
  const sections = document.querySelectorAll("section[id]");
  const navLinks = document.querySelectorAll(".nav-link");

  function updateActiveNav() {
    const scrollPos = window.scrollY + 150;

    sections.forEach((section) => {
      const sectionTop = section.offsetTop;
      const sectionHeight = section.offsetHeight;
      const sectionId = section.getAttribute("id");

      if (scrollPos >= sectionTop && scrollPos < sectionTop + sectionHeight) {
        navLinks.forEach((link) => {
          link.classList.remove("active");
          if (link.getAttribute("href") === `#${sectionId}`) {
            link.classList.add("active");
          }
        });
      }
    });
  }

  window.addEventListener("scroll", updateActiveNav);

  // =========================================
  // 6. REVIEW STAR RATING
  // =========================================
  const starRating = document.querySelector(".star-rating");

  if (starRating) {
    const stars = starRating.querySelectorAll("i:not(.rating-text i)");
    const ratingText = starRating.querySelector(".rating-text");
    let currentRating = 0;

    const ratingLabels = ["", "Poor", "Fair", "Good", "Very Good", "Excellent"];

    function highlightStars(rating) {
      stars.forEach((star, index) => {
        if (index < rating) {
          star.classList.remove("far");
          star.classList.add("fas", "active");
        } else {
          star.classList.remove("fas", "active");
          star.classList.add("far");
        }
      });

      // Update rating text
      if (ratingText && rating > 0) {
        ratingText.textContent = ratingLabels[rating];
      } else if (ratingText) {
        ratingText.textContent = "Select rating";
      }
    }

    stars.forEach((star, index) => {
      star.addEventListener("mouseenter", () => {
        highlightStars(index + 1);
      });

      star.addEventListener("click", () => {
        currentRating = index + 1;
        highlightStars(currentRating);
      });
    });

    starRating.addEventListener("mouseleave", () => {
      highlightStars(currentRating);
    });
  }

  // =========================================
  // 7. REVIEW FORM SUBMISSION
  // =========================================
  const reviewForm = document.querySelector(".review-form");
  const reviewsGrid = document.querySelector(".reviews-grid");

  if (reviewForm && reviewsGrid) {
    reviewForm.addEventListener("submit", (e) => {
      e.preventDefault();

      const nameInput = reviewForm.querySelector('input[type="text"]');
      const textInput = reviewForm.querySelector("textarea");
      const starRating = document.querySelector(".star-rating");
      const stars = starRating
        ? starRating.querySelectorAll("i.active").length
        : 5;

      if (!nameInput.value.trim() || !textInput.value.trim()) {
        showToast("Please fill in all fields!", "warning");
        return;
      }

      if (stars === 0) {
        showToast("Please select a rating!", "warning");
        return;
      }

      const reviewData = {
        customer_name: nameInput.value.trim(),
        comment: textInput.value.trim(),
        rating: stars,
      };

      // Submit via API
      const submitBtn = reviewForm.querySelector('button[type="submit"]');
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';

      fetch("api/reviews/submit.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(reviewData),
      })
        .then((res) => res.json())
        .then((data) => {
          if (data.success) {
            showToast(
              data.data?.message ||
                "Review submitted! It will appear after moderation.",
              "success"
            );

            // Add optimistic preview to DOM
            addReviewToDOM({
              name: reviewData.customer_name,
              text: reviewData.comment,
              rating: reviewData.rating,
            });

            // Reset form
            reviewForm.reset();
            if (starRating) {
              const starIcons = starRating.querySelectorAll("i:not(.rating-text i)");
              starIcons.forEach((star) => {
                star.classList.remove("fas", "active");
                star.classList.add("far");
              });
              const ratingText = starRating.querySelector(".rating-text");
              if (ratingText) ratingText.textContent = "Click to rate";
            }
          } else {
            const errMsg =
              data.errors?.length > 0
                ? Object.values(data.errors[0])[0]
                : data.message || "Failed to submit review";
            showToast(errMsg, "error");
          }
        })
        .catch(() => {
          showToast("Network error. Please try again.", "error");
        })
        .finally(() => {
          submitBtn.disabled = false;
          submitBtn.innerHTML =
            '<i class="fas fa-paper-plane"></i> Post Review';
        });
    });
  }

  function addReviewToDOM(review) {
    const seeMoreBtn = document.querySelector(".btn-see-more");
    const reviewCard = document.createElement("div");
    reviewCard.className = "review-card";

    let starsHTML = "";
    for (let i = 0; i < 5; i++) {
      starsHTML +=
        i < review.rating
          ? '<i class="fas fa-star"></i>'
          : '<i class="far fa-star"></i>';
    }

    // Get initials for avatar
    const initials = review.name
      .split(" ")
      .map((n) => n[0])
      .join("")
      .toUpperCase()
      .substring(0, 2);

    // Get current date formatted
    const now = new Date();
    const dateStr = now.toLocaleDateString("en-US", {
      month: "short",
      day: "numeric",
      year: "numeric",
    });

    reviewCard.innerHTML = `
      <div class="review-card-header">
        <div class="reviewer-avatar">
          <i class="fas fa-user"></i>
        </div>
        <div class="reviewer-info">
          <span class="author">${review.name}</span>
          <span class="stars">${starsHTML}</span>
        </div>
        <span class="review-badge"><i class="fas fa-check-circle"></i> New</span>
      </div>
      <p class="review-text">"${review.text}"</p>
      <span class="review-date"><i class="far fa-clock"></i> ${dateStr}</span>
    `;

    if (seeMoreBtn) {
      reviewsGrid.insertBefore(reviewCard, seeMoreBtn);
    } else {
      // Insert at the beginning of the grid, after any featured card
      const featuredCard = reviewsGrid.querySelector(".review-card.featured");
      if (featuredCard) {
        featuredCard.after(reviewCard);
      } else {
        reviewsGrid.insertBefore(reviewCard, reviewsGrid.firstChild);
      }
    }
  }

  // =========================================
  // 8. MENU TABS
  // =========================================
  const menuTabs = document.querySelectorAll(".tab-btn");
  const menuPanes = document.querySelectorAll(".menu-tab-pane");

  if (menuTabs.length > 0) {
    menuTabs.forEach((tab) => {
      tab.addEventListener("click", () => {
        const targetTab = tab.dataset.tab;

        menuTabs.forEach((t) => t.classList.remove("active"));
        tab.classList.add("active");

        menuPanes.forEach((pane) => {
          pane.classList.toggle("active", pane.id === targetTab);
        });
      });
    });
  }

  // =========================================
  // 9. SERVICE SPLIT SCREEN (Catering/Delivery)
  // =========================================
  const switchBtns = document.querySelectorAll(".btn-switch");
  const serviceViews = document.querySelectorAll(".service-view");

  if (switchBtns.length > 0) {
    switchBtns.forEach((btn) => {
      btn.addEventListener("click", () => {
        const targetService = btn.dataset.switch;

        // Add exit animation
        serviceViews.forEach((view) => {
          if (view.classList.contains("active")) {
            view.style.animation = "fadeOut 0.3s ease forwards";
          }
        });

        // Switch views after exit animation
        setTimeout(() => {
          serviceViews.forEach((view) => {
            view.classList.remove("active");
            view.style.animation = "";
          });

          const targetView = document.getElementById(`${targetService}-view`);
          if (targetView) {
            targetView.classList.add("active");

            // Create burst of bubbles on switch
            createBubbleBurst();
          }
        }, 300);
      });
    });

    // Check URL hash for direct link to delivery
    if (window.location.hash === "#delivery") {
      serviceViews.forEach((view) => view.classList.remove("active"));
      const deliveryView = document.getElementById("delivery-view");
      if (deliveryView) deliveryView.classList.add("active");
    }
  }

  // Create bubble burst effect
  function createBubbleBurst() {
    const container = document.querySelector(".bubbles-container");
    if (!container) return;

    for (let i = 0; i < 5; i++) {
      const bubble = document.createElement("div");
      bubble.className = "bubble burst-bubble";
      bubble.style.left = Math.random() * 100 + "%";
      bubble.style.width = Math.random() * 40 + 20 + "px";
      bubble.style.height = bubble.style.width;
      bubble.style.animationDuration = Math.random() * 3 + 4 + "s";
      container.appendChild(bubble);

      // Remove bubble after animation
      setTimeout(() => {
        bubble.remove();
      }, 7000);
    }
  }

  // =========================================
  // 10. FORM SUBMISSIONS (API-backed)
  // =========================================
  const cateringForm = document.getElementById("catering-form");

  if (cateringForm) {
    cateringForm.addEventListener("submit", (e) => {
      e.preventDefault();

      const formData = new FormData(cateringForm);
      const cateringData = {
        full_name: formData.get("name") || "",
        email: formData.get("email") || "",
        phone: formData.get("phone") || "",
        event_type: formData.get("event-type") || "",
        event_date: formData.get("date") || "",
        guest_count: parseInt(formData.get("guests") || "0", 10),
        venue: formData.get("location") || "",
        special_requests: formData.get("requests") || "",
      };

      const submitBtn = cateringForm.querySelector('button[type="submit"]');
      submitBtn.disabled = true;
      submitBtn.innerHTML =
        '<i class="fas fa-spinner fa-spin"></i> Submitting...';

      fetch("api/catering/submit.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(cateringData),
      })
        .then((res) => res.json())
        .then((data) => {
          if (data.success) {
            cateringForm.innerHTML = `
              <div class="success-message" style="text-align: center; padding: 40px;">
                <i class="fas fa-check-circle" style="font-size: 4rem; color: #28a745; margin-bottom: 20px;"></i>
                <h3 style="margin-bottom: 10px;">Inquiry Submitted!</h3>
                <p style="color: #666;">${
                  data.data?.message ||
                  "We'll contact you within 24 hours."
                }</p>
              </div>
            `;
          } else {
            const errMsg =
              data.errors?.length > 0
                ? Object.values(data.errors[0])[0]
                : data.message || "Submission failed";
            showToast(errMsg, "error");
            submitBtn.disabled = false;
            submitBtn.innerHTML =
              '<i class="fas fa-paper-plane"></i> Request Catering Quote';
          }
        })
        .catch(() => {
          showToast("Network error. Please try again.", "error");
          submitBtn.disabled = false;
          submitBtn.innerHTML =
            '<i class="fas fa-paper-plane"></i> Request Catering Quote';
        });
    });
  }

  // =========================================
  // 11. MENU MODAL
  // =========================================
  const menuModal = document.getElementById("menuModal");
  const menuCards = document.querySelectorAll(".menu-card");
  const modalClose = document.querySelector(".modal-close");

  if (menuModal && menuCards.length > 0) {
    const modalImage = document.getElementById("modalImage");
    const modalTitle = document.getElementById("modalTitle");
    const modalPrice = document.getElementById("modalPrice");
    const modalDescription = document.getElementById("modalDescription");

    // Open modal when clicking a menu card
    menuCards.forEach((card) => {
      card.addEventListener("click", () => {
        const title = card.dataset.title || "";
        const subtitle = card.dataset.subtitle || "";
        const price = card.dataset.price || "";
        const description = card.dataset.description || "";
        const image = card.dataset.image || "";

        // Populate modal
        modalImage.src = image;
        modalImage.alt = title;
        modalTitle.innerHTML = subtitle
          ? `${title} <span>${subtitle}</span>`
          : title;
        modalPrice.textContent = price;
        modalDescription.textContent = description;

        // Show modal
        menuModal.classList.add("active");
        document.body.style.overflow = "hidden"; // Prevent scroll
      });
    });

    // Close modal function
    function closeModal() {
      menuModal.classList.remove("active");
      document.body.style.overflow = ""; // Re-enable scroll
    }

    // Close on X button
    if (modalClose) {
      modalClose.addEventListener("click", closeModal);
    }

    // Close on backdrop click
    menuModal.addEventListener("click", (e) => {
      if (e.target === menuModal) {
        closeModal();
      }
    });

    // Close on Escape key
    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && menuModal.classList.contains("active")) {
        closeModal();
      }
    });
  }

  // =========================================
  // 12. SCROLL ANIMATIONS
  // =========================================
  const animateElements = document.querySelectorAll(
    ".about-section, .reviews-section, .location-section, .quick-link-item, .menu-card, .review-card, .footer-grid > div"
  );

  const observerOptions = {
    root: null,
    rootMargin: "0px",
    threshold: 0.1,
  };

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add("visible");
        entry.target.style.animation = "fadeInUp 0.6s ease forwards";
      }
    });
  }, observerOptions);

  animateElements.forEach((el) => {
    el.style.opacity = "0";
    el.style.transform = "translateY(30px)";
    observer.observe(el);
  });

  // =========================================
  // 13. PARALLAX EFFECT ON HERO
  // =========================================
  const heroSection = document.querySelector(".hero-section");

  if (heroSection) {
    window.addEventListener("scroll", () => {
      const scrolled = window.scrollY;
      const heroContent = heroSection.querySelector(".hero-content");

      if (heroContent && scrolled < window.innerHeight) {
        heroContent.style.transform = `translate(-50%, calc(-50% + ${
          scrolled * 0.3
        }px))`;
        heroContent.style.opacity = 1 - scrolled / 700;
      }
    });
  }

  // =========================================
  // 14. BUTTON RIPPLE EFFECT
  // =========================================
  const buttons = document.querySelectorAll(
    ".btn-form-submit, .btn-switch, .btn-nav"
  );

  buttons.forEach((btn) => {
    btn.addEventListener("click", function (e) {
      const ripple = document.createElement("span");
      ripple.classList.add("ripple");

      const rect = this.getBoundingClientRect();
      const x = e.clientX - rect.left;
      const y = e.clientY - rect.top;

      ripple.style.left = x + "px";
      ripple.style.top = y + "px";

      this.appendChild(ripple);

      setTimeout(() => ripple.remove(), 600);
    });
  });

  // =========================================
  // 15. SHOPPING CART FUNCTIONALITY
  // =========================================
  initCart();
});

// =========================================
// CART FUNCTIONS (Global Scope)
// =========================================
let cart = [];

function initCart() {
  // Load cart from localStorage
  cart = JSON.parse(localStorage.getItem("tjGrillCart") || "[]");
  updateCartDisplay();

  // Cart toggle
  const cartToggle = document.getElementById("cartToggle");
  const cartSidebar = document.getElementById("cartSidebar");
  const cartOverlay = document.getElementById("cartOverlay");
  const cartClose = document.getElementById("cartClose");
  const clearCartBtn = document.getElementById("clearCartBtn");
  const checkoutBtn = document.getElementById("checkoutBtn");

  if (cartToggle && cartSidebar) {
    cartToggle.addEventListener("click", () => {
      cartSidebar.classList.add("active");
      cartOverlay.classList.add("active");
      document.body.style.overflow = "hidden";
    });
  }

  if (cartClose) {
    cartClose.addEventListener("click", closeCart);
  }

  if (cartOverlay) {
    cartOverlay.addEventListener("click", closeCart);
  }

  if (clearCartBtn) {
    clearCartBtn.addEventListener("click", () => {
      cart = [];
      saveCart();
      updateCartDisplay();
      showToast("Cart cleared!", "info");
    });
  }

  if (checkoutBtn) {
    checkoutBtn.addEventListener("click", () => {
      if (cart.length === 0) {
        showToast("Your cart is empty!", "warning");
        return;
      }

      // Redirect to checkout page
      closeCart();
      window.location.href = "checkout.php";
    });
  }

  // Close cart on Escape key
  document.addEventListener("keydown", (e) => {
    if (
      e.key === "Escape" &&
      cartSidebar &&
      cartSidebar.classList.contains("active")
    ) {
      closeCart();
    }
  });
}

function closeCart() {
  const cartSidebar = document.getElementById("cartSidebar");
  const cartOverlay = document.getElementById("cartOverlay");

  if (cartSidebar) cartSidebar.classList.remove("active");
  if (cartOverlay) cartOverlay.classList.remove("active");
  document.body.style.overflow = "";
}

function addToCart(name, price, image) {
  // Check if item already exists
  const existingIndex = cart.findIndex((item) => item.name === name);

  if (existingIndex > -1) {
    cart[existingIndex].quantity += 1;
    showToast(`Added another ${name} to cart!`, "success");
  } else {
    cart.push({
      name: name,
      price: price,
      image: image,
      quantity: 1,
    });
    showToast(`${name} added to cart!`, "success");
  }

  saveCart();
  updateCartDisplay();

  // Bounce the cart icon
  const cartToggle = document.getElementById("cartToggle");
  if (cartToggle) {
    cartToggle.style.animation = "bounce 0.5s ease";
    setTimeout(() => {
      cartToggle.style.animation = "";
    }, 500);
  }
}

function removeFromCart(index) {
  const itemName = cart[index].name;
  cart.splice(index, 1);
  saveCart();
  updateCartDisplay();
  showToast(`${itemName} removed from cart`, "info");
}

function updateQuantity(index, change) {
  cart[index].quantity += change;

  if (cart[index].quantity <= 0) {
    removeFromCart(index);
    return;
  }

  saveCart();
  updateCartDisplay();
}

function saveCart() {
  localStorage.setItem("tjGrillCart", JSON.stringify(cart));
}

function updateCartDisplay() {
  const cartCount = document.getElementById("cartCount");
  const cartItems = document.getElementById("cartItems");
  const cartEmpty = document.getElementById("cartEmpty");
  const cartFooter = document.getElementById("cartFooter");
  const cartTotal = document.getElementById("cartTotal");

  // Update count badge
  const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
  if (cartCount) {
    cartCount.textContent = totalItems;
    cartCount.style.display = totalItems > 0 ? "flex" : "none";
  }

  // Update cart items
  if (cartItems) {
    // Clear existing items (except empty message)
    const existingItems = cartItems.querySelectorAll(".cart-item");
    existingItems.forEach((item) => item.remove());

    if (cart.length === 0) {
      if (cartEmpty) cartEmpty.style.display = "flex";
      if (cartFooter) cartFooter.style.display = "none";
    } else {
      if (cartEmpty) cartEmpty.style.display = "none";
      if (cartFooter) cartFooter.style.display = "block";

      cart.forEach((item, index) => {
        const itemElement = document.createElement("div");
        itemElement.className = "cart-item";
        itemElement.innerHTML = `
          <img src="${item.image}" alt="${item.name}" class="cart-item-image">
          <div class="cart-item-details">
            <h4>${item.name}</h4>
            <p class="cart-item-price">₱${item.price.toLocaleString()}</p>
            <div class="cart-item-quantity">
              <button class="qty-btn" onclick="updateQuantity(${index}, -1)">
                <i class="fas fa-minus"></i>
              </button>
              <span>${item.quantity}</span>
              <button class="qty-btn" onclick="updateQuantity(${index}, 1)">
                <i class="fas fa-plus"></i>
              </button>
            </div>
          </div>
          <button class="cart-item-remove" onclick="removeFromCart(${index})">
            <i class="fas fa-trash"></i>
          </button>
        `;
        cartItems.insertBefore(itemElement, cartEmpty);
      });

      // Update total
      const total = cart.reduce(
        (sum, item) => sum + item.price * item.quantity,
        0
      );
      if (cartTotal) cartTotal.textContent = `₱ ${total.toLocaleString()}`;
    }
  }
}

function showToast(message, type = "success") {
  const container = document.getElementById("toastContainer");
  if (!container) return;

  const toast = document.createElement("div");
  toast.className = `cart-toast ${type}`;

  let icon = "check-circle";
  if (type === "warning") icon = "exclamation-triangle";
  if (type === "info") icon = "info-circle";
  if (type === "error") icon = "times-circle";

  toast.innerHTML = `
    <i class="fas fa-${icon}"></i>
    <span>${message}</span>
  `;

  container.appendChild(toast);

  // Trigger animation
  setTimeout(() => toast.classList.add("show"), 10);

  // Remove after delay
  setTimeout(() => {
    toast.classList.remove("show");
    setTimeout(() => toast.remove(), 300);
  }, 3000);
}
