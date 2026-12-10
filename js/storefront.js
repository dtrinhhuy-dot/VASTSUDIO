// ==========================================================================
// VAST STUDIO — STOREFRONT CONTROLLER & VIEW LOGIC
// File: js/storefront.js
// Modern Streetwear E-Commerce Client Architecture (Complete Suite)
// ==========================================================================

(function(window) {
    'use strict';

    // Global Storefront State
    const Storefront = {
        state: {
            products: [],
            collections: [],
            coupons: [],
            settings: {},
            appliedCoupon: null,
            filter: {
                category: 'all',
                collection: 'all',
                minPrice: 0,
                maxPrice: 2000000,
                size: 'all',
                color: 'all',
                inStockOnly: false,
                search: '',
                sort: 'popular',
                view: 'grid-4'
            },
            quickViewProduct: null,
            selectedSize: null,
            selectedColor: null,
            quickViewQty: 1,
            // PDP State
            pdpProduct: null,
            pdpSelectedSize: null,
            pdpSelectedColor: null,
            pdpQty: 1,
            sepayPollTimer: null
        },

        // --- INIT STOREFRONT ---
        init() {
            this.loadData();
            this.initTheme();
            this.bindEvents();
            this.updateHeaderBadges();

            // Detect current page
            const path = window.location.pathname.toLowerCase();
            if (path.endsWith('products.php') || path.endsWith('shop.php')) {
                this.initShopPage();
            } else if (path.endsWith('product-detail.php')) {
                this.initProductDetailPage();
            } else if (path.endsWith('order-tracking.php')) {
                this.initOrderTrackingPage();
            } else if (path.endsWith('checkout.php')) {
                this.initCheckoutPage();
            } else if (path.endsWith('auth.php') || path.endsWith('login.php')) {
                this.initAuthPage();
            } else if (path.endsWith('about.php') || path.endsWith('contact.php')) {
                // Info pages: general bindings
            } else {
                this.initHomePage();
            }
        },

        loadData() {
            if (window.StoreModel) {
                if (typeof window.__VAST_SESSION_USER__ !== 'undefined') {
                    window.StoreModel.setCurrentUser(window.__VAST_SESSION_USER__);
                }
                if (window.__VAST_LIVE_CATALOG__) {
                    window.StoreModel.syncLiveCatalog(window.__VAST_LIVE_CATALOG__);
                }
                this.state.products = window.StoreModel.getProducts();
                this.state.collections = window.StoreModel.getCollections();
                this.state.coupons = window.StoreModel.getCoupons();
                this.state.settings = window.StoreModel.getSettings();
            }
        },

        initTheme() {
            const savedTheme = localStorage.getItem('vast_theme_v1') || 'dark';
            document.documentElement.setAttribute('data-theme', savedTheme);
            this.updateThemeIcon(savedTheme);
        },

        toggleTheme() {
            const current = document.documentElement.getAttribute('data-theme') || 'dark';
            const next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            localStorage.setItem('vast_theme_v1', next);
            this.updateThemeIcon(next);
            this.showToast(`Đã chuyển sang giao diện ${next === 'dark' ? 'Tối' : 'Sáng'}`, 'info');
        },

        updateThemeIcon(theme) {
            const iconWrap = document.getElementById('theme-toggle-icon');
            if (iconWrap && window.ICONS) {
                iconWrap.innerHTML = theme === 'dark' ? window.ICONS.sun : window.ICONS.moon;
            }
        },

        bindEvents() {
            // Cart update events
            window.addEventListener('vast:cart-updated', () => {
                this.updateHeaderBadges();
                this.renderCartDrawer();
            });

            // Wishlist update events
            window.addEventListener('vast:wishlist-updated', () => {
                this.updateHeaderBadges();
                this.updateWishlistButtonsState();
                this.renderWishlistDrawer();
            });

            // Auth update events
            window.addEventListener('vast:auth-updated', () => {
                this.updateAuthHeader();
            });

            // ESC key to close any active modal
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.closeAllModals();
                }
            });

            // Back to Top button listener
            window.addEventListener('scroll', () => {
                const btn = document.getElementById('btn-back-to-top');
                if (btn) {
                    if (window.scrollY > 300) {
                        btn.classList.add('show');
                    } else {
                        btn.classList.remove('show');
                    }
                }
            });
        },

        scrollToTop() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },

        updateHeaderBadges() {
            const cartBadge = document.getElementById('header-cart-badge');
            const wishlistBadge = document.getElementById('header-wishlist-badge');

            if (window.StoreModel) {
                const cartCount = window.StoreModel.getCartCount();
                if (cartBadge) {
                    cartBadge.textContent = cartCount;
                    cartBadge.style.display = cartCount > 0 ? 'flex' : 'none';
                }

                const wishlist = window.StoreModel.getWishlist();
                if (wishlistBadge) {
                    wishlistBadge.textContent = wishlist.length;
                    wishlistBadge.style.display = wishlist.length > 0 ? 'flex' : 'none';
                }

                this.updateAuthHeader();
            }
        },

        updateAuthHeader() {
            const authBtn = document.getElementById('header-auth-btn');
            if (!authBtn || !window.StoreModel) return;

            const user = window.StoreModel.getCurrentUser();
            if (user) {
                const initial = (user.name || 'U').trim().charAt(0).toUpperCase();
                const avatar = document.createElement('span');
                avatar.className = 'header-user-avatar';
                avatar.title = `${user.name} (${user.tier || 'Thành viên'})`;
                avatar.textContent = initial;
                authBtn.replaceChildren(avatar);
            } else {
                authBtn.innerHTML = window.ICONS?.user || `<span data-icon="user"></span>`;
            }
        },

        // --- HELPER: FORMAT CURRENCY ---
        formatMoney(num) {
            return (num || 0).toLocaleString('vi-VN') + ' ₫';
        },

        getProductImageForColor(product, color) {
            if (!product) return '';
            if (product.colorImages && typeof product.colorImages === 'object') {
                if (product.colorImages[color]) return product.colorImages[color];
                const normalized = String(color || '').toLowerCase();
                const match = Object.entries(product.colorImages).find(([name]) =>
                    String(name).toLowerCase() === normalized
                );
                if (match) return match[1];
            }
            return product.image || product.fallbackImage || '';
        },

        escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, character => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            })[character]);
        },

        // --- HELPER: TOAST NOTIFICATION ---
        showToast(message, type = 'success') {
            let container = document.getElementById('store-toast-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'store-toast-container';
                container.style.cssText = `
                    position: fixed;
                    bottom: 24px;
                    right: 24px;
                    z-index: 9999;
                    display: flex;
                    flex-direction: column;
                    gap: 10px;
                    pointer-events: none;
                `;
                document.body.appendChild(container);
            }

            const toast = document.createElement('div');
            const bg = type === 'success' ? '#10b981' : (type === 'error' ? '#ef4444' : '#18181b');
            toast.style.cssText = `
                background: ${bg};
                color: #ffffff;
                padding: 12px 20px;
                border-radius: 8px;
                font-size: 0.88rem;
                font-weight: 600;
                box-shadow: 0 10px 25px rgba(0,0,0,0.3);
                display: flex;
                align-items: center;
                gap: 8px;
                opacity: 0;
                transform: translateY(12px);
                transition: opacity 0.22s cubic-bezier(0.22, 1, 0.36, 1), transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
                pointer-events: auto;
            `;

            let iconSvg = window.ICONS ? window.ICONS.checkCircle : '✓';
            if (type === 'error') iconSvg = window.ICONS ? window.ICONS.alertTriangle : '⚠';
            if (type === 'info') iconSvg = window.ICONS ? window.ICONS.shoppingBag : 'ℹ';

            toast.innerHTML = `<span style="display:flex;align-items:center;">${iconSvg}</span><span>${message}</span>`;
            container.appendChild(toast);

            requestAnimationFrame(() => {
                toast.style.opacity = '1';
                toast.style.transform = 'translateY(0)';
            });

            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(12px)';
                setTimeout(() => toast.remove(), 300);
            }, 3200);
        },

        isCustomerLoggedIn() {
            return Boolean(window.StoreModel?.getCurrentUser());
        },

        customerLoginUrl() {
            const currentPage = `${window.location.pathname.split('/').pop() || 'index.php'}${window.location.search}`;
            return `auth.php?tab=login&redirect=${encodeURIComponent(currentPage)}`;
        },

        requireCustomerLogin() {
            if (this.isCustomerLoggedIn()) return true;
            window.location.href = this.customerLoginUrl();
            return false;
        },

        // --- RENDER SINGLE PRODUCT CARD ---
        renderProductCard(product) {
            const isWish = window.StoreModel ? window.StoreModel.isInWishlist(product.id) : false;
            const hasSale = product.originalPrice && product.originalPrice > product.price;
            const discountPercent = hasSale ? Math.round((1 - product.price / product.originalPrice) * 100) : 0;
            const stock = Math.max(0, Number(product.stock) || 0);
            const isOutOfStock = stock === 0;
            const isLowStock = stock > 0 && stock <= 5;
            const isHot = (product.salesCount || 0) >= 80;

            // Color dots
            const colorsHtml = (product.colors || ['#000']).map(c => {
                let colorHex = '#18181b';
                const lower = c.toLowerCase();
                if (lower.includes('trắng') || lower.includes('kem')) colorHex = '#f4f4f5';
                if (lower.includes('xám') || lower.includes('bạc')) colorHex = '#71717a';
                if (lower.includes('xanh') || lower.includes('indigo') || lower.includes('pastel')) colorHex = '#38bdf8';
                if (lower.includes('rêu') || lower.includes('sage')) colorHex = '#84cc16';
                if (lower.includes('nâu') || lower.includes('mocha') || lower.includes('be')) colorHex = '#b45309';

                return `<span class="color-dot" style="background-color: ${colorHex};" title="${c}"></span>`;
            }).join('');

            return `
                <div class="product-card" data-product-id="${product.id}">
                    <div class="card-media">
                        <a href="product-detail.php?id=${product.id}" style="display:block; width:100%; height:100%;">
                            <img src="${product.image}" alt="${product.name}" 
                                 onerror="this.onerror=null; this.src='${product.fallbackImage || ''}'" loading="lazy">
                        </a>
                        
                        <div class="card-badges">
                            ${hasSale ? `<span class="badge-sale">-${discountPercent}%</span>` : ''}
                            ${isHot ? `<span class="badge-tag-hot">HOT</span>` : ''}
                            ${isOutOfStock
                                ? '<span class="badge-out-of-stock">HẾT HÀNG</span>'
                                : (isLowStock ? `<span class="badge-low-stock">Chỉ còn ${stock}</span>` : '')}
                        </div>

                        <button class="card-btn-wishlist ${isWish ? 'active' : ''}" 
                                onclick="Storefront.toggleWishlist('${product.id}', this)" 
                                title="${isWish ? 'Xóa khỏi yêu thích' : 'Thêm vào yêu thích'}">
                            ${isWish ? (window.ICONS?.heartFilled || '♥') : (window.ICONS?.heart || '♡')}
                        </button>

                        <div class="card-action-bar">
                            <button class="btn-card-quickview" onclick="Storefront.openQuickView('${product.id}')"
                                    title="Xem nhanh" aria-label="Xem nhanh ${this.escapeHtml(product.name)}">
                                ${window.ICONS?.eye || ''}
                            </button>
                            ${isOutOfStock
                                ? `<button class="btn-card-addcart" disabled title="Sản phẩm đã hết hàng">${window.ICONS?.shoppingBag || ''} Hết hàng</button>`
                                : (this.isCustomerLoggedIn()
                                    ? `<button class="btn-card-addcart" onclick="Storefront.quickAddToCart('${product.id}')" title="Chọn màu sắc & kích thước trước khi thêm vào giỏ">${window.ICONS?.shoppingBag || ''} Thêm giỏ</button>`
                                    : `<a class="btn-card-addcart" href="${this.customerLoginUrl()}" style="text-decoration:none">Đăng nhập để mua</a>`)}
                        </div>
                    </div>

                    <div class="card-content">
                        <span class="card-category">${product.category || 'Thời trang'}</span>
                        <h4 class="card-title" title="${product.name}">
                            <a href="product-detail.php?id=${product.id}" style="color:inherit; text-decoration:none;">
                                ${product.name}
                            </a>
                        </h4>

                        <div class="card-price-row">
                            <span class="card-price-current">${this.formatMoney(product.price)}</span>
                            ${hasSale ? `<span class="card-price-old">${this.formatMoney(product.originalPrice)}</span>` : ''}
                        </div>

                        <div class="card-meta-row">
                            <div class="card-colors-row" title="Màu sắc sẵn có">
                                ${colorsHtml}
                            </div>
                            <span class="card-stock-hint ${isOutOfStock ? 'out-of-stock' : ''}">
                                ${isOutOfStock ? 'Hết hàng' : `Còn ${stock} sản phẩm`}
                            </span>
                        </div>
                    </div>
                </div>
            `;
        },

        // ======================================================================
        // TRANG CHỦ (HOME PAGE) LOGIC
        // ======================================================================
        initHomePage() {
            this.renderFeaturedCategories();
            this.renderFeaturedCollections();
            this.renderBestSellers();
            this.renderNewArrivals('all');
        },

        renderFeaturedCategories() {
            const container = document.getElementById('home-categories-grid');
            if (!container) return;

            const categoryMap = [
                { name: 'Áo thun', icon: 'products', desc: 'Heavyweight Boxy Tee' },
                { name: 'Áo sơ mi', icon: 'products', desc: 'Oversized Oxford' },
                { name: 'Hoodie & Sweater', icon: 'products', desc: 'Acid Wash & Knit' },
                { name: 'Quần', icon: 'package', desc: 'Cargo & Raw Denim' },
                { name: 'Áo khoác', icon: 'package', desc: 'Varsity Bomber' },
                { name: 'Phụ kiện', icon: 'tag', desc: 'Beanie & Caps' }
            ];

            const products = this.state.products;

            container.innerHTML = categoryMap.map(cat => {
                const count = products.filter(p => p.category === cat.name).length;
                return `
                    <a href="products.php?category=${encodeURIComponent(cat.name)}" class="category-card">
                        <div class="category-icon-box">
                            ${window.ICONS ? window.ICONS[cat.icon] || window.ICONS.products : '👕'}
                        </div>
                        <h4 class="category-name">${cat.name}</h4>
                        <span class="category-count">${count} sản phẩm</span>
                    </a>
                `;
            }).join('');
        },

        renderFeaturedCollections() {
            const container = document.getElementById('home-collections-grid');
            if (!container) return;

            const collections = this.state.collections || [];
            container.innerHTML = collections.slice(0, 4).map(col => {
                return `
                    <a href="products.php?collection=${encodeURIComponent(col.name)}" 
                       class="collection-card" 
                       style="background-image: url('${col.banner}')">
                        <div class="collection-card-inner">
                            <span class="col-badge">Bộ Sưu Tập</span>
                            <h3 class="col-title">${col.name}</h3>
                            <p class="col-desc">${col.description}</p>
                            <span class="col-action-btn">
                                Khám phá ngay ${window.ICONS?.arrowRight || '→'}
                            </span>
                        </div>
                    </a>
                `;
            }).join('');
        },

        renderBestSellers() {
            const container = document.getElementById('home-bestsellers-grid');
            if (!container) return;

            const sorted = [...this.state.products].sort((a, b) => (b.salesCount || 0) - (a.salesCount || 0));
            const top4 = sorted.slice(0, 4);

            container.innerHTML = top4.map(p => this.renderProductCard(p)).join('');
        },

        renderNewArrivals(category = 'all') {
            const container = document.getElementById('home-new-arrivals-grid');
            if (!container) return;

            let filtered = [...this.state.products].reverse();
            if (category !== 'all') {
                filtered = filtered.filter(p => p.category === category);
            }

            container.innerHTML = filtered.slice(0, 8).map(p => this.renderProductCard(p)).join('');

            document.querySelectorAll('.tab-pill-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.category === category);
            });
        },

        // ======================================================================
        // TRANG DANH SÁCH SẢN PHẨM (SHOP / PRODUCTS PAGE) LOGIC
        // ======================================================================
        initShopPage() {
            const params = new URLSearchParams(window.location.search);
            if (params.get('category')) this.state.filter.category = params.get('category');
            if (params.get('collection')) this.state.filter.collection = params.get('collection');
            if (params.get('search')) this.state.filter.search = params.get('search');
            if (params.get('sort')) this.state.filter.sort = params.get('sort');

            this.renderCategorySidebar();
            this.renderCollectionSidebar();
            this.syncFilterInputsFromState();
            this.applyFiltersAndRender();
        },

        renderCategorySidebar() {
            const container = document.getElementById('shop-category-filters');
            if (!container) return;

            const categories = ['all', 'Áo thun', 'Áo sơ mi', 'Hoodie & Sweater', 'Quần', 'Áo khoác', 'Phụ kiện'];
            const allProducts = this.state.products;

            container.innerHTML = categories.map(cat => {
                const count = cat === 'all' 
                    ? allProducts.length 
                    : allProducts.filter(p => p.category === cat).length;

                const isActive = this.state.filter.category === cat;
                const label = cat === 'all' ? 'Tất cả sản phẩm' : cat;

                return `
                    <li>
                        <button class="filter-item-btn ${isActive ? 'active' : ''}" 
                                onclick="Storefront.setCategoryFilter('${cat}')">
                            <span>${label}</span>
                            <span class="filter-count-badge">${count}</span>
                        </button>
                    </li>
                `;
            }).join('');
        },

        renderCollectionSidebar() {
            const container = document.getElementById('shop-collection-filters');
            if (!container) return;

            const collections = ['all', ...(this.state.collections || []).map(c => c.name)];
            const allProducts = this.state.products;

            container.innerHTML = collections.map(col => {
                const count = col === 'all' 
                    ? allProducts.length 
                    : allProducts.filter(p => p.collection === col).length;

                const isActive = this.state.filter.collection === col;
                const label = col === 'all' ? 'Tất cả bộ sưu tập' : col;

                return `
                    <li>
                        <button class="filter-item-btn ${isActive ? 'active' : ''}" 
                                onclick="Storefront.setCollectionFilter('${col}')">
                            <span>${label}</span>
                            <span class="filter-count-badge">${count}</span>
                        </button>
                    </li>
                `;
            }).join('');
        },

        syncFilterInputsFromState() {
            const slider = document.getElementById('price-range-slider');
            const label = document.getElementById('price-range-value');
            if (slider && label) {
                slider.value = this.state.filter.maxPrice;
                label.textContent = this.formatMoney(this.state.filter.maxPrice);
            }

            const sortSelect = document.getElementById('shop-sort-select');
            if (sortSelect) {
                sortSelect.value = this.state.filter.sort;
            }

            const searchInput = document.getElementById('shop-search-input');
            if (searchInput) {
                searchInput.value = this.state.filter.search;
            }
        },

        setCategoryFilter(cat) {
            this.state.filter.category = cat;
            this.renderCategorySidebar();
            this.applyFiltersAndRender();
        },

        setCollectionFilter(col) {
            this.state.filter.collection = col;
            this.renderCollectionSidebar();
            this.applyFiltersAndRender();
        },

        setSizeFilter(size) {
            this.state.filter.size = (this.state.filter.size === size) ? 'all' : size;
            
            document.querySelectorAll('.size-pill-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.size === this.state.filter.size);
            });
            this.applyFiltersAndRender();
        },

        setColorFilter(color) {
            this.state.filter.color = (this.state.filter.color === color) ? 'all' : color;

            document.querySelectorAll('.color-filter-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.color === this.state.filter.color);
            });
            this.applyFiltersAndRender();
        },

        handlePriceSliderChange(val) {
            this.state.filter.maxPrice = Number(val);
            const label = document.getElementById('price-range-value');
            if (label) label.textContent = this.formatMoney(this.state.filter.maxPrice);
            this.applyFiltersAndRender();
        },

        handleSortChange(val) {
            this.state.filter.sort = val;
            this.applyFiltersAndRender();
        },

        handleSearchInput(val) {
            this.state.filter.search = (val || '').trim();
            this.applyFiltersAndRender();
        },

        toggleInStockFilter(checked) {
            this.state.filter.inStockOnly = checked;
            this.applyFiltersAndRender();
        },

        resetFilters() {
            this.state.filter = {
                category: 'all',
                collection: 'all',
                minPrice: 0,
                maxPrice: 2000000,
                size: 'all',
                color: 'all',
                inStockOnly: false,
                search: '',
                sort: 'popular',
                view: this.state.filter.view
            };

            this.renderCategorySidebar();
            this.renderCollectionSidebar();
            this.syncFilterInputsFromState();

            document.querySelectorAll('.size-pill-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.color-filter-btn').forEach(b => b.classList.remove('active'));
            const stockCheckbox = document.getElementById('filter-in-stock-checkbox');
            if (stockCheckbox) stockCheckbox.checked = false;

            this.applyFiltersAndRender();
            this.showToast('Đã xóa tất cả bộ lọc', 'info');
        },

        applyFiltersAndRender() {
            const container = document.getElementById('shop-products-grid');
            if (!container) return;

            let result = [...this.state.products];

            if (this.state.filter.category !== 'all') {
                result = result.filter(p => p.category === this.state.filter.category);
            }

            if (this.state.filter.collection !== 'all') {
                result = result.filter(p => p.collection === this.state.filter.collection);
            }

            result = result.filter(p => p.price <= this.state.filter.maxPrice);

            if (this.state.filter.size !== 'all') {
                result = result.filter(p => (p.sizes || []).includes(this.state.filter.size));
            }

            if (this.state.filter.color !== 'all') {
                result = result.filter(p => (p.colors || []).some(c => c.toLowerCase().includes(this.state.filter.color.toLowerCase())));
            }

            if (this.state.filter.inStockOnly) {
                result = result.filter(p => p.stock > 0);
            }

            if (this.state.filter.search) {
                const q = this.state.filter.search.toLowerCase();
                result = result.filter(p => 
                    p.name.toLowerCase().includes(q) ||
                    (p.category && p.category.toLowerCase().includes(q)) ||
                    (p.collection && p.collection.toLowerCase().includes(q)) ||
                    (p.description && p.description.toLowerCase().includes(q))
                );
            }

            switch (this.state.filter.sort) {
                case 'newest':
                    result.sort((a, b) => new Date(b.createdAt || 0) - new Date(a.createdAt || 0));
                    break;
                case 'price-asc':
                    result.sort((a, b) => a.price - b.price);
                    break;
                case 'price-desc':
                    result.sort((a, b) => b.price - a.price);
                    break;
                case 'discount':
                    result.sort((a, b) => {
                        const discA = a.originalPrice ? (a.originalPrice - a.price) : 0;
                        const discB = b.originalPrice ? (b.originalPrice - b.price) : 0;
                        return discB - discA;
                    });
                    break;
                case 'popular':
                default:
                    result.sort((a, b) => (b.salesCount || 0) - (a.salesCount || 0));
                    break;
            }

            const countLabel = document.getElementById('shop-product-count');
            if (countLabel) {
                countLabel.innerHTML = `Đang hiển thị <strong>${result.length}</strong> sản phẩm`;
            }

            this.renderActiveFilterChips();

            if (result.length === 0) {
                container.innerHTML = `
                    <div class="empty-shop-state">
                        <div class="empty-shop-icon">${window.ICONS?.package || ''}</div>
                        <h3 style="margin:0; font-family: var(--store-font-heading);">Không tìm thấy sản phẩm</h3>
                        <p style="color:var(--text-muted); margin:0;">Không có sản phẩm nào phù hợp với các tiêu chí bạn đã chọn.</p>
                        <button class="btn-hero-primary" onclick="Storefront.resetFilters()" style="padding:10px 20px; font-size:0.88rem;">
                            ${window.ICONS?.refresh || ''} Xóa bộ lọc và thử lại
                        </button>
                    </div>
                `;
            } else {
                container.innerHTML = result.map(p => this.renderProductCard(p)).join('');
            }
        },

        renderActiveFilterChips() {
            const container = document.getElementById('shop-active-chips');
            if (!container) return;

            const chips = [];

            if (this.state.filter.category !== 'all') {
                chips.push(`
                    <span class="filter-chip">
                        Danh mục: ${this.state.filter.category}
                        <button class="chip-remove-btn" onclick="Storefront.setCategoryFilter('all')">×</button>
                    </span>
                `);
            }

            if (this.state.filter.collection !== 'all') {
                chips.push(`
                    <span class="filter-chip">
                        BST: ${this.state.filter.collection}
                        <button class="chip-remove-btn" onclick="Storefront.setCollectionFilter('all')">×</button>
                    </span>
                `);
            }

            if (this.state.filter.maxPrice < 2000000) {
                chips.push(`
                    <span class="filter-chip">
                        Giá ≤ ${this.formatMoney(this.state.filter.maxPrice)}
                        <button class="chip-remove-btn" onclick="Storefront.handlePriceSliderChange(2000000)">×</button>
                    </span>
                `);
            }

            if (this.state.filter.size !== 'all') {
                chips.push(`
                    <span class="filter-chip">
                        Size: ${this.state.filter.size}
                        <button class="chip-remove-btn" onclick="Storefront.setSizeFilter('${this.state.filter.size}')">×</button>
                    </span>
                `);
            }

            if (this.state.filter.color !== 'all') {
                chips.push(`
                    <span class="filter-chip">
                        Màu: ${this.state.filter.color}
                        <button class="chip-remove-btn" onclick="Storefront.setColorFilter('${this.state.filter.color}')">×</button>
                    </span>
                `);
            }

            if (this.state.filter.search) {
                chips.push(`
                    <span class="filter-chip">
                        Từ khóa: "${this.state.filter.search}"
                        <button class="chip-remove-btn" onclick="Storefront.handleSearchInput('')">×</button>
                    </span>
                `);
            }

            if (chips.length > 0) {
                chips.push(`
                    <button class="chip-remove-btn" onclick="Storefront.resetFilters()" 
                            style="font-size:0.8rem; font-weight:700; color:var(--store-red); text-decoration:underline;">
                        Xóa tất cả
                    </button>
                `);
            }

            container.innerHTML = chips.join('');
        },

        setViewMode(mode) {
            this.state.filter.view = mode;
            const grid = document.getElementById('shop-products-grid');
            if (grid) {
                grid.className = `products-grid ${mode === 'grid-3' ? 'grid-3' : (mode === 'list' ? 'list-view' : '')}`;
            }

            document.querySelectorAll('.view-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.view === mode);
            });
        },

        toggleMobileFilterSidebar() {
            const sidebar = document.getElementById('shop-filter-sidebar');
            if (sidebar) {
                sidebar.classList.toggle('mobile-open');
            }
        },

        // ======================================================================
        // TRANG CHI TIẾT SẢN PHẨM (PRODUCT DETAIL PAGE - PDP)
        // ======================================================================
        initProductDetailPage() {
            const params = new URLSearchParams(window.location.search);
            const productId = params.get('id') || (this.state.products[0] ? this.state.products[0].id : 'PRD-001');
            if (!productId || !window.StoreModel) return;

            const product = window.StoreModel.getProductById(productId) || this.state.products[0];
            if (!product) return;

            this.state.pdpProduct = product;
            this.state.pdpSelectedSize = null;
            this.state.pdpSelectedColor = null;
            this.state.pdpQty = 1;

            this.renderPDPDetails(product);
            if (!this.isCustomerLoggedIn() && (Number(product.stock) || 0) > 0) {
                const purchaseActions = document.getElementById('pdp-purchase-actions');
                if (purchaseActions) {
                    purchaseActions.innerHTML = `<a class="btn-pdp-buy-now" href="${this.customerLoginUrl()}" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none">Đăng nhập để đặt hàng</a>`;
                }
            }
            this.renderPDPReviews(product.id);
            this.renderPDPRelated(product);
        },

        renderPDPDetails(product) {
            // Update Title & Meta
            document.title = `${product.name} — VAST STUDIO`;

            // Breadcrumbs
            const bcName = document.getElementById('pdp-breadcrumb-name');
            if (bcName) bcName.textContent = product.name;

            // Gallery
            const mainImg = document.getElementById('pdp-main-img');
            if (mainImg) {
                mainImg.src = this.getProductImageForColor(product, this.state.pdpSelectedColor);
                mainImg.onerror = () => { mainImg.src = product.fallbackImage || ''; };
            }

            const thumbsContainer = document.getElementById('pdp-thumbs-container');
            if (thumbsContainer) {
                const selectedColorImage = this.getProductImageForColor(product, this.state.pdpSelectedColor);
                const galleryImages = Array.from(new Set([
                    selectedColorImage,
                    ...(Array.isArray(product.gallery) ? product.gallery : []),
                    product.image,
                    product.fallbackImage
                ].filter(Boolean)));
                thumbsContainer.innerHTML = galleryImages.map((img, i) => `
                    <div class="pdp-thumb-item ${i === 0 ? 'active' : ''}" onclick="Storefront.changePDPImage('${img}', this)">
                        <img src="${img}" alt="${product.name} Thumbnail">
                    </div>
                `).join('');
            }

            // Info Details
            const catTag = document.getElementById('pdp-category-tag');
            if (catTag) catTag.textContent = `${product.category} • ${product.collection}`;

            const titleEl = document.getElementById('pdp-title');
            if (titleEl) titleEl.textContent = product.name;

            const skuEl = document.getElementById('pdp-sku');
            if (skuEl) skuEl.textContent = `SKU: ${product.sku}`;

            const stockEl = document.getElementById('pdp-stock-status');
            if (stockEl) {
                stockEl.innerHTML = product.stock > 0 
                    ? `<span style="color:var(--store-emerald); font-weight:700;">● Còn hàng (${product.stock} sản phẩm sẵn có)</span>` 
                    : `<span style="color:var(--store-red); font-weight:700;">● HẾT HÀNG</span>`;
            }
            const pdpActions = document.querySelectorAll('.btn-pdp-add-cart, .btn-pdp-buy-now');
            pdpActions.forEach(button => {
                button.disabled = (Number(product.stock) || 0) <= 0;
                button.style.opacity = (Number(product.stock) || 0) <= 0 ? '0.58' : '';
                button.style.cursor = (Number(product.stock) || 0) <= 0 ? 'not-allowed' : '';
            });

            // Price
            const hasSale = product.originalPrice && product.originalPrice > product.price;
            const priceEl = document.getElementById('pdp-price');
            const oldPriceEl = document.getElementById('pdp-old-price');
            const savingsEl = document.getElementById('pdp-savings');

            if (priceEl) priceEl.textContent = this.formatMoney(product.price);
            if (oldPriceEl) {
                oldPriceEl.textContent = hasSale ? this.formatMoney(product.originalPrice) : '';
                oldPriceEl.style.display = hasSale ? 'inline' : 'none';
            }
            if (savingsEl) {
                if (hasSale) {
                    const diff = product.originalPrice - product.price;
                    savingsEl.textContent = `Tiết kiệm ${this.formatMoney(diff)}`;
                    savingsEl.style.display = 'inline-block';
                } else {
                    savingsEl.style.display = 'none';
                }
            }

            // Description
            const descEl = document.getElementById('pdp-desc');
            if (descEl) descEl.textContent = product.description;

            // Colors
            const colorContainer = document.getElementById('pdp-colors-container');
            const colorLabel = document.getElementById('pdp-selected-color-label');
            if (colorLabel) colorLabel.textContent = this.state.pdpSelectedColor || 'Chưa chọn';
            if (colorContainer) {
                colorContainer.innerHTML = (product.colors || []).map(c => `
                    <button type="button" class="quickview-pill-btn ${this.state.pdpSelectedColor === c ? 'active' : ''}" 
                            onclick="Storefront.selectPDPColor('${c.replace(/'/g, "\\'")}', this)">
                        ${c}
                    </button>
                `).join('');
            }

            // Sizes
            const sizeContainer = document.getElementById('pdp-sizes-container');
            const sizeLabel = document.getElementById('pdp-selected-size-label');
            if (sizeLabel) sizeLabel.textContent = this.state.pdpSelectedSize || 'Chưa chọn';
            if (sizeContainer) {
                sizeContainer.innerHTML = (product.sizes || []).map(s => `
                    <button type="button" class="quickview-pill-btn ${this.state.pdpSelectedSize === s ? 'active' : ''}" 
                            onclick="Storefront.selectPDPSize('${s.replace(/'/g, "\\'")}', this)">
                        ${s}
                    </button>
                `).join('');
            }

            this.syncPDPVariantStock();

            // Wishlist PDP Button
            const wishBtn = document.getElementById('pdp-btn-wishlist');
            if (wishBtn && window.StoreModel) {
                const isWish = window.StoreModel.isInWishlist(product.id);
                wishBtn.classList.toggle('active', isWish);
                wishBtn.innerHTML = isWish ? (window.ICONS?.heartFilled || '♥') : (window.ICONS?.heart || '♡');
            }
        },

        changePDPImage(src, thumbEl) {
            const mainImg = document.getElementById('pdp-main-img');
            if (mainImg) {
                mainImg.src = src;
            }

            document.querySelectorAll('.pdp-thumb-item').forEach(t => t.classList.remove('active'));
            if (thumbEl) thumbEl.classList.add('active');
        },

        selectPDPSize(size, btn) {
            if (btn && btn.disabled) return;
            this.state.pdpSelectedSize = size;
            const label = document.getElementById('pdp-selected-size-label');
            if (label) label.textContent = size;

            btn.parentElement.querySelectorAll('.quickview-pill-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            this.syncPDPVariantStock();
        },

        selectPDPColor(color, btn) {
            if (btn && btn.disabled) return;
            this.state.pdpSelectedColor = color;
            const label = document.getElementById('pdp-selected-color-label');
            if (label) label.textContent = color;

            btn.parentElement.querySelectorAll('.quickview-pill-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            const product = this.state.pdpProduct;
            if (product) {
                const colorImage = this.getProductImageForColor(product, color);
                if (colorImage) this.changePDPImage(colorImage, null);
            }
            this.syncPDPVariantStock();
        },

        ensureVariantSelected(color, size) {
            if (!color && !size) {
                this.showToast('Vui lòng chọn màu sắc và kích thước trước khi thêm vào giỏ hàng!', 'error');
                return false;
            }
            if (!color) {
                this.showToast('Vui lòng chọn màu sắc trước khi thêm vào giỏ hàng!', 'error');
                return false;
            }
            if (!size) {
                this.showToast('Vui lòng chọn kích thước (size) trước khi thêm vào giỏ hàng!', 'error');
                return false;
            }
            return true;
        },

        syncPDPVariantStock() {
            const product = this.state.pdpProduct;
            if (!product || !window.StoreModel) return;
            const stockEl = document.getElementById('pdp-stock-status');
            if (!this.state.pdpSelectedSize || !this.state.pdpSelectedColor) {
                const totalStock = Math.max(0, Number(product.stock) || 0);
                if (stockEl) {
                    stockEl.innerHTML = totalStock > 0
                        ? `<span style="color:var(--store-gold); font-weight:600;">● Vui lòng chọn màu sắc và kích thước (Còn ${totalStock} sản phẩm)</span>`
                        : `<span style="color:var(--store-red); font-weight:700;">● Tạm hết hàng</span>`;
                }
                return;
            }
            const stock = window.StoreModel.getVariantStock(product, this.state.pdpSelectedSize, this.state.pdpSelectedColor);
            if (stockEl) {
                stockEl.innerHTML = stock > 0
                    ? `<span style="color:var(--store-emerald); font-weight:700;">● Còn ${stock} sản phẩm (Size ${this.state.pdpSelectedSize} • ${this.state.pdpSelectedColor})</span>`
                    : `<span style="color:var(--store-red); font-weight:700;">● Tạm hết hàng phân loại này</span>`;
            }
            if (stock > 0 && this.state.pdpQty > stock) {
                this.state.pdpQty = stock;
                const display = document.getElementById('pdp-qty-display');
                if (display) display.textContent = this.state.pdpQty;
            }
        },

        adjustPDPQty(delta) {
            const product = this.state.pdpProduct;
            const maxStock = product && window.StoreModel
                ? window.StoreModel.getVariantStock(product, this.state.pdpSelectedSize, this.state.pdpSelectedColor)
                : 99;
            const next = Math.max(1, this.state.pdpQty + delta);
            if (maxStock > 0 && next > maxStock) {
                this.showToast(`Số lượng tối đa cho phân loại này là ${maxStock}`, 'error');
                this.state.pdpQty = maxStock;
            } else {
                this.state.pdpQty = next;
            }
            const display = document.getElementById('pdp-qty-display');
            if (display) display.textContent = this.state.pdpQty;
        },

        submitPDPAddToCart() {
            if (!this.requireCustomerLogin()) return;
            const product = this.state.pdpProduct;
            if (!product || !window.StoreModel) return;
            if (!this.ensureVariantSelected(this.state.pdpSelectedColor, this.state.pdpSelectedSize)) return;
            const maxStock = window.StoreModel.getVariantStock(product, this.state.pdpSelectedSize, this.state.pdpSelectedColor);
            if (maxStock <= 0) {
                this.showToast('Phân loại bạn chọn đã hết hàng!', 'error');
                return;
            }
            if (this.state.pdpQty > maxStock) {
                this.showToast(`Chỉ còn ${maxStock} sản phẩm cho phân loại này!`, 'error');
                return;
            }

            const added = window.StoreModel.addToCart(
                product,
                this.state.pdpSelectedSize,
                this.state.pdpSelectedColor,
                this.state.pdpQty
            );
            if (!added) {
                this.showToast('Sản phẩm đã hết hàng!', 'error');
                return;
            }

            this.showToast(`Đã thêm ${this.state.pdpQty}x "${product.name}" (${this.state.pdpSelectedColor} / ${this.state.pdpSelectedSize}) vào giỏ hàng`, 'success');
            this.openCart();
        },

        submitPDPBuyNow() {
            if (!this.requireCustomerLogin()) return;
            const product = this.state.pdpProduct;
            if (!product || !window.StoreModel) return;
            if (!this.ensureVariantSelected(this.state.pdpSelectedColor, this.state.pdpSelectedSize)) return;
            const maxStock = window.StoreModel.getVariantStock(product, this.state.pdpSelectedSize, this.state.pdpSelectedColor);
            if (maxStock <= 0 || this.state.pdpQty > maxStock) {
                this.showToast(maxStock <= 0 ? 'Phân loại bạn chọn đã hết hàng!' : `Chỉ còn ${maxStock} sản phẩm cho phân loại này!`, 'error');
                return;
            }

            const added = window.StoreModel.addToCart(
                product,
                this.state.pdpSelectedSize,
                this.state.pdpSelectedColor,
                this.state.pdpQty
            );
            if (!added) {
                this.showToast('Sản phẩm đã hết hàng!', 'error');
                return;
            }

            this.openCheckoutModal();
        },

        switchPDPTab(tabId, btn) {
            document.querySelectorAll('.pdp-tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.pdp-tab-pane').forEach(p => p.style.display = 'none');

            btn.classList.add('active');
            const targetPane = document.getElementById(`pdp-pane-${tabId}`);
            if (targetPane) targetPane.style.display = 'block';
        },

        renderPDPReviews(productId) {
            if (!window.StoreModel) return;
            const reviews = window.StoreModel.getProductReviews(productId);
            const container = document.getElementById('pdp-reviews-list');
            const avgScoreEl = document.getElementById('pdp-avg-rating');
            const countEl = document.getElementById('pdp-review-count');

            if (reviews.length > 0 && avgScoreEl) {
                const totalRating = reviews.reduce((sum, r) => sum + r.rating, 0);
                const avg = (totalRating / reviews.length).toFixed(1);
                avgScoreEl.textContent = avg;
                if (countEl) countEl.textContent = `${reviews.length} nhận xét chân thực`;
            }

            if (container) {
                container.innerHTML = reviews.map(r => `
                    <div class="review-entry-card">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                            <div>
                                <strong style="font-size:0.95rem; color:var(--text-primary);">${r.author}</strong>
                                <span style="font-size:0.75rem; color:var(--text-muted); margin-left:6px;">(${r.city})</span>
                                <div style="font-size:0.75rem; color:var(--text-muted); margin-top:2px;">
                                    Phân loại: <strong>${r.variant}</strong> • Ngày: ${r.date}
                                </div>
                            </div>
                            <div style="color:#f59e0b; font-size:0.85rem;">
                                ${'★'.repeat(r.rating)}<span style="opacity:.25">${'★'.repeat(5 - r.rating)}</span>
                            </div>
                        </div>
                        <p style="margin:0; font-size:0.9rem; color:var(--text-secondary); line-height:1.5;">
                            "${r.content}"
                        </p>
                    </div>
                `).join('');
            }
        },

        handleReviewSubmit(e) {
            e.preventDefault();
            const product = this.state.pdpProduct;
            if (!product || !window.StoreModel) return;

            const name = document.getElementById('review-input-name')?.value.trim();
            const city = document.getElementById('review-input-city')?.value.trim();
            const rating = document.getElementById('review-input-rating')?.value || 5;
            const content = document.getElementById('review-input-content')?.value.trim();

            if (!name || !content) {
                this.showToast('Vui lòng nhập tên và nội dung đánh giá!', 'error');
                return;
            }

            window.StoreModel.addReview(product.id, {
                author: name,
                city: city || 'Việt Nam',
                rating: rating,
                variant: `Size ${this.state.pdpSelectedSize} • ${this.state.pdpSelectedColor}`,
                content: content
            });

            this.showToast('Cảm ơn bạn đã gửi đánh giá cho sản phẩm!', 'success');
            document.getElementById('pdp-review-form')?.reset();
            this.renderPDPReviews(product.id);
        },

        renderPDPRelated(product) {
            const container = document.getElementById('pdp-related-grid');
            if (!container) return;

            // Find related by same category or collection, excluding current
            let related = this.state.products.filter(p => 
                p.id !== product.id && (p.category === product.category || p.collection === product.collection)
            );

            if (related.length === 0) {
                related = this.state.products.filter(p => p.id !== product.id);
            }

            container.innerHTML = related.slice(0, 4).map(p => this.renderProductCard(p)).join('');
        },

        // ======================================================================
        // TRANG TRA CỨU ĐƠN HÀNG (ORDER TRACKING PAGE)
        // ======================================================================
        initOrderTrackingPage() {
            const params = new URLSearchParams(window.location.search);
            const orderId = params.get('order');
            if (orderId) {
                const input = document.getElementById('tracking-query-input');
                if (input) input.value = orderId;
                this.searchOrder(orderId);
            }
        },

        handleTrackingSearch(e) {
            if (e) e.preventDefault();
            const input = document.getElementById('tracking-query-input');
            const query = input ? input.value.trim() : '';
            if (!query) {
                this.showToast('Vui lòng nhập mã đơn hoặc số điện thoại!', 'error');
                return;
            }
            this.searchOrder(query);
        },

        quickTrackDemo(code) {
            const input = document.getElementById('tracking-query-input');
            if (input) input.value = code;
            this.searchOrder(code);
        },

        async searchOrder(query) {
            const container = document.getElementById('tracking-result-container');
            if (!container) return;

            const q = query.trim();
            container.innerHTML = `<div class="empty-shop-state" style="margin-top:20px;"><p style="color:var(--text-muted);margin:0;">Đang tra cứu đơn hàng...</p></div>`;

            let order = null;
            try {
                const res = await fetch(`api.php?action=order_track&q=${encodeURIComponent(q)}`);
                const payload = await res.json();
                if (payload && payload.ok && payload.order) {
                    order = payload.order;
                }
            } catch (err) {
                if (window.StoreModel) {
                    const allOrders = window.StoreModel.getOrders();
                    const up = q.toUpperCase();
                    order = allOrders.find(o => o.id.toUpperCase() === up);
                }
            }

            if (!order) {
                container.innerHTML = `
                    <div class="empty-shop-state" style="margin-top:20px;">
                        <div class="empty-shop-icon">${window.ICONS?.alertTriangle || '⚠'}</div>
                        <h3 style="margin:0; font-family:var(--store-font-heading);">Không tìm thấy đơn hàng</h3>
                        <p style="color:var(--text-muted); margin:0;">
                            Không có đơn hàng nào khớp với "<strong>${query}</strong>". Vui lòng kiểm tra lại mã đơn hoặc số điện thoại đặt hàng.
                        </p>
                    </div>
                `;
                return;
            }

            this.renderTrackingDetails(order, container);
        },

        formatShortDate(val) {
            if (!val) return '';
            const d = new Date(String(val).replace(' ', 'T'));
            if (Number.isNaN(d.getTime())) return String(val);
            const pad = n => String(n).padStart(2, '0');
            return `${pad(d.getDate())}/${pad(d.getMonth() + 1)} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
        },

        getShopeeStepIndex(status) {
            const map = {
                pending: 1, cancel_requested: 1,
                confirmed: 2, processing: 2,
                shipping: 3,
                delivered: 4, awaiting_confirmation: 4,
                return_requested: 4, return_awaiting_shipment: 4, return_received: 4,
                completed: 5, return_completed: 5,
                cancelled: 0
            };
            return map[status] ?? 1;
        },

        renderShopeeStepperHtml(order) {
            if (!order) return '';
            if (order.orderStatus === 'cancelled') {
                return `
                    <div style="padding:18px 24px; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.3); border-radius:var(--radius-md); color:var(--store-red); font-size:0.9rem; font-weight:600; margin:16px 0;">
                        Đơn hàng này đã bị hủy.${order.cancelReason ? ' Lý do: ' + this.escapeHtml(order.cancelReason) : ''}
                    </div>
                `;
            }
            const stepIndex = this.getShopeeStepIndex(order.orderStatus);
            const step2Title = order.orderStatus === 'processing' ? 'Đang đóng gói' : 'Shop đã xác nhận';
            const step2Sub = order.processingAt
                ? this.formatShortDate(order.processingAt)
                : (order.confirmedAt ? this.formatShortDate(order.confirmedAt) : (stepIndex < 2 ? 'Chờ Admin duyệt' : 'Kho VAST'));
            const step3Sub = order.shippedAt
                ? this.formatShortDate(order.shippedAt)
                : (order.codCarrier ? this.escapeHtml(order.codCarrier) : 'Đơn vị vận chuyển');
            const steps = [
                { idx: 1, label: 'Chờ xác nhận', sub: order.createdAt ? this.formatShortDate(order.createdAt) : 'Vừa đặt đơn' },
                { idx: 2, label: step2Title, sub: step2Sub },
                { idx: 3, label: 'Đang giao hàng', sub: step3Sub },
                { idx: 4, label: 'Giao thành công', sub: order.deliveredAt ? this.formatShortDate(order.deliveredAt) : 'Chờ nhận hàng' },
                { idx: 5, label: 'Hoàn tất', sub: order.customerConfirmedAt ? this.formatShortDate(order.customerConfirmedAt) : 'Khách xác nhận' }
            ];
            return `
                <div class="timeline-steps-track timeline-steps-track--5">
                    ${steps.map(s => {
                        const isDone = (s.idx < stepIndex) || (stepIndex === 5 && s.idx === 5);
                        const isWait = (s.idx === stepIndex && stepIndex < 5);
                        const cls = isDone ? 'completed' : (isWait ? 'waiting' : '');
                        return `
                            <div class="timeline-step-item ${cls}">
                                <div class="step-circle">${isDone ? '✓' : s.idx}</div>
                                <span class="step-label">${this.escapeHtml(s.label)}</span>
                                <span class="step-time">${this.escapeHtml(s.sub)}</span>
                            </div>
                        `;
                    }).join('')}
                </div>
            `;
        },

        formatRemainingReturnWindow(seconds) {
            const sec = Math.max(0, Number(seconds) || 0);
            const days = Math.floor(sec / 86400);
            const hours = Math.floor((sec % 86400) / 3600);
            const mins = Math.floor((sec % 3600) / 60);
            if (days > 0) return `Còn ${days} ngày ${hours} giờ`;
            if (hours > 0) return `Còn ${hours} giờ ${mins} phút`;
            return `Còn ${Math.max(1, mins)} phút`;
        },

        renderReturnWindowBoxHtml(order) {
            if (!order) return '';
            const status = String(order.orderStatus || '');
            const isReturnStatus = status.startsWith('return_');
            const rw = order.returnWindow || {};
            const latestRet = order.latestReturn || null;
            if (!isReturnStatus && !['delivered', 'awaiting_confirmation', 'completed'].includes(status) && !latestRet) {
                return '';
            }
            const returnUrl = `auth.php?return_order=${encodeURIComponent(order.id)}`;
            const detailUrl = `auth.php?detail_order=${encodeURIComponent(order.id)}`;
            const days = Number(rw.windowDays || 7);

            const rejectedBanner = (latestRet && latestRet.status === 'rejected')
                ? `
                    <div style="margin:14px 0; padding:14px 18px; border-radius:var(--radius-md); border:1px solid rgba(239,68,68,0.45); background:rgba(239,68,68,0.08); text-align:left;">
                        <div style="font-weight:700; font-size:0.9rem; color:#ef4444;">Thông báo: Yêu cầu đổi trả ${this.escapeHtml(latestRet.returnCode || '')} đã bị từ chối</div>
                        <div style="font-size:0.82rem; color:var(--text-primary); margin-top:4px;">
                            Đơn hàng <strong>#${this.escapeHtml(order.id)}</strong> vẫn giữ trạng thái <strong>Hoàn tất</strong> vì đã giao thành công.
                            ${latestRet.rejectReason ? `<br><strong>Lý do Admin từ chối:</strong> ${this.escapeHtml(latestRet.rejectReason)}` : ''}
                        </div>
                    </div>
                `
                : '';

            if (isReturnStatus || order.hasActiveReturn) {
                return `
                    ${rejectedBanner}
                    <div style="margin:18px 0; padding:14px 18px; border-radius:var(--radius-md); border:1px solid rgba(59,130,246,0.35); background:rgba(59,130,246,0.08); display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; text-align:left;">
                        <div>
                            <div style="font-weight:700; font-size:0.9rem; color:var(--text-primary);">Đơn hàng đang trong quy trình hoàn hàng / đổi trả (${this.escapeHtml(order.statusLabel || status)})</div>
                            <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:3px;">Theo dõi phản hồi và hướng dẫn gửi hàng trong tài khoản của bạn.</div>
                        </div>
                        <a href="${detailUrl}" class="btn-hero-outline" style="text-decoration:none; padding:9px 16px; font-size:0.82rem; white-space:nowrap;">Xem tiến độ hoàn hàng →</a>
                    </div>
                `;
            }

            if (rw.eligible) {
                const remainText = rw.deadlineAt ? `${this.formatRemainingReturnWindow(rw.remainingSeconds)} (đến ${this.formatShortDate(rw.deadlineAt)})` : `Trong vòng ${days} ngày kể từ khi nhận hàng`;
                return `
                    ${rejectedBanner}
                    <div style="margin:18px 0; padding:14px 18px; border-radius:var(--radius-md); border:1px solid rgba(217,119,6,0.35); background:rgba(217,119,6,0.08); display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; text-align:left;">
                        <div>
                            <div style="font-weight:700; font-size:0.9rem; color:var(--store-gold);">Hỗ trợ Hoàn hàng / Đổi trả trong ${days} ngày · ${this.escapeHtml(remainText)}</div>
                            <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:3px;">Nếu sản phẩm lỗi, giao sai hoặc không đúng mô tả, bạn có thể gửi yêu cầu hoàn hàng kèm ảnh thực tế.</div>
                        </div>
                        <a href="${returnUrl}" class="btn-hero-primary" style="text-decoration:none; padding:10px 18px; font-size:0.82rem; white-space:nowrap;">Yêu cầu hoàn hàng / đổi trả</a>
                    </div>
                `;
            }

            if (rw.expired) {
                return `
                    ${rejectedBanner}
                    <div style="margin:18px 0; padding:12px 16px; border-radius:var(--radius-md); border:1px solid var(--border-color); background:var(--bg-subtle); font-size:0.82rem; color:var(--text-muted); text-align:left;">
                        Đã hết thời hạn yêu cầu hoàn hàng / đổi trả (${days} ngày kể từ khi nhận hàng).
                    </div>
                `;
            }
            return rejectedBanner;
        },

        renderTrackingDetails(order, container) {
            const statusStyleMap = {
                pending: ['Chờ xác nhận', 'badge-warning'],
                confirmed: ['Đã xác nhận', 'badge-info'],
                processing: ['Đang xử lý', 'badge-purple'],
                shipping: ['Đang giao hàng', 'badge-info'],
                delivered: ['Giao hàng thành công', 'badge-success'],
                awaiting_confirmation: ['Chờ xác nhận nhận hàng', 'badge-warning'],
                completed: ['Hoàn tất', 'badge-success'],
                cancel_requested: ['Yêu cầu hủy', 'badge-danger'],
                cancelled: ['Đã hủy', 'badge-danger'],
                return_requested: ['Yêu cầu đổi trả', 'badge-warning'],
                return_awaiting_shipment: ['Chờ gửi hàng đổi trả', 'badge-purple'],
                return_received: ['Đã nhận hàng đổi trả', 'badge-info'],
                return_completed: ['Đổi trả hoàn tất', 'badge-success']
            };
            const stInfo = statusStyleMap[order.orderStatus] || [order.statusLabel || order.orderStatus, 'badge-warning'];
            const statusBadge = `<span class="badge ${stInfo[1]}">${stInfo[0]}</span>`;
            const requiresPay = this.shouldShowPaymentStep(order);
            const payBadgeClass = order.paymentStatus === 'paid'
                ? 'badge-success'
                : (order.paymentStage === 'proof_rejected' ? 'badge-danger' : (order.paymentStage === 'sepay_detected' ? 'badge-info' : 'badge-warning'));
            const payStageBadge = order.paymentStageLabel
                ? `<span class="badge ${payBadgeClass}" id="tracking-payment-stage-badge">${this.escapeHtml(order.paymentStageLabel)}</span>`
                : '';
            const canConfirmReceipt = this.isCustomerLoggedIn() && ['delivered', 'awaiting_confirmation'].includes(order.orderStatus);
            const canCancelPending = this.isCustomerLoggedIn() && order.orderStatus === 'pending';
            this._lastOrderStatus = order.orderStatus || '';
            const historyHtml = Array.isArray(order.history) && order.history.length > 0
                ? `<div style="padding:18px 32px; border-top:1px solid var(--border-subtle);">
                        <h4 style="font-family:var(--store-font-heading); margin:0 0 12px; font-size:0.98rem;">Lịch sử xử lý đơn hàng</h4>
                        <div style="display:grid; gap:8px;">
                            ${order.history.map(h => `
                                <div style="display:flex; justify-content:space-between; gap:12px; font-size:0.82rem; padding:8px 12px; background:var(--bg-subtle); border-radius:var(--radius-sm);">
                                    <div>
                                        <strong style="color:var(--text-primary);">${h.statusLabel || h.status}</strong>
                                        <span style="color:var(--text-muted);"> • ${h.actor || 'Hệ thống'}</span>
                                        ${h.note ? `<div style="color:var(--text-secondary); margin-top:2px;">${h.note}</div>` : ''}
                                    </div>
                                    <span style="color:var(--text-muted); white-space:nowrap;">${h.createdAt || ''}</span>
                                </div>
                            `).join('')}
                        </div>
                   </div>`
                : '';

            container.innerHTML = `
                <div class="tracking-result-box" id="tracking-live-box" data-order-status="${this.escapeHtml(order.orderStatus)}">
                    <div class="tracking-header-row">
                        <div>
                            <span style="font-size:0.8rem; color:var(--text-muted); font-weight:500;">Chi tiết đơn hàng</span>
                            <h2 style="font-family:var(--store-font-heading); margin:4px 0 0; font-size:1.6rem; color:var(--text-primary);">
                                ${order.id}
                            </h2>
                            <span style="font-size:0.82rem; color:var(--text-muted);">Ngày đặt: ${order.createdAt}</span>
                        </div>
                        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                            ${statusBadge}
                            ${payStageBadge}
                            ${canConfirmReceipt ? `
                                <button type="button" class="btn-hero-primary" style="padding:7px 14px; font-size:0.8rem;" onclick="Storefront.handleCustomerConfirmReceived('${this.escapeHtml(order.id)}', 'tracking')">
                                    Đã nhận được hàng
                                </button>
                            ` : ''}
                            ${canCancelPending ? `
                                <button type="button" class="btn-reset-filters" style="width:auto; padding:6px 14px; color:#ef4444; border-color:rgba(239,68,68,0.4);" onclick="Storefront.handleCustomerCancelOrder('${this.escapeHtml(order.id)}', 'tracking')">
                                    Hủy đơn
                                </button>
                            ` : ''}
                            ${requiresPay ? `
                                <a href="checkout.php?order=${encodeURIComponent(order.id)}" class="btn-hero-primary" style="padding:7px 14px; font-size:0.8rem; text-decoration:none;">
                                    Mở Bước Thanh Toán
                                </a>
                            ` : ''}
                            <a href="auth.php?detail_order=${encodeURIComponent(order.id)}" class="btn-reset-filters" style="width:auto; padding:6px 14px; text-decoration:none;">
                                Thao tác trong Tài khoản
                            </a>
                        </div>
                    </div>

                    <div class="${order.orderStatus === 'cancelled' ? '' : 'tracking-timeline-box'}" style="${order.orderStatus === 'cancelled' ? 'padding:0 32px;' : ''}">
                        ${this.renderShopeeStepperHtml(order)}
                        ${this.renderReturnWindowBoxHtml(order)}
                    </div>

                    ${historyHtml}

                    <div class="tracking-body-grid">
                        <div>
                            <h4 style="font-family:var(--store-font-heading); margin:0 0 16px; font-size:1.05rem;">Sản phẩm trong kiện (${(order.items || []).length})</h4>
                            <div style="display:flex; flex-direction:column; gap:14px;">
                                ${(order.items || []).map(item => `
                                    <div style="display:flex; gap:12px; align-items:center; border-bottom:1px solid var(--border-subtle); padding-bottom:12px;">
                                        <img src="${item.image}" alt="${item.name}" style="width:60px; height:75px; object-fit:cover; border-radius:4px; background:var(--bg-subtle);">
                                        <div style="flex:1;">
                                            <h5 style="margin:0 0 4px; font-size:0.9rem; color:var(--text-primary);">${item.name}</h5>
                                            <div style="font-size:0.78rem; color:var(--text-muted);">
                                                ${item.sku ? `SKU: <strong>${item.sku}</strong> • ` : ''}Size: <strong>${item.size || '—'}</strong> • Màu: <strong>${item.color || '—'}</strong> • SL: <strong>×${item.quantity}</strong>
                                            </div>
                                            <div style="font-family:var(--store-font-heading); font-weight:600; font-size:0.92rem; margin-top:2px; font-variant-numeric:tabular-nums;">
                                                ${this.formatMoney(item.price * item.quantity)}
                                            </div>
                                        </div>
                                    </div>
                                `).join('')}
                            </div>
                        </div>

                        <div style="background:var(--bg-subtle); border-radius:var(--radius-md); padding:20px; display:flex; flex-direction:column; gap:16px;">
                            <div>
                                <span style="font-size:0.78rem; color:var(--text-muted); font-weight:500;">Người nhận hàng</span>
                                <h4 style="margin:4px 0 2px; font-size:1rem; color:var(--text-primary);">${order.customerName}</h4>
                                <div style="font-size:0.85rem; color:var(--text-secondary);">${order.customerPhone}</div>
                                <div style="font-size:0.85rem; color:var(--text-secondary); margin-top:4px;">${order.shippingAddress}</div>
                                ${order.note ? `<div style="font-size:0.8rem; font-style:italic; color:var(--text-muted); margin-top:6px;">"Ghi chú: ${order.note}"</div>` : ''}
                            </div>

                            <div style="border-top:1px dashed var(--border-color); padding-top:12px; display:flex; flex-direction:column; gap:6px; font-size:0.85rem;">
                                <div style="display:flex; justify-content:space-between;">
                                    <span style="color:var(--text-muted);">Tạm tính:</span>
                                    <span>${this.formatMoney(order.subtotal)}</span>
                                </div>
                                ${order.discount > 0 ? `
                                    <div style="display:flex; justify-content:space-between; color:var(--store-emerald);">
                                        <span>Giảm giá (${order.couponCode || 'Voucher'}):</span>
                                        <span>-${this.formatMoney(order.discount)}</span>
                                    </div>
                                ` : ''}
                                ${(Number(order.shippingDiscount || 0) > 0) ? `
                                    <div style="display:flex; justify-content:space-between;">
                                        <span style="color:var(--text-muted);">Phí vận chuyển ban đầu:</span>
                                        <span>${this.formatMoney(order.rawShippingFee ?? (Number(order.shippingFee || 0) + Number(order.shippingDiscount || 0)))}</span>
                                    </div>
                                    <div style="display:flex; justify-content:space-between; color:var(--store-emerald);">
                                        <span>Voucher Free Ship (${order.couponCode || 'Voucher'}):</span>
                                        <span>-${this.formatMoney(order.shippingDiscount)}</span>
                                    </div>
                                ` : ''}
                                <div style="display:flex; justify-content:space-between;">
                                    <span style="color:var(--text-muted);">${Number(order.shippingDiscount || 0) > 0 ? 'Phí vận chuyển sau giảm:' : 'Phí vận chuyển:'}</span>
                                    <span>${order.shippingFee === 0 ? 'Miễn phí' : this.formatMoney(order.shippingFee)}</span>
                                </div>
                                <div style="display:flex; justify-content:space-between; border-top:1px dashed var(--border-color); padding-top:8px; font-weight:600; font-size:1.1rem; font-family:var(--store-font-heading); font-variant-numeric:tabular-nums; color:var(--text-primary);">
                                    <span>Tổng thanh toán:</span>
                                    <span style="color:var(--store-gold);">${this.formatMoney(order.total)}</span>
                                </div>
                                <div style="font-size:0.78rem; color:var(--text-muted); margin-top:4px;">
                                    Hình thức: <strong>${order.paymentMethod}</strong> (${order.paymentStatus === 'paid' ? '<strong style="color:#10b981">Đã thanh toán</strong>' : (order.paymentStatus || 'pending')})${order.transactionCode ? ` • Mã GD: <code>${order.transactionCode}</code>` : ''}
                                </div>
                            </div>
                        </div>
                    </div>

                    ${(order.paymentStatus !== 'paid' && order.orderStatus !== 'cancelled' && !(order.paymentMethod || '').toLowerCase().includes('cod') && order.sepay) ? this.renderSepayCardHtml(order, order.sepay, 'margin:0 32px 24px;') : ''}
                </div>
            `;
            if (order.paymentStatus !== 'paid' && order.orderStatus !== 'cancelled' && !(order.paymentMethod || '').toLowerCase().includes('cod')) {
                this.startSepayPaymentPolling(order.id);
            } else if (!['completed', 'cancelled'].includes(order.orderStatus)) {
                this.startOrderLivePolling(order.id, 'tracking');
            } else {
                this.stopOrderLivePolling();
            }
        },

        isOnlinePaymentOrder(order) {
            if (!order) return false;
            if (typeof order.requiresPaymentStep === 'boolean' && order.paymentStatus !== 'paid' && order.orderStatus !== 'cancelled') {
                return order.requiresPaymentStep;
            }
            const pm = (order.paymentMethod ? String(order.paymentMethod) : '').toLowerCase();
            return !pm.includes('cod');
        },

        shouldShowPaymentStep(order) {
            if (!order || order.orderStatus === 'cancelled') return false;
            if (order.paymentStatus === 'paid' || order.paymentStatus === 'refunded') return false;
            if (typeof order.requiresPaymentStep === 'boolean') return order.requiresPaymentStep;
            return this.isOnlinePaymentOrder(order);
        },

        getPaymentStepCopy(order) {
            const stage = String(order?.paymentStage || '');
            const iconClock = window.ICONS?.clock || '';
            const iconAlert = window.ICONS?.alertTriangle || '';
            const iconReceipt = window.ICONS?.receipt || '';
            const iconCard = window.ICONS?.creditCard || '';
            if (stage === 'sepay_detected') {
                return {
                    icon: iconClock,
                    badgeClass: '',
                    pillClass: 'is-info',
                    pillText: order.paymentStageLabel || 'SePay đã nhận tiền — Chờ Admin duyệt',
                    kicker: 'Bước 3 · Đối soát SePay',
                    title: 'SePay đã ghi nhận chuyển khoản',
                    desc: 'Hệ thống đã nhận biến động số dư đúng số tiền. Đơn hàng đang ở hàng đợi Admin kiểm tra và duyệt xác nhận trước khi đóng gói.',
                };
            }
            if (stage === 'proof_rejected') {
                const latestAdminNote = order?.paymentProofs?.[0]?.adminNote || '';
                return {
                    icon: iconAlert,
                    badgeClass: 'is-rejected',
                    pillClass: 'is-danger',
                    pillText: order.paymentStageLabel || 'Bill bị từ chối — Cần gửi lại',
                    kicker: 'Bước 3 · Cần gửi lại bill thanh toán',
                    title: 'Admin cần kiểm tra lại bill chuyển khoản',
                    desc: latestAdminNote
                        ? `Lý do Admin ghi nhận: "${latestAdminNote}". Vui lòng kiểm tra giao dịch và tải lại ảnh bill rõ nét hơn bên dưới.`
                        : 'Ảnh bill trước đó chưa đủ thông tin đối soát. Vui lòng kiểm tra và tải lại ảnh bill rõ nét hơn bên dưới.',
                };
            }
            if (stage === 'proof_uploaded' || (Array.isArray(order?.paymentProofs) && order.paymentProofs.length > 0)) {
                return {
                    icon: iconReceipt,
                    badgeClass: '',
                    pillClass: '',
                    pillText: order.paymentStageLabel || 'Đã gửi bill — Chờ Admin duyệt',
                    kicker: 'Bước 3 · Chờ Admin duyệt bill',
                    title: 'Đã nhận ảnh bill — Chờ Admin duyệt',
                    desc: 'Đã ghi nhận ảnh bill chuyển khoản của bạn. Admin sẽ đối soát giao dịch và duyệt xác nhận, trang này sẽ tự động chuyển sang Bước 4.',
                };
            }
            return {
                icon: iconCard,
                badgeClass: '',
                pillClass: '',
                pillText: order?.paymentStageLabel || 'Chờ khách thanh toán QR & tải bill',
                kicker: 'Bước 3 · Thanh toán đơn hàng',
                title: 'Thanh toán đơn hàng qua VietQR',
                desc: 'Đơn hàng đang ở trạng thái chờ thanh toán. Quét mã QR SePay bên dưới để chuyển khoản và tải ảnh bill lên để Admin duyệt xác nhận.',
            };
        },

        updateCheckoutProgressBar(stage, step4Label = '') {
            const stepsBar = document.querySelector('.checkout-steps-bar');
            if (stepsBar) {
                stepsBar.style.display = (stage === 'waiting' || stage === 'success' || stage === 'cancelled') ? 'none' : '';
            }
            const setStep = (el, state, numFallback) => {
                if (!el) return;
                el.classList.remove('done', 'active', 'is-pending-payment');
                if (state) el.classList.add(state);
                const numEl = el.querySelector('.checkout-step-num');
                if (!numEl) return;
                if (state === 'done') {
                    numEl.innerHTML = window.ICONS?.check || '✓';
                } else if (state === 'is-pending-payment' && window.ICONS?.clock) {
                    numEl.innerHTML = window.ICONS.clock;
                } else {
                    numEl.textContent = numFallback;
                }
            };
            const setDiv = (el, mode) => {
                if (!el) return;
                el.classList.remove('active', 'is-waiting');
                if (mode) el.classList.add(mode);
            };

            const sCart = document.getElementById('step-indicator-cart');
            const dCheckout = document.getElementById('step-divider-checkout');
            const sCheckout = document.getElementById('step-indicator-checkout');
            const dPayment = document.getElementById('step-divider-payment');
            const sPayment = document.getElementById('step-indicator-payment');
            const dSuccess = document.getElementById('step-divider-success');
            const sSuccess = document.getElementById('step-indicator-success');
            const sSuccessLabel = document.getElementById('step-label-success');

            if (sSuccessLabel) {
                sSuccessLabel.textContent = step4Label || (stage === 'success' ? '4. Hoàn tất' : '4. Xác nhận & Theo dõi');
            }

            if (stage === 'payment') {
                setStep(sCart, 'done', '1');
                setDiv(dCheckout, 'active');
                setStep(sCheckout, 'done', '2');
                setDiv(dPayment, 'is-waiting');
                setStep(sPayment, 'is-pending-payment', '3');
                setDiv(dSuccess, '');
                setStep(sSuccess, '', '4');
                return;
            }
            if (stage === 'waiting') {
                setStep(sCart, 'done', '1');
                setDiv(dCheckout, 'active');
                setStep(sCheckout, 'done', '2');
                setDiv(dPayment, 'active');
                setStep(sPayment, 'done', '3');
                setDiv(dSuccess, 'is-waiting');
                setStep(sSuccess, 'is-pending-payment', '4');
                return;
            }
            if (stage === 'cancelled') {
                setStep(sCart, 'done', '1');
                setDiv(dCheckout, 'active');
                setStep(sCheckout, 'done', '2');
                setDiv(dPayment, '');
                setStep(sPayment, '', '3');
                setDiv(dSuccess, '');
                setStep(sSuccess, 'active', '×');
                return;
            }
            if (stage === 'success') {
                setStep(sCart, 'done', '1');
                setDiv(dCheckout, 'active');
                setStep(sCheckout, 'done', '2');
                setDiv(dPayment, 'active');
                setStep(sPayment, 'done', '3');
                setDiv(dSuccess, 'active');
                setStep(sSuccess, 'done', '4');
                return;
            }
            setStep(sCart, 'done', '1');
            setDiv(dCheckout, 'active');
            setStep(sCheckout, 'active', '2');
            setDiv(dPayment, '');
            setStep(sPayment, '', '3');
            setDiv(dSuccess, '');
            setStep(sSuccess, '', '4');
        },

        buildSepayQrUrls(amount = 0, orderCode = '') {
            const storeSettings = window.StoreModel?.getSettings() || {};
            const sepayCfg = storeSettings.sepay || {};
            const bankCode = sepayCfg.bankCode || 'MBBank';
            const acc = (sepayCfg.bankAccountClean || storeSettings.bankAccount || '207987').replace(/\s+/g, '');
            const owner = sepayCfg.bankOwner || storeSettings.bankOwner || 'CONG TY TNHH VAST STUDIO VIETNAM';
            const cleanAmount = Math.max(0, Math.round(Number(amount) || 0));
            const normCode = orderCode ? String(orderCode).replace(/[^A-Za-z0-9]/g, '').toUpperCase() : '';

            const primaryParams = new URLSearchParams({
                bank: bankCode,
                acc: acc,
                template: 'compact',
                showinfo: 'true',
                holder: owner,
            });
            if (cleanAmount > 0) primaryParams.set('amount', String(cleanAmount));
            if (normCode) primaryParams.set('des', normCode);

            const fallbackParams = new URLSearchParams({
                acc: acc,
                bank: bankCode,
                template: 'compact',
            });
            if (cleanAmount > 0) fallbackParams.set('amount', String(cleanAmount));
            if (normCode) fallbackParams.set('des', normCode);

            return {
                qrUrl: `https://vietqr.app/img?${primaryParams.toString()}`,
                fallbackQrUrl: `https://qr.sepay.vn/img?${fallbackParams.toString()}`,
                bankCode,
                bankName: sepayCfg.bankName || storeSettings.bankName || bankCode,
                bankAccount: sepayCfg.bankAccount || storeSettings.bankAccount || acc,
                bankAccountClean: acc,
                bankOwner: owner,
                transferContent: normCode,
                isDemoAccount: !acc || acc === '998877665500',
                webhookConfigured: !!sepayCfg.webhookConfigured,
                apiSyncConfigured: !!sepayCfg.apiSyncConfigured,
                canLocalSimulate: !!sepayCfg.canLocalSimulate,
            };
        },

        buildFallbackSepayData(order) {
            const base = this.buildSepayQrUrls(order?.total || 0, order?.id || '');
            return order.sepay || base;
        },

        renderSepayProofSectionHtml(order, isPaid) {
            const proofs = Array.isArray(order.paymentProofs) ? order.paymentProofs : [];
            const proofItemsHtml = proofs.length > 0 ? `
                <div class="sepay-bill-list">
                    <div class="sepay-bill-list-title">Ảnh bill chuyển khoản đã tải lên (${proofs.length})</div>
                    <div class="sepay-bill-grid">
                        ${proofs.map(pf => {
                            const st = String(pf.status || 'pending_review');
                            const stLabel = st === 'approved' ? 'Admin đã duyệt' : (st === 'rejected' ? 'Admin từ chối — Cần tải lại' : 'Chờ Admin duyệt');
                            const stClass = st === 'approved' ? 'is-approved' : (st === 'rejected' ? 'is-rejected' : 'is-pending');
                            return `
                                <div class="sepay-bill-item">
                                    <a href="${this.escapeHtml(pf.filePath)}" target="_blank" rel="noopener" title="Xem ảnh gốc">
                                        <img src="${this.escapeHtml(pf.filePath)}" alt="Bill ${this.escapeHtml(order.id)}">
                                    </a>
                                    <div class="sepay-bill-meta">
                                        <span class="sepay-bill-badge ${stClass}">${this.escapeHtml(stLabel)}</span>
                                        <div class="sepay-bill-time">${this.escapeHtml(pf.createdAt || '')}</div>
                                        ${pf.note ? `<div class="sepay-bill-note">Ghi chú: ${this.escapeHtml(pf.note)}</div>` : ''}
                                        ${pf.adminNote ? `<div class="sepay-bill-admin-note">Admin: ${this.escapeHtml(pf.adminNote)}</div>` : ''}
                                    </div>
                                </div>
                            `;
                        }).join('')}
                    </div>
                </div>
            ` : '';

            if (isPaid || order.orderStatus === 'cancelled') {
                return proofItemsHtml ? `<div class="sepay-bill-box">${proofItemsHtml}</div>` : '';
            }

            return `
                <div class="sepay-bill-box" id="sepay-bill-upload-box">
                    ${proofItemsHtml}
                    <form class="sepay-bill-form" onsubmit="Storefront.submitPaymentProofUpload(event, '${this.escapeHtml(order.id)}')">
                        <div class="sepay-bill-form-head">
                            <strong>Tải ảnh bill chuyển khoản lên (Chờ Admin duyệt)</strong>
                            <span>Đính kèm ảnh chụp giao dịch thành công để tránh tranh chấp cho cả hai bên khi Admin chưa xác nhận.</span>
                        </div>
                        <div class="sepay-upload-zone">
                            <label class="sepay-upload-label" for="bill-file-input-${this.escapeHtml(order.id)}" id="bill-upload-label-${this.escapeHtml(order.id)}">
                                <span data-icon="upload" aria-hidden="true"></span>
                                <span>Chọn ảnh chuyển khoản</span>
                                <small>JPG, PNG, WEBP · Tối đa 5MB</small>
                            </label>
                            <input type="file" id="bill-file-input-${this.escapeHtml(order.id)}" name="bill_image" accept="image/jpeg,image/png,image/webp" required
                                style="position:absolute;width:1px;height:1px;opacity:0;pointer-events:none;"
                                onchange="Storefront.onBillFileChange(this, '${this.escapeHtml(order.id)}')">
                            <input type="text" name="note" maxlength="300" class="checkout-input" placeholder="Ghi chú / mã tham chiếu (tùy chọn)..." style="font-size:0.85rem;">
                            <button type="submit" class="btn-hero-primary" style="justify-content:center;">
                                <span data-icon="upload" aria-hidden="true"></span> Tải bill lên
                            </button>
                        </div>
                    </form>
                </div>
            `;
        },

        renderSepayCardHtml(order, sepayData, inlineStyle = '') {
            const isPaid = order.paymentStatus === 'paid';
            const sepayDetected = !!(sepayData.sepayDetected);
            const detectedTx = sepayData.sepayDetectedTx || null;
            const liveActions = `
                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <button type="button" class="coupon-pill-btn" onclick="Storefront.checkSepayPaymentStatus('${order.id}', true)">Kiểm tra SePay</button>
                    ${sepayData.canLocalSimulate ? `<button type="button" class="coupon-pill-btn" style="background:#10b981;color:#fff;border-color:#10b981;" onclick="Storefront.triggerLocalSepayTestPay('${order.id}', this)">Test giả lập SePay</button>` : ''}
                </div>
            `;
            const statusBanner = isPaid
                ? `<span style="display:inline-flex;align-items:center;gap:6px;">${window.ICONS?.checkCircle || ''} Thanh toán thành công${order.transactionCode ? ' · Mã GD: ' + this.escapeHtml(order.transactionCode) : ''}</span>`
                : (sepayDetected
                    ? `<span style="display:inline-flex;align-items:center;gap:6px;">${window.ICONS?.clock || ''} SePay đã ghi nhận chuyển khoản (+${this.formatMoney(detectedTx?.amount || order.total)}${detectedTx?.referenceCode ? ' · Mã GD: ' + this.escapeHtml(detectedTx.referenceCode) : ''}) — Chờ Admin duyệt</span>${liveActions}`
                    : `<span style="display:inline-flex;align-items:center;gap:6px;">${window.ICONS?.clock || ''} Chờ thanh toán và Admin duyệt (tải ảnh bill bên dưới để đối chiếu)</span>${liveActions}`);

            return `
                <div class="vietqr-card" id="sepay-payment-card" ${inlineStyle ? `style="${inlineStyle}"` : ''}>
                    <div class="vietqr-image-wrap">
                        <img src="${sepayData.qrUrl}" onerror="this.onerror=null;this.src='${sepayData.fallbackQrUrl}';" alt="SePay VietQR ${order.id}">
                        <div style="font-size:0.75rem; color:var(--text-muted); margin-top:8px;">
                            Quét bằng app ngân hàng / MoMo (SePay VietQR)
                        </div>
                    </div>
                    <div>
                        <div class="sepay-status-banner ${isPaid ? 'is-paid' : 'is-waiting'}" id="sepay-live-status">
                            ${statusBanner}
                        </div>
                        <h3 style="font-family:var(--store-font-heading); margin:0 0 8px; font-size:1.1rem; font-weight:500; color:var(--text-primary);">
                            Thanh toán qua QR ngân hàng
                        </h3>
                        <p style="font-size:0.85rem; color:var(--text-secondary); margin:0 0 14px;">
                            Mở ứng dụng ngân hàng, quét mã QR đúng số tiền &amp; nội dung bên dưới. Sau khi chuyển khoản, hãy tải ảnh bill lên để Admin đối soát nhanh nhất.
                        </p>
                        <div class="bank-info-grid">
                            <div class="bank-info-row">
                                <span style="color:var(--text-muted);">Ngân hàng:</span>
                                <strong>${sepayData.bankName}</strong>
                            </div>
                            <div class="bank-info-row">
                                <span style="color:var(--text-muted);">Số tài khoản:</span>
                                <div style="display:flex; align-items:center; gap:6px;">
                                    <strong style="font-family:monospace; color:var(--store-gold); font-size:1.05rem;">${sepayData.bankAccount}</strong>
                                    <button type="button" class="coupon-pill-btn" style="padding:2px 6px;" onclick="Storefront.copyToClipboard('${sepayData.bankAccountClean}', 'Đã chép số tài khoản!')">Chép STK</button>
                                </div>
                            </div>
                            <div class="bank-info-row">
                                <span style="color:var(--text-muted);">Chủ tài khoản:</span>
                                <strong>${sepayData.bankOwner}</strong>
                            </div>
                            <div class="bank-info-row">
                                <span style="color:var(--text-muted);">Số tiền chuyển:</span>
                                <strong style="font-family:var(--store-font-heading); color:var(--store-gold); font-size:1.1rem;">${this.formatMoney(order.total)}</strong>
                            </div>
                            <div class="bank-info-row">
                                <span style="color:var(--text-muted);">Nội dung chuyển (bắt buộc):</span>
                                <div style="display:flex; align-items:center; gap:6px;">
                                    <strong style="font-family:monospace; color:var(--store-gold); font-size:0.98rem;">${sepayData.transferContent}</strong>
                                    <button type="button" class="coupon-pill-btn" style="padding:2px 6px;" onclick="Storefront.copyToClipboard('${sepayData.transferContent}', 'Đã chép nội dung chuyển tiền!')">Chép ND</button>
                                </div>
                            </div>
                        </div>
                        ${this.renderSepayProofSectionHtml(order, isPaid)}
                    </div>
                </div>
            `;
        },

        handleCancelOrder(orderId) {
            if (!confirm(`Bạn có chắc chắn muốn hủy đơn hàng ${orderId} không?`)) return;
            if (!window.StoreModel) return;

            const res = window.StoreModel.cancelOrder(orderId);
            if (res.success) {
                this.showToast(`Đã hủy thành công đơn hàng ${orderId}`, 'info');
                this.searchOrder(orderId);
            } else {
                this.showToast(res.message || 'Không thể hủy đơn hàng', 'error');
            }
        },

        // ======================================================================
        // TRANG THANH TOÁN (CHECKOUT PAGE LOGIC)
        // ======================================================================
        async initCheckoutPage() {
            const container = document.getElementById('checkout-main-content');
            if (!container) return;
            if (!window.StoreModel) return;

            const urlParams = new URLSearchParams(window.location.search);
            const activeOrderCode = urlParams.get('order');
            if (activeOrderCode) {
                container.innerHTML = `<div class="checkout-empty-box"><p style="color:var(--text-muted);margin:0;">Đang tải thông tin thanh toán đơn #${activeOrderCode}...</p></div>`;
                try {
                    const res = await fetch(`api.php?action=order_track&q=${encodeURIComponent(activeOrderCode)}`);
                    const payload = await res.json();
                    if (payload && payload.ok && payload.order) {
                        this.renderCheckoutOrderView(payload.order, payload.order.shippingAddress || '');
                        return;
                    }
                } catch (err) {}
            }
            this.updateCheckoutProgressBar('checkout');

            // Default checkout state
            if (!this.isCustomerLoggedIn()) {
                container.innerHTML = `
                    <div class="checkout-empty-box">
                        <div class="empty-cart-icon-wrap">
                            <span data-icon="user" style="font-size:36px;"></span>
                        </div>
                        <h2 style="font-family:var(--store-font-heading); margin:0 0 10px; font-size:1.6rem;">Đăng Nhập Để Đặt Hàng</h2>
                        <p style="color:var(--text-secondary); margin:0 0 28px; font-size:0.95rem; max-width:440px; margin-inline:auto;">
                            Bạn có thể xem sản phẩm khi chưa đăng nhập. Vui lòng đăng nhập hoặc tạo tài khoản để tiến hành thanh toán đơn hàng.
                        </p>
                        <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
                            <a href="${this.customerLoginUrl()}" class="btn-hero-primary" style="display:inline-flex; align-items:center; gap:8px; padding:14px 28px; text-decoration:none;">
                                <span>Đăng Nhập / Đăng Ký</span>
                            </a>
                            <a href="products.php" class="btn-hero-outline" style="display:inline-flex; align-items:center; gap:8px; padding:14px 24px; text-decoration:none;">
                                <span>Tiếp Tục Xem Sản Phẩm</span>
                            </a>
                        </div>
                    </div>
                `;
                if (window.ICONS) {
                    container.querySelectorAll('[data-icon]').forEach(el => {
                        const iconName = el.getAttribute('data-icon');
                        if (window.ICONS[iconName]) el.innerHTML = window.ICONS[iconName];
                    });
                }
                return;
            }

            if (!this.state.checkoutShipping) this.state.checkoutShipping = 'standard';
            if (!this.state.checkoutPayment) this.state.checkoutPayment = 'QR';

            const cart = window.StoreModel.getCart();

            // 1. If cart is empty
            if (!cart || cart.length === 0) {
                this.renderCheckoutEmpty(container);
                return;
            }

            // 2. Load saved customer info or logged in user
            let savedCustomer = {};
            const loggedInUser = window.StoreModel.getCurrentUser();
            if (loggedInUser) {
                savedCustomer = {
                    name: loggedInUser.name,
                    phone: loggedInUser.phone,
                    email: loggedInUser.email,
                    city: loggedInUser.city || 'Hà Nội'
                };
            } else {
                try {
                    savedCustomer = JSON.parse(localStorage.getItem('vast_customer_info') || '{}');
                } catch (err) {}
            }

            const storeSettings = window.StoreModel.getSettings() || {};
            const sepayCfg = storeSettings.sepay || {};
            const checkoutBankName = sepayCfg.bankName || storeSettings.bankName || 'Vietcombank';
            const checkoutBankAcc = sepayCfg.bankAccount || storeSettings.bankAccount || 'Chưa cấu hình STK';
            const checkoutBankOwner = sepayCfg.bankOwner || storeSettings.bankOwner || 'CONG TY TNHH VAST STUDIO VIETNAM';
            const checkoutCoupons = this.getActiveCouponsForDisplay().slice(0, 6);
            const couponSuggestionsHtml = checkoutCoupons.map(c => {
                const desc = this.formatCouponBenefit(c);
                return `<button type="button" class="coupon-pill-btn" title="${this.escapeHtml(c.description || '')}" onclick="Storefront.applySuggestedCoupon('${this.escapeHtml(c.code)}')">${this.escapeHtml(c.code)} · ${this.escapeHtml(desc)}</button>`;
            }).join('');

            // 3. Render 2-column checkout layout
            container.innerHTML = `
                <form id="checkout-main-form" class="checkout-main-grid" onsubmit="Storefront.submitCheckoutPage(event)">
                    <!-- LEFT COLUMN: SHIPPING & PAYMENT -->
                    <div class="checkout-left-col">
                        <!-- SECTION 1: CUSTOMER INFO -->
                        <div class="checkout-section-card">
                            <div class="checkout-section-header">
                                <h2 class="checkout-section-title">
                                    <span class="checkout-section-title-num">1</span>
                                    Thông Tin Giao Hàng
                                </h2>
                                <span class="checkout-section-badge">Giao Tận Nơi</span>
                            </div>

                            <div class="checkout-form-grid">
                                <div class="form-group-full">
                                    <label class="checkout-label">Họ và tên người nhận <span class="required">*</span></label>
                                    <input type="text" id="checkout-fullname" class="checkout-input" 
                                           placeholder="Ví dụ: Nguyễn Văn A" 
                                           value="${savedCustomer.name || ''}" required>
                                </div>

                                <div>
                                    <label class="checkout-label">Số điện thoại <span class="required">*</span></label>
                                    <input type="tel" id="checkout-phone" class="checkout-input" 
                                           placeholder="Ví dụ: 0912 345 678" 
                                           value="${savedCustomer.phone || ''}" required>
                                </div>

                                <div>
                                    <label class="checkout-label">Email (nhận hóa đơn & tra cứu)</label>
                                    <input type="email" id="checkout-email" class="checkout-input" 
                                           placeholder="email@example.com" 
                                           value="${savedCustomer.email || ''}">
                                </div>

                                <div class="form-group-2col">
                                    <div>
                                        <label class="checkout-label">Tỉnh / Thành phố <span class="required">*</span></label>
                                        <select id="checkout-city" class="checkout-select" required onchange="Storefront.handleCityChange(this.value)">
                                            <option value="">-- Chọn Tỉnh/TP --</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="checkout-label">Phường / Xã <span class="required">*</span></label>
                                        <select id="checkout-ward" class="checkout-select" required disabled>
                                            <option value="">-- Chọn Tỉnh/TP trước --</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group-full">
                                    <label class="checkout-label">Địa chỉ cụ thể (Số nhà, tên ngõ/đường, tòa nhà) <span class="required">*</span></label>
                                    <input type="text" id="checkout-address-detail" class="checkout-input" 
                                           placeholder="Số nhà, tên ngõ, tên đường..." 
                                           value="${savedCustomer.addressDetail || ''}" required>
                                </div>

                                <div class="form-group-full">
                                    <label class="checkout-label">Ghi chú giao hàng (tùy chọn)</label>
                                    <textarea id="checkout-notes" class="checkout-textarea" 
                                              placeholder="Ví dụ: Giao giờ hành chính, gọi trước 15 phút, gửi lễ tân...">${savedCustomer.note || ''}</textarea>
                                </div>

                                <div class="form-group-full" style="display:flex; align-items:center; gap:8px; margin-top:4px;">
                                    <input type="checkbox" id="checkout-save-info" style="accent-color:var(--store-gold); width:16px; height:16px; cursor:pointer;" checked>
                                    <label for="checkout-save-info" style="font-size:0.82rem; color:var(--text-secondary); cursor:pointer;">
                                        Lưu thông tin giao hàng này cho lần mua sau
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- SECTION 2: SHIPPING METHODS -->
                        <div class="checkout-section-card">
                            <div class="checkout-section-header">
                                <h2 class="checkout-section-title">
                                    <span class="checkout-section-title-num">2</span>
                                    Phương Thức Vận Chuyển
                                </h2>
                                <span class="checkout-section-badge">Toàn Quốc</span>
                            </div>

                            <div class="method-choice-list" id="shipping-methods-container">
                                <!-- Populated dynamically by updateCheckoutSummary -->
                            </div>
                        </div>

                        <!-- SECTION 3: PAYMENT METHODS -->
                        <div class="checkout-section-card">
                            <div class="checkout-section-header">
                                <h2 class="checkout-section-title">
                                    <span class="checkout-section-title-num">3</span>
                                    Phương Thức Thanh Toán
                                </h2>
                                <span class="checkout-section-badge">Bảo Mật SSL</span>
                            </div>

                            <div class="method-choice-list">
                                <!-- VietQR -->
                                <label class="method-choice-card ${this.state.checkoutPayment === 'QR' ? 'active' : ''}" 
                                       onclick="Storefront.changeCheckoutPayment('QR')">
                                    <input type="radio" name="checkoutPayment" value="QR" class="method-radio-input" 
                                           ${this.state.checkoutPayment === 'QR' ? 'checked' : ''}>
                                    <div class="method-choice-content">
                                        <div class="method-choice-title">
                                            <span>Chuyển khoản QR Ngân hàng (SePay VietQR)</span>
                                            <span class="method-badge-rec">Khuyên Dùng</span>
                                        </div>
                                        <p class="method-choice-desc">
                                            Quét mã VietQR qua app ngân hàng bất kỳ. Sau khi chuyển khoản, đơn hàng có mục tải ảnh bill lên để Admin đối soát và duyệt xác nhận, tránh tranh chấp cho 2 bên.
                                        </p>
                                        <div class="payment-details-panel">
                                            <div class="checkout-sepay-preview">
                                                <div class="checkout-sepay-qr-thumb">
                                                    <img id="checkout-sepay-preview-qr"
                                                         src="${this.buildSepayQrUrls(0).qrUrl}"
                                                         onerror="if(this.dataset.fallbackSrc && this.src !== this.dataset.fallbackSrc){this.src=this.dataset.fallbackSrc;}"
                                                         alt="SePay VietQR Preview">
                                                </div>
                                                <div style="flex:1; min-width:200px;">
                                                    <strong>Thông tin thụ hưởng SePay VAST STUDIO:</strong><br>
                                                    • Ngân hàng: <strong>${checkoutBankName}</strong><br>
                                                    • Số tài khoản: <strong style="font-family:monospace; color:var(--store-gold); font-size:0.95rem;">${checkoutBankAcc}</strong><br>
                                                    • Chủ tài khoản: <strong>${checkoutBankOwner}</strong><br>
                                                    • Số tiền dự kiến: <strong id="checkout-sepay-preview-amount" style="color:var(--store-gold);">0 ₫</strong><br>
                                                    <em>(Sau khi bấm Xác Nhận Đặt Hàng, bạn sẽ nhận mã đơn <code>VASTxxxx</code> kèm mục tải ảnh bill chuyển khoản để Admin duyệt xác nhận.)</em>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </label>

                                <!-- COD -->
                                <label class="method-choice-card ${this.state.checkoutPayment === 'COD' ? 'active' : ''}" id="checkout-cod-card"
                                       onclick="Storefront.changeCheckoutPayment('COD')">
                                    <input type="radio" name="checkoutPayment" value="COD" class="method-radio-input" 
                                           ${this.state.checkoutPayment === 'COD' ? 'checked' : ''}>
                                    <div class="method-choice-content">
                                        <div class="method-choice-title">
                                            <span>COD — Thanh toán khi nhận hàng</span>
                                            <span id="checkout-cod-fee-badge" class="method-badge-free">Miễn phí thu hộ</span>
                                        </div>
                                        <p class="method-choice-desc" id="checkout-cod-desc">
                                            Thanh toán tiền mặt cho shipper khi nhận hàng. Quý khách được quyền đồng kiểm sản phẩm trước khi thanh toán.
                                        </p>
                                    </div>
                                </label>

                                <!-- MOMO -->
                                <label class="method-choice-card ${this.state.checkoutPayment === 'MOMO' ? 'active' : ''}" 
                                       onclick="Storefront.changeCheckoutPayment('MOMO')">
                                    <input type="radio" name="checkoutPayment" value="MOMO" class="method-radio-input" 
                                           ${this.state.checkoutPayment === 'MOMO' ? 'checked' : ''}>
                                    <div class="method-choice-content">
                                        <div class="method-choice-title">
                                            <span>Ví điện tử MoMo</span>
                                        </div>
                                        <p class="method-choice-desc">
                                            Quét mã MoMo QR hoặc thanh toán nhanh qua ứng dụng MoMo trên điện thoại.
                                        </p>
                                    </div>
                                </label>

                                <!-- CREDIT CARD -->
                                <label class="method-choice-card ${this.state.checkoutPayment === 'CARD' ? 'active' : ''}" 
                                       onclick="Storefront.changeCheckoutPayment('CARD')">
                                    <input type="radio" name="checkoutPayment" value="CARD" class="method-radio-input" 
                                           ${this.state.checkoutPayment === 'CARD' ? 'checked' : ''}>
                                    <div class="method-choice-content">
                                        <div class="method-choice-title">
                                            <span>Thẻ Quốc tế (Visa / Master / JCB)</span>
                                        </div>
                                        <p class="method-choice-desc">
                                            Cổng thanh toán thẻ quốc tế mã hóa chuẩn PCI-DSS 256-bit an toàn tuyệt đối.
                                        </p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- SECTION 4: TRUST & BENEFITS -->
                        <div class="checkout-section-card" style="padding:18px 24px;">
                            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:16px;">
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <div style="color:var(--store-emerald);">${window.ICONS?.shieldCheck || '🛡️'}</div>
                                    <div style="font-size:0.8rem;">
                                        <strong>100% Chính hãng</strong><br>
                                        <span style="color:var(--text-muted);">Form dáng Boxy độc quyền</span>
                                    </div>
                                </div>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <div style="color:var(--store-gold);">${window.ICONS?.rotateCcw || '🔄'}</div>
                                    <div style="font-size:0.8rem;">
                                        <strong>Đổi trả 30 ngày</strong><br>
                                        <span style="color:var(--text-muted);">Đổi size tận nơi miễn phí</span>
                                    </div>
                                </div>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <div style="color:var(--status-info-text);">${window.ICONS?.truck || '🚚'}</div>
                                    <div style="font-size:0.8rem;">
                                        <strong>Đồng kiểm khi nhận</strong><br>
                                        <span style="color:var(--text-muted);">Ưng ý mới thanh toán</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: ORDER SUMMARY (STICKY) -->
                    <div class="checkout-right-col checkout-summary-wrap">
                        <div class="checkout-summary-card">
                            <div class="checkout-summary-header">
                                <h3 class="checkout-summary-title">Đơn Hàng Của Bạn</h3>
                                <span class="checkout-section-badge" id="checkout-cart-count-badge">0 sản phẩm</span>
                            </div>

                            <!-- Cart Items List -->
                            <div class="summary-items-list" id="checkout-items-list">
                                <!-- Populated dynamically -->
                            </div>

                            <!-- Coupon Box -->
                            <div class="checkout-coupon-card">
                                <div class="coupon-input-group">
                                    <input type="text" id="checkout-coupon-input" class="coupon-input" 
                                           placeholder="Mã giảm giá (Coupon)..." 
                                           value="${this.state.appliedCoupon ? this.state.appliedCoupon.code : ''}">
                                    <button type="button" class="coupon-apply-btn" onclick="Storefront.applyCheckoutCoupon()">
                                        Áp Dụng
                                    </button>
                                </div>

                                <div id="checkout-active-coupon-badge">
                                    <!-- Rendered if coupon applied -->
                                </div>

                                <div class="coupon-suggestions">
                                    <span style="color:var(--text-muted);">Gợi ý mã:</span>
                                    ${couponSuggestionsHtml || '<span style="color:var(--text-muted);font-size:0.78rem;">Nhập mã ưu đãi nếu có</span>'}
                                </div>
                            </div>

                            <!-- Price Breakdown -->
                            <div class="checkout-totals-block">
                                <div class="checkout-totals-row">
                                    <span>Tạm tính hàng:</span>
                                    <strong id="checkout-calc-subtotal" style="color:var(--text-primary);">0 ₫</strong>
                                </div>
                                <div class="checkout-totals-row">
                                    <span>Phí vận chuyển:</span>
                                    <strong id="checkout-calc-shipping" style="color:var(--text-primary);">0 ₫</strong>
                                </div>
                                <div class="checkout-totals-row discount-row" id="checkout-calc-ship-discount-row" style="display:none;">
                                    <span>Voucher Free Ship:</span>
                                    <strong id="checkout-calc-ship-discount">-0 ₫</strong>
                                </div>
                                <div class="checkout-totals-row" id="checkout-calc-cod-row" style="display:none;">
                                    <span>Phí thu hộ COD:</span>
                                    <strong id="checkout-calc-cod" style="color:var(--text-primary);">Miễn phí</strong>
                                </div>
                                <div class="checkout-totals-row discount-row" id="checkout-calc-discount-row" style="display:none;">
                                    <span>Voucher giảm giá:</span>
                                    <strong id="checkout-calc-discount">-0 ₫</strong>
                                </div>
                                <div class="checkout-totals-row grand-total">
                                    <div>
                                        <span style="display:block;">Tổng thanh toán:</span>
                                        <small style="font-size:0.75rem; color:var(--text-muted); font-weight:normal;">(Đã bao gồm thuế & phí)</small>
                                    </div>
                                    <strong class="checkout-grand-price" id="checkout-calc-total">0 ₫</strong>
                                </div>
                            </div>

                            <!-- Submit Button -->
                            <button type="submit" class="btn-submit-order" id="btn-submit-checkout">
                                <span id="btn-submit-checkout-label">${(this.state.checkoutPayment || 'QR') === 'COD' ? 'Xác Nhận Đặt Hàng (COD)' : 'Tiếp Tục Đến Bước Thanh Toán'}</span>
                                <span data-icon="arrowRight"></span>
                            </button>

                            <div class="checkout-security-notice">
                                <span data-icon="shieldCheck"></span>
                                <span>Thông tin đặt hàng được bảo mật và mã hóa an toàn 100%</span>
                            </div>
                        </div>
                    </div>
                </form>
            `;

            this.updateCheckoutSummary();
            this.loadProvinceOptions(savedCustomer.city || '', savedCustomer.ward || '');

            // Refresh icons
            if (window.ICONS) {
                container.querySelectorAll('[data-icon]').forEach(el => {
                    const iconName = el.getAttribute('data-icon');
                    if (window.ICONS[iconName]) el.innerHTML = window.ICONS[iconName];
                });
            }
        },

        renderCheckoutEmpty(container) {
            container.innerHTML = `
                <div class="checkout-empty-box">
                    <div class="empty-cart-icon-wrap">
                        <span data-icon="shoppingBag" style="font-size:36px;"></span>
                    </div>
                    <h2 style="font-family:var(--store-font-heading); margin:0 0 10px; font-size:1.6rem;">Giỏ Hàng Của Bạn Đang Trống</h2>
                    <p style="color:var(--text-secondary); margin:0 0 28px; font-size:0.95rem; max-width:440px; margin-inline:auto;">
                        Bạn chưa chọn sản phẩm nào vào giỏ hàng. Hãy khám phá bộ sưu tập streetwear mới nhất của VAST STUDIO để chọn những món đồ ưng ý nhé!
                    </p>
                    <a href="products.php" class="btn-hero-primary" style="display:inline-flex; align-items:center; gap:8px; padding:14px 28px; text-decoration:none;">
                        <span>Khám Phá Sản Phẩm Ngay</span>
                        <span data-icon="arrowRight"></span>
                    </a>
                </div>
            `;
            if (window.ICONS) {
                container.querySelectorAll('[data-icon]').forEach(el => {
                    const iconName = el.getAttribute('data-icon');
                    if (window.ICONS[iconName]) el.innerHTML = window.ICONS[iconName];
                });
            }
        },

        getActiveCouponsForDisplay() {
            const todayStr = new Date().toISOString().slice(0, 10);
            return ((window.StoreModel && window.StoreModel.getCoupons()) || []).filter(c => {
                if (!c || c.status !== 'active') return false;
                if (c.startDate && String(c.startDate) > todayStr) return false;
                if (c.expiryDate && String(c.expiryDate) < todayStr) return false;
                const limit = Number(c.usageLimit || 0);
                const used = Number(c.usageCount || 0);
                return limit <= 0 || used < limit;
            });
        },

        formatCouponBenefit(c) {
            if (!c) return '';
            const cat = c.voucherCategory || 'discount';
            const parts = [];
            if (cat !== 'freeship') {
                let txt = c.type === 'percent' ? `Giảm ${c.value}%` : `Giảm ${this.formatMoney(c.value)}`;
                if (Number(c.maxDiscount || 0) > 0) {
                    txt += ` (tối đa ${this.formatMoney(c.maxDiscount)})`;
                }
                parts.push(txt);
            }
            if (cat === 'freeship' || cat === 'combined') {
                parts.push(Number(c.shippingDiscount || 0) > 0
                    ? `Free Ship tối đa ${this.formatMoney(c.shippingDiscount)}`
                    : 'Free Ship 100%');
            }
            return parts.join(' + ');
        },

        getCheckoutPricing(subtotal) {
            const settings = (window.StoreModel && window.StoreModel.getSettings()) || {};
            const freeShipThreshold = Math.max(0, Number(settings.freeShippingThreshold ?? 500000));
            const stdShipFee = Math.max(0, Number(settings.defaultShippingFee ?? 30000));
            const expressShipFee = Math.max(0, Number(settings.expressShippingFee ?? 50000));
            const codEnabled = settings.codEnabled === undefined ? true : Boolean(settings.codEnabled);
            const codBaseFee = Math.max(0, Number(settings.codFee ?? 0));
            const codFreeThreshold = Math.max(0, Number(settings.codFreeThreshold ?? 0));
            const codMaxAmount = Math.max(0, Number(settings.codMaxAmount ?? 0));
            const codAllowInspection = settings.codAllowInspection === undefined ? true : Boolean(settings.codAllowInspection);

            const rawShippingFee = this.state.checkoutShipping === 'express'
                ? expressShipFee
                : ((subtotal >= freeShipThreshold || subtotal === 0) ? 0 : stdShipFee);

            let discount = 0;
            let shippingDiscount = 0;
            if (this.state.appliedCoupon && window.StoreModel) {
                const val = window.StoreModel.evaluateCouponObject(this.state.appliedCoupon, subtotal, rawShippingFee);
                if (val.valid) {
                    discount = val.discount;
                    shippingDiscount = val.shippingDiscount || 0;
                } else {
                    this.state.appliedCoupon = null;
                }
            }

            const shippingFee = Math.max(0, rawShippingFee - shippingDiscount);
            const codOrderNet = Math.max(0, subtotal - discount);
            const codAllowed = codEnabled && (codMaxAmount <= 0 || codOrderNet <= codMaxAmount);
            const resolvedCodFee = (codAllowed && subtotal > 0)
                ? ((codFreeThreshold > 0 && subtotal >= codFreeThreshold) ? 0 : codBaseFee)
                : codBaseFee;
            const codFee = (this.state.checkoutPayment === 'COD' && codAllowed && subtotal > 0) ? resolvedCodFee : 0;
            const grandTotal = Math.max(0, subtotal - discount + shippingFee + codFee);

            return {
                freeShipThreshold, stdShipFee, expressShipFee,
                codEnabled, codBaseFee, codFreeThreshold, codMaxAmount, codAllowInspection,
                codAllowed, resolvedCodFee, codFee, discount, shippingDiscount, rawShippingFee, shippingFee, grandTotal
            };
        },

        updateCheckoutSummary() {
            if (!window.StoreModel) return;
            const cart = window.StoreModel.getCart();
            const subtotal = window.StoreModel.getCartSubtotal();
            let pricing = this.getCheckoutPricing(subtotal);

            if (!pricing.codAllowed && this.state.checkoutPayment === 'COD') {
                this.state.checkoutPayment = 'QR';
                this.changeCheckoutPayment('QR');
                pricing = this.getCheckoutPricing(subtotal);
            }

            const {
                freeShipThreshold, stdShipFee, expressShipFee,
                codEnabled, codFreeThreshold, codMaxAmount, codAllowInspection,
                codAllowed, resolvedCodFee, codFee, discount, shippingDiscount, rawShippingFee, shippingFee, grandTotal
            } = pricing;

            // 3. Update Shipping cards in DOM
            const shippingContainer = document.getElementById('shipping-methods-container');
            if (shippingContainer) {
                const isFree = subtotal >= freeShipThreshold;
                shippingContainer.innerHTML = `
                    <label class="method-choice-card ${this.state.checkoutShipping === 'standard' ? 'active' : ''}" 
                           onclick="Storefront.changeCheckoutShipping('standard')">
                        <input type="radio" name="checkoutShipping" value="standard" class="method-radio-input" 
                               ${this.state.checkoutShipping === 'standard' ? 'checked' : ''}>
                        <div class="method-choice-content">
                            <div class="method-choice-title">
                                <span>Giao hàng Tiêu Chuẩn (2 - 3 ngày)</span>
                                <div>
                                    ${isFree ? `<span class="method-badge-free">FREESHIP</span>` : `<span style="font-weight:700;">${this.formatMoney(stdShipFee)}</span>`}
                                </div>
                            </div>
                            <p class="method-choice-desc">
                                ${isFree ? `Đơn hàng từ ${this.formatMoney(freeShipThreshold)} đủ điều kiện Miễn phí vận chuyển toàn quốc.` : `Miễn phí cho đơn từ ${this.formatMoney(freeShipThreshold)} (mua thêm để được freeship).`}
                            </p>
                        </div>
                    </label>

                    <label class="method-choice-card ${this.state.checkoutShipping === 'express' ? 'active' : ''}" 
                           onclick="Storefront.changeCheckoutShipping('express')">
                        <input type="radio" name="checkoutShipping" value="express" class="method-radio-input" 
                               ${this.state.checkoutShipping === 'express' ? 'checked' : ''}>
                        <div class="method-choice-content">
                            <div class="method-choice-title">
                                <span>Giao hàng Hỏa Tốc Express (2 - 4 giờ)</span>
                                ${expressShipFee === 0 ? `<span class="method-badge-free">MIỄN PHÍ</span>` : `<span style="font-weight:700;">${this.formatMoney(expressShipFee)}</span>`}
                            </div>
                            <p class="method-choice-desc">
                                Áp dụng nội thành Hà Nội & TP.HCM. Shipper giao ngay trong khung giờ bạn chọn.
                            </p>
                        </div>
                    </label>
                `;
            }

            // 3b. Sync COD card availability & fee badge
            const codCard = document.getElementById('checkout-cod-card');
            const codFeeBadge = document.getElementById('checkout-cod-fee-badge');
            const codDesc = document.getElementById('checkout-cod-desc');
            if (codCard) {
                const codInput = codCard.querySelector('input[name="checkoutPayment"]');
                codCard.style.opacity = codAllowed ? '1' : '0.52';
                codCard.style.cursor = codAllowed ? 'pointer' : 'not-allowed';
                if (codInput) codInput.disabled = !codAllowed;
                if (codFeeBadge) {
                    if (!codEnabled) {
                        codFeeBadge.className = '';
                        codFeeBadge.style.cssText = 'font-size:0.76rem;font-weight:600;color:#ef4444;';
                        codFeeBadge.textContent = 'Đang tạm khóa';
                    } else if (!codAllowed) {
                        codFeeBadge.className = '';
                        codFeeBadge.style.cssText = 'font-size:0.76rem;font-weight:600;color:#ef4444;';
                        codFeeBadge.textContent = `Tối đa ${this.formatMoney(codMaxAmount)}`;
                    } else if (resolvedCodFee === 0) {
                        codFeeBadge.className = 'method-badge-free';
                        codFeeBadge.removeAttribute('style');
                        codFeeBadge.textContent = 'Miễn phí thu hộ';
                    } else {
                        codFeeBadge.className = '';
                        codFeeBadge.style.cssText = 'font-weight:700;';
                        codFeeBadge.textContent = `+${this.formatMoney(resolvedCodFee)}`;
                    }
                }
                if (codDesc) {
                    if (!codEnabled) {
                        codDesc.textContent = 'Phương thức Ship COD hiện đang tạm đóng. Vui lòng chọn thanh toán chuyển khoản SePay VietQR hoặc ví điện tử.';
                    } else if (!codAllowed) {
                        codDesc.textContent = `Ship COD chỉ áp dụng cho đơn tối đa ${this.formatMoney(codMaxAmount)}. Vui lòng chọn chuyển khoản VietQR.`;
                    } else {
                        const inspectTxt = codAllowInspection
                            ? 'Quý khách được quyền đồng kiểm sản phẩm trước khi thanh toán.'
                            : 'Vui lòng kiểm tra nguyên seal kiện hàng khi nhận.';
                        const freeCodTxt = (codFreeThreshold > 0 && resolvedCodFee > 0)
                            ? ` (Miễn phí thu hộ cho đơn từ ${this.formatMoney(codFreeThreshold)})`
                            : '';
                        codDesc.textContent = `Thanh toán tiền mặt cho shipper khi nhận hàng. ${inspectTxt}${freeCodTxt}`;
                    }
                }
            }

            // 4. Update Items list in DOM
            const itemsListEl = document.getElementById('checkout-items-list');
            const countBadge = document.getElementById('checkout-cart-count-badge');
            if (countBadge) {
                const totalQty = window.StoreModel.getCartCount();
                countBadge.textContent = `${totalQty} sản phẩm`;
            }

            if (itemsListEl) {
                itemsListEl.innerHTML = cart.map((item, idx) => `
                    <div class="summary-item-row">
                        <img src="${item.image}" alt="${item.name}" class="summary-item-thumb">
                        <div class="summary-item-info">
                            <div class="summary-item-name" title="${item.name}">${item.name}</div>
                            <div class="summary-item-meta">Size: <strong>${item.size}</strong> • Màu: <strong>${item.color}</strong></div>
                            <div class="summary-item-controls">
                                <div class="summary-qty-box">
                                    <button type="button" class="summary-qty-btn" onclick="Storefront.updateCheckoutQty(${idx}, ${item.quantity - 1})">-</button>
                                    <span class="summary-qty-val">${item.quantity}</span>
                                    <button type="button" class="summary-qty-btn" onclick="Storefront.updateCheckoutQty(${idx}, ${item.quantity + 1})">+</button>
                                </div>
                                <button type="button" class="summary-item-delete" onclick="Storefront.removeCheckoutItem(${idx})" title="Xóa món này">
                                    ✕
                                </button>
                            </div>
                        </div>
                        <div class="summary-item-price">
                            ${this.formatMoney(item.price * item.quantity)}
                        </div>
                    </div>
                `).join('');
            }

            // 5. Update Active Coupon Badge
            const couponBadgeContainer = document.getElementById('checkout-active-coupon-badge');
            if (couponBadgeContainer) {
                if (this.state.appliedCoupon) {
                    const totalSaved = discount + shippingDiscount;
                    const savingLabel = totalSaved > 0
                        ? `(-${this.formatMoney(totalSaved)})`
                        : '(Đã gắn mã Free Ship)';
                    couponBadgeContainer.innerHTML = `
                        <div class="coupon-active-badge">
                            <span>Đang áp dụng mã <strong>${this.escapeHtml(this.state.appliedCoupon.code)}</strong> ${savingLabel}</span>
                            <button type="button" class="coupon-remove-btn" onclick="Storefront.removeCheckoutCoupon()">Gỡ bỏ</button>
                        </div>
                    `;
                } else {
                    couponBadgeContainer.innerHTML = '';
                }
            }

            // 6. Update Price Breakdown
            const subtotalEl = document.getElementById('checkout-calc-subtotal');
            const shippingEl = document.getElementById('checkout-calc-shipping');
            const shipDiscRowEl = document.getElementById('checkout-calc-ship-discount-row');
            const shipDiscEl = document.getElementById('checkout-calc-ship-discount');
            const codRowEl = document.getElementById('checkout-calc-cod-row');
            const codEl = document.getElementById('checkout-calc-cod');
            const discountRowEl = document.getElementById('checkout-calc-discount-row');
            const discountEl = document.getElementById('checkout-calc-discount');
            const totalEl = document.getElementById('checkout-calc-total');

            if (subtotalEl) subtotalEl.textContent = this.formatMoney(subtotal);
            if (shippingEl) {
                if (shippingDiscount > 0) {
                    shippingEl.innerHTML = `<s style="opacity:.55;font-weight:500;margin-right:6px;">${this.formatMoney(rawShippingFee)}</s>${shippingFee === 0 ? '<span style="color:var(--store-emerald);">Miễn phí</span>' : this.formatMoney(shippingFee)}`;
                } else {
                    shippingEl.textContent = shippingFee === 0 ? 'Miễn phí' : this.formatMoney(shippingFee);
                }
            }
            if (shipDiscRowEl) {
                shipDiscRowEl.style.display = shippingDiscount > 0 ? 'flex' : 'none';
                if (shipDiscEl) shipDiscEl.textContent = `-${this.formatMoney(shippingDiscount)}`;
            }
            if (codRowEl) {
                const showCodRow = this.state.checkoutPayment === 'COD' && codAllowed;
                codRowEl.style.display = showCodRow ? 'flex' : 'none';
                if (codEl) codEl.textContent = codFee === 0 ? 'Miễn phí' : this.formatMoney(codFee);
            }
            if (discountRowEl) {
                discountRowEl.style.display = discount > 0 ? 'flex' : 'none';
                if (discountEl) discountEl.textContent = `-${this.formatMoney(discount)}`;
            }
            if (totalEl) totalEl.textContent = this.formatMoney(grandTotal);

            const previewQrEl = document.getElementById('checkout-sepay-preview-qr');
            const previewAmtEl = document.getElementById('checkout-sepay-preview-amount');
            if (previewQrEl) {
                const qrUrls = this.buildSepayQrUrls(grandTotal);
                previewQrEl.dataset.fallbackSrc = qrUrls.fallbackQrUrl;
                previewQrEl.src = qrUrls.qrUrl;
            }
            if (previewAmtEl) {
                previewAmtEl.textContent = this.formatMoney(grandTotal);
            }
        },

        changeCheckoutShipping(method) {
            this.state.checkoutShipping = method;
            this.updateCheckoutSummary();
        },

        changeCheckoutPayment(method) {
            if (method === 'COD' && window.StoreModel) {
                const pricing = this.getCheckoutPricing(window.StoreModel.getCartSubtotal());
                if (!pricing.codAllowed) {
                    const msg = !pricing.codEnabled
                        ? 'Phương thức Ship COD hiện đang tạm tắt bởi cửa hàng.'
                        : `Ship COD chỉ áp dụng cho đơn tối đa ${this.formatMoney(pricing.codMaxAmount)}.`;
                    this.showToast(msg, 'error');
                    return;
                }
            }
            this.state.checkoutPayment = method;
            document.querySelectorAll('input[name="checkoutPayment"]').forEach(radio => {
                const card = radio.closest('.method-choice-card');
                if (radio.value === method) {
                    radio.checked = true;
                    if (card) card.classList.add('active');
                } else {
                    radio.checked = false;
                    if (card) card.classList.remove('active');
                }
            });
            const labelEl = document.getElementById('btn-submit-checkout-label');
            if (labelEl) {
                labelEl.textContent = method === 'COD'
                    ? 'Xác Nhận Đặt Hàng (COD)'
                    : 'Tiếp Tục Đến Bước Thanh Toán';
            }
            this.updateCheckoutSummary();
        },

        updateCheckoutQty(idx, newQty) {
            if (!window.StoreModel) return;
            window.StoreModel.updateCartQuantity(idx, newQty);
            const cart = window.StoreModel.getCart();
            if (cart.length === 0) {
                this.initCheckoutPage();
            } else {
                this.updateCheckoutSummary();
            }
        },

        removeCheckoutItem(idx) {
            if (!window.StoreModel) return;
            window.StoreModel.removeFromCart(idx);
            this.showToast('Đã xóa sản phẩm khỏi đơn hàng', 'info');
            const cart = window.StoreModel.getCart();
            if (cart.length === 0) {
                this.initCheckoutPage();
            } else {
                this.updateCheckoutSummary();
            }
        },

        applyCheckoutCoupon() {
            const input = document.getElementById('checkout-coupon-input');
            if (!input || !window.StoreModel) return;
            const code = input.value.trim();
            this.applyCouponByCode(code);
        },

        applySuggestedCoupon(code) {
            const input = document.getElementById('checkout-coupon-input');
            if (input) input.value = code;
            this.applyCouponByCode(code);
        },

        async applyCouponByCode(code, onSuccess = null) {
            if (!code) {
                this.showToast('Vui lòng nhập mã giảm giá', 'error');
                return;
            }
            const subtotal = window.StoreModel.getCartSubtotal();
            const settings = window.StoreModel.getSettings() || {};
            const freeShipThreshold = Math.max(0, Number(settings.freeShippingThreshold ?? 500000));
            const stdShipFee = Math.max(0, Number(settings.defaultShippingFee ?? 30000));
            const expressShipFee = Math.max(0, Number(settings.expressShippingFee ?? 50000));
            const shippingFee = (document.getElementById('checkout-main-content') && this.state.checkoutShipping === 'express')
                ? expressShipFee
                : ((subtotal >= freeShipThreshold || subtotal === 0) ? 0 : stdShipFee);

            try {
                const response = await fetch(`api.php?action=coupon_validate&code=${encodeURIComponent(code)}&subtotal=${encodeURIComponent(subtotal)}&shippingFee=${encodeURIComponent(shippingFee)}`);
                const res = await response.json();
                if (!res.valid) {
                    this.showToast(res.message || 'Mã voucher không hợp lệ', 'error');
                    return;
                }
                if (window.StoreModel?.upsertCoupon) {
                    window.StoreModel.upsertCoupon(res.coupon);
                }
                this.state.appliedCoupon = res.coupon;
                const totalSaving = Number(res.totalSaving ?? ((res.discount || 0) + (res.shippingDiscount || 0)));
                const toastMsg = totalSaving > 0
                    ? `Áp dụng mã ${res.coupon.code} thành công (-${this.formatMoney(totalSaving)})!`
                    : `Đã áp dụng mã ${res.coupon.code} (Free Ship sẵn sàng)!`;
                this.showToast(toastMsg, 'success');
                if (typeof onSuccess === 'function') {
                    onSuccess();
                } else {
                    this.updateCheckoutSummary();
                }
            } catch (err) {
                const res = window.StoreModel.validateCoupon(code, subtotal, shippingFee);
                if (!res.valid) {
                    this.showToast(res.message, 'error');
                    return;
                }
                this.state.appliedCoupon = res.coupon;
                const totalSaving = Number(res.totalSaving ?? ((res.discount || 0) + (res.shippingDiscount || 0)));
                this.showToast(totalSaving > 0 ? `Áp dụng mã ${res.coupon.code} thành công (-${this.formatMoney(totalSaving)})!` : `Đã áp dụng mã ${res.coupon.code}!`, 'success');
                if (typeof onSuccess === 'function') {
                    onSuccess();
                } else {
                    this.updateCheckoutSummary();
                }
            }
        },

        removeCheckoutCoupon() {
            this.state.appliedCoupon = null;
            const checkoutInput = document.getElementById('checkout-coupon-input');
            if (checkoutInput) checkoutInput.value = '';
            const cartInput = document.getElementById('cart-coupon-input');
            if (cartInput) cartInput.value = '';
            this.showToast('Đã gỡ mã voucher', 'info');
            this.updateCheckoutSummary();
            if (document.getElementById('cart-drawer')) {
                this.renderCartDrawer();
            }
        },

        handleCityChange(city) {
            this.loadWardOptions(city);
        },

        async loadProvinceOptions(selectedCity = '', selectedWard = '') {
            const citySelect = document.getElementById('checkout-city');
            if (!citySelect) return;

            try {
                const response = await fetch('https://provinces.open-api.vn/api/p/');
                if (!response.ok) throw new Error('Province API unavailable');
                const provinces = await response.json();
                citySelect.innerHTML = '<option value="">-- Chọn Tỉnh/TP --</option>' +
                    provinces.map(province => {
                        const selected = province.name === selectedCity ? ' selected' : '';
                        return `<option value="${this.escapeHtml(province.name)}" data-code="${province.code}"${selected}>${this.escapeHtml(province.name)}</option>`;
                    }).join('');
                if (selectedCity) {
                    await this.loadWardOptions(selectedCity, selectedWard);
                }
            } catch (error) {
                citySelect.innerHTML = '<option value="">Không tải được danh sách tỉnh/thành</option>';
                this.showToast('Không tải được danh sách tỉnh/thành. Kiểm tra kết nối mạng!', 'error');
            }
        },

        async loadWardOptions(cityName, selectedWard = '') {
            const citySelect = document.getElementById('checkout-city');
            const wardSelect = document.getElementById('checkout-ward');
            if (!citySelect || !wardSelect) return;

            const cityOption = Array.from(citySelect.options).find(option => option.value === cityName);
            if (!cityOption?.dataset.code) {
                wardSelect.innerHTML = '<option value="">-- Chọn Tỉnh/TP trước --</option>';
                wardSelect.disabled = true;
                return;
            }

            wardSelect.disabled = true;
            wardSelect.innerHTML = '<option value="">-- Đang tải danh sách xã/phường --</option>';

            try {
                const response = await fetch(`https://provinces.open-api.vn/api/p/${cityOption.dataset.code}?depth=3`);
                if (!response.ok) throw new Error('Ward API unavailable');
                const province = await response.json();
                const wards = (province.districts || []).flatMap(district => district.wards || []);
                wardSelect.innerHTML = '<option value="">-- Chọn Phường/Xã --</option>' +
                    wards.map(ward => {
                        const selected = ward.name === selectedWard ? ' selected' : '';
                        return `<option value="${this.escapeHtml(ward.name)}"${selected}>${this.escapeHtml(ward.name)}</option>`;
                    }).join('');
                wardSelect.disabled = wards.length === 0;
            } catch (error) {
                wardSelect.innerHTML = '<option value="">Không tải được danh sách xã/phường</option>';
                wardSelect.disabled = true;
                this.showToast('Không tải được danh sách xã/phường!', 'error');
            }
        },

        async submitCheckoutPage(e) {
            if (e) e.preventDefault();
            if (!this.requireCustomerLogin()) return;
            if (!window.StoreModel) return;

            const name = document.getElementById('checkout-fullname')?.value.trim();
            const phone = document.getElementById('checkout-phone')?.value.trim();
            const email = document.getElementById('checkout-email')?.value.trim();
            const city = document.getElementById('checkout-city')?.value.trim();
            const ward = document.getElementById('checkout-ward')?.value.trim();
            const addressDetail = document.getElementById('checkout-address-detail')?.value.trim();
            const note = document.getElementById('checkout-notes')?.value.trim();
            const saveInfo = document.getElementById('checkout-save-info')?.checked;

            if (!name || !phone || !city || !ward || !addressDetail) {
                this.showToast('Vui lòng điền đầy đủ các thông tin bắt buộc (*)!', 'error');
                return;
            }

            let cleanPhone = phone.replace(/[^0-9]/g, '');
            if (cleanPhone.startsWith('84') && cleanPhone.length >= 11) {
                cleanPhone = '0' + cleanPhone.slice(2);
            }
            if (!/^0[0-9]{9,10}$/.test(cleanPhone)) {
                this.showToast('Số điện thoại không hợp lệ (cần 10–11 chữ số bắt đầu bằng 0)!', 'error');
                document.getElementById('checkout-phone')?.focus();
                return;
            }

            const cart = window.StoreModel.getCart();
            if (cart.length === 0) {
                this.showToast('Giỏ hàng trống!', 'error');
                this.initCheckoutPage();
                return;
            }

            const fullAddress = `${addressDetail}, ${ward}, ${city}`;
            const shippingMethodName = this.state.checkoutShipping === 'express'
                ? 'Giao Hỏa Tốc Express (2-4 giờ)'
                : 'Giao Tiêu Chuẩn (2-3 ngày)';
            const paymentCode = (this.state.checkoutPayment || 'COD').toLowerCase();
            if (paymentCode === 'cod') {
                const pricing = this.getCheckoutPricing(window.StoreModel.getCartSubtotal());
                if (!pricing.codAllowed) {
                    const msg = !pricing.codEnabled
                        ? 'Phương thức Ship COD hiện đang tạm đóng.'
                        : `Đơn hàng vượt hạn mức COD tối đa (${this.formatMoney(pricing.codMaxAmount)}). Vui lòng chọn phương thức khác.`;
                    this.showToast(msg, 'error');
                    return;
                }
            }

            const submitBtn = document.getElementById('btn-submit-checkout');
            const origBtnHtml = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Đang tạo đơn hàng...';
            }

            try {
                const response = await fetch('api.php?action=checkout_create', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        customerName: name,
                        customerPhone: cleanPhone,
                        customerEmail: email,
                        shippingAddress: fullAddress,
                        shippingType: this.state.checkoutShipping || 'standard',
                        shippingMethod: shippingMethodName,
                        paymentCode: paymentCode,
                        couponCode: this.state.appliedCoupon ? this.state.appliedCoupon.code : '',
                        note: note,
                        items: cart
                    })
                });
                const payload = await response.json();
                if (!response.ok || !payload.ok || !payload.order) {
                    throw new Error(payload.message || 'Không thể tạo đơn hàng.');
                }

                if (saveInfo) {
                    localStorage.setItem('vast_customer_info', JSON.stringify({
                        name, phone: cleanPhone, email, city, ward, addressDetail, note
                    }));
                }

                window.StoreModel.clearCart();
                this.state.appliedCoupon = null;

                this.renderCheckoutOrderView(payload.order, fullAddress);
                if (this.shouldShowPaymentStep(payload.order)) {
                    this.showToast(`Đã tạo đơn #${payload.order.id} — Vui lòng hoàn tất thanh toán ở Bước 3!`, 'info');
                } else {
                    this.showToast(`Đã gửi đơn #${payload.order.id} — Đang chờ Shop xác nhận!`, 'info');
                }
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } catch (err) {
                this.showToast(err.message || 'Đặt hàng thất bại, vui lòng thử lại.', 'error');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origBtnHtml;
                }
            }
        },

        renderCheckoutSuccess(order, fullAddress) {
            this.renderCheckoutOrderView(order, fullAddress);
        },

        renderOrderOverviewAndItemsHtml(order, fullAddress, statusCellHtml) {
            return `
                <table class="order-overview-table">
                    <tbody>
                        <tr>
                            <td>Người nhận hàng:</td>
                            <td><strong>${this.escapeHtml(order.customerName || '')}</strong> (${this.escapeHtml(order.customerPhone || '')})</td>
                        </tr>
                        ${order.customerEmail ? `
                        <tr>
                            <td>Email nhận thông báo:</td>
                            <td>${this.escapeHtml(order.customerEmail)}</td>
                        </tr>
                        ` : ''}
                        <tr>
                            <td>Địa chỉ giao hàng:</td>
                            <td>${this.escapeHtml(order.shippingAddress || fullAddress || '')}</td>
                        </tr>
                        <tr>
                            <td>Phương thức giao:</td>
                            <td>${this.escapeHtml(order.shippingMethod || 'Giao hàng tiêu chuẩn (2-3 ngày)')}</td>
                        </tr>
                        <tr>
                            <td>Hình thức thanh toán:</td>
                            <td id="success-payment-status-cell">${statusCellHtml}</td>
                        </tr>
                        ${Number(order.codFee || 0) > 0 ? `
                        <tr>
                            <td>Phí thu hộ COD:</td>
                            <td>${this.formatMoney(order.codFee)}</td>
                        </tr>
                        ` : ''}
                        ${order.codTrackingCode ? `
                        <tr>
                            <td>Vận đơn Ship COD:</td>
                            <td>${this.escapeHtml(order.codCarrier || 'ĐVVC')} · <code>${this.escapeHtml(order.codTrackingCode)}</code></td>
                        </tr>
                        ` : ''}
                        ${order.note ? `
                        <tr>
                            <td>Ghi chú đơn hàng:</td>
                            <td><em>${this.escapeHtml(order.note)}</em></td>
                        </tr>
                        ` : ''}
                        <tr>
                            <td>Tổng giá trị thanh toán:</td>
                            <td>
                                <strong style="font-family:var(--store-font-heading); font-size:1.2rem; color:var(--store-gold);">
                                    ${this.formatMoney(order.total)}
                                </strong>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="order-items-mini-list">
                    <h4 style="margin:0 0 10px; font-size:0.9rem; font-weight:500;">Sản phẩm trong đơn (${(order.items || []).length})</h4>
                    ${(order.items || []).map(item => `
                        <div style="display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px dashed var(--border-subtle); font-size:0.85rem;">
                            <div>
                                <strong>${this.escapeHtml(item.name || '')}</strong>
                                <span style="color:var(--text-muted); font-size:0.78rem;">(Size ${this.escapeHtml(item.size || '—')} • ${this.escapeHtml(item.color || '—')} • x${item.quantity})</span>
                            </div>
                            <strong>${this.formatMoney(item.price * item.quantity)}</strong>
                        </div>
                    `).join('')}
                </div>
            `;
        },

        renderCheckoutOrderView(order, fullAddress = '') {
            const container = document.getElementById('checkout-main-content');
            if (!container) return;

            if (window.history && window.history.replaceState) {
                try {
                    const nextUrl = `checkout.php?order=${encodeURIComponent(order.id)}`;
                    window.history.replaceState(null, '', nextUrl);
                } catch (err) {}
            }

            const requiresPayStep = this.shouldShowPaymentStep(order);
            const isOnlinePay = this.isOnlinePaymentOrder(order) || order.paymentStage === 'paid';
            const sepayData = this.buildFallbackSepayData(order);
            const isPaid = order.paymentStatus === 'paid';
            const isCancelled = order.orderStatus === 'cancelled';

            if (requiresPayStep) {
                this.updateCheckoutProgressBar('payment');
                const copy = this.getPaymentStepCopy(order);
                const statusCellHtml = `<strong>${this.escapeHtml(order.paymentMethod || '')}</strong> (<strong style="color:var(--store-gold)">${this.escapeHtml(copy.pillText)}</strong>)`;

                container.innerHTML = `
                    <div class="order-success-screen" id="payment-step-screen">
                        <div class="payment-pending-badge ${copy.badgeClass}">${copy.icon}</div>
                        <span class="section-label" style="margin-bottom:4px;">${this.escapeHtml(copy.kicker)}</span>
                        <h1 style="font-family:var(--store-font-heading); font-size:1.75rem; font-weight:500; letter-spacing:-0.02em; margin:4px 0 10px;">
                            ${this.escapeHtml(copy.title)}
                        </h1>
                        <div>
                            <span class="payment-stage-pill ${copy.pillClass}">${this.escapeHtml(copy.pillText)}</span>
                        </div>
                        <p style="color:var(--text-secondary); margin:0 auto 14px; font-size:0.93rem; max-width:560px;">
                            ${this.escapeHtml(copy.desc)}
                        </p>

                        <div>
                            <div class="success-order-id-box">
                                <span>Mã đơn hàng:</span>
                                <strong style="color:var(--store-gold);">${this.escapeHtml(order.id)}</strong>
                                <button type="button" class="btn-copy-order-id" onclick="Storefront.copyToClipboard('${this.escapeHtml(order.id)}', 'Đã sao chép mã đơn hàng')" title="Sao chép mã đơn" aria-label="Sao chép mã đơn">
                                    ${window.ICONS?.copy || 'Sao chép'}
                                </button>
                            </div>
                        </div>

                        ${this.renderSepayCardHtml(order, sepayData)}
                        ${this.renderOrderOverviewAndItemsHtml(order, fullAddress, statusCellHtml)}

                        <div class="success-action-btns">
                            <button type="button" class="btn-hero-primary" onclick="Storefront.checkSepayPaymentStatus('${this.escapeHtml(order.id)}', true)" style="padding:14px 24px;">
                                Kiểm Tra Trạng Thái Duyệt
                            </button>
                            <a href="auth.php?order=${encodeURIComponent(order.id)}" class="btn-hero-outline" style="text-decoration:none; padding:14px 22px;">
                                Xem Đơn Trong Tài Khoản
                            </a>
                            <a href="order-tracking.php?order=${encodeURIComponent(order.id)}" class="btn-hero-outline" style="text-decoration:none; padding:14px 22px;">
                                <span data-icon="truck"></span> Tra Cứu Đơn
                            </a>
                            <a href="products.php" class="btn-hero-outline" style="text-decoration:none; padding:14px 22px;">
                                Tiếp Tục Mua Sắm
                            </a>
                        </div>
                    </div>
                `;
                if (window.ICONS) {
                    container.querySelectorAll('[data-icon]').forEach(el => {
                        const iconName = el.getAttribute('data-icon');
                        if (window.ICONS[iconName]) el.innerHTML = window.ICONS[iconName];
                    });
                }
                this.startSepayPaymentPolling(order.id);
                return;
            }

            this.stopSepayPaymentPolling();
            this._lastOrderStatus = order.orderStatus || '';
            const stepLabelByStatus = {
                pending: '4. Chờ shop xác nhận',
                confirmed: '4. Shop đã xác nhận',
                processing: '4. Đang đóng gói',
                shipping: '4. Đang giao hàng',
                delivered: '4. Chờ bạn xác nhận',
                awaiting_confirmation: '4. Chờ bạn xác nhận',
                completed: '4. Hoàn tất',
                cancelled: '4. Đã hủy'
            };
            const isCompleted = order.orderStatus === 'completed';
            const barStage = isCancelled ? 'cancelled' : (isCompleted ? 'success' : 'waiting');
            this.updateCheckoutProgressBar(barStage, stepLabelByStatus[order.orderStatus] || '4. Theo dõi đơn');

            let badgeHtml = `<div class="payment-pending-badge">${window.ICONS?.clock || '⏳'}</div>`;
            if (isCancelled) {
                badgeHtml = `<div class="payment-pending-badge is-cancelled">${window.ICONS?.x || '×'}</div>`;
            } else if (isCompleted) {
                badgeHtml = `<div class="success-icon-badge">${window.ICONS?.check || '✓'}</div>`;
            } else if (order.orderStatus === 'shipping') {
                badgeHtml = `<div class="payment-pending-badge">${window.ICONS?.truck || '🚚'}</div>`;
            } else if (['confirmed', 'processing', 'delivered', 'awaiting_confirmation'].includes(order.orderStatus)) {
                badgeHtml = `<div class="payment-pending-badge">${window.ICONS?.package || '📦'}</div>`;
            }

            const statusCopyMap = {
                pending: {
                    kicker: 'Bước 4 · Đang chờ Shop xác nhận',
                    headline: 'Đã gửi đơn hàng — Đang chờ Shop xác nhận',
                    pillClass: '',
                    pillText: 'Chờ xác nhận từ VAST STUDIO',
                    subtext: isPaid && isOnlinePay
                        ? `Hệ thống đã ghi nhận thanh toán thành công${order.transactionCode ? ' (' + order.transactionCode + ')' : ''}. Đơn hàng đang chờ Admin xác nhận để đóng gói.`
                        : 'Đơn hàng COD của bạn đã vào hệ thống. Bạn vui lòng đợi Admin xác nhận đơn — tiến độ sẽ tự động cập nhật trực tiếp bên dưới.'
                },
                confirmed: {
                    kicker: 'Bước 4 · Shop đã xác nhận đơn hàng',
                    headline: 'Shop đã xác nhận đơn hàng của bạn',
                    pillClass: 'is-info',
                    pillText: 'Đã xác nhận · Chuẩn bị đóng gói',
                    subtext: 'Admin VAST STUDIO đã xác nhận đơn hàng và gửi email thông báo. Kho đang chuẩn bị kiểm tra & đóng gói sản phẩm.'
                },
                processing: {
                    kicker: 'Bước 4 · Đang chuẩn bị hàng',
                    headline: 'Đang đóng gói sản phẩm',
                    pillClass: 'is-info',
                    pillText: 'Kho đang đóng gói',
                    subtext: 'Sản phẩm của bạn đang được đóng gói cẩn thận tại kho VAST STUDIO và chuẩn bị bàn giao cho đơn vị vận chuyển.'
                },
                shipping: {
                    kicker: 'Bước 4 · Đang giao hàng',
                    headline: 'Đơn hàng đang trên đường giao đến bạn',
                    pillClass: 'is-info',
                    pillText: order.codTrackingCode ? `Đang giao · ${order.codCarrier || 'ĐVVC'} (${order.codTrackingCode})` : 'Shipper đang giao hàng',
                    subtext: 'Shipper đang vận chuyển đơn hàng. Vui lòng giữ liên lạc điện thoại để nhận hàng đúng hẹn.'
                },
                delivered: {
                    kicker: 'Bước 4 · Chờ khách xác nhận nhận hàng',
                    headline: 'Đơn hàng đã giao — Vui lòng xác nhận đã nhận',
                    pillClass: '',
                    pillText: 'Chờ bạn xác nhận đã nhận hàng',
                    subtext: 'Shipper báo đã giao hàng thành công. Sau khi kiểm tra sản phẩm, hãy bấm "Đã nhận được hàng" để hoàn tất đơn.'
                },
                awaiting_confirmation: {
                    kicker: 'Bước 4 · Chờ khách xác nhận nhận hàng',
                    headline: 'Đơn hàng đã giao — Vui lòng xác nhận đã nhận',
                    pillClass: '',
                    pillText: 'Chờ bạn xác nhận đã nhận hàng',
                    subtext: 'Sau khi kiểm tra sản phẩm đầy đủ, hãy bấm "Đã nhận được hàng" để hoàn tất đơn.'
                },
                completed: {
                    kicker: '',
                    headline: 'Đơn hàng đã hoàn tất',
                    pillClass: 'is-success',
                    pillText: 'Hoàn tất giao dịch',
                    subtext: 'Cảm ơn bạn đã mua sắm tại VAST STUDIO! Nếu sản phẩm có lỗi hoặc cần đổi trả, bạn có thể gửi yêu cầu trong thời hạn quy định bên dưới.'
                },
                return_requested: {
                    kicker: '',
                    headline: 'Đã gửi yêu cầu hoàn hàng / đổi trả',
                    pillClass: '',
                    pillText: 'Chờ Admin xét duyệt đổi trả',
                    subtext: 'Yêu cầu hoàn hàng của bạn đang được VAST STUDIO kiểm tra và phản hồi sớm nhất.'
                },
                return_awaiting_shipment: {
                    kicker: '',
                    headline: 'Yêu cầu hoàn hàng đã được duyệt',
                    pillClass: 'is-info',
                    pillText: 'Chờ bạn gửi hàng về kho',
                    subtext: 'Vui lòng đóng gói và gửi sản phẩm về VAST STUDIO theo hướng dẫn trong tài khoản.'
                },
                return_received: {
                    kicker: '',
                    headline: 'Kho đã nhận hàng hoàn trả',
                    pillClass: 'is-info',
                    pillText: 'Đang kiểm tra & xử lý hoàn tiền',
                    subtext: 'VAST STUDIO đang kiểm tra sản phẩm hoàn về để hoàn tiền hoặc gửi đổi sản phẩm mới.'
                },
                return_completed: {
                    kicker: '',
                    headline: 'Hoàn hàng / Đổi trả hoàn tất',
                    pillClass: 'is-success',
                    pillText: 'Đã hoàn tất đổi trả / hoàn tiền',
                    subtext: 'Yêu cầu hoàn hàng / đổi trả của đơn hàng này đã được xử lý xong.'
                }
            };
            const stCopy = statusCopyMap[order.orderStatus] || statusCopyMap.pending;
            const headline = isCancelled ? 'Đơn hàng đã bị hủy' : stCopy.headline;
            const subtext = isCancelled
                ? (order.cancelReason ? `Đơn hàng đã bị hủy. Lý do: ${order.cancelReason}` : 'Đơn hàng đã bị hủy và thanh toán (nếu có) sẽ được hoàn lại theo quy định.')
                : stCopy.subtext;

            const payCellHtml = isCancelled
                ? `<strong>${this.escapeHtml(order.paymentMethod || '')}</strong> (<strong style="color:#ef4444">${this.escapeHtml(order.paymentStageLabel || 'Đã hủy')}</strong>)`
                : (isPaid
                    ? `<strong>${this.escapeHtml(order.paymentMethod || '')}</strong> (<strong style="color:#10b981">Đã thanh toán</strong>${order.transactionCode ? ' · ' + this.escapeHtml(order.transactionCode) : ''})`
                    : `<strong>${this.escapeHtml(order.paymentMethod || '')}</strong> (Thanh toán khi nhận hàng COD)`);

            const savedProofsHtml = (!isCancelled && Array.isArray(order.paymentProofs) && order.paymentProofs.length > 0)
                ? `<div class="vietqr-card" style="display:block;text-align:left;margin:0 auto 20px;">
                        <div class="sepay-status-banner is-paid">
                            <span style="display:inline-flex;align-items:center;gap:6px;">${window.ICONS?.checkCircle || ''} Đã xác nhận thanh toán thành công${order.transactionCode ? ' · Mã GD: ' + this.escapeHtml(order.transactionCode) : ''}</span>
                        </div>
                        ${this.renderSepayProofSectionHtml(order, true)}
                   </div>`
                : '';

            const canConfirmReceipt = this.isCustomerLoggedIn() && ['delivered', 'awaiting_confirmation'].includes(order.orderStatus);
            const canCancelPending = this.isCustomerLoggedIn() && order.orderStatus === 'pending';
            const canRequestReturnBtn = Boolean(order.returnWindow?.eligible && !order.hasActiveReturn && !String(order.orderStatus || '').startsWith('return_'));
            this._lastOrderStatus = order.orderStatus || '';

            container.innerHTML = `
                <div class="order-success-screen" id="success-step-screen" data-order-id="${this.escapeHtml(order.id)}">
                    ${badgeHtml}
                    <h1 style="font-family:var(--store-font-heading); font-size:1.8rem; font-weight:500; letter-spacing:-0.02em; margin:4px 0 10px;">
                        ${this.escapeHtml(headline)}
                    </h1>
                    <p style="color:var(--text-secondary); margin:0 auto 16px; font-size:0.95rem; max-width:560px;">
                        ${this.escapeHtml(subtext)}
                    </p>

                    <div>
                        <div class="success-order-id-box">
                            <span>Mã đơn hàng:</span>
                            <strong style="color:var(--store-gold);">${this.escapeHtml(order.id)}</strong>
                            <button type="button" class="btn-copy-order-id" onclick="Storefront.copyToClipboard('${this.escapeHtml(order.id)}', 'Đã sao chép mã đơn hàng')" title="Sao chép mã đơn" aria-label="Sao chép mã đơn">
                                ${window.ICONS?.copy || 'Sao chép'}
                            </button>
                        </div>
                    </div>

                    <div class="checkout-live-stepper-wrap">
                        ${this.renderShopeeStepperHtml(order)}
                    </div>

                    ${savedProofsHtml}
                    ${this.renderOrderOverviewAndItemsHtml(order, fullAddress, payCellHtml)}
                    ${this.renderReturnWindowBoxHtml(order)}

                    <div class="success-action-btns">
                        ${canConfirmReceipt ? `
                            <button type="button" class="btn-hero-primary" onclick="Storefront.handleCustomerConfirmReceived('${this.escapeHtml(order.id)}', 'checkout')" style="padding:14px 24px;">
                                <span data-icon="checkCircle"></span> Đã nhận được hàng
                            </button>
                        ` : ''}
                        ${!isCancelled && !isCompleted && !String(order.orderStatus || '').startsWith('return_') ? `
                            <button type="button" class="btn-hero-primary" onclick="Storefront.refreshLiveOrderView('${this.escapeHtml(order.id)}', true, 'checkout')" style="padding:14px 22px;">
                                Cập nhật tiến độ
                            </button>
                        ` : ''}
                        ${canRequestReturnBtn ? `
                            <a href="auth.php?return_order=${encodeURIComponent(order.id)}" class="btn-hero-outline" style="text-decoration:none; padding:14px 22px; border-color:rgba(217,119,6,0.55); color:var(--store-gold);">
                                <span data-icon="rotateCcw"></span> Yêu cầu hoàn hàng / đổi trả
                            </a>
                        ` : ''}
                        ${canCancelPending ? `
                            <button type="button" class="btn-hero-outline" onclick="Storefront.handleCustomerCancelOrder('${this.escapeHtml(order.id)}', 'checkout')" style="padding:14px 20px; border-color:rgba(239,68,68,0.45); color:#ef4444;">
                                Hủy đơn hàng
                            </button>
                        ` : ''}
                        <a href="order-tracking.php?order=${encodeURIComponent(order.id)}" class="btn-hero-outline" style="text-decoration:none; padding:14px 22px;">
                            <span data-icon="truck"></span> Tra cứu tiến độ đơn
                        </a>
                        <a href="auth.php?detail_order=${encodeURIComponent(order.id)}" class="btn-hero-outline" style="text-decoration:none; padding:14px 22px;">
                            Quản lý trong tài khoản
                        </a>
                        <button type="button" class="btn-hero-outline" onclick="window.print()" style="padding:14px 20px;">
                            <span data-icon="printer"></span> In hóa đơn
                        </button>
                        <a href="products.php" class="btn-hero-outline" style="text-decoration:none; padding:14px 24px;">
                            Tiếp tục mua sắm
                        </a>
                    </div>
                </div>
            `;

            if (window.ICONS) {
                container.querySelectorAll('[data-icon]').forEach(el => {
                    const iconName = el.getAttribute('data-icon');
                    if (window.ICONS[iconName]) el.innerHTML = window.ICONS[iconName];
                });
            }

            if (!isCancelled && !isCompleted) {
                this.startOrderLivePolling(order.id, 'checkout');
            } else {
                this.stopOrderLivePolling();
            }
        },

        async triggerLocalSepayTestPay(orderId, btn) {
            const origText = btn ? btn.textContent : '';
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Đang xác nhận...';
            }
            try {
                const res = await fetch('api.php?action=sepay_test_pay', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order: orderId })
                });
                const payload = await res.json();
                if (!res.ok || !payload.ok) {
                    throw new Error(payload.message || 'Không thể giả lập thanh toán SePay.');
                }
                await this.checkSepayPaymentStatus(orderId, false);
            } catch (err) {
                this.showToast(err.message || 'Lỗi giả lập thanh toán.', 'error');
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = origText;
                }
            }
        },

        stopSepayPaymentPolling() {
            if (this.state.sepayPollTimer) {
                clearInterval(this.state.sepayPollTimer);
                this.state.sepayPollTimer = null;
            }
        },

        stopOrderLivePolling() {
            if (this.state.orderLivePollTimer) {
                clearInterval(this.state.orderLivePollTimer);
                this.state.orderLivePollTimer = null;
            }
        },

        startOrderLivePolling(orderId, target = 'checkout') {
            this.stopOrderLivePolling();
            let ticks = 0;
            this.state.orderLivePollTimer = setInterval(() => {
                ticks += 1;
                const alive = target === 'checkout'
                    ? Boolean(document.getElementById('success-step-screen'))
                    : Boolean(document.getElementById('tracking-live-box'));
                if (ticks > 360 || !alive) {
                    this.stopOrderLivePolling();
                    return;
                }
                this.refreshLiveOrderView(orderId, false, target);
            }, 5000);
        },

        async refreshLiveOrderView(orderId, isManual = false, target = 'checkout') {
            try {
                const res = await fetch(`api.php?action=order_track&q=${encodeURIComponent(orderId)}`);
                const payload = await res.json();
                if (!payload || !payload.ok || !payload.order) return;

                const order = payload.order;
                const changed = this._lastOrderStatus && this._lastOrderStatus !== order.orderStatus;
                if (changed || isManual) {
                    if (changed) {
                        const rejectMsg = order.latestReturn?.status === 'rejected'
                            ? `Yêu cầu đổi trả ${order.latestReturn.returnCode || ''} bị từ chối (${order.latestReturn.rejectReason || ''}) — Đơn hàng vẫn Hoàn tất`
                            : `Cập nhật đơn #${order.id}: ${order.statusLabel || order.orderStatus}`;
                        this.showToast(rejectMsg, order.latestReturn?.status === 'rejected' ? 'error' : 'success');
                    } else if (isManual) {
                        this.showToast(`Trạng thái hiện tại: ${order.statusLabel || order.orderStatus}`, 'info');
                    }
                    if (target === 'checkout' && document.getElementById('checkout-main-content')) {
                        this.renderCheckoutOrderView(order);
                    } else if (target === 'tracking' && document.getElementById('tracking-result-container')) {
                        this.renderTrackingDetails(order, document.getElementById('tracking-result-container'));
                    }
                }
                this._lastOrderStatus = order.orderStatus;
                if (['completed', 'cancelled', 'return_completed'].includes(order.orderStatus)) {
                    this.stopOrderLivePolling();
                }
            } catch (err) {
                if (isManual) {
                    this.showToast('Không thể cập nhật tiến độ lúc này.', 'error');
                }
            }
        },

        async handleCustomerConfirmReceived(orderId, target = 'checkout') {
            if (!confirm(`Xác nhận bạn đã nhận được đầy đủ hàng và hài lòng với đơn #${orderId}? Trạng thái đơn sẽ chuyển sang Hoàn tất.`)) {
                return;
            }
            try {
                const res = await fetch('api.php?action=customer_order_confirm_received', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ orderCode: orderId })
                });
                const payload = await res.json();
                if (!res.ok || !payload.ok || !payload.order) {
                    throw new Error(payload.message || 'Không thể xác nhận đã nhận hàng.');
                }
                this.showToast(payload.message || 'Đã xác nhận nhận hàng thành công!', 'success');
                if (target === 'checkout' && document.getElementById('checkout-main-content')) {
                    this.renderCheckoutOrderView(payload.order);
                } else if (target === 'tracking' && document.getElementById('tracking-result-container')) {
                    this.renderTrackingDetails(payload.order, document.getElementById('tracking-result-container'));
                }
            } catch (err) {
                this.showToast(err.message || 'Không thể xác nhận lúc này.', 'error');
            }
        },

        async handleCustomerCancelOrder(orderId, target = 'checkout') {
            const reason = window.prompt(`Nhập lý do hủy đơn #${orderId}:`, 'Thay đổi nhu cầu trước khi shop xác nhận');
            if (reason === null) return;
            try {
                const res = await fetch('api.php?action=customer_order_cancel', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ orderCode: orderId, reason: reason.trim() || 'Khách hủy đơn trước khi xác nhận' })
                });
                const payload = await res.json();
                if (!res.ok || !payload.ok || !payload.order) {
                    throw new Error(payload.message || 'Không thể hủy đơn hàng.');
                }
                this.showToast(payload.message || 'Đã hủy đơn hàng.', 'info');
                if (target === 'checkout' && document.getElementById('checkout-main-content')) {
                    this.renderCheckoutOrderView(payload.order);
                } else if (target === 'tracking' && document.getElementById('tracking-result-container')) {
                    this.renderTrackingDetails(payload.order, document.getElementById('tracking-result-container'));
                }
            } catch (err) {
                this.showToast(err.message || 'Không thể hủy đơn hàng lúc này.', 'error');
            }
        },

        startSepayPaymentPolling(orderId) {
            this.stopSepayPaymentPolling();
            let ticks = 0;
            this.state.sepayPollTimer = setInterval(() => {
                ticks += 1;
                if (ticks > 300 || !document.getElementById('sepay-live-status')) {
                    this.stopSepayPaymentPolling();
                    return;
                }
                this.checkSepayPaymentStatus(orderId, false);
            }, 3000);
        },

        async checkSepayPaymentStatus(orderId, isManual = false) {
            try {
                const res = await fetch(`api.php?action=payment_status&order=${encodeURIComponent(orderId)}`);
                const data = await res.json();
                if (!data || !data.ok) return;

                const statusEl = document.getElementById('sepay-live-status');
                const cellEl = document.getElementById('success-payment-status-cell');
                const payStepScreen = document.getElementById('payment-step-screen');
                const trackStageBadge = document.getElementById('tracking-payment-stage-badge');

                if (trackStageBadge && data.paymentStageLabel) {
                    trackStageBadge.textContent = data.paymentStageLabel;
                    trackStageBadge.className = 'badge ' + (
                        data.paymentStatus === 'paid'
                            ? 'badge-success'
                            : (data.paymentStage === 'proof_rejected' ? 'badge-danger' : (data.paymentStage === 'sepay_detected' ? 'badge-info' : 'badge-warning'))
                    );
                }

                if (data.paymentStatus === 'paid') {
                    this.stopSepayPaymentPolling();
                    this.showToast(`Admin đã duyệt xác nhận thanh toán đơn #${orderId}`, 'success');
                    if (payStepScreen && document.getElementById('checkout-main-content')) {
                        const trackRes = await fetch(`api.php?action=order_track&q=${encodeURIComponent(orderId)}`);
                        const trackPayload = await trackRes.json();
                        if (trackPayload && trackPayload.ok && trackPayload.order) {
                            this.renderCheckoutOrderView(trackPayload.order);
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                            return;
                        }
                    }
                    if (statusEl) {
                        statusEl.className = 'sepay-status-banner is-paid';
                        statusEl.innerHTML = `<span class="inline-icon-text">${window.ICONS?.checkCircle || ''} Admin đã duyệt xác nhận thanh toán${data.transactionCode ? ' · Mã GD: ' + this.escapeHtml(data.transactionCode) : ''} (${this.escapeHtml(data.statusLabel || 'Đã xác nhận')})</span>`;
                    }
                    if (cellEl) {
                        cellEl.innerHTML = `<strong>${this.escapeHtml(data.paymentMethod)}</strong> (<strong style="color:#10b981">Đã thanh toán</strong>${data.transactionCode ? ' · ' + this.escapeHtml(data.transactionCode) : ''})`;
                    }
                    const billUploadForm = document.querySelector('#sepay-bill-upload-box .sepay-bill-form');
                    if (billUploadForm) billUploadForm.remove();
                } else if (data.orderStatus === 'cancelled') {
                    this.stopSepayPaymentPolling();
                    if (payStepScreen && document.getElementById('checkout-main-content')) {
                        const trackRes = await fetch(`api.php?action=order_track&q=${encodeURIComponent(orderId)}`);
                        const trackPayload = await trackRes.json();
                        if (trackPayload && trackPayload.ok && trackPayload.order) {
                            this.renderCheckoutOrderView(trackPayload.order);
                            return;
                        }
                    }
                    if (statusEl) {
                        statusEl.className = 'sepay-status-banner';
                        statusEl.innerHTML = '<span>Đơn hàng này đã bị hủy.</span>';
                    }
                } else if (data.sepayDetected) {
                    if (payStepScreen && data.paymentStage && data.paymentStage !== this._lastCheckoutStage) {
                        this._lastCheckoutStage = data.paymentStage;
                        const trackRes = await fetch(`api.php?action=order_track&q=${encodeURIComponent(orderId)}`);
                        const trackPayload = await trackRes.json();
                        if (trackPayload && trackPayload.ok && trackPayload.order) {
                            this.renderCheckoutOrderView(trackPayload.order);
                        }
                    } else if (statusEl) {
                        statusEl.className = 'sepay-status-banner is-waiting';
                        const tx = data.sepayDetectedTx || {};
                        const refHtml = tx.referenceCode ? ` · Mã GD: ${this.escapeHtml(tx.referenceCode)}` : '';
                        statusEl.innerHTML = `<span class="inline-icon-text">${window.ICONS?.clock || ''} SePay đã ghi nhận chuyển khoản (+${this.formatMoney(tx.amount || data.total)}${refHtml}) — Đang chờ Admin duyệt xác nhận</span><div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;"><button type="button" class="coupon-pill-btn" onclick="Storefront.checkSepayPaymentStatus('${this.escapeHtml(orderId)}', true)">Kiểm tra SePay</button></div>`;
                    }
                    if (isManual) {
                        this.showToast('SePay đã ghi nhận giao dịch chuyển khoản. Đơn đang chờ Admin kiểm tra & duyệt.', 'info');
                    }
                } else if (isManual) {
                    this.showToast('Chưa ghi nhận chuyển khoản mới từ Admin hoặc SePay. Bạn có thể tải ảnh bill bên dưới để Admin duyệt.', 'info');
                }
            } catch (err) {
                if (isManual) {
                    this.showToast('Không thể kiểm tra trạng thái thanh toán lúc này.', 'error');
                }
            }
        },

        onBillFileChange(input, orderId) {
            const label = document.getElementById(`bill-upload-label-${orderId}`);
            if (!label) return;
            const file = input.files && input.files[0];
            if (file) {
                label.classList.add('has-file');
                label.innerHTML = `
                    <span data-icon="checkCircle" aria-hidden="true">${window.ICONS?.checkCircle || ''}</span>
                    <strong style="font-size:0.85rem;color:var(--text-primary);word-break:break-all;">${this.escapeHtml(file.name)}</strong>
                    <small>${(file.size / 1024).toFixed(0)} KB · Bấm để đổi ảnh khác</small>
                `;
            }
        },

        async submitPaymentProofUpload(e, orderId) {
            if (e) e.preventDefault();
            const form = e?.target;
            if (!form) return;

            const fileInput = form.querySelector('input[type="file"][name="bill_image"]');
            if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                this.showToast('Vui lòng chọn ảnh bill chuyển khoản (JPG, PNG, WEBP)!', 'error');
                return;
            }

            const submitBtn = form.querySelector('button[type="submit"]');
            const origText = submitBtn ? submitBtn.textContent : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Đang tải bill...';
            }

            try {
                const formData = new FormData(form);
                formData.set('order_code', orderId);
                const verifyPhone = document.getElementById('tracking-query-input')?.value.trim() || '';
                if (verifyPhone && /^0[0-9]{9,10}$/.test(verifyPhone.replace(/[^0-9]/g, ''))) {
                    formData.set('verify_phone', verifyPhone.replace(/[^0-9]/g, ''));
                }

                const res = await fetch('api.php?action=payment_proof_upload', {
                    method: 'POST',
                    body: formData
                });
                const payload = await res.json();
                if (!res.ok || !payload.ok || !payload.order) {
                    throw new Error(payload.message || 'Không thể tải bill thanh toán.');
                }

                this._lastCheckoutStage = payload.order.paymentStage || '';
                if (document.getElementById('payment-step-screen') && document.getElementById('checkout-main-content')) {
                    this.renderCheckoutOrderView(payload.order);
                } else {
                    const cardEl = document.getElementById('sepay-payment-card');
                    if (cardEl) {
                        const inlineStyle = cardEl.getAttribute('style') || '';
                        const sepayData = this.buildFallbackSepayData(payload.order);
                        cardEl.outerHTML = this.renderSepayCardHtml(payload.order, sepayData, inlineStyle);
                    }
                    const trackStageBadge = document.getElementById('tracking-payment-stage-badge');
                    if (trackStageBadge && payload.order.paymentStageLabel) {
                        trackStageBadge.textContent = payload.order.paymentStageLabel;
                        trackStageBadge.className = 'badge badge-warning';
                    }
                }
                this.showToast(payload.message || 'Đã tải bill thành công, đang chờ Admin duyệt!', 'success');
            } catch (err) {
                this.showToast(err.message || 'Tải bill thất bại, vui lòng thử lại.', 'error');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = origText;
                }
            }
        },

        async checkCustomerOrderSepay(orderCode, btn) {
            const origText = btn ? btn.textContent : '';
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Đang kiểm tra...';
            }
            try {
                const res = await fetch(`api.php?action=payment_status&order=${encodeURIComponent(orderCode)}`);
                const data = await res.json();
                if (data && data.ok && data.paymentStatus === 'paid') {
                    this.showToast(`Đơn #${orderCode} đã được Admin duyệt thanh toán! Đang tải lại...`, 'success');
                    setTimeout(() => { window.location.href = `auth.php?detail_order=${encodeURIComponent(orderCode)}`; }, 700);
                    return;
                }
                if (data && data.ok && data.sepayDetected) {
                    this.showToast(`SePay đã nhận được tiền cho đơn #${orderCode} — Đang chờ Admin duyệt xác nhận!`, 'info');
                    setTimeout(() => { window.location.href = `auth.php?detail_order=${encodeURIComponent(orderCode)}`; }, 900);
                    return;
                }
                this.showToast('Chưa nhận được chuyển khoản trên SePay. Bạn có thể tải ảnh bill lên để Admin đối soát!', 'info');
            } catch (err) {
                this.showToast('Lỗi kết nối kiểm tra thanh toán.', 'error');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = origText;
                }
            }
        },

        copyToClipboard(text, msg) {
            navigator.clipboard.writeText(text).then(() => {
                this.showToast(msg || 'Đã sao chép vào bộ nhớ tạm!', 'success');
            }).catch(() => {
                this.showToast('Đã sao chép: ' + text, 'info');
            });
        },

        // ======================================================================
        // TRANG THÀNH VIÊN & XÁC THỰC (AUTHENTICATION & PROFILE DASHBOARD)
        // ======================================================================
        initAuthPage() {
            const container = document.getElementById('auth-main-container');
            if (!container) return;
            if (container.dataset.ssr === '1') {
                return;
            }
            if (!window.StoreModel) return;

            const currentUser = window.StoreModel.getCurrentUser();
            if (currentUser) {
                this.renderCustomerDashboard(currentUser);
            } else {
                this.renderAuthForms('login');
            }
        },
        renderAuthForms(activeTab = 'login') {
            const container = document.getElementById('auth-main-container');
            if (!container) return;

            const currentBreadcrumb = document.getElementById('auth-breadcrumb-current');
            if (currentBreadcrumb) currentBreadcrumb.textContent = 'Đăng nhập / Đăng ký';

            container.innerHTML = `
                <div class="auth-box-wrapper">
                    <div class="auth-card">
                        <div class="auth-card-header">
                            <div class="auth-brand-monogram">V</div>
                            <h1 class="auth-main-title">VAST MEMBERSHIP</h1>
                            <p class="auth-sub-title">Đặc quyền tích điểm & ưu đãi thành viên thương hiệu</p>
                        </div>

                        <!-- Tab Switcher -->
                        <div class="auth-tabs-nav">
                            <button type="button" class="auth-tab-btn ${activeTab === 'login' ? 'active' : ''}" 
                                    id="tab-btn-login" onclick="Storefront.switchAuthTab('login')">
                                Đăng Nhập
                            </button>
                            <button type="button" class="auth-tab-btn ${activeTab === 'register' ? 'active' : ''}" 
                                    id="tab-btn-register" onclick="Storefront.switchAuthTab('register')">
                                Đăng Ký Tài Khoản
                            </button>
                        </div>

                        <div class="auth-form-body">
                            <!-- TAB PANE 1: ĐĂNG NHẬP -->
                            <div class="auth-form-pane ${activeTab === 'login' ? 'active' : ''}" id="auth-pane-login">
                                <form onsubmit="Storefront.handleLoginSubmit(event)">
                                    <div class="auth-input-group">
                                        <label class="auth-label">Email hoặc Số điện thoại <span style="color:var(--store-red)">*</span></label>
                                        <div class="auth-input-wrap">
                                            <input type="text" id="login-identifier" class="auth-input" 
                                                   placeholder="Nhập email hoặc số điện thoại..." required>
                                        </div>
                                    </div>

                                    <div class="auth-input-group">
                                        <label class="auth-label">Mật khẩu <span style="color:var(--store-red)">*</span></label>
                                        <div class="auth-input-wrap">
                                            <input type="password" id="login-password" class="auth-input" 
                                                   placeholder="Nhập mật khẩu..." required>
                                            <button type="button" class="btn-toggle-eye" onclick="Storefront.togglePasswordVisibility('login-password', this)">
                                                <span data-icon="eye"></span>
                                            </button>
                                        </div>
                                    </div>

                                    <button type="submit" class="btn-auth-submit">
                                        <span>Đăng Nhập Ngay</span>
                                        <span data-icon="arrowRight"></span>
                                    </button>
                                </form>
                            </div>

                            <!-- TAB PANE 2: ĐĂNG KÝ -->
                            <div class="auth-form-pane ${activeTab === 'register' ? 'active' : ''}" id="auth-pane-register">
                                <form onsubmit="Storefront.handleRegisterSubmit(event)">
                                    <div class="membership-incentive-box">
                                        <span style="color:var(--store-gold);display:inline-flex;flex-shrink:0;" aria-hidden="true">${window.ICONS?.coupons || ''}</span>
                                        <div>
                                            <strong>Ưu đãi thành viên mới</strong><br>
                                            Nhập mã <strong>VASTWELCOME</strong> giảm 100.000₫ cho đơn đầu tiên từ 1.000.000₫
                                        </div>
                                    </div>

                                    <div class="auth-input-group">
                                        <label class="auth-label">Họ và tên của bạn <span style="color:var(--store-red)">*</span></label>
                                        <div class="auth-input-wrap">
                                            <input type="text" id="reg-name" class="auth-input" 
                                                   placeholder="Ví dụ: Lê Hoàng Nam" required>
                                        </div>
                                    </div>

                                    <div class="auth-input-group">
                                        <label class="auth-label">Số điện thoại <span style="color:var(--store-red)">*</span></label>
                                        <div class="auth-input-wrap">
                                            <input type="tel" id="reg-phone" class="auth-input" 
                                                   placeholder="Ví dụ: 0912 345 678" required>
                                        </div>
                                    </div>

                                    <div class="auth-input-group">
                                        <label class="auth-label">Địa chỉ Email <span style="color:var(--store-red)">*</span></label>
                                        <div class="auth-input-wrap">
                                            <input type="email" id="reg-email" class="auth-input" 
                                                   placeholder="email@example.com" required>
                                        </div>
                                    </div>

                                    <div class="auth-input-group">
                                        <label class="auth-label">Mật khẩu (tối thiểu 8 ký tự) <span style="color:var(--store-red)">*</span></label>
                                        <div class="auth-input-wrap">
                                            <input type="password" id="reg-password" class="auth-input" 
                                                   placeholder="Tạo mật khẩu an toàn..." required minlength="8" maxlength="72" autocomplete="new-password">
                                            <button type="button" class="btn-toggle-eye" onclick="Storefront.togglePasswordVisibility('reg-password', this)">
                                                <span data-icon="eye"></span>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="auth-input-group">
                                        <label class="auth-label">Nhập lại mật khẩu <span style="color:var(--store-red)">*</span></label>
                                        <div class="auth-input-wrap">
                                            <input type="password" id="reg-confirm-password" class="auth-input" 
                                                   placeholder="Xác nhận lại mật khẩu..." required minlength="8" maxlength="72" autocomplete="new-password">
                                            <button type="button" class="btn-toggle-eye" onclick="Storefront.togglePasswordVisibility('reg-confirm-password', this)">
                                                <span data-icon="eye"></span>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="auth-input-group" style="margin-bottom:24px;">
                                        <label style="display:flex; align-items:flex-start; gap:8px; font-size:0.8rem; color:var(--text-secondary); cursor:pointer;">
                                            <input type="checkbox" id="reg-terms" style="margin-top:2px; accent-color:var(--store-gold); cursor:pointer;" required>
                                            <span>Tôi đồng ý với <a href="about.php" target="_blank" style="color:var(--store-gold); font-weight:600;">Điều khoản thành viên</a> & <a href="about.php" target="_blank" style="color:var(--store-gold); font-weight:600;">Chính sách bảo mật</a> của VAST STUDIO.</span>
                                        </label>
                                    </div>

                                    <button type="submit" class="btn-auth-submit">
                                        <span>Tạo tài khoản thành viên</span>
                                        <span data-icon="arrowRight"></span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            if (window.ICONS) {
                container.querySelectorAll('[data-icon]').forEach(el => {
                    const iconName = el.getAttribute('data-icon');
                    if (window.ICONS[iconName]) el.innerHTML = window.ICONS[iconName];
                });
            }
        },

        switchAuthTab(tab) {
            const btnLogin = document.getElementById('tab-btn-login');
            const btnReg = document.getElementById('tab-btn-register');
            const paneLogin = document.getElementById('auth-pane-login');
            const paneReg = document.getElementById('auth-pane-register');

            if (tab === 'login') {
                btnLogin?.classList.add('active');
                btnReg?.classList.remove('active');
                paneLogin?.classList.add('active');
                paneReg?.classList.remove('active');
            } else {
                btnReg?.classList.add('active');
                btnLogin?.classList.remove('active');
                paneReg?.classList.add('active');
                paneLogin?.classList.remove('active');
            }
        },

        togglePasswordVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            if (btn) {
                btn.style.color = isPassword ? 'var(--store-gold)' : 'var(--text-muted)';
            }
        },

        async handleLoginSubmit(e) {
            if (e) e.preventDefault();
            if (!window.StoreModel) return;

            const identifier = document.getElementById('login-identifier')?.value.trim();
            const password = document.getElementById('login-password')?.value;

            if (!identifier || !password) {
                this.showToast('Vui lòng nhập đầy đủ thông tin đăng nhập!', 'error');
                return;
            }

            try {
                const res = await window.StoreModel.loginCustomer(identifier, password);
                if (res.success) {
                    this.showToast('Đăng nhập thành công. Chào mừng bạn quay trở lại!', 'success');

                    const params = new URLSearchParams(window.location.search);
                    const redirect = params.get('redirect');
                    if (redirect) {
                        const destination = new URL(redirect, window.location.href);
                        if (destination.origin === window.location.origin) {
                            window.location.href = destination.href;
                            return;
                        }
                    }

                    this.renderCustomerDashboard(res.user);
                } else {
                    this.showToast(res.message || 'Đăng nhập thất bại.', 'error');
                }
            } catch (error) {
                console.error('Customer login failed:', error);
                this.showToast('Không thể kết nối dịch vụ tài khoản. Vui lòng thử lại.', 'error');
            }
        },

        async handleRegisterSubmit(e) {
            if (e) e.preventDefault();
            if (!window.StoreModel) return;
            // Prevent duplicate submission
            if (this._registerInFlight) return;
            this._registerInFlight = true;

            const name = document.getElementById('reg-name')?.value.trim();
            const phone = document.getElementById('reg-phone')?.value.trim();
            const email = document.getElementById('reg-email')?.value.trim();
            const password = document.getElementById('reg-password')?.value;
            const confirmPassword = document.getElementById('reg-confirm-password')?.value;

            if (!name || !phone || !email || !password || !confirmPassword) {
                this.showToast('Vui lòng điền đầy đủ các thông tin bắt buộc!', 'error');
                this._registerInFlight = false;
                return;
            }

            const cleanPhone = phone.replace(/[\s.-]/g, '');
            if (!/^(0[3|5|7|8|9])[0-9]{8}$/.test(cleanPhone)) {
                this.showToast('Số điện thoại không hợp lệ (cần 10 chữ số)!', 'error');
                this._registerInFlight = false;
                return;
            }

            if (password.length < 6 || password.length > 72) {
                this.showToast('Mật khẩu phải chứa từ 6 đến 72 ký tự!', 'error');
                this._registerInFlight = false;
                return;
            }

            if (password !== confirmPassword) {
                this.showToast('Mật khẩu xác nhận không khớp. Vui lòng kiểm tra lại!', 'error');
                this._registerInFlight = false;
                return;
            }

            try {
                const res = await window.StoreModel.registerCustomer({
                    name, phone: cleanPhone, email, password, password_confirm: confirmPassword
                });
                if (res.success) {
                    this.showToast('Đăng ký thành công. Chào mừng thành viên mới!', 'success');
                    const params = new URLSearchParams(window.location.search);
                    const redirect = params.get('redirect');
                    if (redirect) {
                        const destination = new URL(redirect, window.location.href);
                        if (destination.origin === window.location.origin) {
                            window.location.href = destination.href;
                            return;
                        }
                    }
                    this.renderCustomerDashboard(res.user);
                } else {
                    this.showToast(res.message || 'Đăng ký thất bại.', 'error');
                }
            } catch (error) {
                console.error('Customer registration failed:', error);
                this.showToast('Không thể kết nối dịch vụ tài khoản. Vui lòng thử lại.', 'error');
            } finally {
                this._registerInFlight = false;
            }
        },

        async handleLogout() {
            if (!confirm('Bạn có chắc chắn muốn đăng xuất khỏi tài khoản không?')) return;
            if (window.StoreModel) {
                try {
                    const res = await window.StoreModel.logoutCustomer();
                    if (res.success) {
                        this.showToast('Đã đăng xuất tài khoản thành công', 'info');
                        this.renderAuthForms('login');
                    } else {
                        this.showToast(res.message || 'Đăng xuất thất bại.', 'error');
                    }
                } catch (error) {
                    console.error('Customer logout failed:', error);
                    this.showToast('Không thể kết nối dịch vụ tài khoản. Vui lòng thử lại.', 'error');
                }
            }
        },

        renderCustomerDashboard(user) {
            const container = document.getElementById('auth-main-container');
            if (!container) return;

            const currentBreadcrumb = document.getElementById('auth-breadcrumb-current');
            if (currentBreadcrumb) currentBreadcrumb.textContent = `Tài khoản (${user.name})`;

            // Fetch user orders matching phone or email
            const allOrders = window.StoreModel ? window.StoreModel.getOrders() : [];
            const cleanPhone = (user.phone || '').replace(/\s+/g, '');
            const cleanEmail = (user.email || '').toLowerCase().trim();

            const userOrders = allOrders.filter(o => 
                (cleanPhone && (o.customerPhone || '').replace(/\s+/g, '').includes(cleanPhone)) ||
                (cleanEmail && (o.customerEmail || '').toLowerCase().trim() === cleanEmail)
            );

            const initial = (user.name || 'U').trim().charAt(0).toUpperCase();
            const totalOrders = userOrders.length || user.ordersCount || 0;
            const totalSpent = userOrders.reduce((sum, o) => sum + (o.total || 0), 0) || user.totalSpent || 0;
            const safeName = this.escapeHtml(user.name);
            const safeEmail = this.escapeHtml(user.email || 'Chưa cập nhật email');
            const safePhone = this.escapeHtml(user.phone || '');
            const safeTier = this.escapeHtml(user.tier || 'Thành viên Standard');
            const safeInitial = this.escapeHtml(initial);

            container.innerHTML = `
                <div class="profile-dashboard-layout">
                    <!-- LEFT SIDEBAR: USER INFO -->
                    <div class="profile-card-base profile-user-card">
                        <div class="profile-avatar-circle">${safeInitial}</div>
                        <h2 class="profile-user-name">${safeName}</h2>
                        <div class="profile-user-meta">
                            <div>${safeEmail}</div>
                            <div>${safePhone}</div>
                        </div>
                        <div class="profile-tier-badge">
                            <span>⭐</span> ${safeTier}
                        </div>

                        <div class="profile-stats-grid">
                            <div class="profile-stat-item">
                                <div class="profile-stat-val">${totalOrders}</div>
                                <div class="profile-stat-lbl">Đơn hàng đã đặt</div>
                            </div>
                            <div class="profile-stat-item">
                                <div class="profile-stat-val" style="color:var(--store-gold);">${this.formatMoney(totalSpent)}</div>
                                <div class="profile-stat-lbl">Tổng chi tiêu</div>
                            </div>
                        </div>

                        <button type="button" class="btn-profile-logout" onclick="Storefront.handleLogout()">
                            <span data-icon="xCircle"></span> Đăng Xuất Tài Khoản
                        </button>
                    </div>

                    <!-- RIGHT MAIN CONTENT: ORDERS & SETTINGS -->
                    <div class="profile-content-area">
                        <!-- SECTION 1: RECENT ORDERS -->
                        <div class="profile-card-base profile-section-card">
                            <div class="profile-section-title">
                                <span>Đơn Hàng Gần Đây Của Bạn (${userOrders.length})</span>
                                <a href="order-tracking.php" style="font-size:0.8rem; color:var(--store-gold); text-decoration:none; font-weight:600;">
                                    Tra cứu chi tiết →
                                </a>
                            </div>

                            ${userOrders.length === 0 ? `
                                <div style="text-align:center; padding:32px 16px; color:var(--text-muted);">
                                    <div style="width:40px;height:40px;margin:0 auto 10px;border-radius:8px;border:1px solid var(--border-color);background:var(--bg-subtle);display:flex;align-items:center;justify-content:center;color:var(--text-secondary);">${window.ICONS?.package || ''}</div>
                                    <h4 style="margin:0 0 6px; color:var(--text-primary); font-family:var(--store-font-heading); font-weight:500;">Chưa có đơn hàng nào</h4>
                                    <p style="font-size:0.85rem; margin:0 0 16px;">Khám phá bộ sưu tập streetwear mới nhất và đặt hàng ngay.</p>
                                    <a href="products.php" class="btn-hero-primary" style="display:inline-block; padding:10px 22px; font-size:0.85rem; text-decoration:none;">
                                        Mua sắm ngay
                                    </a>
                                </div>
                            ` : `
                                <div class="profile-orders-list">
                                    ${userOrders.map(order => {
                                        let statusBadge = '<span class="status-badge status-pending">Chờ xử lý</span>';
                                        if (order.orderStatus === 'processing') statusBadge = '<span class="status-badge status-processing">Đang đóng gói</span>';
                                        else if (order.orderStatus === 'shipping') statusBadge = '<span class="status-badge status-shipping">Đang giao hàng</span>';
                                        else if (order.orderStatus === 'completed') statusBadge = '<span class="status-badge status-completed">Đã giao thành công</span>';
                                        else if (order.orderStatus === 'cancelled') statusBadge = '<span class="status-badge status-cancelled">Đã hủy</span>';

                                        const itemsSummary = (order.items || []).map(i => `${this.escapeHtml(i.name)} (x${this.escapeHtml(i.quantity)})`).join(', ');
                                        const orderId = this.escapeHtml(order.id);
                                        const orderDate = this.escapeHtml(order.createdAt || '');

                                        return `
                                            <div class="profile-order-card">
                                                <div class="profile-order-top">
                                                    <div>
                                                        <span class="profile-order-id">${orderId}</span>
                                                        <span style="font-size:0.75rem; color:var(--text-muted); margin-left:8px;">${orderDate}</span>
                                                    </div>
                                                    <div>${statusBadge}</div>
                                                </div>
                                                <div class="profile-order-items-snippet">
                                                    <strong>Sản phẩm:</strong> ${itemsSummary || 'Chi tiết đơn hàng'}
                                                </div>
                                                <div class="profile-order-footer">
                                                    <div>
                                                        <span style="color:var(--text-muted);">Tổng tiền:</span>
                                                        <strong style="font-family:var(--store-font-heading); color:var(--store-gold); font-size:1.05rem; margin-left:4px;">
                                                            ${this.formatMoney(order.total)}
                                                        </strong>
                                                    </div>
                                                    <a href="order-tracking.php?order=${encodeURIComponent(order.id)}" class="btn-card-addcart" style="text-decoration:none; padding:6px 14px; font-size:0.8rem;">
                                                        Theo dõi đơn
                                                    </a>
                                                </div>
                                            </div>
                                        `;
                                    }).join('')}
                                </div>
                            `}
                        </div>

                        <!-- SECTION 2: MEMBER VOUCHERS -->
                        <div class="profile-card-base profile-section-card">
                            <div class="profile-section-title">
                                <span>Kho Voucher Ưu Đãi Của Bạn</span>
                                <span class="method-badge-rec">Đặc Quyền VIP</span>
                            </div>

                            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:14px;">
                                <div style="background:var(--bg-subtle); border:1px dashed var(--store-gold); border-radius:var(--radius-md); padding:14px; display:flex; justify-content:space-between; align-items:center;">
                                    <div>
                                        <strong style="font-family:monospace; color:var(--store-gold); font-size:1.05rem;">VASTWELCOME</strong>
                                        <div style="font-size:0.78rem; color:var(--text-secondary); margin-top:2px;">Giảm 100K cho đơn từ 500K</div>
                                    </div>
                                    <button type="button" class="coupon-pill-btn" onclick="Storefront.copyToClipboard('VASTWELCOME', 'Đã sao chép mã giảm giá!')">
                                        Sao chép
                                    </button>
                                </div>

                                <div style="background:var(--bg-subtle); border:1px dashed var(--store-emerald); border-radius:var(--radius-md); padding:14px; display:flex; justify-content:space-between; align-items:center;">
                                    <div>
                                        <strong style="font-family:monospace; color:var(--store-emerald); font-size:1.05rem;">FREESHIP</strong>
                                        <div style="font-size:0.78rem; color:var(--text-secondary); margin-top:2px;">Miễn phí ship toàn quốc</div>
                                    </div>
                                    <button type="button" class="coupon-pill-btn" onclick="Storefront.copyToClipboard('FREESHIP', 'Đã sao chép mã giảm giá!')">
                                        Sao chép
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- SECTION 3: EDIT PROFILE -->
                        <div class="profile-card-base profile-section-card">
                            <div class="profile-section-title">
                                <span>Cập Nhật Thông Tin Cá Nhân</span>
                            </div>

                            <form onsubmit="Storefront.handleProfileUpdate(event)">
                                <div class="checkout-form-grid">
                                    <div>
                                        <label class="checkout-label">Họ và tên</label>
                                        <input type="text" id="prof-name" class="checkout-input" value="${safeName}" required>
                                    </div>
                                    <div>
                                        <label class="checkout-label">Số điện thoại</label>
                                        <input type="tel" id="prof-phone" class="checkout-input" value="${safePhone}" required>
                                    </div>
                                    <div>
                                        <label class="checkout-label">Email</label>
                                        <input type="email" id="prof-email" class="checkout-input" value="${this.escapeHtml(user.email || '')}" required>
                                    </div>
                                    <div>
                                        <label class="checkout-label">Tỉnh / Thành phố sinh sống</label>
                                        <input type="text" id="prof-city" class="checkout-input" value="${this.escapeHtml(user.city || 'Hà Nội')}">
                                    </div>
                                </div>

                                <div style="margin-top:18px; text-align:right;">
                                    <button type="submit" class="btn-hero-primary" style="padding:12px 24px; font-size:0.88rem;">
                                        Lưu Thay Đổi
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            `;

            if (window.ICONS) {
                container.querySelectorAll('[data-icon]').forEach(el => {
                    const iconName = el.getAttribute('data-icon');
                    if (window.ICONS[iconName]) el.innerHTML = window.ICONS[iconName];
                });
            }
        },

        handleProfileUpdate(e) {
            if (e) e.preventDefault();
            if (!window.StoreModel) return;

            const currentUser = window.StoreModel.getCurrentUser();
            if (!currentUser) return;

            const name = document.getElementById('prof-name')?.value.trim();
            const phone = document.getElementById('prof-phone')?.value.trim();
            const email = document.getElementById('prof-email')?.value.trim();
            const city = document.getElementById('prof-city')?.value.trim();

            if (!name || !phone || !email) {
                this.showToast('Vui lòng không để trống thông tin cá nhân!', 'error');
                return;
            }

            const res = window.StoreModel.updateCustomerProfile(currentUser.id, {
                name, phone, email, city
            });

            if (res.success) {
                this.showToast('Cập nhật thông tin tài khoản thành công!', 'success');
                this.renderCustomerDashboard(res.user);
            } else {
                this.showToast(res.message, 'error');
            }
        },

        // ======================================================================
        // WISHLIST DRAWER LOGIC
        // ======================================================================
        openWishlist() {
            this.renderWishlistDrawer();
            document.getElementById('wishlist-drawer-overlay')?.classList.add('active');
            document.getElementById('wishlist-drawer')?.classList.add('active');
            document.body.style.overflow = 'hidden';
        },

        closeWishlist() {
            document.getElementById('wishlist-drawer-overlay')?.classList.remove('active');
            document.getElementById('wishlist-drawer')?.classList.remove('active');
            document.body.style.overflow = '';
        },

        renderWishlistDrawer() {
            if (!window.StoreModel) return;
            const container = document.getElementById('wishlist-items-container');
            if (!container) return;

            const wishlistIds = window.StoreModel.getWishlist();
            const allProducts = window.StoreModel.getProducts();
            const wishlistProducts = allProducts.filter(p => wishlistIds.includes(p.id));

            if (wishlistProducts.length === 0) {
                container.innerHTML = `
                    <div style="text-align:center; padding: 40px 10px; color:var(--text-muted);">
                        <div style="margin-bottom:12px; color:var(--text-muted);">${window.ICONS?.heart || ''}</div>
                        <h4 style="margin:0 0 6px; color:var(--text-primary); font-family:var(--store-font-heading);">Danh sách yêu thích trống</h4>
                        <p style="font-size:0.85rem; margin:0 0 16px;">Nhấn biểu tượng trái tim để lưu các thiết kế bạn quan tâm.</p>
                        <a href="products.php" class="btn-hero-primary" style="padding:10px 18px; font-size:0.82rem; text-decoration:none;" onclick="Storefront.closeWishlist()">
                            Khám phá sản phẩm
                        </a>
                    </div>
                `;
            } else {
                container.innerHTML = wishlistProducts.map(item => `
                    <div class="wishlist-item">
                        <a href="product-detail.php?id=${item.id}">
                            <img src="${item.image}" alt="${item.name}" style="width:68px; height:84px; object-fit:cover; border-radius:var(--radius-sm);"
                                 onerror="this.onerror=null; this.src='${item.fallbackImage || ''}'">
                        </a>
                        <div style="flex:1; display:flex; flex-direction:column; gap:4px;">
                            <a href="product-detail.php?id=${item.id}" style="text-decoration:none; color:var(--text-primary); font-size:0.88rem; font-weight:700; line-height:1.3;">
                                ${item.name}
                            </a>
                            <span style="font-family:var(--store-font-heading); font-size:0.95rem; font-weight:600; font-variant-numeric:tabular-nums;">${this.formatMoney(item.price)}</span>
                            
                            <div style="display:flex; gap:8px; margin-top:4px;">
                                ${(Number(item.stock) || 0) <= 0
                                    ? `<button class="btn-card-addcart" style="padding:6px 12px; font-size:0.75rem;" disabled>Hết hàng</button>`
                                    : (this.isCustomerLoggedIn()
                                        ? `<button class="btn-card-addcart" style="padding:6px 12px; font-size:0.75rem;" onclick="Storefront.quickAddToCart('${item.id}'); Storefront.closeWishlist();">Thêm giỏ</button>`
                                        : `<a class="btn-card-addcart" href="${this.customerLoginUrl()}" style="padding:6px 12px;font-size:0.75rem;text-decoration:none">Đăng nhập để mua</a>`)}
                                <button class="cart-item-delete" onclick="Storefront.toggleWishlist('${item.id}'); Storefront.renderWishlistDrawer();" title="Xóa khỏi yêu thích">
                                    Xóa
                                </button>
                            </div>
                        </div>
                    </div>
                `).join('');
            }
        },

        // ======================================================================
        // CART DRAWER & CHECKOUT
        // ======================================================================
        openCart() {
            this.renderCartDrawer();
            document.getElementById('cart-drawer-overlay')?.classList.add('active');
            document.getElementById('cart-drawer')?.classList.add('active');
            document.body.style.overflow = 'hidden';
        },

        closeCart() {
            document.getElementById('cart-drawer-overlay')?.classList.remove('active');
            document.getElementById('cart-drawer')?.classList.remove('active');
            document.body.style.overflow = '';
        },

        quickAddToCart(productId) {
            if (!this.requireCustomerLogin()) return;
            this.openQuickView(productId);
            this.showToast('Vui lòng chọn màu sắc và kích thước trước khi thêm vào giỏ hàng', 'info');
        },

        renderCartDrawer() {
            if (!window.StoreModel) return;

            const cart = window.StoreModel.getCart();
            const container = document.getElementById('cart-items-container');
            const subtotal = window.StoreModel.getCartSubtotal();
            const cartSettings = window.StoreModel.getSettings() || {};
            const freeShipThreshold = Number(cartSettings.freeShippingThreshold ?? 500000);
            const stdShipFee = Number(cartSettings.defaultShippingFee ?? 30000);

            const meterText = document.getElementById('shipping-meter-text');
            const meterFill = document.getElementById('shipping-meter-fill');
            if (meterText && meterFill) {
                if (subtotal >= freeShipThreshold) {
                    meterText.innerHTML = `Đơn hàng đã đủ điều kiện <strong>miễn phí vận chuyển</strong>`;
                    meterFill.style.width = '100%';
                    meterFill.style.backgroundColor = 'var(--store-emerald)';
                } else {
                    const diff = freeShipThreshold - subtotal;
                    const percent = Math.min(100, Math.round((subtotal / freeShipThreshold) * 100));
                    meterText.innerHTML = `Mua thêm <strong>${this.formatMoney(diff)}</strong> để được <strong>miễn phí giao hàng</strong>`;
                    meterFill.style.width = `${percent}%`;
                }
            }

            if (container) {
                if (cart.length === 0) {
                    container.innerHTML = `
                        <div style="text-align:center; padding: 40px 10px; color:var(--text-muted);">
                            <div style="width:44px;height:44px;margin:0 auto 12px;border-radius:10px;border:1px solid var(--border-color);background:var(--bg-subtle);display:flex;align-items:center;justify-content:center;color:var(--text-secondary);">${window.ICONS?.shoppingBag || ''}</div>
                            <h4 style="margin:0 0 6px; color:var(--text-primary); font-family:var(--store-font-heading); font-weight:500;">Giỏ hàng trống</h4>
                            <p style="font-size:0.85rem; margin:0 0 16px;">Chọn sản phẩm từ danh mục để bắt đầu đặt hàng.</p>
                            <a href="products.php" class="btn-hero-primary" style="padding:10px 18px; font-size:0.82rem; text-decoration:none;" onclick="Storefront.closeCart()">
                                Mua sắm ngay
                            </a>
                        </div>
                    `;
                } else {
                    container.innerHTML = cart.map((item, idx) => `
                        <div class="cart-item">
                            <img src="${item.image}" alt="${item.name}" class="cart-item-img"
                                 onerror="this.onerror=null; this.src='${item.fallbackImage || ''}'">
                            
                            <div class="cart-item-details">
                                <h5 class="cart-item-name">${item.name}</h5>
                                <span class="cart-item-variant">Size: <strong>${item.size}</strong> | Màu: <strong>${item.color}</strong></span>
                                <span class="cart-item-price">${this.formatMoney(item.price)}</span>

                                <div class="cart-item-actions">
                                    <div class="qty-control">
                                        <button class="qty-btn" onclick="Storefront.updateCartQty(${idx}, ${item.quantity - 1})">-</button>
                                        <span class="qty-value">${item.quantity}</span>
                                        <button class="qty-btn" onclick="Storefront.updateCartQty(${idx}, ${item.quantity + 1})">+</button>
                                    </div>
                                    <button class="cart-item-delete" onclick="Storefront.removeCartItem(${idx})" title="Xóa khỏi giỏ">
                                        ${window.ICONS?.trash || '✕'}
                                    </button>
                                </div>
                            </div>
                        </div>
                    `).join('');
                }
            }

            const rawShippingFee = (subtotal >= freeShipThreshold || subtotal === 0) ? 0 : stdShipFee;
            let discountAmount = 0;
            let shippingDiscount = 0;
            if (this.state.appliedCoupon) {
                const valResult = window.StoreModel.evaluateCouponObject(this.state.appliedCoupon, subtotal, rawShippingFee);
                if (valResult.valid) {
                    discountAmount = valResult.discount;
                    shippingDiscount = valResult.shippingDiscount || 0;
                } else {
                    this.state.appliedCoupon = null;
                }
            }

            const shippingFee = Math.max(0, rawShippingFee - shippingDiscount);
            const grandTotal = Math.max(0, subtotal - discountAmount + shippingFee);

            const cartCouponSuggestionsEl = document.getElementById('cart-coupon-suggestions');
            if (cartCouponSuggestionsEl) {
                const activeList = this.getActiveCouponsForDisplay().slice(0, 4);
                cartCouponSuggestionsEl.innerHTML = activeList.map(c =>
                    `<button type="button" class="coupon-pill-btn" style="font-size:0.72rem;padding:4px 8px;" title="${this.escapeHtml(c.description || '')}" onclick="Storefront.applyCartSuggestedCoupon('${this.escapeHtml(c.code)}')">${this.escapeHtml(c.code)} · ${this.escapeHtml(this.formatCouponBenefit(c))}</button>`
                ).join('');
            }
            const cartBadgeEl = document.getElementById('cart-active-coupon-badge');
            if (cartBadgeEl) {
                if (this.state.appliedCoupon) {
                    const saved = discountAmount + shippingDiscount;
                    cartBadgeEl.innerHTML = `
                        <div class="coupon-active-badge" style="margin-top:8px;font-size:0.78rem;">
                            <span>Đang dùng <strong>${this.escapeHtml(this.state.appliedCoupon.code)}</strong>${saved > 0 ? ` (-${this.formatMoney(saved)})` : ''}</span>
                            <button type="button" class="coupon-remove-btn" onclick="Storefront.removeCheckoutCoupon()">Gỡ</button>
                        </div>
                    `;
                } else {
                    cartBadgeEl.innerHTML = '';
                }
            }

            const subtotalEl = document.getElementById('cart-summary-subtotal');
            const discountEl = document.getElementById('cart-summary-discount');
            const discountRow = document.getElementById('cart-discount-row');
            const shippingEl = document.getElementById('cart-summary-shipping');
            const shipDiscRow = document.getElementById('cart-ship-discount-row');
            const shipDiscEl = document.getElementById('cart-summary-ship-discount');
            const grandTotalEl = document.getElementById('cart-summary-total');

            if (subtotalEl) subtotalEl.textContent = this.formatMoney(subtotal);
            if (discountRow) {
                discountRow.style.display = discountAmount > 0 ? 'flex' : 'none';
                if (discountEl) discountEl.textContent = `-${this.formatMoney(discountAmount)}`;
            }
            if (shippingEl) {
                if (shippingDiscount > 0) {
                    shippingEl.innerHTML = `<s style="opacity:.55;margin-right:5px;">${this.formatMoney(rawShippingFee)}</s>${shippingFee === 0 ? '<strong style="color:var(--store-emerald)">Miễn phí</strong>' : this.formatMoney(shippingFee)}`;
                } else {
                    shippingEl.textContent = shippingFee === 0 ? 'Miễn phí' : this.formatMoney(shippingFee);
                }
            }
            if (shipDiscRow) {
                shipDiscRow.style.display = shippingDiscount > 0 ? 'flex' : 'none';
                if (shipDiscEl) shipDiscEl.textContent = `-${this.formatMoney(shippingDiscount)}`;
            }
            if (grandTotalEl) grandTotalEl.textContent = this.formatMoney(grandTotal);

            const checkoutBtn = document.getElementById('btn-cart-checkout');
            if (checkoutBtn) {
                checkoutBtn.disabled = cart.length === 0;
                checkoutBtn.style.opacity = cart.length === 0 ? '0.5' : '1';
                checkoutBtn.style.pointerEvents = cart.length === 0 ? 'none' : 'auto';
            }
        },

        updateCartQty(index, newQty) {
            if (window.StoreModel) {
                window.StoreModel.updateCartQuantity(index, newQty);
            }
        },

        removeCartItem(index) {
            if (window.StoreModel) {
                window.StoreModel.removeFromCart(index);
                this.showToast('Đã xóa sản phẩm khỏi giỏ', 'info');
            }
        },

        applyCouponCode() {
            const input = document.getElementById('cart-coupon-input');
            if (!input || !window.StoreModel) return;
            const code = input.value.trim();
            this.applyCouponByCode(code, () => this.renderCartDrawer());
        },

        applyCartSuggestedCoupon(code) {
            const input = document.getElementById('cart-coupon-input');
            if (input) input.value = code;
            this.applyCouponByCode(code, () => this.renderCartDrawer());
        },

        // --- CHECKOUT MODAL LOGIC ---
        openCheckoutModal() {
            if (!this.requireCustomerLogin()) return;
            if (!window.StoreModel || window.StoreModel.getCartCount() === 0) {
                this.showToast('Giỏ hàng của bạn đang trống!', 'error');
                return;
            }

            this.closeCart();
            window.location.href = 'checkout.php';
        },

        closeCheckoutModal() {
            const overlay = document.getElementById('checkout-modal-overlay');
            if (overlay) {
                overlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        },

        submitOrderForm(e) {
            if (e) e.preventDefault();
            if (!this.requireCustomerLogin()) return;
            if (!window.StoreModel) return;

            const name = document.getElementById('checkout-name')?.value.trim();
            const phone = document.getElementById('checkout-phone')?.value.trim();
            const email = document.getElementById('checkout-email')?.value.trim();
            const address = document.getElementById('checkout-address')?.value.trim();
            const note = document.getElementById('checkout-note')?.value.trim();
            const paymentMethod = document.querySelector('input[name="paymentMethod"]:checked')?.value || 'COD';

            if (!name || !phone || !address) {
                this.showToast('Vui lòng điền đầy đủ Tên, Số điện thoại và Địa chỉ nhận hàng!', 'error');
                return;
            }

            const cart = window.StoreModel.getCart();
            const subtotal = window.StoreModel.getCartSubtotal();
            const modalSettings = window.StoreModel.getSettings() || {};
            const freeShipThreshold = Number(modalSettings.freeShippingThreshold ?? 500000);
            const stdShipFee = Number(modalSettings.defaultShippingFee ?? 30000);
            const shippingFee = (subtotal >= freeShipThreshold || subtotal === 0) ? 0 : stdShipFee;

            let discount = 0;
            let couponCode = null;
            if (this.state.appliedCoupon) {
                const val = window.StoreModel.validateCoupon(this.state.appliedCoupon.code, subtotal);
                if (val.valid) {
                    discount = val.discount;
                    couponCode = this.state.appliedCoupon.code;
                }
            }

            const total = Math.max(0, subtotal - discount + shippingFee);

            const newOrder = window.StoreModel.createOrder({
                customerName: name,
                customerPhone: phone,
                customerEmail: email,
                shippingAddress: address,
                note: note,
                items: cart,
                subtotal: subtotal,
                shippingFee: shippingFee,
                discount: discount,
                couponCode: couponCode,
                total: total,
                paymentMethod: paymentMethod === 'QR' ? 'Chuyển khoản QR (Vietcombank)' : 'COD (Thanh toán khi nhận hàng)'
            });

            const modalBody = document.getElementById('checkout-modal-content');
            if (modalBody) {
                modalBody.innerHTML = `
                    <div class="order-success-box">
                        <div class="success-icon-wrap">${window.ICONS?.checkCircle || ''}</div>
                        <h2 style="font-family:var(--store-font-heading); font-weight:500; margin:0;">Đặt hàng hoàn tất</h2>
                        <p style="color:var(--text-secondary); margin:0; font-size:0.95rem;">
                            Cảm ơn bạn đã tin tưởng VAST STUDIO. Đơn hàng của bạn đã được tiếp nhận và chuyển đến bộ phận đóng gói.
                        </p>
                        
                        <div style="background:var(--bg-subtle); border:1px dashed var(--border-color); border-radius:var(--radius-md); padding:16px 24px; width:100%; text-align:left; font-size:0.88rem; margin:10px 0;">
                            <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                                <span style="color:var(--text-muted);">Mã đơn hàng:</span>
                                <strong style="font-family:monospace; font-size:1.1rem; color:var(--text-primary);">${newOrder.id}</strong>
                            </div>
                            <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                                <span style="color:var(--text-muted);">Người nhận:</span>
                                <strong>${newOrder.customerName} (${newOrder.customerPhone})</strong>
                            </div>
                            <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                                <span style="color:var(--text-muted);">Địa chỉ giao:</span>
                                <span>${newOrder.shippingAddress}</span>
                            </div>
                            <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                                <span style="color:var(--text-muted);">Phương thức:</span>
                                <span>${newOrder.paymentMethod}</span>
                            </div>
                            <div style="display:flex; justify-content:space-between; padding-top:8px; border-top:1px dashed var(--border-color);">
                                <span style="font-weight:700;">Tổng thanh toán:</span>
                                <strong style="font-family:var(--store-font-heading); font-size:1.2rem; color:var(--store-gold);">
                                    ${this.formatMoney(newOrder.total)}
                                </strong>
                            </div>
                        </div>

                        ${paymentMethod === 'QR' ? `
                            <div style="background:rgba(217, 119, 6, 0.08); border:1px solid rgba(217, 119, 6, 0.2); border-radius:var(--radius-md); padding:14px; width:100%; font-size:0.82rem; text-align:left;">
                                <strong>Thông tin chuyển khoản VAST STUDIO:</strong><br>
                                Ngân hàng: Vietcombank Thăng Long - STK: <strong>9988 7766 5500</strong><br>
                                Chủ TK: <strong>CONG TY TNHH VAST STUDIO VIETNAM</strong><br>
                                Cú pháp chuyển khoản: <strong>${newOrder.id} - ${newOrder.customerPhone}</strong>
                            </div>
                        ` : ''}

                        <div style="display:flex; gap:12px; margin-top:10px; flex-wrap:wrap;">
                            <a href="order-tracking.php?order=${newOrder.id}" class="btn-hero-primary" style="padding:12px 20px; font-size:0.88rem; text-decoration:none;">
                                Tra cứu đơn này →
                            </a>
                            <a href="products.php" class="btn-hero-outline" style="padding:12px 20px; font-size:0.88rem; text-decoration:none;">
                                Tiếp tục mua sắm
                            </a>
                            <a href="admin.php" class="btn-hero-outline" style="padding:12px 16px; font-size:0.82rem; text-decoration:none;" target="_blank">
                                Quản trị xem đơn
                            </a>
                        </div>
                    </div>
                `;
            }

            this.showToast(`Đặt hàng thành công! Mã đơn: ${newOrder.id}`, 'success');
        },

        // ======================================================================
        // QUICK VIEW MODAL (LIVE MYSQL PRODUCT & VARIANT STOCK)
        // ======================================================================
        async openQuickView(productId) {
            if (!window.StoreModel) return;
            let product = window.StoreModel.getProductById(productId);
            const modal = document.getElementById('quickview-modal-overlay');
            const dialog = document.getElementById('quickview-dialog');
            if (!modal || !dialog) return;

            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            dialog.innerHTML = `<button class="quickview-close-btn" onclick="Storefront.closeQuickView()">×</button><div style="padding:48px; text-align:center; width:100%; color:var(--text-muted);">Đang tải thông tin sản phẩm từ kho...</div>`;

            try {
                const res = await fetch(`api.php?action=product_quickview&id=${encodeURIComponent(productId)}`);
                const payload = await res.json();
                if (payload && payload.ok && payload.product) {
                    product = payload.product;
                }
            } catch (err) {}

            if (!product) {
                dialog.innerHTML = `<button class="quickview-close-btn" onclick="Storefront.closeQuickView()">×</button><div style="padding:48px; text-align:center; width:100%;">Không tìm thấy sản phẩm.</div>`;
                return;
            }

            this.state.quickViewProduct = product;
            this.state.selectedColor = null;
            this.state.selectedSize = null;
            this.state.quickViewQty = 1;

            const gallery = Array.isArray(product.gallery) && product.gallery.length > 0
                ? product.gallery
                : [product.image].filter(Boolean);
            const hasSale = product.originalPrice && product.originalPrice > product.price;
            const discountPct = hasSale ? Math.round((1 - product.price / product.originalPrice) * 100) : 0;

            dialog.innerHTML = `
                <button class="quickview-close-btn" onclick="Storefront.closeQuickView()">×</button>
                
                <div class="quickview-media-col">
                    <div class="quickview-media">
                        <img id="qv-main-img" src="${this.getProductImageForColor(product, this.state.selectedColor) || gallery[0] || product.image}" alt="${product.name}"
                             onerror="this.onerror=null; this.src='${product.fallbackImage || ''}'">
                    </div>
                    ${gallery.length > 1 ? `
                        <div class="quickview-thumbs">
                            ${gallery.map((src, i) => `
                                <button type="button" class="quickview-thumb-btn ${i === 0 ? 'active' : ''}" onclick="Storefront.switchQuickViewImage('${src}', this)">
                                    <img src="${src}" alt="${product.name}">
                                </button>
                            `).join('')}
                        </div>
                    ` : ''}
                </div>

                <div class="quickview-body">
                    <div>
                        <span class="card-category">${product.category || 'Thời trang'}${product.collection ? ' | ' + product.collection : ''}</span>
                        <h2 class="quickview-title">${product.name}</h2>
                        <span class="quickview-sku">SKU: ${product.sku || 'VAST'}</span>
                    </div>

                    <div class="card-price-row" style="margin:0; align-items:center; gap:10px;">
                        <span class="card-price-current" style="font-size:1.4rem;">${this.formatMoney(product.price)}</span>
                        ${hasSale ? `<span class="card-price-old" style="font-size:1rem;">${this.formatMoney(product.originalPrice)}</span>` : ''}
                        ${discountPct > 0 ? `<span class="quickview-discount-pill">-${discountPct}%</span>` : ''}
                    </div>

                    <p class="quickview-desc">${product.description || ''}</p>

                    <div class="quickview-option-group">
                        <span class="option-group-label">
                            Màu sắc: <strong id="qv-selected-color-label">${this.state.selectedColor || 'Chưa chọn'}</strong>
                        </span>
                        <div class="quickview-pills-row" id="qv-colors-row"></div>
                    </div>

                    <div class="quickview-option-group">
                        <div class="option-group-label">
                            <span>Kích thước: <strong id="qv-selected-size-label">${this.state.selectedSize || 'Chưa chọn'}</strong></span>
                            <a href="javascript:void(0)" onclick="Storefront.openSizeGuideModal()" style="color:var(--store-gold); text-decoration:underline; font-size:0.78rem;">
                                Bảng chọn size
                            </a>
                        </div>
                        <div class="quickview-pills-row" id="qv-sizes-row"></div>
                    </div>

                    <div class="quickview-stock-hint" id="qv-stock-status">Đang kiểm tra tồn kho...</div>

                    ${this.isCustomerLoggedIn() ? `
                        <div style="display:flex; gap:12px; align-items:center; margin-top:4px;">
                            <div class="qty-control" style="height:44px;">
                                <button type="button" class="qty-btn" style="width:36px; height:44px;" onclick="Storefront.adjustQuickViewQty(-1)">-</button>
                                <span class="qty-value" id="qv-qty-display" style="width:40px; font-size:0.95rem;">1</span>
                                <button type="button" class="qty-btn" style="width:36px; height:44px;" onclick="Storefront.adjustQuickViewQty(1)">+</button>
                            </div>

                            <button type="button" id="qv-add-cart-btn" class="btn-hero-primary" onclick="Storefront.submitQuickViewAddToCart()" style="flex:1; justify-content:center; padding:12px 20px;">
                                ${window.ICONS?.shoppingBag || ''} Thêm Vào Giỏ
                            </button>
                        </div>
                    ` : `
                        <a class="btn-hero-primary" href="${this.customerLoginUrl()}" style="display:flex;justify-content:center;text-decoration:none;padding:12px 20px;margin-top:4px">
                            Đăng nhập để đặt hàng
                        </a>
                    `}

                    <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px dashed var(--border-color); padding-top:10px; margin-top:4px;">
                        <a href="product-detail.php?id=${encodeURIComponent(product.id)}" style="color:var(--text-primary); font-size:0.85rem; font-weight:700; text-decoration:underline;">
                            Xem chi tiết sản phẩm →
                        </a>
                        <span style="font-size:0.78rem; color:var(--text-muted);">Đổi trả 30 ngày</span>
                    </div>
                </div>
            `;

            this.renderQuickViewVariants();
        },

        switchQuickViewImage(src, btn) {
            const img = document.getElementById('qv-main-img');
            if (img) img.src = src;
            document.querySelectorAll('.quickview-thumb-btn').forEach(b => b.classList.remove('active'));
            if (btn) btn.classList.add('active');
        },

        renderQuickViewVariants() {
            const product = this.state.quickViewProduct;
            if (!product || !window.StoreModel) return;

            const colorsRow = document.getElementById('qv-colors-row');
            const sizesRow = document.getElementById('qv-sizes-row');
            const variants = Array.isArray(product.variants) ? product.variants : [];

            if (colorsRow) {
                colorsRow.innerHTML = (product.colors || []).map(c => {
                    const colorTotal = variants.length > 0
                        ? variants.filter(v => v.color === c).reduce((s, v) => s + (Number(v.stock) || 0), 0)
                        : (Number(product.stock) || 0);
                    const disabled = colorTotal <= 0;
                    const active = this.state.selectedColor === c;
                    return `<button type="button" class="quickview-pill-btn ${active ? 'active' : ''} ${disabled ? 'disabled' : ''}" ${disabled ? 'disabled title="Màu này đã hết hàng"' : ''} onclick="Storefront.selectQuickViewColor('${c.replace(/'/g, "\\'")}')">${c}${disabled ? ' (Hết)' : ''}</button>`;
                }).join('');
            }

            if (sizesRow) {
                sizesRow.innerHTML = (product.sizes || []).map(s => {
                    const stock = this.state.selectedColor
                        ? window.StoreModel.getVariantStock(product, s, this.state.selectedColor)
                        : (variants.length > 0
                            ? variants.filter(v => v.size === s).reduce((acc, v) => acc + (Number(v.stock) || 0), 0)
                            : (Number(product.stock) || 0));
                    const disabled = stock <= 0;
                    const active = this.state.selectedSize === s;
                    return `<button type="button" class="quickview-pill-btn ${active ? 'active' : ''} ${disabled ? 'disabled' : ''}" ${disabled ? 'disabled title="Size này đã hết hàng"' : ''} onclick="Storefront.selectQuickViewSize('${s.replace(/'/g, "\\'")}')">${s}${disabled ? ' (Hết)' : ''}</button>`;
                }).join('');
            }

            const hasSelection = Boolean(this.state.selectedSize && this.state.selectedColor);
            const currentStock = hasSelection
                ? window.StoreModel.getVariantStock(product, this.state.selectedSize, this.state.selectedColor)
                : Math.max(0, Number(product.stock) || 0);
            const stockEl = document.getElementById('qv-stock-status');
            const addBtn = document.getElementById('qv-add-cart-btn');

            if (hasSelection && currentStock > 0 && this.state.quickViewQty > currentStock) {
                this.state.quickViewQty = currentStock;
            }
            const qtyDisplay = document.getElementById('qv-qty-display');
            if (qtyDisplay) qtyDisplay.textContent = this.state.quickViewQty;

            if (stockEl) {
                if (!hasSelection) {
                    stockEl.innerHTML = currentStock > 0
                        ? `<span style="color:var(--store-gold); font-weight:600;">Vui lòng chọn đầy đủ Màu sắc &amp; Kích thước (Còn ${currentStock} sản phẩm)</span>`
                        : `<strong style="color:var(--store-red);">Sản phẩm đã hết hàng</strong>`;
                } else {
                    stockEl.innerHTML = currentStock > 0
                        ? `Tình trạng kho (${this.state.selectedSize} / ${this.state.selectedColor}): <strong style="color:var(--store-emerald);">Còn ${currentStock} sản phẩm</strong>`
                        : `<strong style="color:var(--store-red);">Phân loại ${this.state.selectedSize} / ${this.state.selectedColor} đã hết hàng</strong>`;
                }
            }
            if (addBtn) {
                const locked = hasSelection && currentStock <= 0;
                addBtn.disabled = locked;
                addBtn.style.opacity = locked ? '0.45' : '1';
                addBtn.style.cursor = locked ? 'not-allowed' : 'pointer';
            }
        },

        closeQuickView() {
            document.getElementById('quickview-modal-overlay')?.classList.remove('active');
            document.body.style.overflow = '';
        },

        selectQuickViewSize(size) {
            const product = this.state.quickViewProduct;
            if (!product || !window.StoreModel) return;
            const variants = Array.isArray(product.variants) ? product.variants : [];
            const stock = this.state.selectedColor
                ? window.StoreModel.getVariantStock(product, size, this.state.selectedColor)
                : (variants.length > 0
                    ? variants.filter(v => v.size === size).reduce((acc, v) => acc + (Number(v.stock) || 0), 0)
                    : (Number(product.stock) || 0));
            if (stock <= 0) return;
            this.state.selectedSize = size;
            const label = document.getElementById('qv-selected-size-label');
            if (label) label.textContent = size;
            this.renderQuickViewVariants();
        },

        selectQuickViewColor(color) {
            const product = this.state.quickViewProduct;
            if (!product || !window.StoreModel) return;
            this.state.selectedColor = color;
            const label = document.getElementById('qv-selected-color-label');
            if (label) label.textContent = color;

            const mediaImg = document.getElementById('qv-main-img') || document.querySelector('.quickview-media img');
            const colorImage = this.getProductImageForColor(product, color);
            if (mediaImg && colorImage) {
                mediaImg.src = colorImage;
            }

            if (this.state.selectedSize && window.StoreModel.getVariantStock(product, this.state.selectedSize, color) <= 0) {
                this.state.selectedSize = null;
                const sLabel = document.getElementById('qv-selected-size-label');
                if (sLabel) sLabel.textContent = 'Chưa chọn';
            }
            this.renderQuickViewVariants();
        },

        adjustQuickViewQty(delta) {
            const product = this.state.quickViewProduct;
            const maxStock = product && window.StoreModel
                ? window.StoreModel.getVariantStock(product, this.state.selectedSize, this.state.selectedColor)
                : 99;
            const next = Math.max(1, this.state.quickViewQty + delta);
            if (maxStock > 0 && next > maxStock) {
                this.showToast(`Số lượng tối đa cho phân loại này là ${maxStock}`, 'error');
                this.state.quickViewQty = maxStock;
            } else {
                this.state.quickViewQty = next;
            }
            const display = document.getElementById('qv-qty-display');
            if (display) display.textContent = this.state.quickViewQty;
        },

        submitQuickViewAddToCart() {
            if (!this.requireCustomerLogin()) return;
            const product = this.state.quickViewProduct;
            if (!product || !window.StoreModel) return;
            if (!this.ensureVariantSelected(this.state.selectedColor, this.state.selectedSize)) return;
            const maxStock = window.StoreModel.getVariantStock(product, this.state.selectedSize, this.state.selectedColor);
            if (maxStock <= 0) {
                this.showToast('Phân loại này đã hết hàng!', 'error');
                return;
            }
            if (this.state.quickViewQty > maxStock) {
                this.showToast(`Chỉ còn ${maxStock} sản phẩm trong kho!`, 'error');
                return;
            }

            const added = window.StoreModel.addToCart(
                product,
                this.state.selectedSize,
                this.state.selectedColor,
                this.state.quickViewQty
            );
            if (!added) {
                this.showToast('Sản phẩm đã hết hàng!', 'error');
                return;
            }

            this.closeQuickView();
            this.showToast(`Đã thêm ${this.state.quickViewQty}x "${product.name}" (${this.state.selectedColor} / ${this.state.selectedSize}) vào giỏ hàng`, 'success');
            this.openCart();
        },

        // --- WISHLIST ACTION ---
        toggleWishlist(productId, btn) {
            if (!window.StoreModel) return;
            const added = window.StoreModel.toggleWishlist(productId);

            if (btn) {
                btn.classList.toggle('active', added);
                btn.innerHTML = added ? (window.ICONS?.heartFilled || '♥') : (window.ICONS?.heart || '♡');
            }

            const product = window.StoreModel.getProductById(productId);
            const name = product ? product.name : 'Sản phẩm';

            if (added) {
                this.showToast(`Đã thêm "${name}" vào mục yêu thích`, 'success');
            } else {
                this.showToast(`Đã xóa "${name}" khỏi mục yêu thích`, 'info');
            }
        },

        updateWishlistButtonsState() {
            if (!window.StoreModel) return;
            const wishlist = window.StoreModel.getWishlist();
            document.querySelectorAll('.card-btn-wishlist').forEach(btn => {
                const card = btn.closest('.product-card');
                if (card) {
                    const id = card.dataset.productId;
                    const isWish = wishlist.includes(id);
                    btn.classList.toggle('active', isWish);
                    btn.innerHTML = isWish ? (window.ICONS?.heartFilled || '♥') : (window.ICONS?.heart || '♡');
                }
            });

            // PDP wishlist button
            const pdpWishBtn = document.getElementById('pdp-btn-wishlist');
            if (pdpWishBtn && this.state.pdpProduct) {
                const isWish = wishlist.includes(this.state.pdpProduct.id);
                pdpWishBtn.classList.toggle('active', isWish);
                pdpWishBtn.innerHTML = isWish ? (window.ICONS?.heartFilled || '♥') : (window.ICONS?.heart || '♡');
            }
        },

        // ======================================================================
        // SEARCH OVERLAY MODAL
        // ======================================================================
        openSearchModal() {
            const overlay = document.getElementById('search-modal-overlay');
            const input = document.getElementById('search-modal-input');
            if (overlay) {
                overlay.classList.add('active');
                document.body.style.overflow = 'hidden';
                if (input) {
                    setTimeout(() => input.focus(), 100);
                }
            }
        },

        closeSearchModal() {
            const overlay = document.getElementById('search-modal-overlay');
            if (overlay) {
                overlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        },

        handleLiveSearch(query) {
            const container = document.getElementById('search-results-list');
            if (!container) return;

            const q = (query || '').trim().toLowerCase();
            if (!q) {
                container.innerHTML = `
                    <div style="padding:20px; text-align:center; color:var(--text-muted); font-size:0.88rem;">
                        Nhập tên mẫu áo, quần, bộ sưu tập để tìm kiếm nhanh...
                    </div>
                `;
                return;
            }

            const matches = this.state.products.filter(p => 
                p.name.toLowerCase().includes(q) ||
                (p.category && p.category.toLowerCase().includes(q)) ||
                (p.collection && p.collection.toLowerCase().includes(q)) ||
                (p.description && p.description.toLowerCase().includes(q))
            );

            if (matches.length === 0) {
                container.innerHTML = `
                    <div style="padding:20px; text-align:center; color:var(--text-muted); font-size:0.88rem;">
                        Không tìm thấy sản phẩm nào với từ khóa "<strong>${query}</strong>"
                    </div>
                `;
            } else {
                container.innerHTML = matches.map(p => `
                    <a href="product-detail.php?id=${p.id}" style="display:flex; align-items:center; gap:12px; padding:10px 14px; border-radius:var(--radius-sm); text-decoration:none; transition:var(--transition); background:var(--bg-app); margin-bottom:6px;">
                        <img src="${p.image}" alt="${p.name}" style="width:48px; height:48px; border-radius:4px; object-fit:cover;">
                        <div style="flex:1;">
                            <h5 style="margin:0; font-size:0.9rem; color:var(--text-primary);">${p.name}</h5>
                            <span style="font-size:0.75rem; color:var(--text-muted);">${p.category} | ${p.collection}</span>
                        </div>
                        <strong style="font-family:var(--store-font-heading); color:var(--text-primary); font-size:0.95rem;">
                            ${this.formatMoney(p.price)}
                        </strong>
                    </a>
                `).join('');
            }
        },

        // --- SIZE GUIDE MODAL ---
        openSizeGuideModal() {
            const overlay = document.getElementById('size-guide-modal-overlay');
            if (overlay) {
                overlay.classList.add('active');
            }
        },

        closeSizeGuideModal() {
            const overlay = document.getElementById('size-guide-modal-overlay');
            if (overlay) {
                overlay.classList.remove('active');
            }
        },

        // --- COPY COUPON CODE ---
        copyCoupon(code) {
            navigator.clipboard.writeText(code).then(() => {
                this.showToast(`Đã sao chép mã ưu đãi: ${code}`, 'success');
            }).catch(() => {
                this.showToast(`Mã ưu đãi: ${code}`, 'info');
            });
        },

        toggleCustomerPanel(panelId, forceOpen) {
            const el = document.getElementById(panelId);
            if (!el) return;
            const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : el.hasAttribute('hidden');
            if (shouldOpen) {
                el.removeAttribute('hidden');
                el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            } else {
                el.setAttribute('hidden', '');
            }
        },

        closeAllModals() {
            this.closeCart();
            this.closeWishlist();
            this.closeQuickView();
            this.closeCheckoutModal();
            this.closeSearchModal();
            this.closeSizeGuideModal();
        }
    };

    // Expose to window
    window.Storefront = Storefront;

    // Auto-init on DOMContentLoaded
    document.addEventListener('DOMContentLoaded', () => {
        Storefront.init();
    });

})(window);
