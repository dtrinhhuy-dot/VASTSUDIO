<?php
require_once __DIR__ . '/../../../includes/config.php';
$pageTitle = "VAST STUDIO — Trang Chủ | Modern Streetwear & Minimalist Fashion";
$pageDesc = "VAST STUDIO — Thương hiệu thời trang streetwear tối giản cao cấp. Khám phá các mẫu Boxy Tee, Oversized Shirt, Cargo Pants, Denim và Bomber Jackets chuẩn form Á Đông.";
$activeNav = "home";
include __DIR__ . '/../partials/header.php';
?>

<!-- 3. HERO EDITORIAL SECTION -->
    <section class="store-hero">
        <div class="store-container">
            <div class="hero-grid">
                <div class="hero-content">
                    <div class="hero-pill">
                        <span class="hero-pill-dot"></span>
                        <span>Bộ sưu tập Xuân / Hè 2026</span>
                    </div>

                    <h1 class="hero-title">
                        Thiết kế <span class="highlight">Streetwear Tối Giản</span> chuẩn phom Á Đông
                    </h1>

                    <p class="hero-desc">
                        Áo thun boxy, quần cargo dù và denim thô từ chất vải cotton dệt kỹ thuật 280–400GSM, đường may trần đè 2 kim đứng phom tự nhiên.
                    </p>

                    <div class="hero-actions">
                        <a href="products.php" class="btn-hero-primary">
                            <span>Xem bộ sưu tập</span>
                            <span data-icon="arrowRight"></span>
                        </a>
                        <a href="#bestsellers" class="btn-hero-outline">
                            <span>Sản phẩm bán chạy</span>
                        </a>
                    </div>

                    <div class="hero-stats-row">
                        <div class="stat-item">
                            <span class="stat-num">280–400</span>
                            <span class="stat-label">Định lượng GSM</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-num">100%</span>
                            <span class="stat-label">Cotton tự nhiên</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-num">30 ngày</span>
                            <span class="stat-label">Đổi size tại nhà</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-num">2 cửa hàng</span>
                            <span class="stat-label">Hà Nội &amp; TP.HCM</span>
                        </div>
                    </div>
                </div>

                <div class="hero-visual-card">
                    <img src="https://images.unsplash.com/photo-1509631179647-0177331693ae?w=900&auto=format&fit=crop&q=80" alt="VAST STUDIO Editorial Streetwear">
                    <div class="hero-floating-tag">
                        <div>
                            <p class="tag-title">Monochrome Drop 2026</p>
                            <p class="tag-subtitle">Áo thun heavyweight và quần cargo mới</p>
                        </div>
                        <a href="products.php" class="tag-badge">Xem ngay</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. VALUE PROPOSITIONS (USPS) -->
    <section class="section-usps">
        <div class="store-container">
            <div class="usps-grid">
                <div class="usp-card">
                    <div class="usp-icon-wrap"><span data-icon="truck"></span></div>
                    <div class="usp-info">
                        <h4>Miễn phí vận chuyển</h4>
                        <p>Freeship toàn quốc cho tất cả đơn hàng từ 500.000₫.</p>
                    </div>
                </div>

                <div class="usp-card">
                    <div class="usp-icon-wrap"><span data-icon="rotateCcw"></span></div>
                    <div class="usp-info">
                        <h4>Đổi trả trong 30 ngày</h4>
                        <p>Hỗ trợ đổi size hoặc đổi mẫu tận nơi nhanh chóng, tiện lợi.</p>
                    </div>
                </div>

                <div class="usp-card">
                    <div class="usp-icon-wrap"><span data-icon="shieldCheck"></span></div>
                    <div class="usp-info">
                        <h4>Chất lượng may kỹ nghệ</h4>
                        <p>100% vải cotton dệt kỹ thuật cao cấp, đường may trần đè 2 kim bền bỉ.</p>
                    </div>
                </div>

                <div class="usp-card">
                    <div class="usp-icon-wrap"><span data-icon="phone"></span></div>
                    <div class="usp-info">
                        <h4>Tư vấn chọn size 24/7</h4>
                        <p>Hotline 0988.123.456 hỗ trợ định hướng phong cách và fit size chuẩn xác.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. CATEGORIES SHOWCASE -->
    <section class="store-section">
        <div class="store-container">
            <div class="section-header-row">
                <div class="section-title-wrap">
                    <span class="section-label">Phân loại trang phục</span>
                    <h2 class="section-heading">Danh mục sản phẩm</h2>
                </div>
                <a href="products.php" class="section-view-all-link">
                    Xem tất cả danh mục <span data-icon="arrowRight"></span>
                </a>
            </div>

            <div class="categories-grid" id="home-categories-grid">
                <!-- Rendered dynamically by Storefront.js -->
            </div>
        </div>
    </section>

    <!-- 6. FEATURED COLLECTIONS -->
    <section class="store-section" id="collections" style="background: var(--bg-surface); border-top: 1px solid var(--border-color); border-bottom: 1px solid var(--border-color);">
        <div class="store-container">
            <div class="section-header-row">
                <div class="section-title-wrap">
                    <span class="section-label">Bộ sưu tập thời trang</span>
                    <h2 class="section-heading">Seasonal Collections</h2>
                    <p class="section-subheading">Từng bộ sưu tập là một câu chuyện phong cách riêng biệt được thiết kế độc quyền.</p>
                </div>
                <a href="products.php" class="section-view-all-link">
                    Khám phá toàn bộ BST <span data-icon="arrowRight"></span>
                </a>
            </div>

            <div class="collections-grid" id="home-collections-grid">
                <!-- Rendered dynamically by Storefront.js -->
            </div>
        </div>
    </section>

    <!-- 7. TOP BEST SELLERS -->
    <section class="store-section" id="bestsellers">
        <div class="store-container">
            <div class="section-header-row">
                <div class="section-title-wrap">
                    <span class="section-label">Sản phẩm được yêu thích nhất</span>
                    <h2 class="section-heading">Top Bán Chạy VAST</h2>
                    <p class="section-subheading">Những mẫu trang phục streetwear luôn trong tình trạng "cháy hàng" của VAST STUDIO.</p>
                </div>
                <a href="products.php?sort=popular" class="section-view-all-link">
                    Xem toàn bộ sản phẩm hot <span data-icon="arrowRight"></span>
                </a>
            </div>

            <div class="products-grid" id="home-bestsellers-grid">
                <!-- Rendered dynamically by Storefront.js -->
            </div>
        </div>
    </section>

    <!-- 8. PROMO DROP BANNER -->
    <div class="store-container">
        <section class="promo-banner-section">
            <div class="promo-banner-inner">
                <div class="promo-info">
                    <h2>Ưu Đãi Chào Thành Viên Mới</h2>
                    <p>Nhập mã để nhận ngay ưu đãi <strong>giảm 100.000₫</strong> cho đơn hàng từ 1.000.000₫. Áp dụng toàn bộ mẫu áo thun, hoodie, quần và áo khoác mới nhất.</p>
                    <div style="margin-top: 18px;">
                        <a href="products.php" class="btn-hero-primary" style="background: #ffffff; color: #000000;">
                            Mua sắm ngay bây giờ
                        </a>
                    </div>
                </div>

                <div class="promo-code-card">
                    <span class="code-label">MÃ GIẢM GIÁ 100K</span>
                    <span class="promo-code-val">VASTWELCOME</span>
                    <button class="btn-copy-code" onclick="Storefront.copyCoupon('VASTWELCOME')">
                        Sao chép mã ưu đãi
                    </button>
                </div>
            </div>
            <?php
            $homeCoupons = [];
            try {
                require_once __DIR__ . '/../../models/OrderService.php';
                $todayHome = date('Y-m-d');
                $homeCoupons = array_values(array_filter(
                    (new OrderService(getDatabaseConnection()))->getActivePublicCoupons(),
                    static function (array $cp) use ($todayHome): bool {
                        if (($cp['status'] ?? 'active') !== 'active') return false;
                        if (!empty($cp['startDate']) && $cp['startDate'] > $todayHome) return false;
                        if (!empty($cp['expiryDate']) && $cp['expiryDate'] < $todayHome) return false;
                        $lim = (int)($cp['usageLimit'] ?? 0);
                        $use = (int)($cp['usageCount'] ?? 0);
                        return $lim <= 0 || $use < $lim;
                    }
                ));
            } catch (Throwable $e) {
                $homeCoupons = [];
            }
            if ($homeCoupons):
            ?>
                <div style="margin-top:20px;display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px;">
                    <?php foreach ($homeCoupons as $hc):
                        $hcCat = (string)($hc['voucherCategory'] ?? 'discount');
                        $hcBadge = $hcCat === 'freeship' ? 'Free Ship' : ($hcCat === 'combined' ? 'Giảm giá + Free Ship' : 'Giảm giá đơn');
                    ?>
                        <div style="background:rgba(255,255,255,0.06);border:1px dashed rgba(255,255,255,0.22);border-radius:10px;padding:12px 14px;display:flex;justify-content:space-between;align-items:center;gap:10px;">
                            <div style="min-width:0;">
                                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                    <strong style="font-family:monospace;color:#f59e0b;font-size:0.95rem;"><?= htmlspecialchars((string)$hc['code'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span style="font-size:0.68rem;padding:2px 7px;border-radius:99px;background:rgba(245,158,11,0.18);color:#fde68a;"><?= htmlspecialchars($hcBadge, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div style="font-size:0.78rem;color:rgba(255,255,255,0.8);margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?= htmlspecialchars((string)$hc['description'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars((string)$hc['description'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div style="font-size:0.7rem;color:rgba(255,255,255,0.58);margin-top:2px;">
                                    Đơn tối thiểu <?= htmlspecialchars(formatVND($hc['minOrder']), ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </div>
                            <button type="button" class="btn-copy-code" style="padding:6px 10px;font-size:0.75rem;flex-shrink:0;" onclick="Storefront.copyCoupon('<?= htmlspecialchars((string)$hc['code'], ENT_QUOTES, 'UTF-8') ?>')">
                                Lấy mã
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- 9. NEW ARRIVALS -->
    <section class="store-section" id="new-arrivals">
        <div class="store-container">
            <div class="section-header-row">
                <div class="section-title-wrap">
                    <span class="section-label">Mới lên kệ</span>
                    <h2 class="section-heading">Sản phẩm mới ra mắt</h2>
                    <p class="section-subheading">Cập nhật xu hướng thời trang đường phố mới nhất cho mùa này.</p>
                </div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button class="tab-pill-btn active" data-category="all" onclick="Storefront.renderNewArrivals('all')">Tất cả</button>
                    <button class="tab-pill-btn" data-category="Áo thun" onclick="Storefront.renderNewArrivals('Áo thun')">Áo thun</button>
                    <button class="tab-pill-btn" data-category="Áo sơ mi" onclick="Storefront.renderNewArrivals('Áo sơ mi')">Sơ mi</button>
                    <button class="tab-pill-btn" data-category="Quần" onclick="Storefront.renderNewArrivals('Quần')">Quần</button>
                </div>
            </div>

            <div class="products-grid" id="home-new-arrivals-grid">
                <!-- Rendered dynamically by Storefront.js -->
            </div>
        </div>
    </section>

    <!-- 10. LOOKBOOK GALLERY -->
    <section class="store-section" id="lookbook" style="background: var(--bg-surface); border-top: 1px solid var(--border-color);">
        <div class="store-container">
            <div class="section-header-row">
                <div class="section-title-wrap">
                    <span class="section-label">Lookbook</span>
                    <h2 class="section-heading">Phối đồ cùng VAST Studio</h2>
                    <p class="section-subheading">Cách phối lớp tối giản ứng dụng hàng ngày từ các mẫu chủ lực của mùa này.</p>
                </div>
            </div>

            <div class="lookbook-grid">
                <div class="lookbook-item span-2">
                    <img src="https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80" alt="Boxy Tee Look">
                    <div class="lookbook-caption">Heavyweight Boxy Tee Washed Black</div>
                </div>
                <div class="lookbook-item">
                    <img src="https://images.unsplash.com/photo-1624378439575-d8705ad7ae80?w=800&auto=format&fit=crop&q=80" alt="Cargo Look">
                    <div class="lookbook-caption">Parachute Cargo Pants Obsidian</div>
                </div>
                <div class="lookbook-item">
                    <img src="https://images.unsplash.com/photo-1542272604-787c3835535d?w=800&auto=format&fit=crop&q=80" alt="Denim Look">
                    <div class="lookbook-caption">Wide-Leg Raw Denim Indigo</div>
                </div>
                <div class="lookbook-item">
                    <img src="https://images.unsplash.com/photo-1551028719-00167b16eac5?w=800&auto=format&fit=crop&q=80" alt="Bomber Look">
                    <div class="lookbook-caption">Varsity Leather Bomber Jacket</div>
                </div>
                <div class="lookbook-item span-2">
                    <img src="https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=800&auto=format&fit=crop&q=80" alt="Minimalist Essentials">
                    <div class="lookbook-caption">Minimalist Essentials Autumn Collection</div>
                </div>
            </div>
        </div>
    </section>

    <!-- 11. CUSTOMER TESTIMONIALS -->
    <section class="store-section">
        <div class="store-container">
            <div class="section-header-row" style="text-align: center; justify-content: center;">
                <div class="section-title-wrap" style="align-items: center;">
                    <span class="section-label">Phản hồi thực tế</span>
                    <h2 class="section-heading">Đánh giá từ người mặc</h2>
                    <p class="section-subheading">Ghi nhận trải nghiệm về độ dày vải, đường may và phom dáng sau khi sử dụng.</p>
                </div>
            </div>

            <div class="testimonials-grid">
                <div class="testimonial-card">
                    <div class="testimonial-stars" style="font-size: 0.78rem; font-variant-numeric: tabular-nums; letter-spacing: 0.01em; color: var(--store-gold);">Đánh giá 5/5</div>
                    <p class="testimonial-quote">
                        "Áo Boxy Tee chất vải 280GSM đỉnh thật sự, giặt máy không bị bai nhão cổ áo. Form áo đứng dáng, che khuyết điểm vai cực tốt. Mình đã mua đủ 3 màu."
                    </p>
                    <div class="testimonial-author">
                        <div class="author-avatar">HM</div>
                        <div class="author-details">
                            <h5>Hoàng Minh</h5>
                            <span>UI/UX Designer, Hà Nội</span>
                        </div>
                    </div>
                </div>

                <div class="testimonial-card">
                    <div class="testimonial-stars" style="font-size: 0.78rem; font-variant-numeric: tabular-nums; letter-spacing: 0.01em; color: var(--store-gold);">Đánh giá 5/5</div>
                    <p class="testimonial-quote">
                        "Quần Parachute Cargo có thể rút bo gấu linh hoạt theo phong cách ống suông hoặc ống bo cực kỳ ưng ý. Giao hàng hỏa tốc trong 24h, đóng gói hộp đen rất sang trọng."
                    </p>
                    <div class="testimonial-author">
                        <div class="author-avatar">TL</div>
                        <div class="author-details">
                            <h5>Thảo Ly</h5>
                            <span>Content Creator, TP.HCM</span>
                        </div>
                    </div>
                </div>

                <div class="testimonial-card">
                    <div class="testimonial-stars" style="font-size: 0.78rem; font-variant-numeric: tabular-nums; letter-spacing: 0.01em; color: var(--store-gold);">Đánh giá 5/5</div>
                    <p class="testimonial-quote">
                        "Bomber da dạ cầm nặng tay, đường thêu xù 3D sắc sảo. So với các brand local khác thì độ hoàn thiện của VAST STUDIO vượt trội hoàn toàn so với mức giá."
                    </p>
                    <div class="testimonial-author">
                        <div class="author-avatar">TH</div>
                        <div class="author-details">
                            <h5>Tuấn Hưng</h5>
                            <span>Architect, Đà Nẵng</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 12. FLAGSHIP SHOWROOMS & NEWSLETTER -->
    <section class="store-section" id="flagship" style="background: var(--bg-surface); border-top: 1px solid var(--border-color);">
        <div class="store-container">
            <div class="newsletter-section">
                <span class="section-label">Bản tin cửa hàng</span>
                <h2 style="font-family: var(--store-font-heading); font-size: 1.75rem; font-weight: 500; margin: 0;">
                    Nhận mã giảm 10% cho đơn hàng đầu tiên
                </h2>
                <p style="color: var(--text-secondary); max-width: 500px; margin: 0; font-size: 0.94rem;">
                    Nhận thông báo lịch mở bán đợt hàng mới và lịch restock các mẫu hết size tại showroom.
                </p>
                <form class="newsletter-form" onsubmit="event.preventDefault(); Storefront.showToast('Đã ghi nhận email đăng ký nhận thông báo từ VAST STUDIO', 'success'); this.reset();">
                    <input type="email" class="newsletter-input" placeholder="Email của bạn" required>
                    <button type="submit" class="btn-newsletter-submit">Đăng ký</button>
                </form>
            </div>
        </div>
    </section>

<?php
include __DIR__ . '/../partials/footer.php';
?>
