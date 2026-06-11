// UrbanLook Global client-side logic

document.addEventListener("DOMContentLoaded", function() {
    // 1. Dark Mode Handler
    const darkModeToggle = document.getElementById("darkModeToggle");
    
    // Check local storage for theme preference
    if (localStorage.getItem("theme") === "dark") {
        document.body.classList.add("dark");
    }
    
    if (darkModeToggle) {
        darkModeToggle.addEventListener("click", () => {
            document.body.classList.toggle("dark");
            if (document.body.classList.contains("dark")) {
                localStorage.setItem("theme", "dark");
            } else {
                localStorage.setItem("theme", "light");
            }
        });
    }

    // 2. Floating Cart Sidebar Drawer
    const cartDrawerBtn = document.getElementById("cartDrawerBtn");
    const cartSidebar = document.getElementById("cartSidebar");
    const closeCartSidebar = document.getElementById("closeCartSidebar");
    const cartSidebarOverlay = document.getElementById("cartSidebarOverlay");

    if (cartDrawerBtn && cartSidebar) {
        cartDrawerBtn.addEventListener("click", () => {
            cartSidebar.classList.add("active");
            fetchSidebarCart();
        });
    }

    if (closeCartSidebar && cartSidebar) {
        closeCartSidebar.addEventListener("click", () => {
            cartSidebar.classList.remove("active");
        });
    }

    if (cartSidebarOverlay && cartSidebar) {
        cartSidebarOverlay.addEventListener("click", () => {
            cartSidebar.classList.remove("active");
        });
    }

    // 3. Back to Top Button
    const backToTopBtn = document.getElementById("backToTopBtn");
    if (backToTopBtn) {
        window.addEventListener("scroll", () => {
            if (window.scrollY > 300) {
                backToTopBtn.classList.add("show");
            } else {
                backToTopBtn.classList.remove("show");
            }
        });

        backToTopBtn.addEventListener("click", () => {
            window.scrollTo({
                top: 0,
                behavior: "smooth"
            });
        });
    }

    // 4. Instant Search Suggestions Autocomplete
    const searchInput = document.getElementById("searchInput");
    const searchSuggestions = document.getElementById("searchSuggestions");

    if (searchInput && searchSuggestions) {
        searchInput.addEventListener("input", function() {
            const query = this.value.trim();
            if (query.length < 2) {
                searchSuggestions.innerHTML = "";
                searchSuggestions.classList.remove("active");
                return;
            }

            fetch(`api/search-suggestions.php?q=${encodeURIComponent(query)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.length === 0) {
                        searchSuggestions.innerHTML = `<div class="suggestion-item"><div class="suggestion-info"><div class="suggestion-title">No products found</div></div></div>`;
                    } else {
                        let html = '<div class="suggestion-group-title">Products</div>';
                        data.forEach(item => {
                            const priceText = item.discount > 0 
                                ? `<span class="suggestion-price">₹${round(item.price * (1 - item.discount / 100))}</span>`
                                : `<span class="suggestion-price">₹${item.price}</span>`;
                                
                            html += `
                                <div class="suggestion-item" onclick="location.href='product.php?id=${item.id}'">
                                    <img src="${item.image}" alt="${item.title}" class="suggestion-image" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2240%22 height=%2240%22><rect width=%2240%22 height=%2240%22 fill=%22%23ccc%22/><text x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-size=%2214%22 fill=%22%23666%22>${item.title.charAt(0)}</text></svg>'">
                                    <div class="suggestion-info">
                                        <div class="suggestion-title">${item.title}</div>
                                        <div class="suggestion-category">${item.brand} | ${item.category_name}</div>
                                    </div>
                                    ${priceText}
                                </div>
                            `;
                        });
                        searchSuggestions.innerHTML = html;
                    }
                    searchSuggestions.classList.add("active");
                })
                .catch(() => {
                    searchSuggestions.classList.remove("active");
                });
        });

        // Close search suggestions when clicking outside
        document.addEventListener("click", function(e) {
            if (!searchInput.contains(e.target) && !searchSuggestions.contains(e.target)) {
                searchSuggestions.classList.remove("active");
            }
        });
    }

    // 5. Countdown Ticker Sale Timer (Midnight sale target)
    const timerHours = document.getElementById("timerHours");
    const timerMinutes = document.getElementById("timerMinutes");
    const timerSeconds = document.getElementById("timerSeconds");

    if (timerHours && timerMinutes && timerSeconds) {
        function updateCountdown() {
            const now = new Date();
            // Target is midnight tonight
            const target = new Date();
            target.setHours(24, 0, 0, 0); 
            
            const diff = target - now;
            if (diff <= 0) {
                timerHours.innerText = "00";
                timerMinutes.innerText = "00";
                timerSeconds.innerText = "00";
                return;
            }
            
            const hours = Math.floor(diff / (1000 * 60 * 60));
            const minutes = Math.floor((diff / (1000 * 60)) % 60);
            const seconds = Math.floor((diff / 1000) % 60);
            
            timerHours.innerText = hours.toString().padStart(2, "0");
            timerMinutes.innerText = minutes.toString().padStart(2, "0");
            timerSeconds.innerText = seconds.toString().padStart(2, "0");
        }
        
        updateCountdown();
        setInterval(updateCountdown, 1000);
    }

    // 6. Newsletter AJAX Signup Form
    const newsletterForm = document.getElementById("newsletterForm");
    const newsletterMsg = document.getElementById("newsletterMsg");

    if (newsletterForm && newsletterMsg) {
        newsletterForm.addEventListener("submit", function(e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;
            
            newsletterMsg.innerHTML = "Subscribing...";
            newsletterMsg.className = "newsletter-status-msg";
            
            const formData = new FormData();
            formData.append("email", email);

            fetch("api/newsletter-subscribe.php", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                newsletterMsg.innerText = data.message;
                newsletterMsg.classList.add(data.status); // 'success' or 'error'
                if (data.status === "success") {
                    newsletterForm.reset();
                }
            })
            .catch(() => {
                newsletterMsg.innerText = "Something went wrong. Please try again.";
                newsletterMsg.classList.add("error");
            });
        });
    }

    // 7. Product Comparison Loader & State
    updateCompareTray();
});

// Toast notification generator
function showToast(message, type = 'info') {
    const container = document.getElementById("toastContainer");
    if (!container) return;

    const toast = document.createElement("div");
    toast.className = `toast-alert ${type}`;
    
    // Choose icon based on type
    let icon = '';
    if (type === 'success') icon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>';
    else if (type === 'error') icon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>';
    else if (type === 'warning') icon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>';
    else icon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>';

    toast.innerHTML = `${icon} <span>${message}</span>`;
    container.appendChild(toast);

    // Fade-in trigger
    setTimeout(() => {
        toast.classList.add("show");
    }, 100);

    // Fade-out trigger
    setTimeout(() => {
        toast.classList.remove("show");
        setTimeout(() => {
            toast.remove();
        }, 300);
    }, 4000);
}

// Side-bar Cart dynamic drawer content loader
function fetchSidebarCart() {
    const body = document.getElementById("cartSidebarBody");
    const footer = document.getElementById("cartSidebarFooter");
    if (!body || !footer) return;

    fetch("api/cart-actions.php?action=get_cart_data")
        .then(res => res.json())
        .then(data => {
            // Update badges in header
            document.getElementById("cartBadge").innerText = data.total_items;
            document.getElementById("cartSidebarCount").innerText = data.total_items;
            
            if (data.items.length === 0) {
                body.innerHTML = `
                    <div class="cart-sidebar-empty">
                        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                        <p>Your shopping cart is empty</p>
                        <a href="category.php" class="btn btn-primary btn-sm">Shop Now</a>
                    </div>
                `;
                footer.innerHTML = "";
                return;
            }

            // Populate cart item cards
            let bodyHtml = "";
            data.items.forEach(item => {
                const effectivePrice = Math.round(item.price * (1 - item.discount / 100));
                bodyHtml += `
                    <div class="sidebar-cart-item">
                        <img src="${item.image}" alt="${item.title}" class="sidebar-cart-item-image" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2270%22 height=%2270%22><rect width=%2270%22 height=%2270%22 fill=%22%23ccc%22/><text x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-size=%2222%22 fill=%22%23666%22>${item.title.charAt(0)}</text></svg>'">
                        <div class="sidebar-cart-item-info">
                            <div class="sidebar-cart-item-title">${item.title}</div>
                            <div class="sidebar-cart-item-brand">${item.brand}</div>
                            <div class="sidebar-cart-item-price-row">
                                <span class="sidebar-cart-item-price">₹${effectivePrice}</span>
                                <div class="qty-counter">
                                    <button class="qty-btn" onclick="updateSidebarCartQty(${item.product_id}, ${item.quantity - 1})">-</button>
                                    <span class="qty-val">${item.quantity}</span>
                                    <button class="qty-btn" onclick="updateSidebarCartQty(${item.product_id}, ${item.quantity + 1})">+</button>
                                </div>
                                <span class="sidebar-cart-remove" onclick="removeSidebarCartItem(${item.product_id})">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                </span>
                            </div>
                        </div>
                    </div>
                `;
            });
            body.innerHTML = bodyHtml;

            // Populate totals footer
            const shipText = data.shipping > 0 ? `₹${data.shipping}` : '<span class="badge badge-success">FREE</span>';
            footer.innerHTML = `
                <div class="cart-totals-summary-row">
                    <span>Subtotal:</span>
                    <span>₹${data.subtotal}</span>
                </div>
                <div class="cart-totals-summary-row">
                    <span>Discount:</span>
                    <span class="text-success">- ₹${round(data.discount + data.coupon_discount)}</span>
                </div>
                <div class="cart-totals-summary-row">
                    <span>Shipping Fee:</span>
                    <span>${shipText}</span>
                </div>
                <div class="cart-totals-summary-row total-payable">
                    <span>Grand Total:</span>
                    <span>₹${round(data.grand_total)}</span>
                </div>
                <div style="display:flex; gap: 0.5rem; margin-top: 1rem;">
                    <a href="cart.php" class="btn btn-outline" style="flex:1;">View Cart</a>
                    <a href="checkout.php" class="btn btn-secondary" style="flex:1;">Checkout</a>
                </div>
            `;
        });
}

function updateSidebarCartQty(productId, newQty) {
    if (newQty < 1) {
        removeSidebarCartItem(productId);
        return;
    }
    
    const formData = new FormData();
    formData.append("action", "update");
    formData.append("product_id", productId);
    formData.append("quantity", newQty);

    fetch("api/cart-actions.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            fetchSidebarCart();
            showToast(data.message, "success");
        } else {
            showToast(data.message, "error");
        }
    });
}

function removeSidebarCartItem(productId) {
    const formData = new FormData();
    formData.append("action", "remove");
    formData.append("product_id", productId);

    fetch("api/cart-actions.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            fetchSidebarCart();
            showToast(data.message, "success");
        } else {
            showToast(data.message, "error");
        }
    });
}

// Quick view modal controls
function openQuickView(productId) {
    const modal = document.getElementById("quickViewModal");
    const body = document.getElementById("quickViewModalBody");
    if (!modal || !body) return;

    modal.classList.add("active");
    body.innerHTML = '<div class="loading-spinner">Loading product...</div>';

    fetch(`api/quick-view.php?id=${productId}`)
        .then(res => res.text())
        .then(html => {
            body.innerHTML = html;
        })
        .catch(() => {
            body.innerHTML = '<div class="text-center text-muted">Error loading details.</div>';
        });
}

function closeQuickView() {
    const modal = document.getElementById("quickViewModal");
    if (modal) modal.classList.remove("active");
}

// AJAX Add to cart and wishlist globally
function addToCartAjax(productId, quantity = 1) {
    const formData = new FormData();
    formData.append("action", "add");
    formData.append("product_id", productId);
    formData.append("quantity", quantity);

    fetch("api/cart-actions.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            // Refresh Header Cart count
            document.getElementById("cartBadge").innerText = data.total_items;
            showToast(data.message, "success");
            // Auto open side-cart
            const cartSidebar = document.getElementById("cartSidebar");
            if (cartSidebar) {
                cartSidebar.classList.add("active");
                fetchSidebarCart();
            }
        } else {
            showToast(data.message, "error");
        }
    })
    .catch(() => {
        showToast("Failed to add product to cart.", "error");
    });
}

function toggleWishlistAjax(productId, btnElement = null) {
    const formData = new FormData();
    formData.append("action", "toggle");
    formData.append("product_id", productId);

    fetch("api/wishlist-actions.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            document.getElementById("wishlistBadge").innerText = data.total_items;
            showToast(data.message, "success");
            
            if (btnElement) {
                if (data.action === "added") {
                    btnElement.classList.add("active");
                } else {
                    btnElement.classList.remove("active");
                }
            }
        } else {
            showToast(data.message, "error");
        }
    })
    .catch(() => {
        showToast("Please sign in to save wishlist.", "error");
    });
}

// 8. Product Comparison Logic (LocalStorage)
function getComparisonList() {
    let items = localStorage.getItem("compare_items");
    return items ? JSON.parse(items) : [];
}

function addToComparison(productId, title, image) {
    let list = getComparisonList();
    if (list.some(item => item.id == productId)) {
        showToast("Product is already in comparison.", "warning");
        return;
    }
    if (list.length >= 3) {
        showToast("You can compare up to 3 products at a time.", "warning");
        return;
    }

    list.push({ id: productId, title: title, image: image });
    localStorage.setItem("compare_items", JSON.stringify(list));
    showToast("Product added to comparison.", "success");
    updateCompareTray();
}

function removeFromComparison(productId) {
    let list = getComparisonList();
    list = list.filter(item => item.id != productId);
    localStorage.setItem("compare_items", JSON.stringify(list));
    updateCompareTray();
    
    // If we are on compare.php page, refresh the layout
    if (location.pathname.endsWith("compare.php")) {
        location.reload();
    }
}

function clearComparison() {
    localStorage.removeItem("compare_items");
    updateCompareTray();
    if (location.pathname.endsWith("compare.php")) {
        location.reload();
    }
}

function updateCompareTray() {
    const widget = document.getElementById("compareWidget");
    const container = document.getElementById("compareTrayItems");
    const countLabel = document.getElementById("compareCount");
    
    if (!widget || !container) return;
    
    let list = getComparisonList();
    countLabel.innerText = list.length;
    
    if (list.length === 0) {
        widget.classList.remove("active");
        container.innerHTML = "";
        return;
    }
    
    widget.classList.add("active");
    let html = "";
    list.forEach(item => {
        html += `
            <div class="compare-tray-item">
                <span>${item.title.substring(0, 15)}...</span>
                <span class="compare-tray-item-remove" onclick="removeFromComparison(${item.id})">&times;</span>
            </div>
        `;
    });
    container.innerHTML = html;
}
