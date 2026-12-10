<?php
require_once __DIR__ . '/../../../includes/config.php';
require_once __DIR__ . '/../../models/OrderWorkflow.php';
require_once __DIR__ . '/../../models/SepayService.php';

$e = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$currentUser = $currentUser ?? null;
$userOrders = $userOrders ?? [];
$notifications = $notifications ?? [];
$activeCoupons = $activeCoupons ?? [];
$returnOrderCode = $returnOrderCode ?? '';
$detailOrderCode = $detailOrderCode ?? '';
$error = $error ?? '';
$message = $message ?? '';
$activeTab = ($activeTab ?? 'login') === 'register' ? 'register' : 'login';
$redirect = $redirect ?? '';
$csrf = $csrf ?? ($_SESSION['customer_csrf'] ?? '');
$oldInput = $oldInput ?? [
    'login_identifier' => '',
    'reg_name' => '',
    'reg_phone' => '',
    'reg_email' => '',
    'reg_city' => 'Hà Nội',
];
$dbError = (bool)($dbError ?? false);

if ($currentUser) {
    $pageTitle = 'Tài Khoản Thành Viên (' . $currentUser['name'] . ') — VAST STUDIO';
} elseif ($activeTab === 'register') {
    $pageTitle = 'Đăng Ký Tài Khoản — VAST STUDIO';
} else {
    $pageTitle = 'Đăng Nhập Thành Viên — VAST STUDIO';
}
$pageDesc = 'Đăng ký và đăng nhập tài khoản thành viên VAST STUDIO. Theo dõi đơn hàng, lưu địa chỉ giao hàng và nhận ưu đãi đặc quyền.';
$activeNav = '';

$badgeToAuthClass = [
    'badge-warning' => 'auth-status-pending',
    'badge-purple' => 'auth-status-processing',
    'badge-info' => 'auth-status-shipping',
    'badge-success' => 'auth-status-completed',
    'badge-danger' => 'auth-status-cancelled',
];
$statusMap = [];
foreach (OrderWorkflow::orderStatuses() as $code => $meta) {
    $statusMap[$code] = [$meta['label'], $badgeToAuthClass[$meta['badge']] ?? 'auth-status-pending'];
}
$paymentLabels = [
    'pending' => 'Chờ xác nhận thanh toán',
    'paid' => 'Thanh toán thành công',
    'refunded' => 'Đã hoàn tiền',
];
$returnReasons = OrderWorkflow::returnReasons();
$unreadNotifCount = count(array_filter($notifications, static fn (array $n): bool => empty($n['is_read'])));

$cities = [
    'Hà Nội', 'TP. Hồ Chí Minh', 'Đà Nẵng', 'Hải Phòng', 'Cần Thơ',
    'Bình Dương', 'Đồng Nai', 'Quảng Ninh', 'Bắc Ninh', 'Khánh Hòa',
    'Lâm Đồng', 'Thừa Thiên Huế', 'Nghệ An', 'Thanh Hóa',
];

$oauthConfig = $oauthConfig ?? ['googleConfigured' => false, 'facebookConfigured' => false, 'smsConfigured' => false, 'googleCallback' => '', 'facebookCallback' => ''];
$oauthSetupHint = $oauthSetupHint ?? null;
$phoneOtpPending = $phoneOtpPending ?? null;
$isLocalRequest = (bool)($isLocalRequest ?? false);

$googleSvg = '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="#EA4335" d="M12 10.2v3.9h5.4c-.24 1.25-.96 2.3-2.04 3.01l3.3 2.56c1.92-1.77 3.04-4.38 3.04-7.47 0-.72-.06-1.41-.19-2.08H12z"/><path fill="#34A853" d="M12 22c2.75 0 5.06-.91 6.75-2.46l-3.3-2.56c-.91.61-2.08.98-3.45.98-2.65 0-4.9-1.79-5.7-4.2H2.89v2.64C4.57 19.74 8.01 22 12 22z"/><path fill="#4A90E2" d="M6.3 13.76A5.99 5.99 0 0 1 6 12c0-.61.11-1.2.3-1.76V7.6H2.89A9.97 9.97 0 0 0 2 12c0 1.61.39 3.13 1.07 4.48l3.23-2.72z"/><path fill="#FBBC05" d="M12 6.04c1.5 0 2.84.52 3.9 1.53l2.92-2.92C17.05 2.99 14.74 2 12 2 8.01 2 4.57 4.26 2.89 7.6l3.41 2.64C7.1 7.83 9.35 6.04 12 6.04z"/></svg>';
$facebookSvg = '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="#1877F2" d="M24 12.07C24 5.41 18.63 0 12 0S0 5.41 0 12.07c0 6.02 4.39 11.01 10.13 11.93v-8.44H7.08v-3.49h3.05V9.41c0-3.02 1.79-4.69 4.53-4.69 1.31 0 2.68.24 2.68.24v2.97h-1.51c-1.49 0-1.95.93-1.95 1.88v2.26h3.33l-.53 3.49h-2.8V24C19.61 23.08 24 18.09 24 12.07z"/></svg>';

$redirectQuery = $redirect !== '' ? '&amp;redirect=' . rawurlencode($redirect) : '';

