<?php

require_once __DIR__ . '/../models/CustomerAuthModel.php';
require_once __DIR__ . '/../models/OrderService.php';
require_once __DIR__ . '/../models/SocialAuthService.php';

class AuthController
{
    private CustomerAuthModel $model;
    private OrderService $orderService;
    private SocialAuthService $socialAuth;

    public function __construct(CustomerAuthModel $model, ?OrderService $orderService = null, ?SocialAuthService $socialAuth = null)
    {
        $this->model = $model;
        $db = getDatabaseConnection();
        $this->orderService = $orderService ?? new OrderService($db);
        $this->socialAuth = $socialAuth ?? new SocialAuthService($db);
    }

    public function handleRequest(): array
    {
        if (empty($_SESSION['customer_csrf'])) {
            $_SESSION['customer_csrf'] = bin2hex(random_bytes(32));
        }

        $error = '';
        $message = (string)($_SESSION['customer_flash_success'] ?? '');
        unset($_SESSION['customer_flash_success']);

        $activeTab = ($_GET['tab'] ?? 'login') === 'register' ? 'register' : 'login';
        $redirect = $this->sanitizeRedirect((string)($_GET['redirect'] ?? $_POST['redirect'] ?? ''));
        $oauthSetupHint = null;
        $oldInput = [
            'login_identifier' => '',
            'reg_name' => '',
            'reg_phone' => '',
            'reg_email' => '',
            'reg_city' => 'Hà Nội',
        ];

        $oauthAction = trim((string)($_GET['oauth'] ?? ''));
        if ($oauthAction !== '') {
            try {
                $this->handleOAuthGet($oauthAction, $redirect);
            } catch (InvalidArgumentException $exception) {
                $error = $exception->getMessage();
                if (in_array($oauthAction, ['google_start', 'facebook_start'], true)) {
                    $prov = $oauthAction === 'google_start' ? 'google' : 'facebook';
                    if (!$this->socialAuth->isConfigured($prov)) {
                        $oauthSetupHint = $prov;
                    }
                }
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = (string)($_POST['action'] ?? '');
            if ($action === 'customer_register') {
                $activeTab = 'register';
                $oldInput['reg_name'] = trim((string)($_POST['name'] ?? ''));
                $oldInput['reg_phone'] = trim((string)($_POST['phone'] ?? ''));
                $oldInput['reg_email'] = trim((string)($_POST['email'] ?? ''));
                $oldInput['reg_city'] = trim((string)($_POST['city'] ?? 'Hà Nội'));
            } elseif ($action === 'customer_login') {
                $activeTab = 'login';
                $oldInput['login_identifier'] = trim((string)($_POST['identifier'] ?? ''));
            }

            try {
                $this->handlePost($redirect);
            } catch (InvalidArgumentException $exception) {
                $error = $exception->getMessage();
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    $error = 'Email hoặc số điện thoại này đã tồn tại trên hệ thống.';
                } else {
                    throw $exception;
                }
            }
        }

        $currentUser = null;
        $userOrders = [];
        $notifications = [];
        $sessionUserId = (int)($_SESSION['customer_user_id'] ?? 0);
        if ($sessionUserId > 0) {
            $currentUser = $this->model->getProfile($sessionUserId);
            if ($currentUser) {
                $this->storeSessionUser($currentUser);
                $userOrders = $this->orderService->getCustomerOrdersDetailed($sessionUserId);
                $notifications = $this->orderService->getNotifications('customer', $sessionUserId, 10);
            } else {
                $this->clearSessionUser();
            }
        }

        return [
            'dbError' => false,
            'csrf' => $_SESSION['customer_csrf'],
            'error' => $error,
            'message' => $message,
            'activeTab' => $activeTab,
            'redirect' => $redirect,
            'oldInput' => $oldInput,
            'currentUser' => $currentUser,
            'userOrders' => $userOrders,
            'notifications' => $notifications,
            'activeCoupons' => $this->orderService->getActivePublicCoupons(),
            'returnOrderCode' => trim((string)($_GET['return_order'] ?? '')),
            'detailOrderCode' => trim((string)($_GET['detail_order'] ?? '')),
            'oauthConfig' => $this->socialAuth->getProviderStatus(),
            'oauthSetupHint' => $oauthSetupHint,
            'phoneOtpPending' => is_array($_SESSION['phone_otp_pending'] ?? null) ? $_SESSION['phone_otp_pending'] : null,
            'isLocalRequest' => $this->socialAuth->isLocalRequest(),
        ];
    }

