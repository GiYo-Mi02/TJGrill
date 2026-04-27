/**
 * TJ Grill — Admin Dashboard Scripts
 * Core functionality for sidebar, dropdowns, modals, AJAX helpers, and UI interactions.
 */

(function () {
    "use strict";

    // ========================================================================
    // CONFIG
    // ========================================================================
    const BASE_URL = document.querySelector('meta[name="base-url"]')?.content || '';
    const ADMIN_URL = BASE_URL + '/admin';
    const API_URL = BASE_URL + '/api/admin';

    // ========================================================================
    // SIDEBAR
    // ========================================================================
    const sidebar = document.getElementById("adminSidebar");
    const sidebarToggle = document.getElementById("sidebarToggle");
    const sidebarOverlay = document.getElementById("sidebarOverlay");
    const mainContent = document.getElementById("adminMain");

    if (sidebarToggle) {
        sidebarToggle.addEventListener("click", () => {
            sidebar?.classList.toggle("open");
            sidebarOverlay?.classList.toggle("show");
        });
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener("click", () => {
            sidebar?.classList.remove("open");
            sidebarOverlay.classList.remove("show");
        });
    }

    // ========================================================================
    // DROPDOWNS
    // ========================================================================
    document.querySelectorAll(".header-notifications, .header-profile").forEach((el) => {
        const btn = el.querySelector("button");
        const menu = el.querySelector(".dropdown-menu");
        if (!btn || !menu) return;

        btn.addEventListener("click", (e) => {
            e.stopPropagation();
            // Close other dropdowns
            document.querySelectorAll(".dropdown-menu.show").forEach((m) => {
                if (m !== menu) m.classList.remove("show");
            });
            menu.classList.toggle("show");
        });
    });

    document.addEventListener("click", () => {
        document.querySelectorAll(".dropdown-menu.show").forEach((m) => {
            m.classList.remove("show");
        });
    });

    // ========================================================================
    // KEYBOARD SHORTCUTS
    // ========================================================================
    document.addEventListener("keydown", (e) => {
        // "/" to focus search
        if (e.key === "/" && !isFormElement(e.target)) {
            e.preventDefault();
            document.getElementById("globalSearch")?.focus();
        }
        // Escape to close modals/dropdowns
        if (e.key === "Escape") {
            document.querySelectorAll(".dropdown-menu.show").forEach((m) => m.classList.remove("show"));
            document.querySelectorAll(".modal-overlay.show").forEach((m) => m.classList.remove("show"));
            sidebar?.classList.remove("open");
            sidebarOverlay?.classList.remove("show");
        }
    });

    function isFormElement(el) {
        const tag = el.tagName.toLowerCase();
        return tag === "input" || tag === "textarea" || tag === "select" || el.isContentEditable;
    }

    // ========================================================================
    // MODALS
    // ========================================================================
    window.openModal = function (id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.add("show");
            document.body.style.overflow = "hidden";
        }
    };

    window.closeModal = function (id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.remove("show");
            document.body.style.overflow = "";
        }
    };

    // Close modal on overlay click
    document.querySelectorAll(".modal-overlay").forEach((overlay) => {
        overlay.addEventListener("click", (e) => {
            if (e.target === overlay) {
                overlay.classList.remove("show");
                document.body.style.overflow = "";
            }
        });
    });

    // ========================================================================
    // AJAX HELPER
    // ========================================================================
    window.adminFetch = async function (url, options = {}) {
        const defaults = {
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
            },
        };

        const config = { ...defaults, ...options };
        if (options.body && typeof options.body === "object" && !(options.body instanceof FormData)) {
            config.body = JSON.stringify(options.body);
        }
        if (options.body instanceof FormData) {
            delete config.headers["Content-Type"];
        }

        try {
            const response = await fetch(url, config);
            const data = await response.json();
            return data;
        } catch (error) {
            console.error("Admin fetch error:", error);
            return { success: false, message: "Network error. Please try again." };
        }
    };

    // ========================================================================
    // TOAST NOTIFICATIONS
    // ========================================================================
    window.showToast = function (message, type = "success") {
        const icons = {
            success: "fa-check-circle",
            error: "fa-exclamation-circle",
            warning: "fa-exclamation-triangle",
            info: "fa-info-circle",
        };

        const toast = document.createElement("div");
        toast.className = `admin-toast toast-${type}`;
        toast.innerHTML = `<i class="fas ${icons[type] || icons.info}"></i><span>${message}</span>`;

        let container = document.getElementById("toastContainer");
        if (!container) {
            container = document.createElement("div");
            container.id = "toastContainer";
            container.style.cssText =
                "position:fixed;top:80px;right:20px;z-index:3000;display:flex;flex-direction:column;gap:8px;";
            document.body.appendChild(container);
        }

        container.appendChild(toast);

        // Animate in
        requestAnimationFrame(() => {
            toast.style.cssText = `
                padding:12px 18px; border-radius:8px; font-size:13px; font-weight:500;
                display:flex; align-items:center; gap:8px; min-width:280px; max-width:400px;
                box-shadow:0 4px 12px rgba(0,0,0,.15); transform:translateX(0); opacity:1;
                transition:all .3s ease; font-family:var(--font-sans);
                background:${type === "error" ? "#fef2f2" : type === "warning" ? "#fffbeb" : type === "info" ? "#eff6ff" : "#f0fdf4"};
                color:${type === "error" ? "#991b1b" : type === "warning" ? "#92400e" : type === "info" ? "#1e40af" : "#166534"};
                border:1px solid ${type === "error" ? "#fecaca" : type === "warning" ? "#fde68a" : type === "info" ? "#bfdbfe" : "#bbf7d0"};
            `;
        });

        setTimeout(() => {
            toast.style.opacity = "0";
            toast.style.transform = "translateX(100px)";
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    };

    // ========================================================================
    // SWEETALERT HELPERS
    // ========================================================================
    window.confirmAction = function (title, text, confirmText = "Yes, proceed") {
        return Swal.fire({
            title: title,
            text: text,
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d93025",
            cancelButtonColor: "#64748b",
            confirmButtonText: confirmText,
            cancelButtonText: "Cancel",
        }).then((result) => result.isConfirmed);
    };

    window.showSuccess = function (title, text) {
        return Swal.fire({
            title: title,
            text: text,
            icon: "success",
            confirmButtonColor: "#27ae60",
        });
    };

    window.showError = function (title, text) {
        return Swal.fire({
            title: title,
            text: text,
            icon: "error",
            confirmButtonColor: "#d93025",
        });
    };

    // ========================================================================
    // STATUS UPDATE HELPER
    // ========================================================================
    window.updateStatus = async function (url, data, successMsg) {
        const result = await adminFetch(url, {
            method: "POST",
            body: data,
        });

        if (result.success) {
            showToast(successMsg || result.message || "Updated successfully", "success");
            return true;
        } else {
            showToast(result.message || "Update failed", "error");
            return false;
        }
    };

    // ========================================================================
    // INLINE STATUS DROPDOWN
    // ========================================================================
    document.querySelectorAll(".status-select").forEach((select) => {
        select.addEventListener("change", async function () {
            const url = this.dataset.url;
            const field = this.dataset.field || "status";
            const id = this.dataset.id;
            const value = this.value;

            if (!url) return;

            const body = { id: id };
            body[field] = value;

            const success = await updateStatus(url, body, "Status updated");
            if (success) {
                // Update badge if present
                const row = this.closest("tr");
                if (row) {
                    const badge = row.querySelector(".status-badge-cell");
                    if (badge) {
                        // Reload page to refresh badge
                        location.reload();
                    }
                }
            }
        });
    });

    // ========================================================================
    // DELETE CONFIRMATION
    // ========================================================================
    document.querySelectorAll("[data-delete-url]").forEach((btn) => {
        btn.addEventListener("click", async function (e) {
            e.preventDefault();
            const url = this.dataset.deleteUrl;
            const name = this.dataset.deleteName || "this item";

            const confirmed = await confirmAction(
                "Delete " + name + "?",
                "This action cannot be undone.",
                "Yes, delete it"
            );

            if (confirmed) {
                const result = await adminFetch(url, { method: "DELETE" });
                if (result.success) {
                    showToast("Deleted successfully", "success");
                    // Remove row or card
                    const parent = this.closest("tr, .menu-item-card, .review-card");
                    if (parent) {
                        parent.style.transition = "opacity .3s";
                        parent.style.opacity = "0";
                        setTimeout(() => parent.remove(), 300);
                    } else {
                        location.reload();
                    }
                } else {
                    showToast(result.message || "Delete failed", "error");
                }
            }
        });
    });

    // ========================================================================
    // FORM LOADING STATE
    // ========================================================================
    window.setFormLoading = function (form, loading) {
        const btn = form.querySelector('button[type="submit"], .btn-submit');
        if (!btn) return;

        if (loading) {
            btn.disabled = true;
            btn.dataset.originalText = btn.innerHTML;
            btn.innerHTML = '<span class="loading-spinner"></span> Processing...';
        } else {
            btn.disabled = false;
            btn.innerHTML = btn.dataset.originalText || "Submit";
        }
    };

    // ========================================================================
    // IMAGE PREVIEW
    // ========================================================================
    window.previewImage = function (input, previewId) {
        const preview = document.getElementById(previewId);
        if (!preview || !input.files || !input.files[0]) return;

        const reader = new FileReader();
        reader.onload = (e) => {
            preview.src = e.target.result;
            preview.style.display = "block";
        };
        reader.readAsDataURL(input.files[0]);
    };

    // ========================================================================
    // NUMBER FORMATTING
    // ========================================================================
    window.formatPeso = function (amount) {
        return "₱" + parseFloat(amount).toLocaleString("en-PH", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    };

    // ========================================================================
    // DATE FORMATTING
    // ========================================================================
    window.formatDate = function (dateStr) {
        const d = new Date(dateStr);
        return d.toLocaleDateString("en-US", {
            year: "numeric",
            month: "short",
            day: "numeric",
        });
    };

    window.formatDateTime = function (dateStr) {
        const d = new Date(dateStr);
        return d.toLocaleDateString("en-US", {
            year: "numeric",
            month: "short",
            day: "numeric",
            hour: "numeric",
            minute: "2-digit",
            hour12: true,
        });
    };

    // ========================================================================
    // COPY TO CLIPBOARD
    // ========================================================================
    window.copyToClipboard = function (text) {
        navigator.clipboard.writeText(text).then(() => {
            showToast("Copied to clipboard", "success");
        }).catch(() => {
            // Fallback
            const ta = document.createElement("textarea");
            ta.value = text;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand("copy");
            ta.remove();
            showToast("Copied to clipboard", "success");
        });
    };

    // ========================================================================
    // TABLE SELECT ALL
    // ========================================================================
    document.querySelectorAll(".select-all-checkbox").forEach((checkbox) => {
        checkbox.addEventListener("change", function () {
            const table = this.closest("table");
            if (!table) return;
            table.querySelectorAll(".row-checkbox").forEach((cb) => {
                cb.checked = this.checked;
            });
        });
    });

    // ========================================================================
    // GLOBAL SEARCH
    // ========================================================================
    const globalSearch = document.getElementById("globalSearch");
    if (globalSearch) {
        let searchTimeout;
        globalSearch.addEventListener("input", function () {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const query = this.value.trim();
                if (query.length >= 2) {
                    // Could implement global search API here
                    console.log("Search:", query);
                }
            }, 400);
        });
    }

    // ========================================================================
    // AUTO-REFRESH (for dashboard — checks every 60s)
    // ========================================================================
    if (document.querySelector(".dashboard-page")) {
        setInterval(() => {
            // Silently refresh notification counts
            fetch(window.location.href, { headers: { "X-Requested-With": "XMLHttpRequest" } })
                .catch(() => {});
        }, 60000);
    }

})();
