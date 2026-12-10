<?php

class SocialAuthService
{
    private const SETTINGS_MAP = [
        'GOOGLE_CLIENT_ID' => 'googleClientId',
        'GOOGLE_CLIENT_SECRET' => 'googleClientSecret',
        'FACEBOOK_APP_ID' => 'facebookAppId',
        'FACEBOOK_APP_SECRET' => 'facebookAppSecret',
        'SMS_WEBHOOK_URL' => 'smsWebhookUrl',
        'SMS_API_KEY' => 'smsApiKey',
    ];

    private array $dotEnv;
    private array $dbSettings = [];

    public function __construct(?PDO $db = null)
    {
        $this->dotEnv = $this->parseDotEnv();
        $this->dbSettings = $this->loadDbSettings($db);
    }

    public function isConfigured(string $provider): bool
    {
        if ($provider === 'google') {
            return $this->env('GOOGLE_CLIENT_ID') !== '' && $this->env('GOOGLE_CLIENT_SECRET') !== '';
        }
        if ($provider === 'facebook') {
            return $this->env('FACEBOOK_APP_ID') !== '' && $this->env('FACEBOOK_APP_SECRET') !== '';
        }
        if ($provider === 'sms') {
            return $this->env('SMS_WEBHOOK_URL') !== '';
        }
        return false;
    }

    public function getProviderStatus(): array
    {
        return [
            'googleConfigured' => $this->isConfigured('google'),
            'facebookConfigured' => $this->isConfigured('facebook'),
            'smsConfigured' => $this->isConfigured('sms'),
            'googleCallback' => $this->callbackUrl('google'),
            'facebookCallback' => $this->callbackUrl('facebook'),
        ];
    }

    public function isLocalRequest(): bool
    {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
        $hostOnly = explode(':', $host)[0];
        $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        return in_array($hostOnly, ['localhost', '127.0.0.1', '::1'], true)
            || in_array($remote, ['127.0.0.1', '::1'], true);
    }

    public function buildAuthorizeUrl(string $provider, string $mode = 'login', string $redirect = ''): string
    {
        if (!in_array($provider, ['google', 'facebook'], true)) {
            throw new InvalidArgumentException('Nhà cung cấp đăng nhập không hợp lệ.');
        }
        if (!$this->isConfigured($provider)) {
            throw new InvalidArgumentException(ucfirst($provider) . ' OAuth chưa được cấu hình trong .env.');
        }

        $state = bin2hex(random_bytes(16));
        $_SESSION['oauth_tx'] = [
            'provider' => $provider,
            'state' => $state,
            'mode' => $mode === 'link' ? 'link' : 'login',
            'redirect' => $redirect,
            'created_at' => time(),
        ];

        $callback = $this->callbackUrl($provider);
        if ($provider === 'google') {
            $params = [
                'client_id' => $this->env('GOOGLE_CLIENT_ID'),
                'redirect_uri' => $callback,
                'response_type' => 'code',
                'scope' => 'openid email profile',
                'state' => $state,
                'prompt' => 'select_account',
            ];
            return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
        }

        $params = [
            'client_id' => $this->env('FACEBOOK_APP_ID'),
            'redirect_uri' => $callback,
            'response_type' => 'code',
            'scope' => 'email,public_profile',
            'state' => $state,
        ];
        return 'https://www.facebook.com/v19.0/dialog/oauth?' . http_build_query($params);
    }

