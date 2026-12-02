<?php

/**
 * Builds Gmail-compatible, responsive HTML & plain-text order payment
 * confirmation emails using verified database order and SePay records.
 */
class PaymentEmailBuilder
{
    public static function build(array $order, array $storeSettings, string $baseUrl, array $context = []): array
    {
        $mode = ($context['mode'] ?? 'payment') === 'order_confirmed' ? 'order_confirmed' : 'payment';
        $isOrderConfirm = ($mode === 'order_confirmed');

        $orderCode = (string)($order['id'] ?? $order['order_code'] ?? '');
        $customerName = trim((string)($order['customer_name'] ?? 'Quý khách')) ?: 'Quý khách';
        $customerPhone = trim((string)($order['customer_phone'] ?? ''));
        $customerEmail = trim((string)($order['customer_email'] ?? ''));
        $shippingAddress = trim((string)($order['shipping_address'] ?? ''));
        $orderNote = trim((string)($order['note'] ?? ''));

        $createdAt = self::formatDateTime((string)($order['created_at'] ?? ''));
        $confirmedAtRaw = (string)($order['confirmed_at'] ?? '');
        $confirmedAt = self::formatDateTime($confirmedAtRaw !== '' ? $confirmedAtRaw : date('Y-m-d H:i:s'));
        $paidAtRaw = (string)($context['paid_at'] ?? $order['payment_updated_at'] ?? '');
        $paidAt = self::formatDateTime($paidAtRaw !== '' ? $paidAtRaw : date('Y-m-d H:i:s'));

        $gateway = trim((string)($context['gateway'] ?? ''));
        $rawMethod = trim((string)($order['payment_method'] ?? ($isOrderConfirm ? 'COD' : 'Chuyển khoản ngân hàng qua SePay')));
        if ($isOrderConfirm && $gateway === '') {
            $paymentMethod = $rawMethod;
        } elseif (stripos($rawMethod, 'cod') !== false && $gateway === '') {
            $paymentMethod = $rawMethod;
        } elseif ($gateway !== '' && stripos($gateway, 'SePay') === false) {
            $paymentMethod = "Chuyển khoản ngân hàng qua SePay ({$gateway})";
        } elseif ($gateway !== '') {
            $paymentMethod = $gateway;
        } else {
            $paymentMethod = 'Chuyển khoản ngân hàng qua SePay';
        }

        $payStatus = (string)($order['payment_status'] ?? 'pending');
        $payStatusLabel = match ($payStatus) {
            'paid' => 'Đã thanh toán',
            'refunded' => 'Đã hoàn tiền',
            default => 'Chờ thanh toán',
        };
        $payStatusBadgeStyle = $payStatus === 'paid'
            ? 'background-color:#ecfdf5;color:#15803d;border:1px solid #bbf7d0;'
            : 'background-color:#fffbeb;color:#b45309;border:1px solid #fde68a;';

        $txCode = trim((string)($context['transaction_code'] ?? $order['payment_transaction_code'] ?? ''));
        if ($txCode === '' && !empty($order['sepay_transactions'][0]['reference_code'])) {
            $txCode = (string)$order['sepay_transactions'][0]['reference_code'];
        }
        if ($txCode === '') {
            $txCode = 'Đang đối soát';
        }

        $subtotal = (float)($order['subtotal'] ?? 0);
        $shippingFee = (float)($order['shipping_fee'] ?? 0);
        $codFee = (float)($order['cod_fee'] ?? 0);
        $discount = (float)($order['discount'] ?? $order['discount_amount'] ?? 0);
        $couponCode = trim((string)($order['coupon_code'] ?? ''));
        $total = (float)($order['total'] ?? $order['total_amount'] ?? 0);

        $paidAmount = isset($context['paid_amount']) ? (float)$context['paid_amount'] : self::resolvePaidAmount($order);
        $remainingAmount = max(0.0, $total - $paidAmount);

        $baseUrl = rtrim($baseUrl, '/');
        $trackUrl = "{$baseUrl}/order-tracking.php?order=" . rawurlencode($orderCode);

        $storeName = trim((string)($storeSettings['storeName'] ?? 'VAST STUDIO')) ?: 'VAST STUDIO';
        $hotline = trim((string)($storeSettings['hotline'] ?? (defined('APP_HOTLINE') ? APP_HOTLINE : '0988.123.456'))) ?: '0988.123.456';
        $supportEmail = trim((string)($storeSettings['email'] ?? (defined('APP_EMAIL') ? APP_EMAIL : 'contact@vaststudio.vn'))) ?: 'contact@vaststudio.vn';

        $esc = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

        $itemsHtml = '';
        $itemsText = [];
        foreach ($order['items'] ?? [] as $item) {
            $itemName = (string)($item['name'] ?? 'Sản phẩm VAST STUDIO');
            $sku = trim((string)($item['sku'] ?? '—')) ?: '—';
            $size = trim((string)($item['size'] ?? '—')) ?: '—';
            $color = trim((string)($item['color'] ?? '—')) ?: '—';
            $qty = max(1, (int)($item['quantity'] ?? 1));
            $unitPrice = (float)($item['price'] ?? 0);
            $lineTotal = isset($item['total_price']) && (float)$item['total_price'] > 0
                ? (float)$item['total_price']
                : ($unitPrice * $qty);
            $imgUrl = self::resolveImageUrl((string)($item['image'] ?? ''), $baseUrl);

            $thumbCell = $imgUrl !== ''
                ? "<img src=\"{$esc($imgUrl)}\" alt=\"{$esc($itemName)}\" width=\"64\" height=\"80\" style=\"display:block;width:64px;height:80px;object-fit:cover;border-radius:6px;border:1px solid #e4e4e7;background:#f4f4f5;\">"
                : "<div style=\"width:64px;height:80px;border-radius:6px;border:1px solid #e4e4e7;background:#f4f4f5;text-align:center;line-height:80px;font-size:11px;font-weight:700;color:#71717a;\">VAST</div>";

            $itemsHtml .= "
                <tr>
                    <td style=\"padding:14px 0;border-bottom:1px solid #e4e4e7;vertical-align:top;width:76px;\">
                        {$thumbCell}
                    </td>
                    <td style=\"padding:14px 10px 14px 12px;border-bottom:1px solid #e4e4e7;vertical-align:top;\">
                        <div style=\"font-size:14px;font-weight:700;color:#09090b;line-height:1.35;margin:0 0 6px 0;\">{$esc($itemName)}</div>
                        <div style=\"font-size:12px;color:#52525b;line-height:1.55;\">
                            Mã SKU: <strong style=\"color:#18181b;font-family:Consolas,Monaco,monospace;\">{$esc($sku)}</strong><br>
                            Size: <strong style=\"color:#18181b;\">{$esc($size)}</strong> &nbsp;·&nbsp; Màu: <strong style=\"color:#18181b;\">{$esc($color)}</strong><br>
                            Đơn giá: " . self::money($unitPrice) . " &nbsp;×&nbsp; Số lượng: <strong style=\"color:#18181b;\">{$qty}</strong>
                        </div>
                    </td>
                    <td style=\"padding:14px 0;border-bottom:1px solid #e4e4e7;vertical-align:top;text-align:right;white-space:nowrap;\">
                        <div style=\"font-size:11px;color:#71717a;margin-bottom:4px;\">Thành tiền</div>
                        <div style=\"font-size:14px;font-weight:700;color:#09090b;\">" . self::money($lineTotal) . "</div>
                    </td>
                </tr>";

            $itemsText[] = "- {$itemName} | SKU: {$sku} | Size: {$size} | Màu: {$color} | SL: {$qty} x " . self::money($unitPrice) . ' = ' . self::money($lineTotal);
        }

        $couponRowHtml = $couponCode !== ''
            ? "<tr>
                    <td style=\"padding:6px 0;font-size:13px;color:#52525b;\">Mã giảm giá (<strong style=\"color:#18181b;\">{$esc($couponCode)}</strong>)</td>
                    <td style=\"padding:6px 0;font-size:13px;color:#16a34a;text-align:right;font-weight:600;\">-" . self::money($discount) . "</td>
               </tr>"
            : "<tr>
                    <td style=\"padding:6px 0;font-size:13px;color:#52525b;\">Giảm giá</td>
                    <td style=\"padding:6px 0;font-size:13px;color:#52525b;text-align:right;\">" . ($discount > 0 ? '-' . self::money($discount) : self::money(0)) . "</td>
               </tr>";

        $noteRowHtml = $orderNote !== ''
            ? "<tr>
                    <td style=\"padding:5px 0;font-size:13px;color:#71717a;vertical-align:top;width:130px;\">Ghi chú đơn hàng:</td>
                    <td style=\"padding:5px 0;font-size:13px;color:#18181b;font-style:italic;\">{$esc($orderNote)}</td>
               </tr>"
            : '';

        $codFeeRowHtml = $codFee > 0
            ? "<tr>
                    <td style=\"padding:6px 0;font-size:13px;color:#52525b;\">Phí thu hộ COD</td>
                    <td style=\"padding:6px 0;font-size:13px;color:#18181b;text-align:right;\">" . self::money($codFee) . "</td>
               </tr>"
            : '';

        $remainingHighlight = $remainingAmount > 0.01 ? '#dc2626' : '#52525b';
        $shippingText = $shippingFee <= 0 ? '0 ₫ (Miễn phí)' : self::money($shippingFee);

        $eyebrow = $isOrderConfirm ? 'XÁC NHẬN ĐƠN HÀNG' : 'XÁC NHẬN GIAO DỊCH SEPAY';
        $headingTitle = $isOrderConfirm ? 'ĐƠN HÀNG ĐÃ ĐƯỢC XÁC NHẬN' : 'THANH TOÁN THÀNH CÔNG';
        $introLine = $isOrderConfirm
            ? "Xin chào <strong style=\"color:#ffffff;\">{$esc($customerName)}</strong>, đơn hàng <strong style=\"color:#fb923c;\">#{$esc($orderCode)}</strong> của bạn tại {$esc($storeName)} đã được xác nhận."
            : "Xin chào <strong style=\"color:#ffffff;\">{$esc($customerName)}</strong>, cảm ơn bạn đã mua sắm tại {$esc($storeName)}. Khoản thanh toán của bạn đã được hệ thống xác nhận thành công.";
        $subject = $isOrderConfirm
            ? "[{$storeName}] Đơn hàng #{$orderCode} của bạn đã được xác nhận!"
            : "[{$storeName}] Thanh toán thành công đơn hàng #{$orderCode}";
        $docTitle = $isOrderConfirm
            ? "Đơn hàng #{$orderCode} đã được xác nhận — {$storeName}"
            : "Thanh toán thành công #{$orderCode} — {$storeName}";

        $metaRowsHtml = $isOrderConfirm
            ? "<tr>
                    <td style=\"padding:5px 0;font-size:13px;color:#71717a;width:46%;\">Mã đơn hàng:</td>
                    <td style=\"padding:5px 0;font-size:13px;color:#09090b;font-weight:700;text-align:right;font-family:Consolas,Monaco,monospace;\">#{$esc($orderCode)}</td>
               </tr>
               <tr>
                    <td style=\"padding:5px 0;font-size:13px;color:#71717a;\">Ngày đặt hàng:</td>
                    <td style=\"padding:5px 0;font-size:13px;color:#18181b;text-align:right;\">{$esc($createdAt)}</td>
               </tr>
               <tr>
                    <td style=\"padding:5px 0;font-size:13px;color:#71717a;\">Ngày xác nhận đơn hàng:</td>
                    <td style=\"padding:5px 0;font-size:13px;color:#18181b;text-align:right;\">{$esc($confirmedAt)}</td>
               </tr>
               <tr>
                    <td style=\"padding:5px 0;font-size:13px;color:#71717a;\">Trạng thái đơn hàng:</td>
                    <td style=\"padding:5px 0;font-size:13px;text-align:right;\">
                        <span style=\"display:inline-block;padding:2px 9px;background-color:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;border-radius:999px;font-size:12px;font-weight:700;\">Đã xác nhận</span>
                    </td>
               </tr>
               <tr>
                    <td style=\"padding:5px 0;font-size:13px;color:#71717a;\">Trạng thái thanh toán:</td>
                    <td style=\"padding:5px 0;font-size:13px;text-align:right;\">
                        <span style=\"display:inline-block;padding:2px 9px;{$payStatusBadgeStyle}border-radius:999px;font-size:12px;font-weight:700;\">{$esc($payStatusLabel)}</span>
                    </td>
               </tr>
               <tr>
                    <td style=\"padding:5px 0;font-size:13px;color:#71717a;\">Phương thức thanh toán:</td>
                    <td style=\"padding:5px 0;font-size:13px;color:#18181b;font-weight:600;text-align:right;\">{$esc($paymentMethod)}</td>
               </tr>"
            : "<tr>
                    <td style=\"padding:5px 0;font-size:13px;color:#71717a;width:46%;\">Mã đơn hàng:</td>
                    <td style=\"padding:5px 0;font-size:13px;color:#09090b;font-weight:700;text-align:right;font-family:Consolas,Monaco,monospace;\">#{$esc($orderCode)}</td>
               </tr>
               <tr>
                    <td style=\"padding:5px 0;font-size:13px;color:#71717a;\">Ngày đặt hàng:</td>
                    <td style=\"padding:5px 0;font-size:13px;color:#18181b;text-align:right;\">{$esc($createdAt)}</td>
               </tr>
               <tr>
                    <td style=\"padding:5px 0;font-size:13px;color:#71717a;\">Thời gian thanh toán thành công:</td>
                    <td style=\"padding:5px 0;font-size:13px;color:#18181b;text-align:right;\">{$esc($paidAt)}</td>
               </tr>
               <tr>
                    <td style=\"padding:5px 0;font-size:13px;color:#71717a;\">Trạng thái thanh toán:</td>
                    <td style=\"padding:5px 0;font-size:13px;text-align:right;\">
                        <span style=\"display:inline-block;padding:2px 9px;background-color:#ecfdf5;color:#15803d;border:1px solid #bbf7d0;border-radius:999px;font-size:12px;font-weight:700;\">Đã thanh toán</span>
                    </td>
               </tr>
               <tr>
                    <td style=\"padding:5px 0;font-size:13px;color:#71717a;\">Phương thức thanh toán:</td>
                    <td style=\"padding:5px 0;font-size:13px;color:#18181b;font-weight:600;text-align:right;\">{$esc($paymentMethod)}</td>
               </tr>
               <tr>
                    <td style=\"padding:5px 0;font-size:13px;color:#71717a;\">Mã giao dịch SePay:</td>
                    <td style=\"padding:5px 0;font-size:13px;color:#09090b;font-weight:700;text-align:right;font-family:Consolas,Monaco,monospace;\">{$esc($txCode)}</td>
               </tr>";

        $closingHtml = $isOrderConfirm
            ? "Chúc mừng! Đơn hàng của bạn tại VAST STUDIO đã được xác nhận thành công.<br><br>Cửa hàng đang chuẩn bị sản phẩm để giao đến bạn trong thời gian sớm nhất.<br><br>Cảm ơn bạn đã tin tưởng và lựa chọn VAST STUDIO!"
            : "Cảm ơn bạn đã tin tưởng và lựa chọn VAST STUDIO. Đơn hàng của bạn đã được xác nhận thanh toán thành công. Chúng tôi sẽ sớm xử lý và giao hàng đến bạn.";
        $closingText = $isOrderConfirm
            ? "Chúc mừng! Đơn hàng của bạn tại VAST STUDIO đã được xác nhận thành công.\nCửa hàng đang chuẩn bị sản phẩm để giao đến bạn trong thời gian sớm nhất.\nCảm ơn bạn đã tin tưởng và lựa chọn VAST STUDIO!"
            : 'Cảm ơn bạn đã tin tưởng và lựa chọn VAST STUDIO. Đơn hàng của bạn đã được xác nhận thanh toán thành công. Chúng tôi sẽ sớm xử lý và giao hàng đến bạn.';

        $html = "<!DOCTYPE html>
<html lang=\"vi\">
<head>
<meta charset=\"UTF-8\">
<meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
<title>{$esc($docTitle)}</title>
</head>
<body style=\"margin:0;padding:0;background-color:#f4f4f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#09090b;-webkit-text-size-adjust:100%;\">
<table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" width=\"100%\" style=\"background-color:#f4f4f5;padding:24px 12px;\">
    <tr>
        <td align=\"center\">
            <table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" width=\"100%\" style=\"max-width:620px;background-color:#ffffff;border:1px solid #e4e4e7;border-radius:10px;overflow:hidden;\">
                <!-- HEADER -->
                <tr>
                    <td style=\"background-color:#09090b;padding:26px 28px 22px;border-bottom:4px solid #ea580c;\">
                        <table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" width=\"100%\">
                            <tr>
                                <td style=\"vertical-align:middle;\">
                                    <table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\">
                                        <tr>
                                            <td style=\"width:34px;height:34px;background-color:#ea580c;color:#ffffff;font-weight:800;font-size:17px;text-align:center;line-height:34px;border-radius:6px;\">V</td>
                                            <td style=\"padding-left:10px;\">
                                                <div style=\"font-size:15px;font-weight:800;letter-spacing:1.4px;color:#ffffff;line-height:1.1;\">{$esc($storeName)}</div>
                                                <div style=\"font-size:10px;letter-spacing:1.6px;color:#a1a1aa;margin-top:2px;\">STREETWEAR CORE</div>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                                <td style=\"text-align:right;vertical-align:middle;\">
                                    <span style=\"display:inline-block;padding:4px 10px;background-color:#18181b;border:1px solid #3f3f46;border-radius:4px;font-size:11px;font-weight:600;color:#fb923c;letter-spacing:0.4px;\">#{$esc($orderCode)}</span>
                                </td>
                            </tr>
                        </table>
                        <div style=\"margin-top:20px;font-size:11px;font-weight:700;letter-spacing:1.4px;color:#fb923c;\">{$eyebrow}</div>
                        <h1 style=\"margin:6px 0 8px;font-size:22px;font-weight:800;color:#ffffff;letter-spacing:0.3px;line-height:1.25;\">{$headingTitle}</h1>
                        <p style=\"margin:0;font-size:13px;line-height:1.55;color:#d4d4d8;\">{$introLine}</p>
                    </td>
                </tr>

                <!-- ORDER & PAYMENT METADATA -->
                <tr>
                    <td style=\"padding:24px 28px 8px;\">
                        <div style=\"font-size:12px;font-weight:700;color:#ea580c;letter-spacing:0.8px;margin-bottom:10px;\">THÔNG TIN ĐƠN HÀNG</div>
                        <table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" width=\"100%\" style=\"background-color:#fafafa;border:1px solid #e4e4e7;border-radius:8px;padding:14px 16px;\">
                            {$metaRowsHtml}
                        </table>
                    </td>
                </tr>

                <!-- ITEMS -->
                <tr>
                    <td style=\"padding:18px 28px 6px;\">
                        <div style=\"font-size:12px;font-weight:700;color:#ea580c;letter-spacing:0.8px;margin-bottom:4px;\">CHI TIẾT SẢN PHẨM (" . count($order['items'] ?? []) . ")</div>
                        <table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" width=\"100%\" style=\"border-top:2px solid #09090b;\">
                            {$itemsHtml}
                        </table>
                    </td>
                </tr>

                <!-- PAYMENT SUMMARY -->
                <tr>
                    <td style=\"padding:16px 28px 8px;\">
                        <div style=\"font-size:12px;font-weight:700;color:#ea580c;letter-spacing:0.8px;margin-bottom:10px;\">THÔNG TIN THANH TOÁN</div>
                        <table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" width=\"100%\" style=\"background-color:#fafafa;border:1px solid #e4e4e7;border-radius:8px;padding:14px 16px;\">
                            <tr>
                                <td style=\"padding:6px 0;font-size:13px;color:#52525b;\">Tổng tiền hàng</td>
                                <td style=\"padding:6px 0;font-size:13px;color:#18181b;text-align:right;\">" . self::money($subtotal) . "</td>
                            </tr>
                            <tr>
                                <td style=\"padding:6px 0;font-size:13px;color:#52525b;\">Phí vận chuyển</td>
                                <td style=\"padding:6px 0;font-size:13px;color:#18181b;text-align:right;\">{$esc($shippingText)}</td>
                            </tr>
                            {$codFeeRowHtml}
                            {$couponRowHtml}
                            <tr>
                                <td colspan=\"2\" style=\"padding:6px 0 2px;border-top:1px dashed #d4d4d8;\"></td>
                            </tr>
                            <tr>
                                <td style=\"padding:6px 0;font-size:15px;font-weight:800;color:#09090b;\">Tổng thanh toán</td>
                                <td style=\"padding:6px 0;font-size:16px;font-weight:800;color:#ea580c;text-align:right;\">" . self::money($total) . "</td>
                            </tr>
                            <tr>
                                <td style=\"padding:5px 0;font-size:13px;color:#52525b;\">Số tiền đã thanh toán</td>
                                <td style=\"padding:5px 0;font-size:13px;font-weight:700;color:#15803d;text-align:right;\">" . self::money($paidAmount) . "</td>
                            </tr>
                            <tr>
                                <td style=\"padding:5px 0;font-size:13px;color:#52525b;\">Số tiền còn phải thanh toán</td>
                                <td style=\"padding:5px 0;font-size:13px;font-weight:700;color:{$remainingHighlight};text-align:right;\">" . self::money($remainingAmount) . "</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- RECIPIENT DETAILS -->
                <tr>
                    <td style=\"padding:16px 28px 8px;\">
                        <div style=\"font-size:12px;font-weight:700;color:#ea580c;letter-spacing:0.8px;margin-bottom:10px;\">THÔNG TIN NGƯỜI NHẬN HÀNG</div>
                        <table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" width=\"100%\" style=\"border:1px solid #e4e4e7;border-radius:8px;padding:12px 16px;\">
                            <tr>
                                <td style=\"padding:5px 0;font-size:13px;color:#71717a;width:130px;vertical-align:top;\">Người nhận:</td>
                                <td style=\"padding:5px 0;font-size:13px;color:#09090b;font-weight:700;\">{$esc($customerName)}</td>
                            </tr>
                            <tr>
                                <td style=\"padding:5px 0;font-size:13px;color:#71717a;vertical-align:top;\">Số điện thoại:</td>
                                <td style=\"padding:5px 0;font-size:13px;color:#18181b;\">{$esc($customerPhone ?: '—')}</td>
                            </tr>
                            <tr>
                                <td style=\"padding:5px 0;font-size:13px;color:#71717a;vertical-align:top;\">Email:</td>
                                <td style=\"padding:5px 0;font-size:13px;color:#18181b;\">{$esc($customerEmail ?: '—')}</td>
                            </tr>
                            <tr>
                                <td style=\"padding:5px 0;font-size:13px;color:#71717a;vertical-align:top;\">Địa chỉ giao hàng:</td>
                                <td style=\"padding:5px 0;font-size:13px;color:#18181b;line-height:1.45;\">{$esc($shippingAddress ?: '—')}</td>
                            </tr>
                            {$noteRowHtml}
                        </table>
                    </td>
                </tr>

                <!-- MESSAGE & CTA -->
                <tr>
                    <td style=\"padding:20px 28px 26px;text-align:center;\">
                        <p style=\"margin:0 0 20px;font-size:14px;line-height:1.6;color:#27272a;text-align:left;background-color:#fff7ed;border-left:3px solid #ea580c;padding:12px 14px;border-radius:4px;\">
                            {$closingHtml}
                        </p>
                        <table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\">
                            <tr>
                                <td align=\"center\" bgcolor=\"#09090b\" style=\"border-radius:8px;border:1px solid #09090b;\">
                                    <a href=\"{$esc($trackUrl)}\" target=\"_blank\" rel=\"noopener\" style=\"display:inline-block;padding:13px 28px;font-size:14px;font-weight:700;letter-spacing:0.6px;color:#ffffff;text-decoration:none;\">THEO DÕI ĐƠN HÀNG</a>
                                </td>
                            </tr>
                        </table>
                        <div style=\"margin-top:10px;font-size:11px;color:#71717a;\">
                            Hoặc mở liên kết: <a href=\"{$esc($trackUrl)}\" style=\"color:#ea580c;word-break:break-all;\">{$esc($trackUrl)}</a>
                        </div>
                    </td>
                </tr>

                <!-- FOOTER -->
                <tr>
                    <td style=\"padding:18px 28px;background-color:#fafafa;border-top:1px solid #e4e4e7;font-size:12px;line-height:1.65;color:#52525b;text-align:center;\">
                        <div style=\"font-weight:700;color:#09090b;margin-bottom:4px;\">{$esc($storeName)} — Streetwear Core</div>
                        <div>Website: <a href=\"{$esc($baseUrl)}\" style=\"color:#ea580c;text-decoration:none;\">{$esc($baseUrl)}</a> &nbsp;·&nbsp; Hotline: <strong style=\"color:#18181b;\">{$esc($hotline)}</strong></div>
                        <div>Email hỗ trợ khách hàng: <a href=\"mailto:{$esc($supportEmail)}\" style=\"color:#18181b;text-decoration:none;\">{$esc($supportEmail)}</a></div>
                        <div style=\"margin-top:8px;color:#71717a;\">Cảm ơn bạn đã đồng hành cùng {$esc($storeName)}!</div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>";

        $textLines = [
            "{$storeName} — {$headingTitle}",
            "Xin chào {$customerName}, cảm ơn bạn đã mua sắm tại {$storeName}.",
            '',
            'THÔNG TIN ĐƠN HÀNG',
            "- Mã đơn hàng: #{$orderCode}",
            "- Ngày đặt hàng: {$createdAt}",
            $isOrderConfirm ? "- Ngày xác nhận đơn hàng: {$confirmedAt}" : "- Thời gian thanh toán thành công: {$paidAt}",
            $isOrderConfirm ? '- Trạng thái đơn hàng: Đã xác nhận' : '- Trạng thái thanh toán: Đã thanh toán',
            $isOrderConfirm ? "- Trạng thái thanh toán: {$payStatusLabel}" : "- Phương thức thanh toán: {$paymentMethod}",
            $isOrderConfirm ? "- Phương thức thanh toán: {$paymentMethod}" : "- Mã giao dịch SePay: {$txCode}",
            '',
            'CHI TIẾT SẢN PHẨM',
            implode("\n", $itemsText),
            '',
            'THÔNG TIN THANH TOÁN',
            '- Tổng tiền hàng: ' . self::money($subtotal),
            "- Phí vận chuyển: {$shippingText}",
            $couponCode !== '' ? "- Mã giảm giá ({$couponCode}): -" . self::money($discount) : '- Giảm giá: ' . self::money($discount),
            '- Tổng thanh toán: ' . self::money($total),
            '- Số tiền đã thanh toán: ' . self::money($paidAmount),
            '- Số tiền còn phải thanh toán: ' . self::money($remainingAmount),
            '',
            'THÔNG TIN NGƯỜI NHẬN HÀNG',
            "- Người nhận: {$customerName}",
            "- Số điện thoại: {$customerPhone}",
            "- Email: {$customerEmail}",
            "- Địa chỉ giao hàng: {$shippingAddress}",
        ];
        if ($orderNote !== '') {
            $textLines[] = "- Ghi chú đơn hàng: {$orderNote}";
        }
        $textLines[] = '';
        $textLines[] = $closingText;
        $textLines[] = "Theo dõi đơn hàng: {$trackUrl}";
        $textLines[] = "Website: {$baseUrl} | Hotline: {$hotline} | Email: {$supportEmail}";

        return [
            'subject' => $subject,
            'html' => $html,
            'text' => implode("\n", $textLines),
        ];
    }