    private function handleOAuthGet(string $oauthAction, string $redirect): void
    {
        if (in_array($oauthAction, ['google_start', 'facebook_start'], true)) {
            $provider = $oauthAction === 'google_start' ? 'google' : 'facebook';
            $mode = ($_GET['mode'] ?? 'login') === 'link' ? 'link' : 'login';
            if ($mode === 'link') {
                $this->requireAuthenticatedCustomer();
            }
            if (!$this->socialAuth->isConfigured($provider)) {
                $label = $provider === 'google' ? 'Google' : 'Facebook';
                $envKeys = $provider === 'google'
                    ? 'GOOGLE_CLIENT_ID & GOOGLE_CLIENT_SECRET'
                    : 'FACEBOOK_APP_ID & FACEBOOK_APP_SECRET';
                $cb = $this->socialAuth->getProviderStatus()[$provider . 'Callback'] ?? '';
                throw new InvalidArgumentException(
                    "Đăng nhập {$label} thật chưa có {$envKeys}. Vui lòng nhập khóa {$label} OAuth trong .env hoặc Admin → Cài đặt hệ thống (Redirect URI: {$cb})."
                );
            }
            header('Location: ' . $this->socialAuth->buildAuthorizeUrl($provider, $mode, $redirect), true, 302);
            exit;
        }

        if (in_array($oauthAction, ['google_callback', 'facebook_callback'], true)) {
            $provider = $oauthAction === 'google_callback' ? 'google' : 'facebook';
            if (!empty($_GET['error'])) {
                throw new InvalidArgumentException('Bạn đã hủy đăng nhập/liên kết qua ' . ucfirst($provider) . '.');
            }
            $profile = $this->socialAuth->exchangeCodeForProfile(
                $provider,
                (string)($_GET['code'] ?? ''),
                (string)($_GET['state'] ?? '')
            );
            $this->completeOAuthProfile($profile);
        }
    }

    private function completeOAuthProfile(array $profile): void
    {
        $provider = (string)$profile['provider'];
        $providerLabel = $provider === 'google' ? 'Google' : 'Facebook';
        $mode = (string)($profile['mode'] ?? 'login');
        $redirect = $this->sanitizeRedirect((string)($profile['redirect'] ?? ''));

        if ($mode === 'link') {
            $userId = $this->requireAuthenticatedCustomer();
            $updated = $this->model->linkOAuthProvider(
                $userId,
                $provider,
                (string)$profile['provider_id'],
                (string)($profile['avatar_url'] ?? '')
            );
            $this->storeSessionUser($updated);
            $_SESSION['customer_flash_success'] = "Đã liên kết tài khoản {$providerLabel} với hồ sơ của bạn.";
            $this->redirectTo('auth.php');
        }

        $user = $this->model->authenticateOrRegisterOAuth(
            $provider,
            (string)$profile['provider_id'],
            (string)($profile['email'] ?? ''),
            (string)($profile['name'] ?? ''),
            (string)($profile['avatar_url'] ?? '')
        );
        session_regenerate_id(true);
        $this->storeSessionUser($user);
        $_SESSION['customer_csrf'] = bin2hex(random_bytes(32));
        $_SESSION['customer_flash_success'] = "Đã đăng nhập bằng {$providerLabel}! Xin chào " . $user['name'] . '.';
        $this->redirectTo($redirect !== '' ? $redirect : 'auth.php');
    }