    public function exchangeCodeForProfile(string $provider, string $code, string $state): array
    {
        $tx = $_SESSION['oauth_tx'] ?? null;
        unset($_SESSION['oauth_tx']);

        if (
            !is_array($tx)
            || ($tx['provider'] ?? '') !== $provider
            || $state === ''
            || !hash_equals((string)($tx['state'] ?? ''), $state)
            || (time() - (int)($tx['created_at'] ?? 0)) > 600
        ) {
            throw new InvalidArgumentException('Phiên xác thực ' . ucfirst($provider) . ' không hợp lệ hoặc đã hết hạn.');
        }
        if ($code === '') {
            throw new InvalidArgumentException('Không nhận được mã ủy quyền từ ' . ucfirst($provider) . '.');
        }

        $callback = $this->callbackUrl($provider);

        if ($provider === 'google') {
            $tokenRes = $this->httpRequest('https://oauth2.googleapis.com/token', 'POST', [
                'code' => $code,
                'client_id' => $this->env('GOOGLE_CLIENT_ID'),
                'client_secret' => $this->env('GOOGLE_CLIENT_SECRET'),
                'redirect_uri' => $callback,
                'grant_type' => 'authorization_code',
            ]);
            $accessToken = (string)($tokenRes['access_token'] ?? '');
            if ($accessToken === '') {
                $detail = trim((string)($tokenRes['error_description'] ?? $tokenRes['error'] ?? ''));
                throw new InvalidArgumentException('Không lấy được access token từ Google' . ($detail !== '' ? ': ' . $detail : '.'));
            }
            $userInfo = $this->httpRequest('https://www.googleapis.com/oauth2/v2/userinfo', 'GET', [], [
                'Authorization: Bearer ' . $accessToken,
            ]);
            $pid = trim((string)($userInfo['id'] ?? $userInfo['sub'] ?? ''));
            if ($pid === '') {
                throw new InvalidArgumentException('Không đọc được thông tin tài khoản Google.');
            }
            return [
                'provider' => 'google',
                'provider_id' => $pid,
                'email' => strtolower(trim((string)($userInfo['email'] ?? ''))),
                'name' => trim((string)($userInfo['name'] ?? 'Thành viên Google')),
                'avatar_url' => trim((string)($userInfo['picture'] ?? '')),
                'mode' => (string)($tx['mode'] ?? 'login'),
                'redirect' => (string)($tx['redirect'] ?? ''),
            ];
        }

        $tokenUrl = 'https://graph.facebook.com/v19.0/oauth/access_token?' . http_build_query([
            'client_id' => $this->env('FACEBOOK_APP_ID'),
            'redirect_uri' => $callback,
            'client_secret' => $this->env('FACEBOOK_APP_SECRET'),
            'code' => $code,
        ]);
        $tokenRes = $this->httpRequest($tokenUrl, 'GET');
        $accessToken = (string)($tokenRes['access_token'] ?? '');
        if ($accessToken === '') {
            $detail = trim((string)($tokenRes['error']['message'] ?? $tokenRes['error_description'] ?? ''));
            throw new InvalidArgumentException('Không lấy được access token từ Facebook' . ($detail !== '' ? ': ' . $detail : '.'));
        }

        $profileUrl = 'https://graph.facebook.com/v19.0/me?' . http_build_query([
            'fields' => 'id,name,email,picture.type(large)',
            'access_token' => $accessToken,
        ]);
        $fbInfo = $this->httpRequest($profileUrl, 'GET');
        $pid = trim((string)($fbInfo['id'] ?? ''));
        if ($pid === '') {
            throw new InvalidArgumentException('Không đọc được thông tin tài khoản Facebook.');
        }
        $avatar = (string)($fbInfo['picture']['data']['url'] ?? '');

        return [
            'provider' => 'facebook',
            'provider_id' => $pid,
            'email' => strtolower(trim((string)($fbInfo['email'] ?? ''))),
            'name' => trim((string)($fbInfo['name'] ?? 'Thành viên Facebook')),
            'avatar_url' => trim($avatar),
            'mode' => (string)($tx['mode'] ?? 'login'),
            'redirect' => (string)($tx['redirect'] ?? ''),
        ];
    }

    public function sendPhoneOtp(PDO $db, string $rawPhone, string $purpose = 'login', ?int $userId = null): array
    {
        $phone = preg_replace('/[^0-9]/', '', $rawPhone) ?? '';
        if (!preg_match('/^0[0-9]{9,10}$/', $phone)) {
            throw new InvalidArgumentException('Số điện thoại không hợp lệ (cần 10–11 chữ số, bắt đầu bằng 0).');
        }
        if (!in_array($purpose, ['login', 'link'], true)) {
            $purpose = 'login';
        }

        $recentStmt = $db->prepare(
            'SELECT created_at FROM phone_otp_codes
             WHERE phone = :phone AND purpose = :purpose AND verified_at IS NULL
             ORDER BY id DESC LIMIT 1'
        );
        $recentStmt->execute(['phone' => $phone, 'purpose' => $purpose]);
        $lastAt = $recentStmt->fetchColumn();
        if ($lastAt && (time() - strtotime((string)$lastAt)) < 30) {
            throw new InvalidArgumentException('Vui lòng chờ 30 giây trước khi gửi lại mã OTP.');
        }

        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $hash = password_hash($otp, PASSWORD_DEFAULT);
        $expiresAt = date('Y-m-d H:i:s', time() + 300);

        $db->prepare(
            'INSERT INTO phone_otp_codes (phone, code_hash, purpose, user_id, expires_at)
             VALUES (:phone, :hash, :purpose, :uid, :exp)'
        )->execute([
            'phone' => $phone,
            'hash' => $hash,
            'purpose' => $purpose,
            'uid' => $userId,
            'exp' => $expiresAt,
        ]);

        $smsSent = false;
        $webhookUrl = $this->env('SMS_WEBHOOK_URL');
        if ($webhookUrl !== '') {
            $this->dispatchSmsWebhook($webhookUrl, $phone, $otp);
            $smsSent = true;
        } elseif (!$this->isLocalRequest()) {
            throw new InvalidArgumentException('Chức năng gửi SMS OTP chưa được cấu hình SMS Gateway (SMS_WEBHOOK_URL) trên máy chủ.');
        }

        return [
            'phone' => $phone,
            'purpose' => $purpose,
            'smsSent' => $smsSent,
            'demoOtp' => $smsSent ? null : $otp,
        ];
    }