    private static function resolvePaidAmount(array $order): float
    {
        $paid = 0.0;
        if (!empty($order['sepay_transactions']) && is_array($order['sepay_transactions'])) {
            foreach ($order['sepay_transactions'] as $tx) {
                if (in_array((string)($tx['match_status'] ?? ''), ['matched', 'overpaid'], true)) {
                    $paid += (float)($tx['transfer_amount'] ?? 0);
                }
            }
        }
        if ($paid > 0) {
            return $paid;
        }
        if (($order['payment_status'] ?? '') === 'paid') {
            $payAmt = (float)($order['payment_amount'] ?? 0);
            return $payAmt > 0 ? $payAmt : (float)($order['total'] ?? 0);
        }
        return 0.0;
    }

    private static function resolveImageUrl(string $rawUrl, string $baseUrl): string
    {
        $url = trim($rawUrl);
        if ($url === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        if (str_starts_with($url, 'data:')) {
            return '';
        }
        return $baseUrl . '/' . ltrim($url, '/');
    }

    private static function formatDateTime(string $raw): string
    {
        $ts = strtotime($raw);
        return $ts !== false ? date('d/m/Y H:i:s', $ts) : date('d/m/Y H:i:s');
    }

    private static function money(float $amount): string
    {
        return number_format($amount, 0, ',', '.') . ' ₫';
    }
}
