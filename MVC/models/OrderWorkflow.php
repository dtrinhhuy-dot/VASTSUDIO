<?php

class OrderWorkflow
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SHIPPING = 'shipping';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_AWAITING_CONFIRMATION = 'awaiting_confirmation';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCEL_REQUESTED = 'cancel_requested';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_RETURN_REQUESTED = 'return_requested';
    public const STATUS_RETURN_AWAITING_SHIPMENT = 'return_awaiting_shipment';
    public const STATUS_RETURN_RECEIVED = 'return_received';
    public const STATUS_RETURN_COMPLETED = 'return_completed';

    public const RETURN_PENDING_REVIEW = 'pending_review';
    public const RETURN_APPROVED = 'approved';
    public const RETURN_REJECTED = 'rejected';
    public const RETURN_AWAITING_SHIPMENT = 'awaiting_shipment';
    public const RETURN_RECEIVED = 'received';
    public const RETURN_PROCESSING_EXCHANGE = 'processing_exchange';
    public const RETURN_COMPLETED = 'completed';

    public const RETURN_WINDOW_DAYS = 7;

    public static function orderStatuses(): array
    {
        return [
            self::STATUS_PENDING => ['label' => 'Chờ xác nhận', 'badge' => 'badge-warning', 'icon' => 'clock'],
            self::STATUS_CONFIRMED => ['label' => 'Đã xác nhận', 'badge' => 'badge-info', 'icon' => 'check'],
            self::STATUS_PROCESSING => ['label' => 'Đang xử lý', 'badge' => 'badge-purple', 'icon' => 'package'],
            self::STATUS_SHIPPING => ['label' => 'Đang giao hàng', 'badge' => 'badge-info', 'icon' => 'truck'],
            self::STATUS_DELIVERED => ['label' => 'Giao hàng thành công', 'badge' => 'badge-success', 'icon' => 'checkCircle'],
            self::STATUS_AWAITING_CONFIRMATION => ['label' => 'Chờ xác nhận nhận hàng', 'badge' => 'badge-warning', 'icon' => 'clock'],
            self::STATUS_COMPLETED => ['label' => 'Hoàn tất', 'badge' => 'badge-success', 'icon' => 'checkCircle'],
            self::STATUS_CANCEL_REQUESTED => ['label' => 'Yêu cầu hủy', 'badge' => 'badge-danger', 'icon' => 'alert'],
            self::STATUS_CANCELLED => ['label' => 'Đã hủy', 'badge' => 'badge-danger', 'icon' => 'xCircle'],
            self::STATUS_RETURN_REQUESTED => ['label' => 'Yêu cầu đổi trả', 'badge' => 'badge-warning', 'icon' => 'rotateCcw'],
            self::STATUS_RETURN_AWAITING_SHIPMENT => ['label' => 'Chờ gửi hàng đổi trả', 'badge' => 'badge-purple', 'icon' => 'truck'],
            self::STATUS_RETURN_RECEIVED => ['label' => 'Đã nhận hàng đổi trả', 'badge' => 'badge-info', 'icon' => 'package'],
            self::STATUS_RETURN_COMPLETED => ['label' => 'Đổi trả hoàn tất', 'badge' => 'badge-success', 'icon' => 'checkCircle'],
        ];
    }

    public static function statusLabel(string $status): string
    {
        $all = self::orderStatuses();
        return $all[$status]['label'] ?? $status;
    }

    public static function statusMeta(string $status): array
    {
        $all = self::orderStatuses();
        return $all[$status] ?? ['label' => $status, 'badge' => 'badge-neutral', 'icon' => 'clock'];
    }

    public static function returnStatuses(): array
    {
        return [
            self::RETURN_PENDING_REVIEW => ['label' => 'Chờ duyệt', 'badge' => 'badge-warning'],
            self::RETURN_APPROVED => ['label' => 'Đã chấp thuận', 'badge' => 'badge-info'],
            self::RETURN_REJECTED => ['label' => 'Bị từ chối', 'badge' => 'badge-danger'],
            self::RETURN_AWAITING_SHIPMENT => ['label' => 'Chờ khách gửi hàng', 'badge' => 'badge-purple'],
            self::RETURN_RECEIVED => ['label' => 'Đã nhận hàng đổi trả', 'badge' => 'badge-info'],
            self::RETURN_PROCESSING_EXCHANGE => ['label' => 'Đang xử lý đổi hàng', 'badge' => 'badge-purple'],
            self::RETURN_COMPLETED => ['label' => 'Hoàn tất đổi trả', 'badge' => 'badge-success'],
        ];
    }

    public static function returnStatusLabel(string $status): string
    {
        $all = self::returnStatuses();
        return $all[$status]['label'] ?? $status;
    }

    public static function returnReasons(): array
    {
        return [
            'defective' => 'Sản phẩm bị lỗi',
            'damaged' => 'Sản phẩm bị hư hỏng',
            'wrong_item' => 'Giao sai sản phẩm',
            'wrong_size' => 'Sai kích thước',
            'wrong_color' => 'Sai màu sắc',
            'not_as_described' => 'Sản phẩm không giống mô tả',
            'other' => 'Lý do khác',
        ];
    }

    /**
     * Strict next-step transition allowed for Admin fulfillment.
     * Admin is strictly limited to advancing one step at a time and CANNOT mark 'completed'.
     */
    public static function nextAdminFulfillmentStep(string $currentStatus): ?string
    {
        return match ($currentStatus) {
            self::STATUS_PENDING => self::STATUS_CONFIRMED,
            self::STATUS_CONFIRMED => self::STATUS_PROCESSING,
            self::STATUS_PROCESSING => self::STATUS_SHIPPING,
            self::STATUS_SHIPPING => self::STATUS_DELIVERED,
            self::STATUS_DELIVERED => self::STATUS_AWAITING_CONFIRMATION,
            default => null,
        };
    }

    public static function canAdminAdvanceTo(string $currentStatus, string $targetStatus): bool
    {
        if ($targetStatus === self::STATUS_COMPLETED) {
            return false;
        }
        return self::nextAdminFulfillmentStep($currentStatus) === $targetStatus;
    }

    public static function canAdminDirectCancel(string $currentStatus): bool
    {
        return $currentStatus === self::STATUS_PENDING;
    }

    public static function canCustomerDirectCancel(string $currentStatus): bool
    {
        return $currentStatus === self::STATUS_PENDING;
    }

    public static function canCustomerRequestCancel(string $currentStatus): bool
    {
        return $currentStatus === self::STATUS_CONFIRMED;
    }

    public static function canCustomerConfirmReceipt(string $currentStatus): bool
    {
        return in_array($currentStatus, [self::STATUS_DELIVERED, self::STATUS_AWAITING_CONFIRMATION], true);
    }

    public static function resolveReturnWindow(array $order, int $windowDays = self::RETURN_WINDOW_DAYS): array
    {
        $status = (string)($order['order_status'] ?? $order['current_status'] ?? '');
        $preStatusCheck = in_array($status, [self::STATUS_DELIVERED, self::STATUS_AWAITING_CONFIRMATION, self::STATUS_COMPLETED], true);
        if (!$preStatusCheck) {
            return [
                'eligible' => false,
                'expired' => false,
                'windowDays' => $windowDays,
                'deadlineAt' => null,
                'remainingSeconds' => 0,
            ];
        }
        $anchor = trim((string)($order['customer_confirmed_at'] ?? ''));
        if ($anchor === '') {
            $anchor = trim((string)($order['delivered_at'] ?? ''));
        }
        if ($anchor === '') {
            return [
                'eligible' => true,
                'expired' => false,
                'windowDays' => $windowDays,
                'deadlineAt' => null,
                'remainingSeconds' => $windowDays * 86400,
            ];
        }
        $anchorTs = strtotime($anchor);
        if ($anchorTs === false) {
            return [
                'eligible' => true,
                'expired' => false,
                'windowDays' => $windowDays,
                'deadlineAt' => null,
                'remainingSeconds' => $windowDays * 86400,
            ];
        }
        $deadlineTs = $anchorTs + ($windowDays * 86400);
        $remaining = $deadlineTs - time();
        return [
            'eligible' => $remaining > 0,
            'expired' => $remaining <= 0,
            'windowDays' => $windowDays,
            'deadlineAt' => date('Y-m-d H:i:s', $deadlineTs),
            'remainingSeconds' => max(0, $remaining),
        ];
    }

    public static function canCustomerRequestReturn(string $currentStatus, ?array $order = null, int $windowDays = self::RETURN_WINDOW_DAYS): bool
    {
        if (!in_array($currentStatus, [self::STATUS_DELIVERED, self::STATUS_AWAITING_CONFIRMATION, self::STATUS_COMPLETED], true)) {
            return false;
        }
        if ($order === null) {
            return true;
        }
        return self::resolveReturnWindow($order, $windowDays)['eligible'];
    }

    public static function isRevenueRecognized(string $orderStatus): bool
    {
        return $orderStatus === self::STATUS_COMPLETED;
    }

    public static function paymentStageOptions(): array
    {
        return [
            'all' => 'Tất cả',
            'awaiting_approval' => 'Cần Admin duyệt',
            'awaiting_payment' => 'Chờ khách TT',
            'sepay_detected' => 'SePay đã nhận',
            'proof_uploaded' => 'Đã gửi bill',
            'proof_rejected' => 'Từ chối bill',
            'cod_pending' => 'COD chờ thu',
            'paid' => 'Đã thanh toán',
            'refunded' => 'Đã hoàn tiền',
        ];
    }

    public static function codStatuses(): array
    {
        return [
            'uncollected' => ['label' => 'Chờ đóng gói / Thu hộ COD', 'badge' => 'badge-warning'],
            'collecting' => ['label' => 'Shipper đang giao thu COD', 'badge' => 'badge-info'],
            'collected' => ['label' => 'Đã thu tiền COD', 'badge' => 'badge-success'],
            'failed' => ['label' => 'Thu hộ thất bại / Hoàn', 'badge' => 'badge-danger'],
            'cancelled' => ['label' => 'Đã hủy', 'badge' => 'badge-danger'],
        ];
    }

    public static function codStatusMeta(?string $status): array
    {
        $all = self::codStatuses();
        return $all[$status ?: 'uncollected'] ?? $all['uncollected'];
    }

    public static function isOnlinePaymentMethod(string $paymentMethod): bool
    {
        return stripos($paymentMethod, 'cod') === false;
    }

    /**
     * Resolve unified payment stage used identically across Storefront and Admin.
     */
    public static function resolvePaymentStage(array $order): array
    {
        $paymentStatus = (string)($order['payment_status'] ?? 'pending');
        $orderStatus = (string)($order['order_status'] ?? $order['current_status'] ?? self::STATUS_PENDING);
        $isCod = !self::isOnlinePaymentMethod((string)($order['payment_method'] ?? ''));

        $sepayDetected = !empty($order['sepay_detected']) || !empty($order['sepay_tx']);
        if (!$sepayDetected && !empty($order['sepay_transactions']) && is_array($order['sepay_transactions'])) {
            foreach ($order['sepay_transactions'] as $tx) {
                if (in_array((string)($tx['match_status'] ?? ''), ['matched', 'overpaid'], true)) {
                    $sepayDetected = true;
                    break;
                }
            }
        }

        $proofs = $order['payment_proofs'] ?? $order['proofs'] ?? [];
        $latestProof = is_array($proofs) && !empty($proofs) ? $proofs[0] : null;
        $latestProofStatus = is_array($latestProof) ? (string)($latestProof['status'] ?? 'pending_review') : '';

        if ($paymentStatus === 'refunded') {
            return [
                'code' => 'refunded',
                'label' => 'Đã hoàn tiền',
                'shortLabel' => 'Đã hoàn tiền',
                'badge' => 'badge-danger',
                'needsAdminApproval' => false,
                'requiresCustomerPayment' => false,
                'isOnline' => !$isCod,
            ];
        }

        if ($orderStatus === self::STATUS_CANCELLED) {
            return [
                'code' => 'cancelled',
                'label' => 'Đơn hàng đã hủy',
                'shortLabel' => 'Đã hủy',
                'badge' => 'badge-danger',
                'needsAdminApproval' => false,
                'requiresCustomerPayment' => false,
                'isOnline' => !$isCod,
            ];
        }

        if ($paymentStatus === 'paid') {
            return [
                'code' => 'paid',
                'label' => $isCod ? 'Đã thanh toán (COD)' : 'Đã thanh toán thành công',
                'shortLabel' => 'Đã thanh toán',
                'badge' => 'badge-success',
                'needsAdminApproval' => false,
                'requiresCustomerPayment' => false,
                'isOnline' => !$isCod,
            ];
        }

        if ($isCod) {
            $codSt = (string)($order['cod_status'] ?? 'uncollected');
            $codLabel = match ($codSt) {
                'collecting' => 'COD — Shipper đang thu hộ',
                'failed' => 'COD — Thu hộ thất bại',
                default => 'COD — Thanh toán khi nhận hàng',
            };
            $codShort = match ($codSt) {
                'collecting' => 'COD đang thu hộ',
                'failed' => 'COD thất bại',
                default => 'COD chờ thu hộ',
            };
            return [
                'code' => 'cod_pending',
                'label' => $codLabel,
                'shortLabel' => $codShort,
                'badge' => $codSt === 'failed' ? 'badge-danger' : ($codSt === 'collecting' ? 'badge-info' : 'badge-neutral'),
                'needsAdminApproval' => false,
                'requiresCustomerPayment' => false,
                'isOnline' => false,
            ];
        }

        if ($sepayDetected) {
            return [
                'code' => 'sepay_detected',
                'label' => 'SePay đã nhận tiền — Chờ Admin duyệt',
                'shortLabel' => 'SePay đã nhận · Chờ duyệt',
                'badge' => 'badge-info',
                'needsAdminApproval' => true,
                'requiresCustomerPayment' => true,
                'isOnline' => true,
            ];
        }

        if ($latestProofStatus === 'rejected') {
            return [
                'code' => 'proof_rejected',
                'label' => 'Bill bị từ chối — Cần gửi lại',
                'shortLabel' => 'Từ chối bill · Gửi lại',
                'badge' => 'badge-danger',
                'needsAdminApproval' => true,
                'requiresCustomerPayment' => true,
                'isOnline' => true,
            ];
        }

        if ($latestProofStatus !== '') {
            return [
                'code' => 'proof_uploaded',
                'label' => 'Đã gửi bill — Chờ Admin duyệt',
                'shortLabel' => 'Đã gửi bill · Chờ duyệt',
                'badge' => 'badge-warning',
                'needsAdminApproval' => true,
                'requiresCustomerPayment' => true,
                'isOnline' => true,
            ];
        }

        return [
            'code' => 'awaiting_payment',
            'label' => 'Chờ khách thanh toán QR & tải bill',
            'shortLabel' => 'Chờ khách TT',
            'badge' => 'badge-warning',
            'needsAdminApproval' => false,
            'requiresCustomerPayment' => true,
            'isOnline' => true,
        ];
    }
}