    public function verifyPhoneOtp(PDO $db, string $rawPhone, string $otp, string $purpose = 'login'): string
    {
        $phone = preg_replace('/[^0-9]/', '', $rawPhone) ?? '';
        $otp = preg_replace('/\s+/', '', trim($otp)) ?? '';
        if (!preg_match('/^0[0-9]{9,10}$/', $phone)) {
            throw new InvalidArgumentException('Số điện thoại không hợp lệ.');
        }
        if (!preg_match('/^[0-9]{6}$/', $otp)) {
            throw new InvalidArgumentException('Mã OTP phải gồm đúng 6 chữ số.');
        }

        $stmt = $db->prepare(
            'SELECT * FROM phone_otp_codes
             WHERE phone = :phone AND purpose = :purpose AND verified_at IS NULL
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute(['phone' => $phone, 'purpose' => $purpose]);
        $row = $stmt->fetch();

        if (!$row || strtotime((string)$row['expires_at']) < time()) {
            throw new InvalidArgumentException('Mã OTP đã hết hạn hoặc chưa được gửi. Vui lòng yêu cầu mã mới.');
        }
        if ((int)$row['attempts'] >= 5) {
            throw new InvalidArgumentException('Bạn đã nhập sai OTP quá 5 lần. Vui lòng yêu cầu mã OTP mới.');
        }

        if (!password_verify($otp, (string)$row['code_hash'])) {
            $db->prepare('UPDATE phone_otp_codes SET attempts = attempts + 1 WHERE id = :id')
                ->execute(['id' => (int)$row['id']]);
            throw new InvalidArgumentException('Mã OTP chưa chính xác.');
        }

        $db->prepare('UPDATE phone_otp_codes SET verified_at = NOW() WHERE id = :id')
            ->execute(['id' => (int)$row['id']]);

        return $phone;
    }

    private function callbackUrl(string $provider): string
    {
        $explicit = $this->env(strtoupper($provider) . '_REDIRECT_URI');
        if ($explicit !== '') {
            return $explicit;
        }
        return $this->baseUrl() . '/auth.php?oauth=' . $provider . '_callback';
    }

    private function baseUrl(): string
    {
        $appUrl = trim($this->env('APP_URL'));
        if ($appUrl !== '') {
            return rtrim($appUrl, '/');
        }
        $host = trim((string)($_SERVER['HTTP_HOST'] ?? 'localhost:3000'));
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        return $scheme . '://' . $host;
    }

    private function dispatchSmsWebhook(string $url, string $phone, string $otp): void
    {
        $headers = ['Content-Type: application/json'];
        $apiKey = $this->env('SMS_API_KEY');
        if ($apiKey !== '') {
            $headers[] = 'Authorization: Bearer ' . $apiKey;
        }
        $body = json_encode([
            'phone' => $phone,
            'otp' => $otp,
            'message' => "Ma xac thuc VAST STUDIO cua ban la {$otp}. Hieu luc 5 phut.",
        ], JSON_UNESCAPED_UNICODE);
        $this->httpRequest($url, 'POST', $body ?: '{}', $headers, true);
    }

    private function httpRequest(string $url, string $method, $body = [], array $headers = [], bool $rawJson = false): array
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 12);
            if ($method === 'POST') {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $rawJson ? $body : http_build_query((array)$body));
            }
            if ($headers) {
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            }
            $resp = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);
            if ($resp === false) {
                throw new InvalidArgumentException('Lỗi kết nối dịch vụ xác thực: ' . $err);
            }
            return json_decode((string)$resp, true) ?: [];
        }

        $opts = [
            'http' => [
                'method' => $method,
                'timeout' => 12,
                'ignore_errors' => true,
                'header' => implode("\r\n", $headers),
            ],
        ];
        if ($method === 'POST') {
            $opts['http']['content'] = $rawJson ? (string)$body : http_build_query((array)$body);
            if (!$rawJson && !array_filter($headers, static fn ($h) => stripos($h, 'Content-Type:') === 0)) {
                $opts['http']['header'] .= "\r\nContent-Type: application/x-www-form-urlencoded";
            }
        }
        $resp = @file_get_contents($url, false, stream_context_create($opts));
        return json_decode((string)($resp ?: '{}'), true) ?: [];
    }

    private function env(string $key): string
    {
        $sys = getenv($key);
        if ($sys !== false && $sys !== '') {
            return trim((string)$sys);
        }
        $fromDotEnv = trim((string)($this->dotEnv[$key] ?? ''));
        if ($fromDotEnv !== '') {
            return $fromDotEnv;
        }
        $settingKey = self::SETTINGS_MAP[$key] ?? '';
        return $settingKey !== '' ? trim((string)($this->dbSettings[$settingKey] ?? '')) : '';
    }

    private function loadDbSettings(?PDO $db): array
    {
        try {
            $pdo = $db ?? (function_exists('getDatabaseConnection') ? getDatabaseConnection() : null);
            if (!$pdo instanceof PDO) {
                return [];
            }
            require_once __DIR__ . '/OrderService.php';
            return OrderService::readMergedSettings($pdo);
        } catch (Throwable $e) {
            return [];
        }
    }

    private function parseDotEnv(): array
    {
        $path = dirname(__DIR__, 2) . '/.env';
        if (!is_file($path)) {
            return [];
        }
        $vars = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $trimmed, 2);
            $vars[trim($k)] = trim(trim($v), "\"'");
        }
        return $vars;
    }
}