include __DIR__ . '/../partials/header.php';
?>

    <main class="auth-page-wrapper">
        <div class="store-container">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="index.php">Trang chủ</a>
                <span>/</span>
                <span style="color: var(--text-primary); font-weight: 600;" id="auth-breadcrumb-current">
                    <?= $currentUser ? $e('Tài khoản (' . $currentUser['name'] . ')') : ($activeTab === 'register' ? 'Đăng ký tài khoản' : 'Đăng nhập') ?>
                </span>
            </nav>

            <div id="auth-main-container" data-ssr="1">
                <?php if (!$currentUser): ?>
                    <div class="auth-box-wrapper">
                        <div class="auth-card">
                            <div class="auth-card-header">
                                <div class="auth-brand-monogram">V</div>
                                <h1 class="auth-main-title">VAST MEMBERSHIP</h1>
                                <p class="auth-sub-title">Đăng nhập hoặc tạo tài khoản thành viên VAST STUDIO</p>
                            </div>

                            <div class="auth-tabs-nav" role="tablist" aria-label="Chuyển giữa đăng nhập và đăng ký">
                                <a href="auth.php?tab=login<?= $redirectQuery ?>"
                                   class="auth-tab-btn <?= $activeTab === 'login' ? 'active' : '' ?>"
                                   id="tab-btn-login"
                                   style="text-decoration:none"
                                   onclick="if(window.Storefront){Storefront.switchAuthTab('login');return false;}">
                                    Đăng Nhập
                                </a>
                                <a href="auth.php?tab=register<?= $redirectQuery ?>"
                                   class="auth-tab-btn <?= $activeTab === 'register' ? 'active' : '' ?>"
                                   id="tab-btn-register"
                                   style="text-decoration:none"
                                   onclick="if(window.Storefront){Storefront.switchAuthTab('register');return false;}">
                                    Đăng Ký Tài Khoản
                                </a>
                            </div>

                            <div class="auth-form-body">
                                <?php if ($error !== ''): ?>
                                    <div class="auth-alert auth-alert--error" role="alert">
                                        <span data-icon="alertTriangle" style="flex-shrink:0"></span>
                                        <div>
                                            <span><?= $e($error) ?></span>
                                            <?php if ($oauthSetupHint && $isLocalRequest): ?>
                                                <div style="margin-top:6px;">
                                                    <a href="admin.php?tab=settings#oauth-settings" style="color:inherit;font-weight:700;text-decoration:underline;">
                                                        Mở Admin → Cài đặt OAuth để dán Client ID &amp; Secret →
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php if ($message !== ''): ?>
                                    <div class="auth-alert auth-alert--success" role="status">
                                        <span data-icon="checkCircle" style="flex-shrink:0"></span>
                                        <span><?= $e($message) ?></span>
                                    </div>
                                <?php endif; ?>

                                <!-- PANE 1: ĐĂNG NHẬP -->
                                <div class="auth-form-pane <?= $activeTab === 'login' ? 'active' : '' ?>" id="auth-pane-login">
                                    <form method="post" action="auth.php?tab=login<?= $redirectQuery ?>">
                                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                        <input type="hidden" name="action" value="customer_login">
                                        <input type="hidden" name="redirect" value="<?= $e($redirect) ?>">

                                        <div class="auth-input-group">
                                            <label class="auth-label" for="login-identifier">
                                                Email hoặc Số điện thoại <span style="color:var(--store-red)">*</span>
                                            </label>
                                            <div class="auth-input-wrap">
                                                <input type="text" id="login-identifier" name="identifier" class="auth-input"
                                                       value="<?= $e($oldInput['login_identifier']) ?>"
                                                       autocomplete="username"
                                                       placeholder="Nhập email hoặc số điện thoại..." required <?= $dbError ? 'disabled' : '' ?>>
                                            </div>
                                        </div>

                                        <div class="auth-input-group">
                                            <label class="auth-label" for="login-password">
                                                Mật khẩu <span style="color:var(--store-red)">*</span>
                                            </label>
                                            <div class="auth-input-wrap">
                                                <input type="password" id="login-password" name="password" class="auth-input auth-input--password"
                                                       autocomplete="current-password"
                                                       placeholder="Nhập mật khẩu..." required <?= $dbError ? 'disabled' : '' ?>>
                                                <button type="button" class="btn-toggle-eye" aria-label="Hiện hoặc ẩn mật khẩu" onclick="Storefront.togglePasswordVisibility('login-password', this)">
                                                    <span data-icon="eye"></span>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="auth-extra-row" style="align-items:flex-start;flex-direction:column;gap:4px">
                                            <details class="auth-forgot-details" style="width:100%">
                                                <summary>Quên mật khẩu?</summary>
                                                <div class="auth-forgot-box">
                                                    Để khôi phục mật khẩu tài khoản, vui lòng liên hệ CSKH qua email
                                                    <strong><?= $e(APP_EMAIL) ?></strong> hoặc Hotline <strong><?= $e(APP_HOTLINE) ?></strong>
                                                    kèm email/SĐT đã đăng ký.
                                                </div>
                                            </details>
                                        </div>

                                        <button type="submit" class="btn-auth-submit" <?= $dbError ? 'disabled' : '' ?>>
                                            <span>Đăng nhập</span>
                                            <span data-icon="arrowRight"></span>
                                        </button>
                                    </form>

                                    <div class="auth-switch-hint">
                                        Chưa có tài khoản VAST STUDIO?
                                        <a href="auth.php?tab=register<?= $redirectQuery ?>" onclick="if(window.Storefront){Storefront.switchAuthTab('register');return false;}">Đăng ký ngay</a>
                                    </div>
                                </div>

                                <!-- PANE 2: ĐĂNG KÝ -->
                                <div class="auth-form-pane <?= $activeTab === 'register' ? 'active' : '' ?>" id="auth-pane-register">
                                    <form method="post" action="auth.php?tab=register<?= $redirectQuery ?>">
                                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                        <input type="hidden" name="action" value="customer_register">
                                        <input type="hidden" name="redirect" value="<?= $e($redirect) ?>">

                                        <div class="membership-incentive-box">
                                            <span data-icon="coupons" style="color:var(--store-gold); flex-shrink:0;" aria-hidden="true"></span>
                                            <div>
                                                <strong>Ưu đãi thành viên mới</strong><br>
                                                Nhập mã <strong>VASTWELCOME</strong> giảm 100.000₫ cho đơn đầu tiên từ 1.000.000₫
                                            </div>
                                        </div>

                                        <div class="auth-input-group">
                                            <label class="auth-label" for="reg-name">
                                                Họ và tên <span style="color:var(--store-red)">*</span>
                                            </label>
                                            <div class="auth-input-wrap">
                                                <input type="text" id="reg-name" name="name" class="auth-input"
                                                       value="<?= $e($oldInput['reg_name']) ?>"
                                                       autocomplete="name"
                                                       placeholder="Ví dụ: Lê Hoàng Nam" required minlength="2" <?= $dbError ? 'disabled' : '' ?>>
                                            </div>
                                        </div>

                                        <div class="auth-form-row-2">
                                            <div class="auth-input-group">
                                                <label class="auth-label" for="reg-phone">
                                                    Số điện thoại <span style="color:var(--store-red)">*</span>
                                                </label>
                                                <div class="auth-input-wrap">
                                                    <input type="tel" id="reg-phone" name="phone" class="auth-input"
                                                           value="<?= $e($oldInput['reg_phone']) ?>"
                                                           autocomplete="tel"
                                                           placeholder="0912 345 678" required <?= $dbError ? 'disabled' : '' ?>>
                                                </div>
                                            </div>

                                            <div class="auth-input-group">
                                                <label class="auth-label" for="reg-city">Tỉnh / Thành phố</label>
                                                <div class="auth-input-wrap">
                                                    <select id="reg-city" name="city" class="auth-input" <?= $dbError ? 'disabled' : '' ?>>
                                                        <?php foreach ($cities as $city): ?>
                                                            <option value="<?= $e($city) ?>" <?= $oldInput['reg_city'] === $city ? 'selected' : '' ?>><?= $e($city) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="auth-input-group">
                                            <label class="auth-label" for="reg-email">
                                                Địa chỉ Email <span style="color:var(--store-red)">*</span>
                                            </label>
                                            <div class="auth-input-wrap">
                                                <input type="email" id="reg-email" name="email" class="auth-input"
                                                       value="<?= $e($oldInput['reg_email']) ?>"
                                                       autocomplete="email"
                                                       placeholder="email@example.com" required <?= $dbError ? 'disabled' : '' ?>>
                                            </div>
                                        </div>

                                        <div class="auth-input-group">
                                            <label class="auth-label" for="reg-password">
                                                Mật khẩu (tối thiểu 6 ký tự) <span style="color:var(--store-red)">*</span>
                                            </label>
                                            <div class="auth-input-wrap">
                                                <input type="password" id="reg-password" name="password" class="auth-input auth-input--password"
                                                       autocomplete="new-password"
                                                       placeholder="Tạo mật khẩu tối thiểu 6 ký tự..." required minlength="6" <?= $dbError ? 'disabled' : '' ?>>
                                                <button type="button" class="btn-toggle-eye" aria-label="Hiện hoặc ẩn mật khẩu" onclick="Storefront.togglePasswordVisibility('reg-password', this)">
                                                    <span data-icon="eye"></span>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="auth-input-group">
                                            <label class="auth-label" for="reg-confirm-password">
                                                Nhập lại mật khẩu <span style="color:var(--store-red)">*</span>
                                            </label>
                                            <div class="auth-input-wrap">
                                                <input type="password" id="reg-confirm-password" name="password_confirm" class="auth-input auth-input--password"
                                                       autocomplete="new-password"
                                                       placeholder="Xác nhận lại mật khẩu..." required minlength="6" <?= $dbError ? 'disabled' : '' ?>>
                                                <button type="button" class="btn-toggle-eye" aria-label="Hiện hoặc ẩn mật khẩu" onclick="Storefront.togglePasswordVisibility('reg-confirm-password', this)">
                                                    <span data-icon="eye"></span>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="auth-input-group" style="margin-bottom:22px;">
                                            <label style="display:flex; align-items:flex-start; gap:8px; font-size:0.82rem; color:var(--text-secondary); cursor:pointer;">
                                                <input type="checkbox" name="terms" value="1" style="margin-top:3px; accent-color:var(--store-gold); cursor:pointer;" required <?= $dbError ? 'disabled' : '' ?>>
                                                <span>Tôi đồng ý với <a href="about.php" target="_blank" style="color:var(--store-gold); font-weight:600;">Điều khoản thành viên</a> &amp; <a href="about.php" target="_blank" style="color:var(--store-gold); font-weight:600;">Chính sách bảo mật</a> của VAST STUDIO.</span>
                                            </label>
                                        </div>

                                        <button type="submit" class="btn-auth-submit" <?= $dbError ? 'disabled' : '' ?>>
                                            <span>Tạo tài khoản thành viên</span>
                                            <span data-icon="arrowRight"></span>
                                        </button>
                                    </form>

                                    <div class="auth-switch-hint">
                                        Đã có tài khoản?
                                        <a href="auth.php?tab=login<?= $redirectQuery ?>" onclick="if(window.Storefront){Storefront.switchAuthTab('login');return false;}">Đăng nhập ngay</a>
                                    </div>
                                </div>

                                <?php
                                $loginOtpActive = is_array($phoneOtpPending) && ($phoneOtpPending['purpose'] ?? 'login') === 'login';
                                ?>
                                <div class="auth-divider-or"><span>Hoặc tiếp tục nhanh bằng</span></div>

                                <div class="auth-social-grid">
                                    <a href="auth.php?oauth=google_start<?= $redirectQuery ?>" class="btn-social-oauth">
                                        <?= $googleSvg ?>
                                        <span>Google</span>
                                    </a>
                                    <a href="auth.php?oauth=facebook_start<?= $redirectQuery ?>" class="btn-social-oauth">
                                        <?= $facebookSvg ?>
                                        <span>Facebook</span>
                                    </a>
                                </div>

                                <details class="auth-otp-box" <?= $loginOtpActive ? 'open' : '' ?>>
                                    <summary>
                                        <span>Đăng nhập / Đăng ký bằng Số điện thoại (OTP)</span>
                                        <span style="font-size:.75rem;color:var(--store-gold);">Nhận mã 6 số</span>
                                    </summary>
                                    <div style="margin-top:12px;">
                                        <?php if ($loginOtpActive): ?>
                                            <form method="post" action="auth.php">
                                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                                <input type="hidden" name="action" value="customer_phone_otp_verify">
                                                <input type="hidden" name="purpose" value="login">
                                                <input type="hidden" name="phone" value="<?= $e($phoneOtpPending['phone']) ?>">
                                                <input type="hidden" name="name" value="<?= $e($phoneOtpPending['name'] ?? '') ?>">
                                                <input type="hidden" name="redirect" value="<?= $e($redirect) ?>">
                                                <div style="font-size:.8rem;color:var(--text-secondary);margin-bottom:8px;">
                                                    Nhập mã OTP 6 số cho SĐT <strong><?= $e($phoneOtpPending['phone']) ?></strong>
                                                    <?php if (!empty($phoneOtpPending['demoOtp'])): ?>
                                                        <br><span style="color:var(--store-gold);">Mã OTP thử nghiệm cục bộ: <strong><?= $e($phoneOtpPending['demoOtp']) ?></strong></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="auth-form-row-2">
                                                    <input type="text" name="otp" class="auth-input" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="Nhập 6 số OTP..." required>
                                                    <button type="submit" class="btn-hero-primary" style="padding:10px 14px;justify-content:center;font-size:.84rem;">Xác nhận OTP</button>
                                                </div>
                                            </form>
                                            <form method="post" action="auth.php" style="margin-top:8px;">
                                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                                <input type="hidden" name="action" value="customer_phone_otp_reset">
                                                <button type="submit" style="background:none;border:none;color:var(--text-muted);font-size:.78rem;cursor:pointer;text-decoration:underline;padding:0;">Nhập lại số khác</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="post" action="auth.php">
                                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                                <input type="hidden" name="action" value="customer_phone_otp_send">
                                                <input type="hidden" name="purpose" value="login">
                                                <input type="hidden" name="redirect" value="<?= $e($redirect) ?>">
                                                <div class="auth-form-row-2">
                                                    <input type="tel" name="phone" class="auth-input" placeholder="Số điện thoại (09...)" required>
                                                    <input type="text" name="name" class="auth-input" placeholder="Họ tên (nếu là khách mới)">
                                                </div>
                                                <button type="submit" class="btn-hero-outline" style="width:100%;margin-top:10px;padding:10px;justify-content:center;font-size:.84rem;">
                                                    Gửi mã OTP xác thực
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </details>
                            </div>
                        </div>
                    </div>
                <?php else:
                    $trimmedName = trim((string)$currentUser['name']);
                    $firstChar = function_exists('mb_substr') ? mb_substr($trimmedName, 0, 1) : substr($trimmedName, 0, 1);
                    $avatarInitial = function_exists('mb_strtoupper') ? mb_strtoupper($firstChar) : strtoupper($firstChar);
                ?>
                    <div class="profile-dashboard-layout">
                        <!-- LEFT SIDEBAR -->
                        <aside class="profile-card-base profile-user-card">
                            <div class="profile-avatar-circle">
                                <?php if (!empty($currentUser['avatar_url'])): ?>
                                    <img src="<?= $e($currentUser['avatar_url']) ?>" alt="<?= $e($currentUser['name']) ?>" referrerpolicy="no-referrer">
                                <?php else: ?>
                                    <?= $e($avatarInitial ?: 'V') ?>
                                <?php endif; ?>
                            </div>
                            <h1 class="profile-user-name"><?= $e($currentUser['name']) ?></h1>
                            <div class="profile-user-meta">
                                <div><?= $e($currentUser['email']) ?></div>
                                <div><?= $e($currentUser['phone'] ?: 'Chưa cập nhật SĐT') ?></div>
                                <div style="margin-top:4px;font-size:.76rem">Tham gia: <?= $e(date('d/m/Y', strtotime((string)$currentUser['joined_at']))) ?></div>
                            </div>
                            <div class="profile-tier-badge">
                                <span data-icon="coupons" aria-hidden="true" style="display:inline-flex;align-items:center;"></span>
                                <span><?= $e($currentUser['tier']) ?></span>
                            </div>

                            <div class="profile-stats-grid">
                                <div class="profile-stat-item">
                                    <div class="profile-stat-val"><?= $e($currentUser['orders_count']) ?></div>
                                    <div class="profile-stat-lbl">Đơn hàng</div>
                                </div>
                                <div class="profile-stat-item">
                                    <div class="profile-stat-val" style="color:var(--store-gold);"><?= $e(formatVND($currentUser['total_spent'])) ?></div>
                                    <div class="profile-stat-lbl">Tổng chi tiêu</div>
                                </div>
                            </div>

                            <form method="post" action="auth.php">
                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                <input type="hidden" name="action" value="customer_logout">
                                <button type="submit" class="btn-profile-logout">
                                    <span data-icon="xCircle"></span>
                                    <span>Đăng Xuất Tài Khoản</span>
                                </button>
                            </form>
                        </aside>

                        <!-- RIGHT MAIN CONTENT -->
                        <div class="profile-content-area">
                            <?php if ($error !== ''): ?>
                                <div class="auth-alert auth-alert--error" style="margin-bottom:0" role="alert">
                                    <span data-icon="alertTriangle" style="flex-shrink:0"></span>
                                    <span><?= $e($error) ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($message !== ''): ?>
                                <div class="auth-alert auth-alert--success" style="margin-bottom:0" role="status">
                                    <span data-icon="checkCircle" style="flex-shrink:0"></span>
                                    <span><?= $e($message) ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if ($notifications): ?>
                                <!-- THÔNG BÁO TÀI KHOẢN -->
                                <section class="profile-card-base profile-section-card">
                                    <div class="profile-section-title">
                                        <span>
                                            Thông Báo Đơn Hàng
                                            <?php if ($unreadNotifCount > 0): ?>
                                                <span class="profile-notif-badge"><?= $e($unreadNotifCount) ?> mới</span>
                                            <?php endif; ?>
                                        </span>
                                        <?php if ($unreadNotifCount > 0): ?>
                                            <form method="post" action="auth.php" style="margin:0;">
                                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                                <input type="hidden" name="action" value="customer_notifications_read">
                                                <button type="submit" class="coupon-pill-btn">Đánh dấu đã đọc</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                    <div class="profile-notif-list">
                                        <?php foreach (array_slice($notifications, 0, 6) as $notif): ?>
                                            <div class="profile-notif-item <?= empty($notif['is_read']) ? 'is-unread' : '' ?>">
                                                <div class="profile-notif-body">
                                                    <div class="profile-notif-title"><?= $e($notif['title']) ?></div>
                                                    <div class="profile-notif-msg"><?= $e($notif['message']) ?></div>
                                                    <div class="profile-notif-time"><?= $e(date('d/m/Y H:i', strtotime((string)$notif['created_at']))) ?></div>
                                                </div>
                                                <?php if (!empty($notif['link'])): ?>
                                                    <a href="<?= $e($notif['link']) ?>" class="coupon-pill-btn" style="text-decoration:none; white-space:nowrap;">Xem đơn</a>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </section>
                            <?php endif; ?>

                            <!-- SECTION 1: ĐƠN HÀNG -->
                            <section class="profile-card-base profile-section-card" id="orders-section">
                                <div class="profile-section-title">
                                    <span>Đơn Hàng Của Bạn (<?= $e(count($userOrders)) ?>)</span>
                                    <a href="order-tracking.php" style="font-size:0.82rem; color:var(--store-gold); text-decoration:none; font-weight:600;">
                                        Tra cứu đơn hàng →
                                    </a>
                                </div>

                                <?php if (!$userOrders): ?>
                                    <div style="text-align:center; padding:32px 16px; color:var(--text-muted);">
                                        <h3 style="margin:0 0 6px; color:var(--text-primary); font-family:var(--store-font-heading);">Chưa có đơn hàng nào</h3>
                                        <p style="font-size:0.86rem; margin:0 0 18px;">Khám phá các bộ sưu tập streetwear mới nhất và đặt hàng ngay.</p>
                                        <a href="products.php" class="btn-hero-primary" style="display:inline-flex; padding:10px 22px; font-size:0.85rem; text-decoration:none;">
                                            Mua sắm ngay
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="profile-orders-list">
                                        <?php foreach ($userOrders as $order):
                                            $orderCode = (string)$order['id'];
                                            $orderStatus = (string)$order['order_status'];
                                            $st = $statusMap[$orderStatus] ?? [$orderStatus, 'auth-status-pending'];
                                            $payLabel = $paymentLabels[$order['payment_status'] ?? 'pending'] ?? ($order['payment_status'] ?? 'pending');
                                            $isDetailOpen = ($detailOrderCode === $orderCode || $returnOrderCode === $orderCode);
                                            $canDirectCancel = OrderWorkflow::canCustomerDirectCancel($orderStatus);
                                            $canRequestCancel = OrderWorkflow::canCustomerRequestCancel($orderStatus);
                                            $canConfirmReceipt = OrderWorkflow::canCustomerConfirmReceipt($orderStatus);
                                            $returnWindow = OrderWorkflow::resolveReturnWindow($order);
                                            $canRequestReturn = OrderWorkflow::canCustomerRequestReturn($orderStatus, $order);
                                            $latestCancel = $order['cancel_requests'][0] ?? null;
                                            $latestReturn = $order['return_requests'][0] ?? null;
                                            $safeDomId = preg_replace('/[^A-Za-z0-9_-]/', '', $orderCode);
                                            $paymentStage = $order['payment_stage'] ?? OrderWorkflow::resolvePaymentStage($order);
                                            $isOnlineOrder = !empty($paymentStage['isOnline']);
                                            $isQrPending = !empty($paymentStage['requiresCustomerPayment']);
                                            $orderProofs = $order['payment_proofs'] ?? [];
                                            $showQrBillDrawer = $isQrPending || ($isOnlineOrder && ($orderProofs || ($order['payment_status'] ?? '') === 'paid'));
                                            $sepayQr = $showQrBillDrawer ? (new SepayService(getDatabaseConnection()))->buildQrData($order) : null;
                                            $payStageText = $paymentStage['shortLabel'] ?? $payLabel;
                                        ?>
                                            <article class="profile-order-card" id="order-card-<?= $e($safeDomId) ?>">
                                                <div class="profile-order-top">
                                                    <div>
                                                        <span class="profile-order-id"><?= $e($orderCode) ?></span>
                                                        <span style="font-size:0.76rem; color:var(--text-muted); margin-left:8px;">
                                                            <?= $e(date('d/m/Y H:i', strtotime((string)$order['created_at']))) ?>
                                                        </span>
                                                        <span style="font-size:0.74rem; color:var(--text-secondary); margin-left:8px;">
                                                            · <?= $e($order['payment_method']) ?> (<strong><?= $e($payStageText) ?></strong>)
                                                        </span>
                                                    </div>
                                                    <span class="auth-status-badge <?= $e($st[1]) ?>"><?= $e($st[0]) ?></span>
                                                </div>

                                                <?php if ($orderStatus !== 'cancelled'):
                                                    $stepMap = [
                                                        'pending' => 1, 'cancel_requested' => 1,
                                                        'confirmed' => 2, 'processing' => 2,
                                                        'shipping' => 3,
                                                        'delivered' => 4, 'awaiting_confirmation' => 4,
                                                        'return_requested' => 4, 'return_awaiting_shipment' => 4, 'return_received' => 4,
                                                        'completed' => 5, 'return_completed' => 5,
                                                    ];
                                                    $curStep = $stepMap[$orderStatus] ?? 1;
                                                    $shopeeSteps = [
                                                        1 => ['label' => 'Chờ xác nhận', 'sub' => $curStep === 1 ? 'Đang chờ shop' : date('d/m H:i', strtotime((string)$order['created_at']))],
                                                        2 => ['label' => $orderStatus === 'processing' ? 'Đang đóng gói' : 'Đã xác nhận', 'sub' => !empty($order['confirmed_at']) ? date('d/m H:i', strtotime((string)$order['confirmed_at'])) : 'Shop duyệt đơn'],
                                                        3 => ['label' => 'Đang giao', 'sub' => !empty($order['shipped_at']) ? date('d/m H:i', strtotime((string)$order['shipped_at'])) : (!empty($order['cod_carrier']) ? (string)$order['cod_carrier'] : 'Đơn vị VC')],
                                                        4 => ['label' => 'Giao thành công', 'sub' => !empty($order['delivered_at']) ? date('d/m H:i', strtotime((string)$order['delivered_at'])) : 'Chờ nhận hàng'],
                                                        5 => ['label' => 'Hoàn tất', 'sub' => !empty($order['customer_confirmed_at']) ? date('d/m H:i', strtotime((string)$order['customer_confirmed_at'])) : 'Đã nhận hàng'],
                                                    ];
                                                ?>
                                                    <div class="mini-shopee-stepper" aria-label="Tiến độ xử lý đơn hàng">
                                                        <?php foreach ($shopeeSteps as $idx => $sMeta):
                                                            $isDoneStep = ($idx < $curStep) || ($curStep === 5 && $idx === 5);
                                                            $isWaitStep = ($idx === $curStep && $curStep < 5);
                                                        ?>
                                                            <div class="mini-shopee-step <?= $isDoneStep ? 'is-done' : ($isWaitStep ? 'is-waiting' : '') ?>">
                                                                <span class="mini-shopee-dot"><?= $isDoneStep ? '✓' : $e($idx) ?></span>
                                                                <div>
                                                                    <div style="font-weight:<?= $isWaitStep ? '700' : '600' ?>"><?= $e($sMeta['label']) ?></div>
                                                                    <div style="font-size:.66rem;opacity:.85"><?= $e($sMeta['sub']) ?></div>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                    <?php if ($orderStatus === 'pending' && !$isQrPending): ?>
                                                        <div class="profile-inline-note" style="background:rgba(217,119,6,0.08);border:1px solid rgba(217,119,6,0.28);color:var(--store-gold);">
                                                            <strong>Đang chờ Shop xác nhận:</strong> VAST STUDIO đang kiểm tra đơn hàng của bạn. Bạn có thể bấm <em>Hủy đơn</em> trực tiếp nếu muốn thay đổi trước khi shop xác nhận.
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>

                                                <?php if ($canConfirmReceipt): ?>
                                                    <div class="profile-delivery-callout">
                                                        <strong>Đơn hàng đã được giao hoàn tất</strong>
                                                        <span>Vui lòng kiểm tra kỹ sản phẩm, sau đó xác nhận đã nhận hàng hoặc gửi yêu cầu đổi trả (trong vòng <?= (int)$returnWindow['windowDays'] ?> ngày).</span>
                                                    </div>
                                                <?php elseif ($orderStatus === 'completed' && !$latestReturn): ?>
                                                    <?php if (!empty($returnWindow['eligible'])): ?>
                                                        <div class="profile-inline-note profile-inline-note--info">
                                                            <strong>Hoàn hàng / Đổi trả trong <?= (int)$returnWindow['windowDays'] ?> ngày:</strong>
                                                            Bạn vẫn có thể gửi yêu cầu hoàn hàng nếu sản phẩm có lỗi hoặc không đúng mô tả<?= !empty($returnWindow['deadlineAt']) ? ' (hạn chót: ' . $e(date('d/m/Y H:i', strtotime((string)$returnWindow['deadlineAt']))) . ')' : '' ?>.
                                                        </div>
                                                    <?php elseif (!empty($returnWindow['expired'])): ?>
                                                        <div class="profile-inline-note" style="background:var(--bg-subtle);border:1px solid var(--border-color);color:var(--text-muted);">
                                                            Đã hết thời hạn yêu cầu hoàn hàng / đổi trả (<?= (int)$returnWindow['windowDays'] ?> ngày kể từ lúc nhận hàng).
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>

                                                <?php if ($latestCancel && $latestCancel['status'] === 'rejected' && !empty($latestCancel['admin_note'])): ?>
                                                    <div class="profile-inline-note profile-inline-note--warn">
                                                        <strong>Yêu cầu hủy đơn bị từ chối:</strong> <?= $e($latestCancel['admin_note']) ?>
                                                    </div>
                                                <?php endif; ?>

                                                <?php if (!empty($order['cancel_reason']) && $orderStatus === 'cancelled'): ?>
                                                    <div class="profile-inline-note profile-inline-note--danger">
                                                        <strong>Lý do hủy đơn:</strong> <?= $e($order['cancel_reason']) ?>
                                                        <?php if ((float)($order['refunded_amount'] ?? 0) > 0): ?>
                                                            · <strong>Hoàn tiền:</strong> <?= $e(formatVND($order['refunded_amount'])) ?>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>

                                                <?php if ($latestReturn): ?>
                                                    <div class="profile-inline-note <?= $latestReturn['status'] === 'rejected' ? 'profile-inline-note--danger' : 'profile-inline-note--info' ?>">
                                                        <strong><?= $latestReturn['status'] === 'rejected' ? 'Yêu cầu đổi trả ' . $e($latestReturn['return_code']) . ' bị từ chối:' : 'Đổi trả ' . $e($latestReturn['return_code']) . ' (' . $e(OrderWorkflow::returnStatusLabel((string)$latestReturn['status'])) . '):' ?></strong>
                                                        <?= $e($latestReturn['reason_text']) ?>
                                                        <?php if (!empty($latestReturn['reject_reason'])): ?>
                                                            — <em>Lý do từ chối: <?= $e($latestReturn['reject_reason']) ?></em>
                                                            <?php if ($orderStatus === 'completed'): ?>
                                                                · <strong>Đơn hàng vẫn giữ trạng thái Hoàn tất vì đã giao thành công.</strong>
                                                            <?php endif; ?>
                                                        <?php elseif (!empty($latestReturn['admin_note'])): ?>
                                                            — <em><?= $e($latestReturn['admin_note']) ?></em>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>

                                                <div class="profile-order-items-grid">
                                                    <?php foreach ($order['items'] ?? [] as $item): ?>
                                                        <div class="profile-order-item-row">
                                                            <?php if (!empty($item['image'])): ?>
                                                                <img src="<?= $e($item['image']) ?>" alt="<?= $e($item['name']) ?>" class="profile-order-item-thumb">
                                                            <?php endif; ?>
                                                            <div class="profile-order-item-meta">
                                                                <div class="profile-order-item-name"><?= $e($item['name']) ?></div>
                                                                <div class="profile-order-item-sub">
                                                                    SKU: <?= $e($item['sku'] ?: '—') ?> ·
                                                                    Size <?= $e($item['size'] ?: 'Tiêu chuẩn') ?> ·
                                                                    Màu <?= $e($item['color'] ?: 'Tiêu chuẩn') ?> ·
                                                                    SL: <strong>×<?= $e($item['quantity']) ?></strong>
                                                                </div>
                                                            </div>
                                                            <div class="profile-order-item-price">
                                                                <strong><?= $e(formatVND($item['total_price'])) ?></strong>
                                                                <small><?= $e(formatVND($item['price'])) ?>/sp</small>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>

                                                <div class="profile-order-footer">
                                                    <div>
                                                        <span style="color:var(--text-muted);">Tổng thanh toán:</span>
                                                        <strong style="font-family:var(--store-font-heading); color:var(--store-gold); font-size:1.05rem; margin-left:4px;">
                                                            <?= $e(formatVND($order['total'])) ?>
                                                        </strong>
                                                    </div>
                                                    <div class="profile-order-actions">
                                                        <?php if ($isQrPending && $sepayQr): ?>
                                                            <a href="checkout.php?order=<?= rawurlencode($orderCode) ?>" class="btn-order-confirm" style="background:var(--store-gold);color:#111;text-decoration:none">
                                                                Thanh toán Bước 3 / QR
                                                            </a>
                                                            <button type="button" class="btn-order-outline" onclick="Storefront.toggleCustomerPanel('sepay-qr-panel-<?= $e($safeDomId) ?>')">
                                                                Tải bill nhanh
                                                            </button>
                                                        <?php elseif ($showQrBillDrawer && $sepayQr): ?>
                                                            <button type="button" class="btn-order-outline" onclick="Storefront.toggleCustomerPanel('sepay-qr-panel-<?= $e($safeDomId) ?>')">
                                                                Xem thanh toán &amp; Bill
                                                            </button>
                                                        <?php endif; ?>

                                                        <?php if ($canConfirmReceipt): ?>
                                                            <form method="post" action="auth.php" style="margin:0;" onsubmit="return confirm('Xác nhận bạn đã nhận được đầy đủ hàng và hài lòng với đơn #<?= $e($orderCode) ?>? Trạng thái đơn sẽ chuyển sang Hoàn tất.');">
                                                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                                                <input type="hidden" name="action" value="customer_order_confirm_received">
                                                                <input type="hidden" name="order_code" value="<?= $e($orderCode) ?>">
                                                                <button type="submit" class="btn-order-confirm">
                                                                    Đã nhận được hàng
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>

                                                        <?php if ($canRequestReturn): ?>
                                                            <button type="button" class="btn-order-outline" onclick="Storefront.toggleCustomerPanel('return-panel-<?= $e($safeDomId) ?>')">
                                                                Yêu cầu hoàn hàng / đổi trả
                                                            </button>
                                                        <?php endif; ?>

                                                <?php if ($canDirectCancel): ?>
                                                            <button type="button" class="btn-order-danger-outline" onclick="Storefront.toggleCustomerPanel('cancel-panel-<?= $e($safeDomId) ?>')">
                                                                Hủy đơn
                                                            </button>
                                                        <?php elseif ($canRequestCancel): ?>
                                                            <button type="button" class="btn-order-danger-outline" onclick="Storefront.toggleCustomerPanel('cancel-req-panel-<?= $e($safeDomId) ?>')">
                                                                Yêu cầu hủy đơn
                                                            </button>
                                                        <?php elseif (in_array($orderStatus, ['processing', 'shipping'], true)): ?>
                                                            <span style="font-size:0.75rem; color:var(--text-muted);">Đang xử lý/vận chuyển — không thể hủy trực tiếp</span>
                                                        <?php endif; ?>

                                                        <a href="order-tracking.php?order=<?= rawurlencode($orderCode) ?>" class="btn-card-addcart" style="text-decoration:none; padding:6px 14px; font-size:0.8rem;">
                                                            Theo dõi đơn
                                                        </a>
                                                    </div>
                                                </div>

                                                <?php if ($showQrBillDrawer && $sepayQr): ?>
                                                    <div id="sepay-qr-panel-<?= $e($safeDomId) ?>" class="profile-action-drawer" <?= ($detailOrderCode === $orderCode || $isQrPending) ? '' : 'hidden' ?>>
                                                        <div style="display:grid;gap:14px">
                                                            <?php if ($isQrPending): ?>
                                                                <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap">
                                                                    <div style="background:#fff;padding:8px;border-radius:8px;width:168px;flex-shrink:0;text-align:center">
                                                                        <img src="<?= $e($sepayQr['qrUrl']) ?>" onerror="this.onerror=null;this.src='<?= $e($sepayQr['fallbackQrUrl']) ?>';" alt="QR SePay <?= $e($orderCode) ?>" style="width:100%;height:auto;display:block">
                                                                    </div>
                                                                    <div style="flex:1;min-width:220px;display:grid;gap:6px;font-size:0.82rem">
                                                                        <?php if (!empty($sepayQr['sepayDetected'])): ?>
                                                                            <div class="profile-inline-note profile-inline-note--info" style="margin:0">
                                                                                <strong>SePay đã ghi nhận chuyển khoản (+<?= $e(formatVND($sepayQr['sepayDetectedTx']['amount'] ?? $order['total'])) ?>)</strong> — Đơn hàng đang chờ Admin duyệt xác nhận.
                                                                            </div>
                                                                        <?php else: ?>
                                                                            <div class="profile-inline-note profile-inline-note--warn" style="margin:0">
                                                                                <strong>Chờ thanh toán &amp; Admin duyệt xác nhận</strong> — Quét mã VietQR rồi tải ảnh bill lên bên dưới để tránh tranh chấp.
                                                                            </div>
                                                                        <?php endif; ?>
                                                                        <div>Ngân hàng: <strong><?= $e($sepayQr['bankName']) ?></strong></div>
                                                                        <div>Số tài khoản: <strong style="font-family:monospace;color:var(--store-gold)"><?= $e($sepayQr['bankAccount']) ?></strong></div>
                                                                        <div>Chủ tài khoản: <strong><?= $e($sepayQr['bankOwner']) ?></strong></div>
                                                                        <div>Số tiền: <strong><?= $e(formatVND($order['total'])) ?></strong></div>
                                                                        <div>Nội dung CK: <strong style="font-family:monospace;color:var(--store-gold)"><?= $e($sepayQr['transferContent']) ?></strong></div>
                                                                        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:4px">
                                                                            <button type="button" class="btn-order-confirm" onclick="Storefront.checkCustomerOrderSepay('<?= $e($orderCode) ?>', this)">Kiểm tra SePay</button>
                                                                            <button type="button" class="btn-order-outline" onclick="Storefront.copyToClipboard('<?= $e($sepayQr['transferContent']) ?>', 'Đã chép nội dung CK!')">Chép nội dung</button>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            <?php elseif (($order['payment_status'] ?? '') === 'paid'): ?>
                                                                <div class="profile-inline-note" style="margin:0;background:rgba(16,185,129,.12);border-color:rgba(16,185,129,.35);color:#10b981">
                                                                    <strong>Admin đã duyệt xác nhận thanh toán</strong>
                                                                    <?php if (!empty($order['payment_transaction_code'])): ?>
                                                                        · Mã GD: <code><?= $e($order['payment_transaction_code']) ?></code>
                                                                    <?php endif; ?>
                                                                </div>
                                                            <?php endif; ?>

                                                            <?php if ($orderProofs): ?>
                                                                <div style="display:grid;gap:8px">
                                                                    <strong style="font-size:0.82rem">Lịch sử ảnh bill chuyển khoản đã tải lên (<?= $e(count($orderProofs)) ?>):</strong>
                                                                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px">
                                                                        <?php foreach ($orderProofs as $pf):
                                                                            $pfStatus = (string)($pf['status'] ?? 'pending_review');
                                                                            $pfLabel = $pfStatus === 'approved' ? 'Admin đã duyệt' : ($pfStatus === 'rejected' ? 'Cần tải lại' : 'Chờ Admin duyệt');
                                                                            $pfColor = $pfStatus === 'approved' ? '#10b981' : ($pfStatus === 'rejected' ? '#ef4444' : 'var(--store-gold)');
                                                                        ?>
                                                                            <div style="display:flex;gap:10px;align-items:flex-start;padding:8px;border:1px solid var(--border-color);border-radius:8px;background:var(--bg-surface)">
                                                                                <a href="<?= $e($pf['file_path']) ?>" target="_blank" rel="noopener">
                                                                                    <img src="<?= $e($pf['file_path']) ?>" alt="Bill <?= $e($orderCode) ?>" style="width:58px;height:70px;object-fit:cover;border-radius:6px;border:1px solid var(--border-color)">
                                                                                </a>
                                                                                <div style="font-size:0.76rem;display:grid;gap:3px">
                                                                                    <strong style="color:<?= $pfColor ?>"><?= $e($pfLabel) ?></strong>
                                                                                    <span style="color:var(--text-muted)"><?= $e(date('d/m/Y H:i', strtotime((string)$pf['created_at']))) ?></span>
                                                                                    <?php if (!empty($pf['note'])): ?><span>Ghi chú: <?= $e($pf['note']) ?></span><?php endif; ?>
                                                                                    <?php if (!empty($pf['admin_note'])): ?><span style="color:<?= $pfColor ?>">Admin: <?= $e($pf['admin_note']) ?></span><?php endif; ?>
                                                                                </div>
                                                                            </div>
                                                                        <?php endforeach; ?>
                                                                    </div>
                                                                </div>
                                                            <?php endif; ?>

                                                            <?php if ($isQrPending): ?>
                                                                <form method="post" action="auth.php" enctype="multipart/form-data" style="border-top:1px dashed var(--border-color);padding-top:12px;display:grid;gap:10px">
                                                                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                                                    <input type="hidden" name="action" value="customer_payment_proof_upload">
                                                                    <input type="hidden" name="order_code" value="<?= $e($orderCode) ?>">
                                                                    <strong style="font-size:0.84rem;color:var(--text-primary)">Tải ảnh bill chuyển khoản lên (chờ Admin xác nhận)</strong>
                                                                    <div class="checkout-form-grid">
                                                                        <div>
                                                                            <label class="checkout-label">Ảnh chụp bill ngân hàng (JPG/PNG/WEBP, tối đa 5MB) <span class="required">*</span></label>
                                                                            <input type="file" name="bill_image" accept="image/jpeg,image/png,image/webp" required class="checkout-input" style="padding:7px 10px;">
                                                                        </div>
                                                                        <div>
                                                                            <label class="checkout-label">Ghi chú / Mã GD (tùy chọn)</label>
                                                                            <input type="text" name="note" maxlength="300" class="checkout-input" placeholder="VD: Đã CK lúc 13:05 từ MB...">
                                                                        </div>
                                                                    </div>
                                                                    <div class="profile-drawer-btns">
                                                                        <button type="submit" class="btn-order-confirm">Tải Bill Lên Xác Minh</button>
                                                                    </div>
                                                                </form>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>

                                                <?php if ($canDirectCancel): ?>
                                                    <div id="cancel-panel-<?= $e($safeDomId) ?>" class="profile-action-drawer" hidden>
                                                        <form method="post" action="auth.php" onsubmit="return confirm('Xác nhận hủy đơn hàng #<?= $e($orderCode) ?>? Hành động này không thể hoàn tác.');">
                                                            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                                            <input type="hidden" name="action" value="customer_order_cancel">
                                                            <input type="hidden" name="order_code" value="<?= $e($orderCode) ?>">
                                                            <label class="checkout-label">Lý do hủy đơn <span class="required">*</span></label>
                                                            <textarea name="reason" class="checkout-input" rows="2" required minlength="5" placeholder="Nhập lý do hủy đơn (ví dụ: Đổi ý, đặt nhầm size/màu, đổi địa chỉ...)"></textarea>
                                                            <div class="profile-drawer-btns">
                                                                <button type="button" class="btn-order-outline" onclick="Storefront.toggleCustomerPanel('cancel-panel-<?= $e($safeDomId) ?>', false)">Đóng</button>
                                                                <button type="submit" class="btn-order-danger">Xác nhận hủy đơn</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                <?php endif; ?>

                                                <?php if ($canRequestCancel): ?>
                                                    <div id="cancel-req-panel-<?= $e($safeDomId) ?>" class="profile-action-drawer" hidden>
                                                        <form method="post" action="auth.php" onsubmit="return confirm('Đơn hàng đã được Admin xác nhận. Gửi yêu cầu hủy để Admin xem xét?');">
                                                            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                                            <input type="hidden" name="action" value="customer_order_cancel_request">
                                                            <input type="hidden" name="order_code" value="<?= $e($orderCode) ?>">
                                                            <label class="checkout-label">Lý do yêu cầu hủy đơn <span class="required">*</span></label>
                                                            <textarea name="reason" class="checkout-input" rows="2" required minlength="5" placeholder="Nhập lý do để Admin kiểm tra và phê duyệt hủy đơn..."></textarea>
                                                            <div class="profile-drawer-btns">
                                                                <button type="button" class="btn-order-outline" onclick="Storefront.toggleCustomerPanel('cancel-req-panel-<?= $e($safeDomId) ?>', false)">Đóng</button>
                                                                <button type="submit" class="btn-order-danger">Gửi yêu cầu hủy</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                <?php endif; ?>

                                                <?php if ($canRequestReturn): ?>
                                                    <div id="return-panel-<?= $e($safeDomId) ?>" class="profile-action-drawer" <?= $returnOrderCode === $orderCode ? '' : 'hidden' ?>>
                                                        <h4 style="margin:0 0 10px; font-size:0.95rem;">Gửi Yêu Cầu Đổi Trả Hàng — #<?= $e($orderCode) ?></h4>
                                                        <form method="post" action="auth.php" enctype="multipart/form-data">
                                                            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                                            <input type="hidden" name="action" value="customer_return_submit">
                                                            <input type="hidden" name="order_code" value="<?= $e($orderCode) ?>">

                                                            <div style="margin-bottom:12px;">
                                                                <label class="checkout-label">1. Chọn sản phẩm và số lượng muốn đổi trả <span class="required">*</span></label>
                                                                <div class="profile-return-items-pick">
                                                                    <?php
                                                                    $orderItemsCount = count($order['items'] ?? []);
                                                                    foreach ($order['items'] ?? [] as $idx => $item):
                                                                        $defaultReturnQty = ($orderItemsCount === 1 || $idx === 0) ? 1 : 0;
                                                                    ?>
                                                                        <div class="profile-return-pick-row">
                                                                            <div>
                                                                                <strong><?= $e($item['name']) ?></strong>
                                                                                <div style="font-size:0.75rem; color:var(--text-muted);">
                                                                                    SKU: <?= $e($item['sku'] ?: '—') ?> · Size <?= $e($item['size'] ?: '—') ?> · Màu <?= $e($item['color'] ?: '—') ?> (Đã mua: <?= $e($item['quantity']) ?>)
                                                                                </div>
                                                                            </div>
                                                                            <label style="display:flex; align-items:center; gap:6px; font-size:0.8rem;">
                                                                                <span>SL trả:</span>
                                                                                <input type="number" name="return_qty[<?= (int)$item['order_item_id'] ?>]" min="0" max="<?= (int)$item['quantity'] ?>" value="<?= $defaultReturnQty ?>" class="checkout-input" style="width:70px; padding:6px 8px; text-align:center;">
                                                                            </label>
                                                                        </div>
                                                                    <?php endforeach; ?>
                                                                </div>
                                                            </div>

                                                            <div class="checkout-form-grid">
                                                                <div>
                                                                    <label class="checkout-label">2. Lý do đổi trả <span class="required">*</span></label>
                                                                    <select name="reason_code" class="checkout-input" required>
                                                                        <option value="">-- Chọn lý do --</option>
                                                                        <?php foreach ($returnReasons as $rCode => $rLabel): ?>
                                                                            <option value="<?= $e($rCode) ?>"><?= $e($rLabel) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </div>
                                                                <div>
                                                                    <label class="checkout-label">3. Hình ảnh thực tế (bắt buộc 1–5 ảnh JPG/PNG/WEBP) <span class="required">*</span></label>
                                                                    <input type="file" name="return_images[]" accept="image/jpeg,image/png,image/webp" multiple required class="checkout-input" style="padding:7px 10px;">
                                                                </div>
                                                                <div class="form-group-full">
                                                                    <label class="checkout-label">4. Mô tả chi tiết vấn đề <span class="required">*</span></label>
                                                                    <textarea name="description" class="checkout-input" rows="2" required minlength="8" placeholder="Mô tả chi tiết lỗi/hư hỏng hoặc sản phẩm muốn đổi sang size/màu khác..."></textarea>
                                                                </div>
                                                            </div>

                                                            <div class="profile-drawer-btns">
                                                                <button type="button" class="btn-order-outline" onclick="Storefront.toggleCustomerPanel('return-panel-<?= $e($safeDomId) ?>', false)">Đóng</button>
                                                                <button type="submit" class="btn-hero-primary" style="padding:9px 18px; font-size:0.82rem;">Gửi yêu cầu đổi trả</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                <?php endif; ?>

                                                <details class="profile-order-details" <?= $isDetailOpen ? 'open' : '' ?>>
                                                    <summary>Chi tiết đơn hàng, thanh toán &amp; lịch sử xử lý (<?= $e(count($order['history'] ?? [])) ?> mốc)</summary>
                                                    <div class="profile-details-grid">
                                                        <div>
                                                            <div class="profile-detail-block-title">Thông tin giao hàng &amp; thanh toán</div>
                                                            <div class="profile-detail-lines">
                                                                <div><strong>Người nhận:</strong> <?= $e($order['customer_name']) ?> — <?= $e($order['customer_phone']) ?></div>
                                                                <div><strong>Địa chỉ:</strong> <?= $e($order['shipping_address']) ?></div>
                                                                <div><strong>Vận chuyển:</strong> <?= $e($order['shipping_method']) ?> (<?php if ((float)($order['shipping_discount'] ?? 0) > 0): ?><s style="opacity:.6;"><?= $e(formatVND($order['raw_shipping_fee'] ?? ((float)$order['shipping_fee'] + (float)$order['shipping_discount']))) ?></s> → <?php endif; ?><?= (float)$order['shipping_fee'] == 0.0 ? 'Miễn phí' : $e(formatVND($order['shipping_fee'])) ?>)</div>
                                                                <div><strong>Tạm tính:</strong> <?= $e(formatVND($order['subtotal'])) ?><?php if ((float)$order['discount'] > 0): ?> · <strong>Giảm giá:</strong> -<?= $e(formatVND($order['discount'])) ?><?php endif; ?><?php if ((float)($order['shipping_discount'] ?? 0) > 0): ?> · <strong>Free Ship:</strong> -<?= $e(formatVND($order['shipping_discount'])) ?><?php endif; ?><?= !empty($order['coupon_code']) ? ' (' . $e($order['coupon_code']) . ')' : '' ?></div>
                                                                <?php if (!empty($order['note'])): ?>
                                                                    <div><strong>Ghi chú:</strong> <?= $e($order['note']) ?></div>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="profile-detail-block-title">Lịch sử xử lý đơn hàng</div>
                                                            <div class="profile-timeline">
                                                                <?php foreach ($order['history'] ?? [] as $h): ?>
                                                                    <div class="profile-timeline-row">
                                                                        <span class="profile-timeline-dot"></span>
                                                                        <div>
                                                                            <div style="font-weight:700; font-size:0.8rem; color:var(--text-primary);">
                                                                                <?= $e(OrderWorkflow::statusLabel((string)$h['status'])) ?>
                                                                                <span style="font-weight:400; color:var(--text-muted); margin-left:6px;"><?= $e(date('d/m/Y H:i', strtotime((string)$h['created_at']))) ?></span>
                                                                            </div>
                                                                            <div style="font-size:0.76rem; color:var(--text-secondary);">
                                                                                <?= $e($h['note'] ?: '') ?> · <em><?= $e($h['resolved_actor'] ?? 'Hệ thống') ?></em>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <?php foreach ($order['return_requests'] ?? [] as $ret): ?>
                                                        <div class="profile-return-detail-box">
                                                            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:6px;">
                                                                <strong>Phiếu đổi trả #<?= $e($ret['return_code']) ?></strong>
                                                                <span class="auth-status-badge auth-status-processing"><?= $e(OrderWorkflow::returnStatusLabel((string)$ret['status'])) ?></span>
                                                            </div>
                                                            <div style="font-size:0.8rem; color:var(--text-secondary); margin-bottom:6px;">
                                                                <strong>Lý do:</strong> <?= $e($ret['reason_text']) ?> — <?= $e($ret['description']) ?>
                                                            </div>
                                                            <?php if (!empty($ret['items'])): ?>
                                                                <div style="font-size:0.78rem; color:var(--text-secondary); margin-bottom:8px;">
                                                                    <strong>Sản phẩm trả:</strong>
                                                                    <?= $e(implode(', ', array_map(static fn (array $ri): string => $ri['product_name'] . ' (' . ($ri['size'] ?: '-') . '/' . ($ri['color'] ?: '-') . ') ×' . $ri['quantity'], $ret['items']))) ?>
                                                                </div>
                                                            <?php endif; ?>
                                                            <?php if (!empty($ret['images'])): ?>
                                                                <div class="profile-return-thumbs">
                                                                    <?php foreach ($ret['images'] as $img): ?>
                                                                        <a href="<?= $e($img['file_path']) ?>" target="_blank" rel="noopener">
                                                                            <img src="<?= $e($img['file_path']) ?>" alt="Ảnh đổi trả">
                                                                        </a>
                                                                    <?php endforeach; ?>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </details>
                                            </article>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </section>

                            <!-- SECTION 2: VOUCHER THÀNH VIÊN -->
                            <?php
                            $todayVoucher = date('Y-m-d');
                            $visibleVouchers = array_values(array_filter($activeCoupons, static function (array $cp) use ($todayVoucher): bool {
                                if (($cp['status'] ?? 'active') !== 'active') return false;
                                if (!empty($cp['startDate']) && $cp['startDate'] > $todayVoucher) return false;
                                if (!empty($cp['expiryDate']) && $cp['expiryDate'] < $todayVoucher) return false;
                                $lim = (int)($cp['usageLimit'] ?? 0);
                                $use = (int)($cp['usageCount'] ?? 0);
                                return $lim <= 0 || $use < $lim;
                            }));
                            ?>
                            <section class="profile-card-base profile-section-card">
                                <div class="profile-section-title">
                                    <span>Kho Voucher Ưu Đãi</span>
                                    <span class="method-badge-rec"><?= $e(count($visibleVouchers)) ?> mã khả dụng</span>
                                </div>
                                <?php if (!$visibleVouchers): ?>
                                    <p style="font-size:0.84rem;color:var(--text-muted);margin:0;">Hiện chưa có mã voucher nào đang mở.</p>
                                <?php else: ?>
                                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:14px;">
                                        <?php foreach ($visibleVouchers as $cp):
                                            $cpCat = (string)($cp['voucherCategory'] ?? 'discount');
                                            $accent = $cpCat === 'freeship' ? 'var(--store-emerald)' : ($cpCat === 'combined' ? '#a855f7' : 'var(--store-gold)');
                                            $catLabel = $cpCat === 'freeship' ? 'Free Ship' : ($cpCat === 'combined' ? 'Giảm giá + Free Ship' : 'Giảm giá đơn');
                                        ?>
                                            <div style="background:var(--bg-subtle); border:1px dashed <?= $accent ?>; border-radius:var(--radius-md); padding:14px; display:flex; justify-content:space-between; align-items:center; gap:10px;">
                                                <div>
                                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                                        <strong style="font-family:monospace; color:<?= $accent ?>; font-size:1.02rem;"><?= $e($cp['code']) ?></strong>
                                                        <span style="font-size:0.68rem;padding:2px 6px;border-radius:99px;background:rgba(255,255,255,0.06);color:var(--text-secondary);"><?= $e($catLabel) ?></span>
                                                    </div>
                                                    <div style="font-size:0.78rem; color:var(--text-secondary); margin-top:4px;"><?= $e($cp['description'] ?: 'Ưu đãi thành viên VAST STUDIO') ?></div>
                                                    <div style="font-size:0.7rem; color:var(--text-muted); margin-top:4px;">
                                                        Đơn tối thiểu <?= $e(formatVND($cp['minOrder'])) ?>
                                                        <?= !empty($cp['expiryDate']) ? ' · HSD: ' . $e(date('d/m/Y', strtotime((string)$cp['expiryDate']))) : '' ?>
                                                    </div>
                                                </div>
                                                <button type="button" class="coupon-pill-btn" onclick="Storefront.copyToClipboard('<?= $e($cp['code']) ?>', 'Đã sao chép mã <?= $e($cp['code']) ?>!')">
                                                    Sao chép
                                                </button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </section>

                            <!-- SECTION 3: KẾT NỐI TÀI KHOẢN (GOOGLE / FACEBOOK / SĐT) -->
                            <?php
                            $linkOtpActive = is_array($phoneOtpPending) && ($phoneOtpPending['purpose'] ?? '') === 'link';
                            $isSyntheticEmail = str_ends_with(strtolower((string)$currentUser['email']), '@member.vaststudio.local');
                            ?>
                            <section class="profile-card-base profile-section-card" id="connections-section">
                                <div class="profile-section-title">
                                    <span>Kết Nối Tài Khoản &amp; Xác Thực SĐT</span>
                                    <span style="font-size:.76rem;color:var(--text-muted);font-weight:500;">Đăng nhập 1 chạm hoặc bảo mật SĐT</span>
                                </div>
                                <div class="profile-connections-grid">
                                    <div class="profile-connection-row">
                                        <div class="profile-connection-info">
                                            <?= $googleSvg ?>
                                            <div>
                                                <div style="font-weight:700;font-size:.88rem;color:var(--text-primary);">Google</div>
                                                <div style="font-size:.76rem;color:var(--text-secondary);">
                                                    <?= !empty($currentUser['google_id']) ? 'Đã liên kết tài khoản Google' : 'Chưa liên kết' ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php if (!empty($currentUser['google_id'])): ?>
                                            <form method="post" action="auth.php" style="margin:0;">
                                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                                <input type="hidden" name="action" value="customer_oauth_unlink">
                                                <input type="hidden" name="provider" value="google">
                                                <button type="submit" class="btn-order-danger-outline" onclick="return confirm('Gỡ liên kết tài khoản Google?')">Gỡ liên kết</button>
                                            </form>
                                        <?php else: ?>
                                            <a href="auth.php?oauth=google_start&amp;mode=link" class="btn-order-outline" style="text-decoration:none;">Liên kết Google</a>
                                        <?php endif; ?>
                                    </div>

                                    <div class="profile-connection-row">
                                        <div class="profile-connection-info">
                                            <?= $facebookSvg ?>
                                            <div>
                                                <div style="font-weight:700;font-size:.88rem;color:var(--text-primary);">Facebook</div>
                                                <div style="font-size:.76rem;color:var(--text-secondary);">
                                                    <?= !empty($currentUser['facebook_id']) ? 'Đã liên kết tài khoản Facebook' : 'Chưa liên kết' ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php if (!empty($currentUser['facebook_id'])): ?>
                                            <form method="post" action="auth.php" style="margin:0;">
                                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                                <input type="hidden" name="action" value="customer_oauth_unlink">
                                                <input type="hidden" name="provider" value="facebook">
                                                <button type="submit" class="btn-order-danger-outline" onclick="return confirm('Gỡ liên kết tài khoản Facebook?')">Gỡ liên kết</button>
                                            </form>
                                        <?php else: ?>
                                            <a href="auth.php?oauth=facebook_start&amp;mode=link" class="btn-order-outline" style="text-decoration:none;">Liên kết Facebook</a>
                                        <?php endif; ?>
                                    </div>

                                    <div class="profile-connection-row" style="align-items:flex-start;">
                                        <div class="profile-connection-info">
                                            <span data-icon="phone" style="color:var(--store-gold);"></span>
                                            <div>
                                                <div style="font-weight:700;font-size:.88rem;color:var(--text-primary);">
                                                    Số điện thoại
                                                    <?php if (!empty($currentUser['phone_verified'])): ?>
                                                        <span class="auth-status-badge auth-status-completed" style="font-size:.7rem;padding:2px 8px;margin-left:6px;">Đã xác thực OTP</span>
                                                    <?php else: ?>
                                                        <span class="auth-status-badge auth-status-pending" style="font-size:.7rem;padding:2px 8px;margin-left:6px;">Chưa xác thực</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div style="font-size:.76rem;color:var(--text-secondary);">
                                                    <?= $e($currentUser['phone'] ?: 'Chưa gắn số điện thoại') ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div style="min-width:260px;flex:1;max-width:420px;">
                                            <?php if ($linkOtpActive): ?>
                                                <form method="post" action="auth.php" style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
                                                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                                    <input type="hidden" name="action" value="customer_phone_otp_verify">
                                                    <input type="hidden" name="purpose" value="link">
                                                    <input type="hidden" name="phone" value="<?= $e($phoneOtpPending['phone']) ?>">
                                                    <input type="text" name="otp" class="checkout-input" style="width:140px;" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="OTP 6 số..." required>
                                                    <button type="submit" class="btn-order-confirm">Xác thực OTP</button>
                                                </form>
                                                <?php if (!empty($phoneOtpPending['demoOtp'])): ?>
                                                    <div style="font-size:.75rem;color:var(--store-gold);text-align:right;margin-top:4px;">Mã OTP thử nghiệm: <strong><?= $e($phoneOtpPending['demoOtp']) ?></strong></div>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <form method="post" action="auth.php" style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
                                                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                                    <input type="hidden" name="action" value="customer_phone_otp_send">
                                                    <input type="hidden" name="purpose" value="link">
                                                    <input type="tel" name="phone" class="checkout-input" style="flex:1;min-width:150px;" value="<?= $e($currentUser['phone']) ?>" placeholder="Nhập SĐT để xác thực OTP..." required>
                                                    <button type="submit" class="btn-order-outline">Gửi OTP xác thực</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <!-- SECTION 4: CẬP NHẬT THÔNG TIN -->
                            <section class="profile-card-base profile-section-card">
                                <div class="profile-section-title">
                                    <span>Cập Nhật Thông Tin Cá Nhân</span>
                                </div>
                                <form method="post" action="auth.php">
                                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                    <input type="hidden" name="action" value="customer_profile_update">
                                    <div class="checkout-form-grid">
                                        <div>
                                            <label class="checkout-label" for="prof-name">Họ và tên <span class="required">*</span></label>
                                            <input type="text" id="prof-name" name="name" class="checkout-input" value="<?= $e($currentUser['name']) ?>" required minlength="2">
                                        </div>
                                        <div>
                                            <label class="checkout-label" for="prof-phone">Số điện thoại</label>
                                            <input type="tel" id="prof-phone" name="phone" class="checkout-input" value="<?= $e($currentUser['phone']) ?>" placeholder="0912 345 678">
                                        </div>
                                        <div>
                                            <label class="checkout-label" for="prof-email">Email <?= $isSyntheticEmail ? '(Bổ sung email thật)' : 'đăng nhập' ?></label>
                                            <input type="email" id="prof-email" name="email" class="checkout-input auth-input" value="<?= $e($isSyntheticEmail ? '' : $currentUser['email']) ?>" placeholder="<?= $isSyntheticEmail ? 'Nhập email thật của bạn...' : '' ?>" <?= $isSyntheticEmail ? '' : 'readonly' ?>>
                                        </div>
                                        <div>
                                            <label class="checkout-label" for="prof-city">Địa chỉ / Tỉnh thành</label>
                                            <input type="text" id="prof-city" name="city" class="checkout-input" value="<?= $e($currentUser['address'] !== '' ? $currentUser['address'] : $currentUser['city']) ?>" placeholder="VD: Hà Nội hoặc địa chỉ giao hàng mặc định">
                                        </div>
                                    </div>
                                    <div style="margin-top:18px; text-align:right;">
                                        <button type="submit" class="btn-hero-primary" style="padding:11px 22px; font-size:0.86rem;">
                                            Lưu Thay Đổi
                                        </button>
                                    </div>
                                </form>
                            </section>

                            <!-- SECTION 4: ĐỔI MẬT KHẨU -->
                            <section class="profile-card-base profile-section-card">
                                <div class="profile-section-title">
                                    <span>Bảo Mật &amp; Đổi Mật Khẩu</span>
                                </div>
                                <form method="post" action="auth.php">
                                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                    <input type="hidden" name="action" value="customer_password_change">
                                    <div class="checkout-form-grid">
                                        <div class="form-group-full">
                                            <label class="checkout-label" for="cur-password">Mật khẩu hiện tại <span class="required">*</span></label>
                                            <div class="auth-input-wrap">
                                                <input type="password" id="cur-password" name="current_password" class="auth-input auth-input--password" autocomplete="current-password" required>
                                                <button type="button" class="btn-toggle-eye" aria-label="Hiện hoặc ẩn mật khẩu" onclick="Storefront.togglePasswordVisibility('cur-password', this)">
                                                    <span data-icon="eye"></span>
                                                </button>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="checkout-label" for="new-password">Mật khẩu mới (tối thiểu 6 ký tự) <span class="required">*</span></label>
                                            <div class="auth-input-wrap">
                                                <input type="password" id="new-password" name="new_password" class="auth-input auth-input--password" autocomplete="new-password" required minlength="6">
                                                <button type="button" class="btn-toggle-eye" aria-label="Hiện hoặc ẩn mật khẩu" onclick="Storefront.togglePasswordVisibility('new-password', this)">
                                                    <span data-icon="eye"></span>
                                                </button>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="checkout-label" for="confirm-new-password">Nhập lại mật khẩu mới <span class="required">*</span></label>
                                            <div class="auth-input-wrap">
                                                <input type="password" id="confirm-new-password" name="new_password_confirm" class="auth-input auth-input--password" autocomplete="new-password" required minlength="6">
                                                <button type="button" class="btn-toggle-eye" aria-label="Hiện hoặc ẩn mật khẩu" onclick="Storefront.togglePasswordVisibility('confirm-new-password', this)">
                                                    <span data-icon="eye"></span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div style="margin-top:18px; text-align:right;">
                                        <button type="submit" class="btn-hero-primary" style="padding:11px 22px; font-size:0.86rem;">
                                            Đổi Mật Khẩu
                                        </button>
                                    </div>
                                </form>
                            </section>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

<?php
include __DIR__ . '/../partials/footer.php';
?>