    private function handlePost(string $redirect): void
    {
        $action = (string)($_POST['action'] ?? '');
        foreach ($_POST as $key => $value) {
            if ($key === 'return_qty' && is_array($value)) {
                continue;
            }
            if (!is_scalar($value)) {
                throw new InvalidArgumentException('Dữ liệu gửi lên không hợp lệ.');
            }
        }

        $token = (string)($_POST['csrf'] ?? '');
        if (!hash_equals((string)($_SESSION['customer_csrf'] ?? ''), $token)) {
            throw new InvalidArgumentException('Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.');
        }

        switch ($action) {
            case 'customer_login':
                $identifier = trim((string)($_POST['identifier'] ?? ''));
                $password = (string)($_POST['password'] ?? '');
                if ($identifier === '' || $password === '') {
                    throw new InvalidArgumentException('Vui lòng nhập đầy đủ email/số điện thoại và mật khẩu.');
                }

                $user = $this->model->authenticate($identifier, $password);
                if (!$user) {
                    throw new InvalidArgumentException('Email/số điện thoại hoặc mật khẩu chưa chính xác.');
                }

                session_regenerate_id(true);
                $this->storeSessionUser($user);
                $_SESSION['customer_csrf'] = bin2hex(random_bytes(32));
                $_SESSION['customer_flash_success'] = 'Chào mừng ' . $user['name'] . ' quay trở lại VAST STUDIO!';
                $this->redirectTo($redirect !== '' ? $redirect : 'auth.php');
                break;

            case 'customer_register':
                if (empty($_POST['terms'])) {
                    throw new InvalidArgumentException('Vui lòng đồng ý với Điều khoản thành viên & Chính sách bảo mật.');
                }

                $user = $this->model->register($_POST);
                session_regenerate_id(true);
                $this->storeSessionUser($user);
                $_SESSION['customer_csrf'] = bin2hex(random_bytes(32));
                $_SESSION['customer_flash_success'] = 'Đăng ký thành công! Chào mừng ' . $user['name'] . ' gia nhập VAST STUDIO.';
                $this->redirectTo($redirect !== '' ? $redirect : 'auth.php');
                break;

            case 'customer_profile_update':
                $userId = $this->requireAuthenticatedCustomer();
                $updated = $this->model->updateProfile($userId, $_POST);
                $this->storeSessionUser($updated);
                $_SESSION['customer_flash_success'] = 'Đã cập nhật thông tin tài khoản thành công.';
                $this->redirectTo('auth.php');
                break;

            case 'customer_password_change':
                $userId = $this->requireAuthenticatedCustomer();
                $this->model->changePassword(
                    $userId,
                    (string)($_POST['current_password'] ?? ''),
                    (string)($_POST['new_password'] ?? ''),
                    (string)($_POST['new_password_confirm'] ?? '')
                );
                $_SESSION['customer_flash_success'] = 'Đã đổi mật khẩu thành công.';
                $this->redirectTo('auth.php');
                break;

            case 'customer_order_cancel':
                $userId = $this->requireAuthenticatedCustomer();
                $orderCode = trim((string)($_POST['order_code'] ?? ''));
                $reason = trim((string)($_POST['reason'] ?? ''));
                $this->orderService->customerCancelOrder($orderCode, $userId, $reason);
                $_SESSION['customer_flash_success'] = "Đã hủy đơn hàng #{$orderCode}. Email xác nhận đã được xử lý.";
                $this->redirectTo('auth.php?detail_order=' . rawurlencode($orderCode));
                break;

            case 'customer_order_cancel_request':
                $userId = $this->requireAuthenticatedCustomer();
                $orderCode = trim((string)($_POST['order_code'] ?? ''));
                $reason = trim((string)($_POST['reason'] ?? ''));
                $this->orderService->customerRequestCancel($orderCode, $userId, $reason);
                $_SESSION['customer_flash_success'] = "Đã gửi yêu cầu hủy đơn #{$orderCode}. Admin sẽ xem xét và phản hồi sớm.";
                $this->redirectTo('auth.php?detail_order=' . rawurlencode($orderCode));
                break;

            case 'customer_order_confirm_received':
                $userId = $this->requireAuthenticatedCustomer();
                $orderCode = trim((string)($_POST['order_code'] ?? ''));
                $this->orderService->customerConfirmReceived($orderCode, $userId);
                $_SESSION['customer_flash_success'] = "Cảm ơn bạn! Đơn hàng #{$orderCode} đã chuyển sang trạng thái Hoàn tất.";
                $this->redirectTo('auth.php?detail_order=' . rawurlencode($orderCode));
                break;

            case 'customer_return_submit':
                $userId = $this->requireAuthenticatedCustomer();
                $orderCode = trim((string)($_POST['order_code'] ?? ''));
                $quantities = is_array($_POST['return_qty'] ?? null) ? $_POST['return_qty'] : [];
                $reasonCode = trim((string)($_POST['reason_code'] ?? ''));
                $description = trim((string)($_POST['description'] ?? ''));
                $files = $_FILES['return_images'] ?? [];
                $this->orderService->customerSubmitReturn($orderCode, $userId, $quantities, $reasonCode, $description, $files);
                $_SESSION['customer_flash_success'] = "Đã gửi yêu cầu đổi trả cho đơn #{$orderCode}. Admin sẽ kiểm tra và phản hồi qua email.";
                $this->redirectTo('auth.php?detail_order=' . rawurlencode($orderCode));
                break;

            case 'customer_payment_proof_upload':
                $userId = $this->requireAuthenticatedCustomer();
                $orderCode = trim((string)($_POST['order_code'] ?? ''));
                $note = trim((string)($_POST['note'] ?? ''));
                $this->orderService->submitPaymentProof($orderCode, $userId, null, $_FILES['bill_image'] ?? [], $note);
                $_SESSION['customer_flash_success'] = "Đã tải ảnh bill thanh toán cho đơn #{$orderCode}. Admin sẽ đối soát và duyệt xác nhận sớm nhất.";
                $this->redirectTo('auth.php?detail_order=' . rawurlencode($orderCode));
                break;

            case 'customer_notifications_read':
                $userId = $this->requireAuthenticatedCustomer();
                $this->orderService->markNotificationsRead('customer', $userId);
                $this->redirectTo('auth.php');
                break;

            case 'customer_phone_otp_send':
                $purpose = ($_POST['purpose'] ?? 'login') === 'link' ? 'link' : 'login';
                $uid = null;
                if ($purpose === 'link') {
                    $uid = $this->requireAuthenticatedCustomer();
                }
                $otpRes = $this->socialAuth->sendPhoneOtp(getDatabaseConnection(), (string)($_POST['phone'] ?? ''), $purpose, $uid);
                $_SESSION['phone_otp_pending'] = [
                    'phone' => $otpRes['phone'],
                    'purpose' => $purpose,
                    'name' => trim((string)($_POST['name'] ?? '')),
                    'demoOtp' => $otpRes['demoOtp'],
                ];
                $msg = $otpRes['smsSent']
                    ? ('Đã gửi mã OTP 6 số tới SĐT ' . $otpRes['phone'] . '.')
                    : ('Đã tạo mã OTP xác thực cho SĐT ' . $otpRes['phone'] . ' (Mã thử nghiệm: ' . $otpRes['demoOtp'] . ').');
                $_SESSION['customer_flash_success'] = $msg;
                $this->redirectTo('auth.php?tab=' . ($purpose === 'link' ? 'profile' : 'login') . ($redirect !== '' ? '&redirect=' . rawurlencode($redirect) : ''));
                break;

            case 'customer_phone_otp_verify':
                $purpose = ($_POST['purpose'] ?? 'login') === 'link' ? 'link' : 'login';
                $phoneInput = (string)($_POST['phone'] ?? '');
                $verifiedPhone = $this->socialAuth->verifyPhoneOtp(getDatabaseConnection(), $phoneInput, (string)($_POST['otp'] ?? ''), $purpose);
                unset($_SESSION['phone_otp_pending']);

                if ($purpose === 'link') {
                    $userId = $this->requireAuthenticatedCustomer();
                    $updated = $this->model->markPhoneVerified($userId, $verifiedPhone);
                    $this->storeSessionUser($updated);
                    $_SESSION['customer_flash_success'] = "Đã xác thực và liên kết SĐT {$verifiedPhone} thành công!";
                    $this->redirectTo('auth.php');
                }

                $user = $this->model->authenticateOrRegisterByPhone($verifiedPhone, (string)($_POST['name'] ?? ''));
                session_regenerate_id(true);
                $this->storeSessionUser($user);
                $_SESSION['customer_csrf'] = bin2hex(random_bytes(32));
                $_SESSION['customer_flash_success'] = "Đăng nhập / xác thực SĐT {$verifiedPhone} thành công! Chào " . $user['name'] . '.';
                $this->redirectTo($redirect !== '' ? $redirect : 'auth.php');
                break;

            case 'customer_phone_otp_reset':
                unset($_SESSION['phone_otp_pending']);
                $this->redirectTo('auth.php');
                break;

            case 'customer_oauth_unlink':
                $userId = $this->requireAuthenticatedCustomer();
                $provider = trim((string)($_POST['provider'] ?? ''));
                $updated = $this->model->unlinkOAuthProvider($userId, $provider);
                $this->storeSessionUser($updated);
                $_SESSION['customer_flash_success'] = 'Đã gỡ liên kết tài khoản ' . ($provider === 'google' ? 'Google' : 'Facebook') . '.';
                $this->redirectTo('auth.php');
                break;

            case 'customer_logout':
                $this->clearSessionUser();
                session_regenerate_id(true);
                $_SESSION['customer_csrf'] = bin2hex(random_bytes(32));
                $_SESSION['customer_flash_success'] = 'Bạn đã đăng xuất khỏi tài khoản.';
                $this->redirectTo('auth.php?tab=login');
                break;

            default:
                throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
    }

    private function requireAuthenticatedCustomer(): int
    {
        $userId = (int)($_SESSION['customer_user_id'] ?? 0);
        if ($userId <= 0) {
            throw new InvalidArgumentException('Vui lòng đăng nhập để thực hiện thao tác này.');
        }
        return $userId;
    }

    private function storeSessionUser(array $user): void
    {
        $_SESSION['customer_user_id'] = (int)$user['id'];
        $_SESSION['customer_user_profile'] = [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'city' => $user['city'],
            'tier' => $user['tier'],
            'avatar_url' => $user['avatar_url'] ?? null,
        ];
    }

    private function clearSessionUser(): void
    {
        unset($_SESSION['customer_user_id'], $_SESSION['customer_user_profile']);
    }

    private function sanitizeRedirect(string $target): string
    {
        $target = trim($target);
        if ($target === '' || preg_match('/[\r\n]/', $target) || str_starts_with($target, '//') || str_contains($target, '://')) {
            return '';
        }
        $path = parse_url($target, PHP_URL_PATH);
        $allowed = ['index.php', 'products.php', 'product-detail.php', 'order-tracking.php', 'about.php', 'contact.php', 'checkout.php', 'auth.php'];
        if (!is_string($path) || !in_array(basename($path), $allowed, true)) {
            return '';
        }
        return ltrim($target, '/');
    }

    private function redirectTo(string $location): void
    {
        header('Location: ' . $location, true, 303);
        exit;
    }
}
