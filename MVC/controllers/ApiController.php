<?php

require_once __DIR__ . '/../models/OrderService.php';
require_once __DIR__ . '/../models/SepayService.php';

class ApiController
{
    public function handle(): void
    {
        require_once __DIR__ . '/../../includes/config.php';
        header('Content-Type: application/json; charset=UTF-8');

        $action = (string)($_GET['action'] ?? $_POST['action'] ?? '');

        try {
            $db = getDatabaseConnection();
            $service = new OrderService($db);
            $sepay = new SepayService($db);

            switch ($action) {
                case 'storefront_bootstrap':
                    echo json_encode(['ok' => true, 'data' => $service->getStorefrontCatalog()], JSON_UNESCAPED_UNICODE);
                    return;

                case 'product_quickview':
                    $id = trim((string)($_GET['id'] ?? ''));
                    if ($id === '') {
                        $this->jsonError('Thiếu mã sản phẩm.', 400);
                        return;
                    }
                    $product = $service->getProductQuickView($id);
                    if (!$product) {
                        $this->jsonError('Không tìm thấy sản phẩm.', 404);
                        return;
                    }
                    echo json_encode(['ok' => true, 'product' => $product], JSON_UNESCAPED_UNICODE);
                    return;

                case 'coupon_validate':
                    $code = (string)($_GET['code'] ?? '');
                    $subtotal = (float)($_GET['subtotal'] ?? 0);
                    $shippingFee = (float)($_GET['shippingFee'] ?? 0);
                    $sessionUserId = isset($_SESSION['customer_user_id']) ? (int)$_SESSION['customer_user_id'] : null;
                    $res = $service->validateCoupon($code, $subtotal, $shippingFee, $sessionUserId);
                    echo json_encode(['ok' => true] + $res, JSON_UNESCAPED_UNICODE);
                    return;

                case 'order_track':
                    $query = trim((string)($_GET['q'] ?? ''));
                    if ($query === '') {
                        $this->jsonError('Vui lòng nhập mã đơn hàng hoặc số điện thoại.', 400);
                        return;
                    }
                    $order = $service->getTrackingOrder($query);
                    if (!$order) {
                        echo json_encode(['ok' => true, 'order' => null], JSON_UNESCAPED_UNICODE);
                        return;
                    }
                    echo json_encode(['ok' => true, 'order' => $this->formatPublicOrder($order, $sepay)], JSON_UNESCAPED_UNICODE);
                    return;

                case 'payment_status':
                    $orderCode = trim((string)($_GET['order'] ?? $_GET['q'] ?? ''));
                    if ($orderCode === '') {
                        $this->jsonError('Thiếu mã đơn hàng.', 400);
                        return;
                    }
                    $order = $service->getOrderFullDetail($orderCode);
                    if (!$order) {
                        $this->jsonError('Không tìm thấy đơn hàng.', 404);
                        return;
                    }
                    if (($order['payment_status'] ?? 'pending') === 'pending'
                        && ($order['order_status'] ?? '') !== OrderWorkflow::STATUS_CANCELLED
                        && $sepay->hasApiToken()
                    ) {
                        $sepay->syncRecentTransactionsFromApi(20);
                        $order = $service->getOrderFullDetail($orderCode) ?? $order;
                    }
                    $qrInfo = $sepay->buildQrData($order);
                    $stage = $order['payment_stage'] ?? OrderWorkflow::resolvePaymentStage($order);
                    echo json_encode([
                        'ok' => true,
                        'orderId' => $order['id'],
                        'orderStatus' => $order['order_status'],
                        'statusLabel' => OrderWorkflow::statusLabel((string)$order['order_status']),
                        'paymentMethod' => $order['payment_method'],
                        'paymentStatus' => $order['payment_status'],
                        'paymentStage' => $stage['code'],
                        'paymentStageLabel' => $stage['label'],
                        'paymentStageShortLabel' => $stage['shortLabel'],
                        'requiresPaymentStep' => !empty($stage['requiresCustomerPayment']),
                        'transactionCode' => $order['payment_transaction_code'] ?? null,
                        'paidAt' => $order['payment_updated_at'] ?? null,
                        'total' => $order['total'],
                        'sepayDetected' => $qrInfo['sepayDetected'] ?? false,
                        'sepayDetectedTx' => $qrInfo['sepayDetectedTx'] ?? null,
                        'paymentProofs' => $this->formatPublicProofs($order['payment_proofs'] ?? []),
                        'sepay' => $qrInfo,
                    ], JSON_UNESCAPED_UNICODE);
                    return;

                case 'sepay_test_pay':
                    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                        $this->jsonError('Phương thức không hợp lệ.', 405);
                        return;
                    }
                    $cfg = $sepay->getConfig();
                    $isDemoAcc = $cfg['bankAccountClean'] === '' || $cfg['bankAccountClean'] === '998877665500';
                    if (!$sepay->isLocalSandboxAllowed() || (!$isDemoAcc && ($cfg['apiToken'] !== '' || $cfg['apiKey'] !== ''))) {
                        $this->jsonError('Chức năng giả lập chỉ khả dụng ở môi trường thử nghiệm cục bộ khi chưa gắn tài khoản ngân hàng SePay thật.', 403);
                        return;
                    }
                    $raw = file_get_contents('php://input');
                    $payload = json_decode($raw ?: '{}', true);
                    if (!is_array($payload)) {
                        $payload = $_POST;
                    }
                    $orderCode = trim((string)($payload['order'] ?? $payload['orderCode'] ?? ''));
                    if ($orderCode === '') {
                        $this->jsonError('Thiếu mã đơn hàng.', 400);
                        return;
                    }
                    $res = $sepay->simulateWebhookForOrder($orderCode);
                    echo json_encode(['ok' => true] + $res, JSON_UNESCAPED_UNICODE);
                    return;

                case 'sepay_webhook':
                    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                        http_response_code(405);
                        echo json_encode(['success' => false, 'message' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
                        return;
                    }
                    $authHeader = $this->readHeader('Authorization');
                    $apiKeyHeader = $this->readHeader('X-Sepay-Apikey');
                    if (!$sepay->verifyAuthorizationHeader($authHeader, $apiKeyHeader)) {
                        http_response_code(401);
                        echo json_encode(['success' => false, 'message' => 'Unauthorized SePay webhook request'], JSON_UNESCAPED_UNICODE);
                        return;
                    }
                    $raw = file_get_contents('php://input') ?: '';
                    $payload = json_decode($raw, true);
                    if (!is_array($payload)) {
                        http_response_code(400);
                        echo json_encode(['success' => false, 'message' => 'Invalid JSON payload'], JSON_UNESCAPED_UNICODE);
                        return;
                    }
                    $result = $sepay->handleWebhook($payload, $raw, false);
                    http_response_code(200);
                    echo json_encode($result, JSON_UNESCAPED_UNICODE);
                    return;

                case 'checkout_create':
                    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                        $this->jsonError('Phương thức không hợp lệ.', 405);
                        return;
                    }
                    if ((int)($_SESSION['customer_user_id'] ?? 0) <= 0) {
                        $this->jsonError('Vui lòng đăng nhập để đặt hàng.', 401);
                        return;
                    }
                    $raw = file_get_contents('php://input');
                    $payload = json_decode($raw ?: '{}', true);
                    if (!is_array($payload)) {
                        $payload = $_POST;
                    }
                    $sessionUserId = isset($_SESSION['customer_user_id']) ? (int)$_SESSION['customer_user_id'] : null;
                    $order = $service->createOrderFromCheckout($payload, $sessionUserId);
                    if (!empty($order['id'])) {
                        $recent = is_array($_SESSION['recent_order_codes'] ?? null) ? $_SESSION['recent_order_codes'] : [];
                        $recent[] = (string)$order['id'];
                        $_SESSION['recent_order_codes'] = array_values(array_unique(array_slice($recent, -10)));
                    }
                    echo json_encode(['ok' => true, 'order' => $this->formatPublicOrder($order, $sepay)], JSON_UNESCAPED_UNICODE);
                    return;

                case 'payment_proof_upload':
                    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                        $this->jsonError('Phương thức không hợp lệ.', 405);
                        return;
                    }
                    $orderCode = trim((string)($_POST['order_code'] ?? $_POST['order'] ?? ''));
                    $note = trim((string)($_POST['note'] ?? ''));
                    $verifyPhone = trim((string)($_POST['verify_phone'] ?? ''));
                    $sessionUserId = isset($_SESSION['customer_user_id']) ? (int)$_SESSION['customer_user_id'] : null;
                    $recentCodes = is_array($_SESSION['recent_order_codes'] ?? null) ? $_SESSION['recent_order_codes'] : [];
                    $updatedOrder = $service->submitPaymentProof(
                        $orderCode,
                        $sessionUserId,
                        $verifyPhone !== '' ? $verifyPhone : null,
                        $_FILES['bill_image'] ?? [],
                        $note,
                        $recentCodes
                    );
                    echo json_encode([
                        'ok' => true,
                        'message' => 'Đã tải ảnh bill thanh toán thành công! Vui lòng chờ Admin kiểm tra và duyệt xác nhận.',
                        'order' => $this->formatPublicOrder($updatedOrder, $sepay),
                    ], JSON_UNESCAPED_UNICODE);
                    return;

                case 'customer_order_confirm_received':
                    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                        $this->jsonError('Phương thức không hợp lệ.', 405);
                        return;
                    }
                    $sessionUserId = (int)($_SESSION['customer_user_id'] ?? 0);
                    if ($sessionUserId <= 0) {
                        $this->jsonError('Vui lòng đăng nhập để xác nhận nhận hàng.', 401);
                        return;
                    }
                    $raw = file_get_contents('php://input');
                    $payload = json_decode($raw ?: '{}', true);
                    if (!is_array($payload)) {
                        $payload = $_POST;
                    }
                    $orderCode = trim((string)($payload['orderCode'] ?? $payload['order'] ?? ''));
                    if ($orderCode === '') {
                        $this->jsonError('Thiếu mã đơn hàng.', 400);
                        return;
                    }
                    $updatedOrder = $service->customerConfirmReceived($orderCode, $sessionUserId);
                    echo json_encode([
                        'ok' => true,
                        'message' => 'Cảm ơn bạn đã xác nhận! Đơn hàng #' . $orderCode . ' đã hoàn tất.',
                        'order' => $this->formatPublicOrder($updatedOrder, $sepay),
                    ], JSON_UNESCAPED_UNICODE);
                    return;

                case 'customer_order_cancel':
                    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                        $this->jsonError('Phương thức không hợp lệ.', 405);
                        return;
                    }
                    $sessionUserId = (int)($_SESSION['customer_user_id'] ?? 0);
                    if ($sessionUserId <= 0) {
                        $this->jsonError('Vui lòng đăng nhập để hủy đơn hàng.', 401);
                        return;
                    }
                    $raw = file_get_contents('php://input');
                    $payload = json_decode($raw ?: '{}', true);
                    if (!is_array($payload)) {
                        $payload = $_POST;
                    }
                    $orderCode = trim((string)($payload['orderCode'] ?? $payload['order'] ?? ''));
                    $reason = trim((string)($payload['reason'] ?? 'Khách hàng thay đổi nhu cầu trước khi shop xác nhận'));
                    if ($orderCode === '') {
                        $this->jsonError('Thiếu mã đơn hàng.', 400);
                        return;
                    }
                    $updatedOrder = $service->customerCancelOrder($orderCode, $sessionUserId, $reason);
                    echo json_encode([
                        'ok' => true,
                        'message' => 'Đã hủy đơn hàng #' . $orderCode . ' thành công.',
                        'order' => $this->formatPublicOrder($updatedOrder, $sepay),
                    ], JSON_UNESCAPED_UNICODE);
                    return;

                default:
                    $this->jsonError('Action API không hợp lệ.', 400);
            }
        } catch (InvalidArgumentException $exception) {
            if ($action === 'sepay_webhook') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => $exception->getMessage()], JSON_UNESCAPED_UNICODE);
                return;
            }
            $this->jsonError($exception->getMessage(), 422);
        } catch (PDOException $exception) {
            error_log('API database error: ' . $exception->getMessage());
            if ($action === 'sepay_webhook') {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Database error'], JSON_UNESCAPED_UNICODE);
                return;
            }
            $this->jsonError('Lỗi kết nối cơ sở dữ liệu.', 503);
        } catch (Throwable $exception) {
            error_log('API error: ' . $exception->getMessage());
            if ($action === 'sepay_webhook') {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Server error'], JSON_UNESCAPED_UNICODE);
                return;
            }
            $this->jsonError('Không thể xử lý yêu cầu lúc này.', 500);
        }
    }

    private function formatPublicOrder(array $order, SepayService $sepay): array
    {
        $stage = $order['payment_stage'] ?? OrderWorkflow::resolvePaymentStage($order);
        $latestRet = $order['return_requests'][0] ?? null;
        return [
            'id' => $order['id'],
            'customerName' => $order['customer_name'],
            'customerPhone' => $order['customer_phone'],
            'customerEmail' => $order['customer_email'],
            'shippingAddress' => $order['shipping_address'],
            'shippingMethod' => $order['shipping_method'],
            'subtotal' => $order['subtotal'],
            'shippingFee' => $order['shipping_fee'],
            'shippingDiscount' => $order['shipping_discount'] ?? 0,
            'rawShippingFee' => $order['raw_shipping_fee'] ?? ($order['shipping_fee'] ?? 0),
            'codFee' => $order['cod_fee'] ?? 0,
            'codStatus' => $order['cod_status'] ?? null,
            'codCarrier' => $order['cod_carrier'] ?? null,
            'codTrackingCode' => $order['cod_tracking_code'] ?? null,
            'discount' => $order['discount'],
            'couponCode' => $order['coupon_code'],
            'voucherType' => $order['voucher_type'] ?? null,
            'total' => $order['total'],
            'paymentMethod' => $order['payment_method'],
            'paymentStatus' => $order['payment_status'],
            'paymentStage' => $stage['code'],
            'paymentStageLabel' => $stage['label'],
            'paymentStageShortLabel' => $stage['shortLabel'],
            'requiresPaymentStep' => !empty($stage['requiresCustomerPayment']),
            'transactionCode' => $order['payment_transaction_code'] ?? null,
            'paidAt' => $order['payment_updated_at'] ?? null,
            'orderStatus' => $order['order_status'],
            'statusLabel' => OrderWorkflow::statusLabel($order['order_status']),
            'note' => $order['note'],
            'cancelReason' => $order['cancel_reason'],
            'createdAt' => $order['created_at'],
            'confirmedAt' => $order['confirmed_at'] ?? null,
            'processingAt' => $order['processing_at'] ?? null,
            'shippedAt' => $order['shipped_at'] ?? null,
            'deliveredAt' => $order['delivered_at'],
            'customerConfirmedAt' => $order['customer_confirmed_at'],
            'cancelledAt' => $order['cancelled_at'] ?? null,
            'returnWindow' => OrderWorkflow::resolveReturnWindow($order),
            'hasActiveReturn' => !empty(array_filter($order['return_requests'] ?? [], static fn (array $r): bool => in_array((string)($r['status'] ?? ''), ['pending_review', 'approved', 'awaiting_shipment', 'received', 'processing_exchange'], true))),
            'latestReturn' => $latestRet ? [
                'returnCode' => (string)$latestRet['return_code'],
                'status' => (string)$latestRet['status'],
                'statusLabel' => OrderWorkflow::returnStatusLabel((string)$latestRet['status']),
                'reasonText' => (string)($latestRet['reason_text'] ?? ''),
                'rejectReason' => (string)($latestRet['reject_reason'] ?? ''),
                'adminNote' => (string)($latestRet['admin_note'] ?? ''),
            ] : null,
            'sepay' => $sepay->buildQrData($order),
            'paymentProofs' => $this->formatPublicProofs($order['payment_proofs'] ?? []),
            'items' => array_map(static fn (array $i): array => [
                'name' => $i['name'],
                'sku' => $i['sku'],
                'image' => $i['image'],
                'size' => $i['size'],
                'color' => $i['color'],
                'price' => $i['price'],
                'quantity' => $i['quantity'],
            ], $order['items'] ?? []),
            'history' => array_map(static fn (array $h): array => [
                'status' => $h['status'],
                'statusLabel' => OrderWorkflow::statusLabel((string)$h['status']),
                'actor' => $h['resolved_actor'] ?? ($h['actor_name'] ?? 'Hệ thống'),
                'note' => $h['note'] ?? '',
                'createdAt' => $h['created_at'],
            ], $order['history'] ?? []),
        ];
    }

    private function formatPublicProofs(array $proofs): array
    {
        return array_map(static fn (array $p): array => [
            'id' => (int)$p['id'],
            'filePath' => $p['file_path'],
            'originalName' => $p['original_name'],
            'note' => $p['note'],
            'status' => $p['status'],
            'adminNote' => $p['admin_note'],
            'reviewedBy' => $p['reviewed_by'],
            'reviewedAt' => $p['reviewed_at'],
            'createdAt' => $p['created_at'],
        ], $proofs);
    }

    private function readHeader(string $name): string
    {
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                if (strcasecmp((string)$k, $name) === 0) {
                    return (string)$v;
                }
            }
        }
        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (!empty($_SERVER[$serverKey])) {
            return (string)$_SERVER[$serverKey];
        }
        if (strcasecmp($name, 'Authorization') === 0 && !empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            return (string)$_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
        return '';
    }

    private function jsonError(string $message, int $code = 400): void
    {
        http_response_code($code);
        echo json_encode(['ok' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    }
}
