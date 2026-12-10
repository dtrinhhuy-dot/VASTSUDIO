<?php
require_once __DIR__ . '/../models/OrderWorkflow.php';

$e = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$money = static function ($value): string {
    return number_format((float)$value, 0, ',', '.') . ' ₫';
};
$shortMoney = static function ($value): string {
    $amount = (float)$value;
    if ($amount <= 0) {
        return '—';
    }
    if ($amount >= 1000000) {
        $formatted = rtrim(rtrim(number_format($amount / 1000000, 1, ',', '.'), '0'), ',');
        return $formatted . 'tr';
    }
    if ($amount >= 1000) {
        return round($amount / 1000) . 'k';
    }
    return (string)round($amount);
};
$formatDateTime = static function (?string $value): string {
    $raw = trim((string)$value);
    if ($raw === '') {
        return '—';
    }
    $ts = strtotime($raw);
    return $ts === false ? $raw : date('d/m/Y H:i', $ts);
};
$formatDateOnly = static function (?string $value): string {
    $raw = trim((string)$value);
    if ($raw === '') {
        return '—';
    }
    $ts = strtotime($raw);
    return $ts === false ? $raw : date('d/m/Y', $ts);
};
$icon = static function (string $name, int $size = 18): string {
    $paths = [
        'dashboard' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
        'products' => '<path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/>',
        'orders' => '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>',
        'collections' => '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>',
        'customers' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'coupons' => '<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/>',
        'settings' => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
        'store' => '<path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
        'moon' => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
        'dollar' => '<line x1="12" x2="12" y1="2" y2="22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
        'package' => '<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'edit' => '<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/>',
        'trash' => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/>',
        'eye' => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'checkCircle' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/>',
        'alert' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'truck' => '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
        'xCircle' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
        'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'image' => '<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
        'arrowRight' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'rotateCcw' => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
        'mail' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
    ];
    $body = $paths[$name] ?? $paths['products'];
    return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
};

$weekdays = [
    1 => 'Thứ Hai',
    2 => 'Thứ Ba',
    3 => 'Thứ Tư',
    4 => 'Thứ Năm',
    5 => 'Thứ Sáu',
    6 => 'Thứ Bảy',
    7 => 'Chủ Nhật',
];
$todayLabel = ($weekdays[(int)date('N')] ?? '') . ', ' . date('d/m/Y');

$maxRevenue = max(array_column($revenueHistory, 'value') ?: [0]);
$rangeRevenueTotal = array_sum(array_column($revenueHistory, 'value') ?: [0]);
$csvStream = fopen('php://temp', 'r+');
if ($csvStream === false) {
    throw new RuntimeException('Không thể tạo dữ liệu tải doanh thu.');
}
fputcsv($csvStream, ['Ngày', 'Doanh thu (VND)']);
foreach ($revenueHistory as $point) {
    fputcsv($csvStream, [$point['label'], (float)$point['value']]);
}
rewind($csvStream);
$revenueCsv = "\xEF\xBB\xBF" . stream_get_contents($csvStream);
fclose($csvStream);
$revenueCsvUrl = 'data:text/csv;charset=utf-8;base64,' . base64_encode($revenueCsv);

$statusMeta = OrderWorkflow::orderStatuses();
$statusLabels = array_map(static fn (array $meta): string => $meta['label'], $statusMeta);
$returnStatusMeta = OrderWorkflow::returnStatuses();
$returnStatusLabels = array_map(static fn (array $meta): string => $meta['label'], $returnStatusMeta);

$paymentLabels = [
    'pending' => 'Chờ xác nhận thanh toán',
    'paid' => 'Thanh toán thành công',
    'refunded' => 'Đã hoàn tiền',
    'Đã thanh toán' => 'Thanh toán thành công',
    'Chưa thanh toán' => 'Chờ xác nhận thanh toán',
    'Đã hoàn tiền' => 'Đã hoàn tiền',
];
$paymentBadgeClass = static function (?string $status): string {
    return match ($status) {
        'paid', 'Đã thanh toán', 'Thanh toán thành công' => 'badge-success',
        'refunded', 'Đã hoàn tiền' => 'badge-danger',
        default => 'badge-warning',
    };
};
$tierBadgeClass = static function (?string $tier): string {
    $normalized = strtolower(trim((string)$tier));
    if (str_contains($normalized, 'vip')) {
        return 'badge-vip';
    }
    if (str_contains($normalized, 'gold')) {
        return 'badge-warning';
    }
    if (str_contains($normalized, 'silver')) {
        return 'badge-info';
    }
    return 'badge-neutral';
};

$navSections = [
    'Menu Chính' => [
        'dashboard' => ['label' => 'Tổng quan', 'icon' => 'dashboard', 'badge' => null],
        'products' => ['label' => 'Sản phẩm', 'icon' => 'products', 'badge' => null],
        'orders' => ['label' => 'Đơn hàng', 'icon' => 'orders', 'badge' => ($stats['pending'] ?? 0) > 0 ? (string)$stats['pending'] : null],
        'payments' => ['label' => 'Thanh toán', 'icon' => 'dollar', 'badge' => ($stats['pending_payment_approvals'] ?? 0) > 0 ? (string)$stats['pending_payment_approvals'] : null],
        'returns' => ['label' => 'Đổi trả & Hoàn tiền', 'icon' => 'rotateCcw', 'badge' => ($stats['pending_returns'] ?? 0) > 0 ? (string)$stats['pending_returns'] : null],
        'collections' => ['label' => 'Bộ sưu tập', 'icon' => 'collections', 'badge' => null],
    ],
    'Khách hàng & Bán hàng' => [
        'customers' => ['label' => 'Khách hàng', 'icon' => 'customers', 'badge' => null],
        'coupons' => ['label' => 'Khuyến mãi', 'icon' => 'coupons', 'badge' => null],
        'cod' => ['label' => 'Ship COD', 'icon' => 'truck', 'badge' => ($stats['pending_cod'] ?? 0) > 0 ? (string)$stats['pending_cod'] : null],
        'sepay' => ['label' => 'Giao dịch SePay', 'icon' => 'checkCircle', 'badge' => ($stats['pending_payments_online'] ?? 0) > 0 ? (string)$stats['pending_payments_online'] : null],
    ],
    'Hệ thống' => [
        'emails' => ['label' => 'Nhật ký Email', 'icon' => 'mail', 'badge' => ($stats['failed_emails'] ?? 0) > 0 ? (string)$stats['failed_emails'] : null],
        'settings' => ['label' => 'Cài đặt Shop', 'icon' => 'settings', 'badge' => null],
    ],
];

$formAction = static function (string $action) use ($csrf): string {
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') . '">' .
        '<input type="hidden" name="action" value="' . htmlspecialchars($action, ENT_QUOTES, 'UTF-8') . '">';
};

$avatarInitials = 'VS';
if (trim((string)$adminName) !== '' && $adminName !== 'Quản trị viên cục bộ') {
    $parts = preg_split('/\s+/u', trim((string)$adminName)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= function_exists('mb_substr') ? mb_strtoupper(mb_substr($part, 0, 1)) : strtoupper(substr($part, 0, 1));
    }
    if ($initials !== '') {
        $avatarInitials = $initials;
    }
}

$hasProductFilters = $productFilters['search'] !== ''
    || $productFilters['category'] !== 'all'
    || $productFilters['stock'] !== 'all'
    || $productFilters['sort'] !== 'newest';
$hasOrderFilters = $orderFilters['search'] !== '' || $orderFilters['status'] !== 'all';
$hasPaymentFilters = ($paymentFilters['search'] ?? '') !== '' || ($paymentFilters['status'] ?? 'all') !== 'all';
$hasCodFilters = ($codFilters['search'] ?? '') !== '' || ($codFilters['status'] ?? 'all') !== 'all';
$hasCustomerFilters = $customerFilters['search'] !== '' || $customerFilters['tier'] !== 'all';
?>
<!DOCTYPE html>
<html lang="vi" data-theme="<?= $e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($pageTitle) ?> — VAST STUDIO</title>
    <link rel="stylesheet" href="css/styles.css?v=202612021330">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='20' fill='%23000'/><text x='50' y='68' font-size='60' font-family='sans-serif' font-weight='900' fill='%23fff' text-anchor='middle'>V</text></svg>">
    <style>
        .nav-icon{display:inline-flex;align-items:center;justify-content:center;flex-shrink:0}
        .sidebar-footer-actions{display:flex;align-items:center;gap:8px}
        .sidebar-store-btn{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:8px 14px 14px;padding:10px 14px;border-radius:var(--radius-md);border:1px solid rgba(255,255,255,.12);background:rgba(255,255,255,.04);color:#e4e4e7;text-decoration:none;font-size:.82rem;font-weight:600;transition:var(--transition)}
        .sidebar-store-btn:hover{background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.24)}
        .topbar{gap:16px}
        .admin-user-chip{display:inline-flex;align-items:center;gap:8px;padding:6px 12px;border-radius:var(--radius-full);background:var(--bg-subtle);border:1px solid var(--border-color);color:var(--text-secondary);font-size:.8rem;font-weight:600}
        .admin-user-dot{width:8px;height:8px;border-radius:50%;background:#10b981;flex-shrink:0}
        .btn-sm{padding:6px 12px;font-size:.78rem;border-radius:var(--radius-sm)}
        .btn-xs{padding:5px 10px;font-size:.75rem;border-radius:var(--radius-sm)}
        .admin-stack{display:grid;gap:20px}
        .admin-alert{display:flex;align-items:center;gap:12px;padding:14px 18px;border-radius:var(--radius-md);font-size:.88rem;font-weight:500;border:1px solid transparent}
        .admin-alert--error{background:var(--status-danger-bg);color:var(--status-danger-text);border-color:color-mix(in srgb,var(--status-danger-text) 28%,transparent)}
        .admin-alert--success{background:var(--status-success-bg);color:var(--status-success-text);border-color:color-mix(in srgb,var(--status-success-text) 28%,transparent)}
        .admin-alert-icon{display:inline-flex;flex-shrink:0}
        .admin-inline{display:inline-flex;align-items:center;gap:8px}
        .admin-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        .admin-muted{color:var(--text-muted)}
        .mono-id{display:inline-block;padding:3px 8px;border-radius:var(--radius-sm);background:var(--bg-subtle);border:1px solid var(--border-color);color:var(--text-primary);font-family:var(--font-mono,ui-monospace,SFMono-Regular,Menlo,Consolas,monospace);font-variant-numeric:tabular-nums;font-size:.78rem;font-weight:600;text-decoration:none}
        a.mono-id:hover{border-color:var(--border-focus)}
        .coupon-code-chip{display:inline-flex;align-items:center;padding:4px 10px;border-radius:var(--radius-sm);background:var(--bg-subtle);color:var(--text-primary);border:1px dashed var(--border-strong);font-family:var(--font-mono,ui-monospace,SFMono-Regular,Menlo,Consolas,monospace);font-variant-numeric:tabular-nums;font-size:.82rem;font-weight:600}
        .admin-filters{display:grid;grid-template-columns:minmax(220px,1.6fr) repeat(3,minmax(150px,1fr)) auto;gap:12px;align-items:end}
        .admin-filters--simple{grid-template-columns:minmax(240px,1.8fr) minmax(180px,1fr) auto}
        .admin-filters--search{grid-template-columns:minmax(260px,1fr) auto}
        .admin-field{display:grid;gap:6px;min-width:0}
        .admin-field>span{font-size:.76rem;font-weight:600;color:var(--text-secondary)}
        .admin-field input,.admin-field select,.admin-field textarea{width:100%;min-height:40px;padding:8px 12px;border:1px solid var(--border-color);border-radius:var(--radius-md);background:var(--bg-subtle);color:var(--text-primary);font-size:.85rem;transition:var(--transition)}
        .admin-field textarea{min-height:92px;resize:vertical}
        .admin-field input::placeholder,.admin-field textarea::placeholder{color:var(--text-muted)}
        .admin-field select option{background:var(--bg-surface);color:var(--text-primary)}
        .admin-field input:focus,.admin-field select:focus,.admin-field textarea:focus{outline:none;border-color:var(--border-focus);background:var(--bg-surface);box-shadow:0 0 0 3px color-mix(in srgb,var(--border-focus) 14%,transparent)}
        .admin-filter-actions{display:flex;align-items:center;gap:8px}
        .admin-select-sm{min-height:34px;padding:5px 10px;border-radius:var(--radius-sm);border:1px solid var(--border-color);background:var(--bg-subtle);color:var(--text-primary);font-size:.8rem;cursor:pointer;outline:none;transition:var(--transition)}
        .admin-select-sm option{background:var(--bg-surface);color:var(--text-primary)}
        .admin-select-sm:focus{border-color:var(--border-focus)}
        .admin-chart-summary{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid var(--border-subtle);font-size:.82rem;color:var(--text-secondary)}
        .admin-chart-summary strong{color:var(--text-primary);font-family:var(--font-heading);font-size:.98rem;font-weight:600;font-variant-numeric:tabular-nums}
        .admin-chart-empty{margin-bottom:14px;padding:12px 14px;border-radius:var(--radius-md);background:var(--bg-subtle);border:1px dashed var(--border-color);color:var(--text-secondary);font-size:.82rem}
        .admin-chart-wrap{overflow-x:auto;padding-bottom:4px}
        .admin-chart{position:relative;display:grid;grid-auto-flow:column;grid-auto-columns:minmax(44px,1fr);align-items:end;gap:10px;min-width:460px;padding-top:26px}
        .admin-chart--30{grid-auto-columns:minmax(38px,1fr);min-width:960px;gap:6px}
        .admin-chart-column{display:flex;flex-direction:column;align-items:center;gap:6px;min-width:0}
        .admin-chart-value{font-size:.7rem;font-weight:500;font-variant-numeric:tabular-nums;color:var(--text-secondary);white-space:nowrap}
        .admin-chart-track{width:100%;max-width:30px;height:150px;display:flex;align-items:flex-end;justify-content:center;border-bottom:1px solid var(--border-color);background-image:repeating-linear-gradient(to top,transparent,transparent 36px,var(--border-subtle) 36px,var(--border-subtle) 37px);border-radius:3px 3px 0 0}
        .admin-chart-bar{display:block;width:100%;border-radius:3px 3px 0 0;background:color-mix(in srgb,var(--text-secondary) 45%,transparent);transition:opacity .15s ease}
        .admin-chart-bar.is-peak{background:var(--brand-gold)}
        .admin-chart-bar:hover{opacity:.88}
        .admin-chart-bar--empty{height:2px;background:var(--border-color);opacity:.55;border-radius:2px}
        .admin-chart-label{font-size:.72rem;color:var(--text-muted);font-weight:500;white-space:nowrap;font-variant-numeric:tabular-nums}
        .thumb-placeholder{width:46px;height:46px;border-radius:var(--radius-sm);background:var(--bg-subtle);border:1px solid var(--border-color);color:var(--text-muted);display:inline-flex;align-items:center;justify-content:center;flex-shrink:0}
        .collection-banner-placeholder{height:180px;width:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;background:var(--bg-subtle);border-bottom:1px solid var(--border-color);color:var(--text-primary);text-align:center;padding:20px}
        .collection-banner-placeholder span{font-size:.75rem;color:var(--text-muted);font-weight:500}
        .collection-banner-placeholder strong{font-family:var(--font-heading);font-size:1.05rem;font-weight:500}
        .panel-disclosure{overflow:hidden;border:1px solid var(--border-color);border-radius:var(--radius-lg);background:var(--bg-surface);box-shadow:var(--shadow-sm)}
        .panel-disclosure>summary{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px 22px;cursor:pointer;list-style:none;transition:background .2s ease}
        .panel-disclosure>summary::-webkit-details-marker{display:none}
        .panel-disclosure>summary:hover{background:var(--bg-surface-hover)}
        .panel-disclosure[open]>summary{border-bottom:1px solid var(--border-color)}
        .panel-disclosure-left{display:flex;align-items:center;gap:14px}
        .panel-disclosure-mark{display:grid;place-items:center;width:40px;height:40px;border:1px solid var(--border-color);border-radius:11px;background:var(--bg-subtle);color:var(--text-primary);flex-shrink:0}
        .panel-disclosure-copy{display:grid;gap:2px}
        .panel-disclosure-copy strong{font-size:.94rem;color:var(--text-primary)}
        .panel-disclosure-copy small{font-size:.78rem;color:var(--text-muted)}
        .panel-disclosure-right{display:flex;align-items:center;gap:10px}
        .panel-disclosure-chevron{display:grid;place-items:center;width:30px;height:30px;border:1px solid var(--border-color);border-radius:50%;color:var(--text-secondary);font-size:1.05rem;font-weight:600}
        .panel-disclosure-chevron:after{content:"+"}
        .panel-disclosure[open] .panel-disclosure-chevron:after{content:"−"}
        .panel-disclosure-body{padding:22px}
        .product-editor-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;margin-bottom:8px}
        .product-editor-eyebrow{margin-bottom:4px;color:var(--text-muted);font-size:.75rem;font-weight:500}
        .product-editor-heading h2{margin:0;color:var(--text-primary);font-size:1.15rem;font-weight:500;font-family:var(--font-heading)}
        .product-editor-heading p:last-child{margin-top:4px;color:var(--text-secondary);font-size:.82rem}
        .product-editor-section{display:grid;grid-template-columns:minmax(180px,.68fr) minmax(0,2fr);gap:22px;padding:20px 0;border-top:1px solid var(--border-color)}
        .product-section-intro{display:flex;align-items:flex-start;gap:12px}
        .product-section-number{display:grid;place-items:center;flex:none;width:30px;height:30px;border-radius:9px;background:var(--bg-subtle);border:1px solid var(--border-color);color:var(--text-secondary);font-size:.74rem;font-weight:700}
        .product-section-intro h3{margin:2px 0 4px;font-size:.9rem;color:var(--text-primary)}
        .product-section-intro p{color:var(--text-muted);font-size:.76rem;line-height:1.5}
        .product-fields{display:grid;gap:14px}
        .product-fields--two{grid-template-columns:repeat(2,minmax(0,1fr))}
        .product-fields--three{grid-template-columns:repeat(3,minmax(0,1fr))}
        .product-field-hint{color:var(--text-muted);font-size:.74rem;font-weight:500}
        .product-image-preview-wrap{display:flex;align-items:center;gap:12px;padding:10px 12px;border:1px solid var(--border-color);border-radius:var(--radius-md);background:var(--bg-subtle)}
        .product-image-preview{width:56px;height:64px;object-fit:cover;border-radius:8px;border:1px solid var(--border-color);background:var(--bg-surface);flex-shrink:0}
        .editor-footer{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;padding-top:18px;border-top:1px solid var(--border-color)}
        .editor-footer-hint{color:var(--text-muted);font-size:.78rem}
        .delete-confirm{display:inline-flex;align-items:center;gap:6px}
        .delete-confirm>summary{list-style:none}
        .delete-confirm>summary::-webkit-details-marker{display:none}
        .delete-confirm[open]{padding:3px 4px;border-radius:var(--radius-md);background:var(--status-danger-bg);border:1px solid color-mix(in srgb,var(--status-danger-text) 25%,transparent)}
        .delete-confirm[open]>summary{width:auto;padding:0 8px;font-size:.74rem;font-weight:600;border-color:transparent;color:var(--text-secondary)}
        .delete-confirm-label-open{display:none}
        .delete-confirm[open] .delete-confirm-label-closed{display:none}
        .delete-confirm[open] .delete-confirm-label-open{display:inline}
        .usage-meter{display:grid;gap:5px;min-width:110px}
        .usage-meter-track{height:6px;border-radius:999px;background:var(--bg-subtle);border:1px solid var(--border-color);overflow:hidden}
        .usage-meter-fill{height:100%;border-radius:999px;background:var(--brand-gold)}
        .empty-state{padding:44px 24px;text-align:center;color:var(--text-muted);display:grid;justify-items:center;gap:10px}
        .empty-state p{font-size:.9rem;color:var(--text-secondary)}
        .order-detail-banner{border-color:color-mix(in srgb,var(--border-focus) 30%,var(--border-color))}
        .order-detail-kicker{font-size:.74rem;color:var(--text-muted);margin-top:2px}
        .order-detail-cell-label{display:block;font-size:.75rem;font-weight:500;color:var(--text-muted);margin-bottom:6px}
        .order-detail-note{margin-top:8px;padding:8px 10px;border-radius:var(--radius-sm);background:var(--status-warning-bg);color:var(--status-warning-text);font-size:.78rem;line-height:1.45}
        .admin-alert--warning{background:var(--status-warning-bg);color:var(--status-warning-text);border-color:color-mix(in srgb,var(--status-warning-text) 28%,transparent)}
        .admin-alert--info{background:var(--status-info-bg);color:var(--status-info-text);border-color:color-mix(in srgb,var(--status-info-text) 28%,transparent)}
        .order-workflow-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-bottom:20px}
        .order-workflow-box{padding:14px 16px;border:1px solid var(--border-color);border-radius:var(--radius-md);background:var(--bg-subtle);display:grid;gap:6px;align-content:start}
        .admin-shopee-stepper{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:18px;padding:14px;border:1px solid var(--border-color);border-radius:var(--radius-md);background:var(--bg-subtle)}
        .admin-shopee-step{display:flex;align-items:flex-start;gap:8px;padding:8px 10px;border-radius:var(--radius-sm);border:1px solid transparent;font-size:.76rem;color:var(--text-muted)}
        .admin-shopee-step.is-done{color:var(--status-success-text);background:color-mix(in srgb,var(--status-success-bg) 55%,transparent)}
        .admin-shopee-step.is-current{color:var(--text-primary);background:var(--bg-surface);border-color:var(--brand-gold);font-weight:600}
        .admin-shopee-dot{width:22px;height:22px;border-radius:50%;border:2px solid var(--border-color);display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:.72rem;flex-shrink:0}
        .admin-shopee-step.is-done .admin-shopee-dot{background:var(--status-success-text);border-color:var(--status-success-text);color:#fff}
        .admin-shopee-step.is-current .admin-shopee-dot{border-color:var(--brand-gold);color:var(--brand-gold)}
        @media(max-width:1080px){.admin-shopee-stepper{grid-template-columns:repeat(3,minmax(0,1fr))}}
        @media(max-width:640px){.admin-shopee-stepper{grid-template-columns:1fr}}
        .order-timeline{display:grid;gap:10px;padding-left:16px;border-left:2px solid var(--border-color);margin-top:10px}
        .order-timeline-item{position:relative;display:grid;gap:2px}
        .order-timeline-dot{position:absolute;left:-21px;top:5px;width:8px;height:8px;border-radius:50%;background:var(--brand-gold)}
        .return-thumbs{display:flex;flex-wrap:wrap;gap:10px;margin-top:8px}
        .return-thumbs a{display:block;width:96px;height:96px;border-radius:8px;overflow:hidden;border:1px solid var(--border-color)}
        .return-thumbs img{width:100%;height:100%;object-fit:cover;display:block}
        .notif-strip{display:grid;gap:8px}
        .notif-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 14px;border-radius:var(--radius-md);border:1px solid var(--border-color);background:var(--bg-subtle)}
        .notif-row.is-unread{border-color:color-mix(in srgb,var(--status-warning-text) 45%,transparent);background:color-mix(in srgb,var(--status-warning-bg) 45%,var(--bg-surface))}
        .btn-success-sm{padding:6px 12px;font-size:.78rem;border-radius:var(--radius-sm);border:none;background:#16a34a;color:#fff;font-weight:500;cursor:pointer;display:inline-flex;align-items:center;gap:6px}
        .btn-danger-sm{padding:6px 12px;font-size:.78rem;border-radius:var(--radius-sm);border:none;background:#dc2626;color:#fff;font-weight:500;cursor:pointer;display:inline-flex;align-items:center;gap:6px}
        @media(max-width:960px){.order-workflow-grid{grid-template-columns:1fr}}
        .settings-submit-bar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-top:20px;padding:18px 22px;background:var(--bg-surface);border:1px solid var(--border-color);border-radius:var(--radius-lg);box-shadow:var(--shadow-sm)}
        .form-grid-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
        .form-grid-3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
        .form-grid-4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
        .form-span-full{grid-column:1 / -1}
        @media(max-width:1120px){
            .admin-filters{grid-template-columns:repeat(2,minmax(0,1fr))}
            .admin-filters--simple{grid-template-columns:repeat(2,minmax(0,1fr))}
        }
        @media(max-width:960px){
            .app-container{flex-direction:column}
            .sidebar{position:static;width:100%;height:auto;transform:none!important;border-right:0;border-bottom:1px solid var(--sidebar-border)}
            .sidebar-header{padding:16px 20px}
            .store-status-pill,.nav-section-title{display:none}
            .sidebar-nav{flex-direction:row;flex-wrap:wrap;padding:10px 14px;gap:6px}
            .nav-item{padding:8px 12px;font-size:.82rem}
            .sidebar-store-btn{margin:0 14px 12px}
            .sidebar-footer{padding:12px 16px}
            .main-wrapper{margin-left:0}
        }
        @media(max-width:720px){
            .product-editor-section{grid-template-columns:1fr;gap:14px}
            .product-fields--three,.form-grid-3,.form-grid-4{grid-template-columns:repeat(2,minmax(0,1fr))}
            .admin-filters,.admin-filters--simple,.admin-filters--search,.form-grid-2{grid-template-columns:1fr}
        }
        @media(max-width:560px){
            .topbar{height:auto;padding:14px 16px;flex-wrap:wrap}
            .topbar-right{width:100%;justify-content:space-between;flex-wrap:wrap}
            .content-area{padding:16px}
            .product-fields--two,.product-fields--three,.form-grid-3,.form-grid-4{grid-template-columns:1fr}
        }
        @media print{
            .sidebar,.topbar,.table-toolbar,.panel-disclosure,.admin-alert,.actions-cell,form,button,.btn-primary,.btn-secondary{display:none!important}
            .main-wrapper{margin-left:0!important}
            .card{border:none!important;box-shadow:none!important}
        }
    </style>
</head>
<body>
<div class="app-container">
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <a class="brand-badge" href="admin.php">
                <div class="brand-symbol">V</div>
                <div class="brand-details">
                    <span class="brand-name">VAST STUDIO</span>
                    <span class="brand-role">Admin Portal</span>
                </div>
            </a>
        </div>

        <div class="store-status-pill">
            <div class="status-dot-container">
                <span class="status-live-dot"></span>
                <span>Cửa hàng: Đang mở</span>
            </div>
            <span class="badge badge-success">Live</span>
        </div>

        <nav class="sidebar-nav" aria-label="Điều hướng quản trị">
            <?php foreach ($navSections as $sectionTitle => $items): ?>
                <div class="nav-section-title"><?= $e($sectionTitle) ?></div>
                <?php foreach ($items as $key => $item): ?>
                    <a class="nav-item <?= $tab === $key ? 'active' : '' ?>" href="admin.php?tab=<?= $e($key) ?>">
                        <div class="nav-item-left">
                            <span class="nav-icon"><?= $icon($item['icon'], 18) ?></span>
                            <span><?= $e($item['label']) ?></span>
                        </div>
                        <?php if ($item['badge'] !== null): ?>
                            <span class="nav-badge"><?= $e($item['badge']) ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="admin-profile">
                <div class="admin-avatar"><?= $e($avatarInitials) ?></div>
                <div class="admin-meta">
                    <span class="admin-name"><?= $e($adminName) ?></span>
                    <span class="admin-role-tag"><?= $isLocalAccess ? 'Truy cập cục bộ' : 'Quản trị viên' ?></span>
                </div>
            </div>
        </div>
    </aside>

    <!-- MAIN VIEWPORT -->
    <div class="main-wrapper">
        <header class="topbar">
            <div class="topbar-left">
                <div class="page-title-box">
                    <h1><?= $e($pageTitle) ?></h1>
                    <p>Hôm nay: <?= $e($todayLabel) ?></p>
                </div>
            </div>
            <div class="topbar-right">
                <form method="post" class="admin-inline">
                    <?= $formAction('theme') ?>
                    <input type="hidden" name="tab" value="<?= $e($tab) ?>">
                    <input type="hidden" name="theme" value="<?= $theme === 'dark' ? 'light' : 'dark' ?>">
                    <button class="btn-secondary btn-sm" type="submit" title="Đổi giao diện Sáng / Tối">
                        <?= $icon($theme === 'dark' ? 'sun' : 'moon', 16) ?>
                        <span><?= $theme === 'dark' ? 'Giao diện Sáng' : 'Giao diện Tối' ?></span>
                    </button>
                </form>

                <a class="btn-secondary btn-sm" href="index.php" title="Mở trang cửa hàng">
                    <?= $icon('store', 16) ?>
                    <span>Xem cửa hàng</span>
                </a>

                <?php if (!$isLocalAccess): ?>
                    <form method="post" class="admin-inline">
                        <?= $formAction('admin_logout') ?>
                        <button class="btn-secondary btn-sm" type="submit">
                            <?= $icon('logout', 16) ?>
                            <span>Đăng xuất</span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </header>

        <main class="content-area">
            <div class="admin-stack">
                <?php if ($error !== ''): ?>
                    <div class="admin-alert admin-alert--error" role="alert">
                        <span class="admin-alert-icon"><?= $icon('alert', 18) ?></span>
                        <span><?= $e($error) ?></span>
                    </div>
                <?php endif; ?>
                <?php if ($message !== ''): ?>
                    <div class="admin-alert admin-alert--success" role="status">
                        <span class="admin-alert-icon"><?= $icon('checkCircle', 18) ?></span>
                        <span><?= $e($message) ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($tab === 'dashboard'): ?>
                    <?php
                    $unreadAdminNotifs = array_filter($adminNotifications ?? [], static fn (array $n): bool => empty($n['is_read']));
                    if (($stats['pending_payment_approvals'] ?? 0) > 0 || ($stats['pending_cancels'] ?? 0) > 0 || ($stats['pending_returns'] ?? 0) > 0 || ($stats['failed_emails'] ?? 0) > 0 || $unreadAdminNotifs): ?>
                        <section class="card">
                            <div class="card-header">
                                <div class="admin-inline">
                                    <span class="nav-icon"><?= $icon('bell', 18) ?></span>
                                    <div>
                                        <h2 class="card-title">Thông báo cần xử lý</h2>
                                        <p class="card-subtitle">Tổng hợp yêu cầu mới từ khách hàng và trạng thái hệ thống</p>
                                    </div>
                                </div>
                                <div class="admin-actions">
                                    <?php if (($stats['pending_payment_approvals'] ?? 0) > 0): ?>
                                        <a class="badge badge-warning" style="text-decoration:none" href="admin.php?tab=payments&amp;pay_status=awaiting_approval"><?= $e($stats['pending_payment_approvals']) ?> thanh toán chờ duyệt</a>
                                    <?php endif; ?>
                                    <?php if (($stats['pending_cancels'] ?? 0) > 0): ?>
                                        <a class="badge badge-danger" style="text-decoration:none" href="admin.php?tab=orders&amp;status=cancel_requested"><?= $e($stats['pending_cancels']) ?> yêu cầu hủy</a>
                                    <?php endif; ?>
                                    <?php if (($stats['pending_returns'] ?? 0) > 0): ?>
                                        <a class="badge badge-warning" style="text-decoration:none" href="admin.php?tab=returns"><?= $e($stats['pending_returns']) ?> yêu cầu đổi trả</a>
                                    <?php endif; ?>
                                    <?php if (($stats['failed_emails'] ?? 0) > 0): ?>
                                        <a class="badge badge-danger" style="text-decoration:none" href="admin.php?tab=emails&amp;email_status=failed"><?= $e($stats['failed_emails']) ?> email lỗi</a>
                                    <?php endif; ?>
                                    <?php if ($unreadAdminNotifs): ?>
                                        <form method="post" style="margin:0">
                                            <?= $formAction('admin_notifications_read') ?>
                                            <input type="hidden" name="tab" value="dashboard">
                                            <button class="btn-secondary btn-xs" type="submit">Đánh dấu đã đọc</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if (!empty($adminNotifications)): ?>
                                <div class="card-body">
                                    <div class="notif-strip">
                                        <?php foreach (array_slice($adminNotifications, 0, 5) as $notif): ?>
                                            <div class="notif-row <?= empty($notif['is_read']) ? 'is-unread' : '' ?>">
                                                <div>
                                                    <div style="font-weight:700;font-size:.84rem;color:var(--text-primary)"><?= $e($notif['title']) ?></div>
                                                    <div style="font-size:.78rem;color:var(--text-secondary)"><?= $e($notif['message']) ?> · <span class="admin-muted"><?= $e($formatDateTime($notif['created_at'])) ?></span></div>
                                                </div>
                                                <?php if (!empty($notif['link'])): ?>
                                                    <a class="btn-secondary btn-xs" href="<?= $e($notif['link']) ?>">Kiểm tra</a>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>

                    <!-- KPI CARDS -->
                    <section class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-header">
                                <span class="stat-title">Doanh thu thực tế tháng này</span>
                                <div class="stat-icon-wrap" style="color: var(--text-secondary); background: var(--bg-subtle); border: 1px solid var(--border-color);">
                                    <?= $icon('dollar', 18) ?>
                                </div>
                            </div>
                            <div class="stat-value"><?= $money($stats['revenue']) ?></div>
                            <div class="stat-footer">
                                <span class="admin-muted">Tính giao dịch đã xác nhận thanh toán, trừ khoản hoàn tiền</span>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-header">
                                <span class="stat-title">Tổng đơn hàng</span>
                                <div class="stat-icon-wrap" style="color: var(--text-secondary); background: var(--bg-subtle); border: 1px solid var(--border-color);">
                                    <?= $icon('orders', 18) ?>
                                </div>
                            </div>
                            <div class="stat-value"><?= $e($stats['orders']) ?> đơn</div>
                            <div class="stat-footer">
                                <span class="badge <?= $stats['pending'] > 0 ? 'badge-warning' : 'badge-success' ?>">
                                    <?= $e($stats['pending']) ?> chờ xử lý
                                </span>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-header">
                                <span class="stat-title">Sản phẩm trong kho</span>
                                <div class="stat-icon-wrap" style="color: var(--text-secondary); background: var(--bg-subtle); border: 1px solid var(--border-color);">
                                    <?= $icon('products', 18) ?>
                                </div>
                            </div>
                            <div class="stat-value"><?= $e($stats['inventory']) ?> cái</div>
                            <div class="stat-footer">
                                <span class="badge <?= $stats['low_stock'] > 0 ? 'badge-warning' : 'badge-success' ?>">
                                    <?= $e($stats['low_stock']) ?> mặt hàng sắp hết
                                </span>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-header">
                                <span class="stat-title">Khách hàng</span>
                                <div class="stat-icon-wrap" style="color: var(--text-secondary); background: var(--bg-subtle); border: 1px solid var(--border-color);">
                                    <?= $icon('customers', 18) ?>
                                </div>
                            </div>
                            <div class="stat-value"><?= $e($stats['customers']) ?> người</div>
                            <div class="stat-footer">
                                <span class="admin-muted">Tài khoản khách hàng</span>
                            </div>
                        </div>
                    </section>

                    <!-- CHART + TOP PRODUCTS -->
                    <div class="dashboard-grid-2" style="margin-bottom:0">
                        <section class="card">
                            <div class="card-header">
                                <div>
                                    <h2 class="card-title">Doanh thu gần đây</h2>
                                    <p class="card-subtitle">Giao dịch đã xác nhận thanh toán (trừ tiền hoàn) trong <?= $e($revenueRange) ?> ngày gần nhất</p>
                                </div>
                                <div class="chart-controls">
                                    <a class="chart-btn <?= $revenueRange === 7 ? 'active' : '' ?>" style="text-decoration:none" href="admin.php?tab=dashboard&amp;range=7" <?= $revenueRange === 7 ? 'aria-current="page"' : '' ?>>7 ngày</a>
                                    <a class="chart-btn <?= $revenueRange === 30 ? 'active' : '' ?>" style="text-decoration:none" href="admin.php?tab=dashboard&amp;range=30" <?= $revenueRange === 30 ? 'aria-current="page"' : '' ?>>30 ngày</a>
                                    <a class="chart-btn" style="text-decoration:none" href="<?= $e($revenueCsvUrl) ?>" download="vaststudio-doanh-thu-<?= $e($revenueRange) ?>-ngay.csv">Tải CSV</a>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="admin-chart-summary">
                                    <span>Tổng doanh thu <?= $e($revenueRange) ?> ngày:</span>
                                    <strong><?= $money($rangeRevenueTotal) ?></strong>
                                </div>
                                <?php if ($maxRevenue <= 0): ?>
                                    <div class="admin-chart-empty">
                                        Chưa có giao dịch được xác nhận thanh toán trong <?= $e($revenueRange) ?> ngày qua.
                                    </div>
                                <?php endif; ?>
                                <div class="admin-chart-wrap" role="img" aria-label="Biểu đồ doanh thu <?= $e($revenueRange) ?> ngày gần nhất">
                                    <div class="admin-chart <?= $revenueRange === 30 ? 'admin-chart--30' : '' ?>">
                                        <?php foreach ($revenueHistory as $point):
                                            $hasVal = (float)$point['value'] > 0;
                                            $barHeight = $maxRevenue > 0 && $hasVal ? max(4, (int)round($point['value'] / $maxRevenue * 100)) : 0;
                                            $isPeak = $hasVal && $maxRevenue > 0 && (float)$point['value'] >= (float)$maxRevenue;
                                        ?>
                                            <div class="admin-chart-column" title="<?= $e($point['label']) ?>: <?= $e($money($point['value'])) ?>">
                                                <span class="admin-chart-value"><?= $e($shortMoney($point['value'])) ?></span>
                                                <div class="admin-chart-track">
                                                    <i class="admin-chart-bar <?= $hasVal ? ($isPeak ? 'is-peak' : '') : 'admin-chart-bar--empty' ?>" style="height:<?= $hasVal ? $barHeight . '%' : '2px' ?>"></i>
                                                </div>
                                                <small class="admin-chart-label"><?= $e($point['label']) ?></small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="card">
                            <div class="card-header">
                                <div>
                                    <h2 class="card-title">Sản phẩm bán chạy</h2>
                                    <p class="card-subtitle">Các mẫu được đặt nhiều nhất</p>
                                </div>
                                <a class="btn-secondary btn-xs" href="admin.php?tab=products">Xem tất cả</a>
                            </div>
                            <div class="card-body">
                                <?php if (!$topProducts): ?>
                                    <div class="empty-state">
                                        <?= $icon('products', 28) ?>
                                        <p>Chưa có dữ liệu sản phẩm.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="top-items-list">
                                        <?php foreach ($topProducts as $product):
                                            $thumb = $product['image'] ?: ($product['fallback_image'] ?? '');
                                        ?>
                                            <div class="top-item-row">
                                                <div class="top-item-info">
                                                    <?php if ($thumb): ?>
                                                        <img class="top-item-img" src="<?= $e($thumb) ?>" alt="<?= $e($product['name']) ?>">
                                                    <?php else: ?>
                                                        <span class="thumb-placeholder"><?= $icon('image', 18) ?></span>
                                                    <?php endif; ?>
                                                    <div>
                                                        <div class="top-item-name"><?= $e($product['name']) ?></div>
                                                        <div class="top-item-sub"><?= $e($product['category']) ?> · <?= $e($product['collection'] ?: 'Chưa phân loại') ?></div>
                                                    </div>
                                                </div>
                                                <div class="top-item-sales">
                                                    <div class="top-item-count"><?= $e($product['sales_count']) ?> đã bán</div>
                                                    <div class="top-item-revenue"><?= $money($product['price']) ?></div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </section>
                    </div>

                    <!-- RECENT ORDERS -->
                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Đơn hàng gần đây</h2>
                                <p class="card-subtitle">5 đơn hàng mới nhất trong hệ thống</p>
                            </div>
                            <a class="btn-primary btn-sm" href="admin.php?tab=orders">Quản lý đơn hàng</a>
                        </div>
                        <?php if (!$recentOrders): ?>
                            <div class="empty-state">
                                <?= $icon('orders', 28) ?>
                                <p>Chưa có đơn hàng nào.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="vast-table">
                                    <thead>
                                        <tr>
                                            <th>Mã đơn</th>
                                            <th>Khách hàng</th>
                                            <th>Tổng tiền</th>
                                            <th>Thanh toán</th>
                                            <th>Trạng thái</th>
                                            <th style="text-align:right">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentOrders as $order):
                                            $meta = $statusMeta[$order['order_status']] ?? ['label' => $order['order_status'], 'badge' => 'badge-neutral', 'icon' => 'clock'];
                                            $payLabel = $paymentLabels[$order['payment_status']] ?? $order['payment_status'];
                                        ?>
                                            <tr>
                                                <td><a class="mono-id" href="admin.php?tab=orders&amp;order=<?= rawurlencode($order['id']) ?>"><?= $e($order['id']) ?></a></td>
                                                <td>
                                                    <div class="product-meta-title"><?= $e($order['customer_name']) ?></div>
                                                    <div style="font-size:.76rem;color:var(--text-muted)"><?= $e($order['customer_phone'] ?: '—') ?></div>
                                                </td>
                                                <td><span class="price-display"><?= $money($order['total']) ?></span></td>
                                                <td>
                                                    <span class="badge <?= $paymentBadgeClass($order['payment_status']) ?>"><?= $e($payLabel) ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge <?= $meta['badge'] ?>">
                                                        <?= $icon($meta['icon'], 13) ?>
                                                        <span><?= $e($meta['label']) ?></span>
                                                    </span>
                                                </td>
                                                <td style="text-align:right">
                                                    <a class="btn-secondary btn-xs" href="admin.php?tab=orders&amp;order=<?= rawurlencode($order['id']) ?>">
                                                        <?= $icon('eye', 14) ?>
                                                        <span>Chi tiết</span>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>

                <?php elseif ($tab === 'products'): ?>
                    <datalist id="vast-category-list">
                        <option value="Áo thun"></option>
                        <option value="Áo sơ mi"></option>
                        <option value="Hoodie &amp; Sweater"></option>
                        <option value="Quần"></option>
                        <option value="Áo khoác"></option>
                        <option value="Phụ kiện"></option>
                    </datalist>

                    <section class="card">
                        <div class="card-body">
                            <form method="get" class="admin-filters">
                                <input type="hidden" name="tab" value="products">
                                <label class="admin-field">
                                    <span>Tìm kiếm</span>
                                    <input name="product_search" value="<?= $e($productFilters['search']) ?>" placeholder="Tên sản phẩm hoặc mã SKU...">
                                </label>
                                <label class="admin-field">
                                    <span>Danh mục</span>
                                    <select name="category">
                                        <?php foreach (['all' => 'Tất cả danh mục', 'Áo thun' => 'Áo thun', 'Áo sơ mi' => 'Áo sơ mi', 'Hoodie & Sweater' => 'Hoodie & Sweater', 'Quần' => 'Quần', 'Áo khoác' => 'Áo khoác', 'Phụ kiện' => 'Phụ kiện'] as $value => $label): ?>
                                            <option value="<?= $e($value) ?>" <?= $productFilters['category'] === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label class="admin-field">
                                    <span>Tồn kho</span>
                                    <select name="stock">
                                        <?php foreach (['all' => 'Tất cả', 'in_stock' => 'Còn hàng (> 10)', 'low_stock' => 'Sắp hết (1–10)', 'out_of_stock' => 'Hết hàng'] as $value => $label): ?>
                                            <option value="<?= $e($value) ?>" <?= $productFilters['stock'] === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label class="admin-field">
                                    <span>Sắp xếp</span>
                                    <select name="sort">
                                        <?php foreach (['newest' => 'Mới nhất', 'price_asc' => 'Giá tăng dần', 'price_desc' => 'Giá giảm dần', 'stock_desc' => 'Tồn kho nhiều nhất', 'sales_desc' => 'Bán chạy nhất'] as $value => $label): ?>
                                            <option value="<?= $e($value) ?>" <?= $productFilters['sort'] === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <div class="admin-filter-actions">
                                    <button class="btn-primary" type="submit">
                                        <?= $icon('search', 15) ?>
                                        <span>Lọc</span>
                                    </button>
                                    <?php if ($hasProductFilters): ?>
                                        <a class="btn-secondary" href="admin.php?tab=products" title="Đặt lại bộ lọc">Đặt lại</a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </section>

                    <details class="panel-disclosure" <?= $editProduct ? 'open' : '' ?>>
                        <summary>
                            <span class="panel-disclosure-left">
                                <span class="panel-disclosure-mark"><?= $icon($editProduct ? 'edit' : 'plus', 18) ?></span>
                                <span class="panel-disclosure-copy">
                                    <strong><?= $editProduct ? 'Chỉnh sửa sản phẩm' : 'Thêm sản phẩm mới' ?></strong>
                                    <small><?= $editProduct ? 'Cập nhật thông tin và lưu thay đổi cho sản phẩm đang chọn' : 'Mở biểu mẫu để thêm sản phẩm mới vào cửa hàng' ?></small>
                                </span>
                            </span>
                            <span class="panel-disclosure-right">
                                <?php if ($editProduct): ?><span class="badge badge-info">Đang chỉnh sửa</span><?php endif; ?>
                                <span class="panel-disclosure-chevron" aria-hidden="true"></span>
                            </span>
                        </summary>
                        <div class="panel-disclosure-body">
                            <header class="product-editor-heading">
                                <div>
                                    <p class="product-editor-eyebrow"><?= $editProduct ? 'THÔNG TIN SẢN PHẨM' : 'DANH MỤC SẢN PHẨM' ?></p>
                                    <h2><?= $editProduct ? $e($editProduct['name']) : 'Tạo sản phẩm mới' ?></h2>
                                    <p><?= $editProduct ? 'Thay đổi các trường bên dưới rồi nhấn lưu để cập nhật.' : 'Điền đầy đủ thông tin để đăng bán sản phẩm mới.' ?></p>
                                </div>
                                <?php if ($editProduct): ?><span class="mono-id">SKU: <?= $e($editProduct['sku']) ?></span><?php endif; ?>
                            </header>
                            <form method="post">
                                <?= $formAction('product_save') ?>
                                <input type="hidden" name="id" value="<?= $e($editProduct['id'] ?? '') ?>">
                                <section class="product-editor-section">
                                    <div class="product-section-intro">
                                        <span class="product-section-number">01</span>
                                        <div><h3>Thông tin cơ bản</h3><p>Tên gọi, mã SKU, danh mục và bộ sưu tập.</p></div>
                                    </div>
                                    <div class="product-fields product-fields--two">
                                        <label class="admin-field"><span>Tên sản phẩm *</span><input name="name" required value="<?= $e($editProduct['name'] ?? '') ?>" placeholder="Ví dụ: Áo thun VAST Boxy Tee"></label>
                                        <label class="admin-field"><span>Mã SKU *</span><input name="sku" required value="<?= $e($editProduct['sku'] ?? '') ?>" placeholder="VAST-TSH-01"></label>
                                        <label class="admin-field"><span>Danh mục *</span><input name="category" list="vast-category-list" required value="<?= $e($editProduct['category'] ?? '') ?>" placeholder="Chọn hoặc nhập danh mục"></label>
                                        <label class="admin-field"><span>Bộ sưu tập</span>
                                            <select name="collection">
                                                <option value="">Không thuộc bộ sưu tập</option>
                                                <?php foreach ($collections as $collection): ?>
                                                    <option value="<?= $e($collection['name']) ?>" <?= ($editProduct['collection'] ?? '') === $collection['name'] ? 'selected' : '' ?>><?= $e($collection['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </label>
                                    </div>
                                </section>
                                <section class="product-editor-section">
                                    <div class="product-section-intro">
                                        <span class="product-section-number">02</span>
                                        <div><h3>Giá &amp; kho hàng</h3><p>Thiết lập giá bán, giá niêm yết, tồn kho và trạng thái.</p></div>
                                    </div>
                                    <div class="product-fields product-fields--three">
                                        <label class="admin-field"><span>Giá bán (₫) *</span><input type="number" min="0" step="1" name="price" required value="<?= $e($editProduct['price'] ?? '') ?>" placeholder="380000"></label>
                                        <label class="admin-field"><span>Giá gốc (₫)</span><input type="number" min="0" step="1" name="original_price" value="<?= $e($editProduct['original_price'] ?? '') ?>" placeholder="450000"></label>
                                        <label class="admin-field"><span>Số lượng tồn kho *</span><input type="number" min="0" name="stock" required value="<?= $e($editProduct['stock'] ?? '0') ?>" placeholder="0"></label>
                                        <label class="admin-field"><span>Trạng thái</span>
                                            <select name="status">
                                                <option value="active" <?= ($editProduct['status'] ?? '') !== 'draft' ? 'selected' : '' ?>>Đang bán</option>
                                                <option value="draft" <?= ($editProduct['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Bản nháp</option>
                                            </select>
                                        </label>
                                    </div>
                                </section>
                                <section class="product-editor-section">
                                    <div class="product-section-intro">
                                        <span class="product-section-number">03</span>
                                        <div><h3>Biến thể &amp; hình ảnh</h3><p>Kích cỡ, màu sắc và đường dẫn ảnh sản phẩm.</p></div>
                                    </div>
                                    <div class="product-fields product-fields--two">
                                        <label class="admin-field"><span>Kích cỡ *</span><input name="sizes" required value="<?= $e(implode(', ', $editProduct['sizes'] ?? [])) ?>" placeholder="S, M, L, XL"><small class="product-field-hint">Phân tách từng kích cỡ bằng dấu phẩy.</small></label>
                                        <label class="admin-field"><span>Màu sắc *</span><input name="colors" required value="<?= $e(implode(', ', $editProduct['colors'] ?? [])) ?>" placeholder="Đen, Trắng, Xám"><small class="product-field-hint">Phân tách từng màu sắc bằng dấu phẩy.</small></label>
                                        <label class="admin-field <?= empty($editProduct['image']) ? 'form-span-full' : '' ?>"><span>URL hình ảnh</span>
                                            <input type="url" name="image" value="<?= $e($editProduct['image'] ?? '') ?>" placeholder="https://example.com/image.jpg">
                                            <small class="product-field-hint">Dùng đường dẫn ảnh trực tiếp (HTTPS).</small>
                                        </label>
                                        <label class="admin-field form-span-full"><span>Ảnh thật theo màu (JSON)</span>
                                            <textarea name="color_images" rows="3" placeholder='{"Đen":"https://.../anh-den.jpg","Trắng":"https://.../anh-trang.jpg"}'><?= $e($editProduct['color_images_json'] ?? '') ?></textarea>
                                            <small class="product-field-hint">Nhập URL ảnh thật tương ứng từng màu (tùy chọn).</small>
                                        </label>
                                        <?php if (!empty($editProduct['image'])): ?>
                                            <div class="product-image-preview-wrap">
                                                <img class="product-image-preview" src="<?= $e($editProduct['image']) ?>" alt="Ảnh hiện tại của <?= $e($editProduct['name']) ?>">
                                                <div>
                                                    <div style="font-size:.82rem;font-weight:600;color:var(--text-primary)">Ảnh hiện tại</div>
                                                    <div class="product-field-hint">Hiển thị trên storefront và danh sách</div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </section>
                                <section class="product-editor-section">
                                    <div class="product-section-intro">
                                        <span class="product-section-number">04</span>
                                        <div><h3>Mô tả</h3><p>Thông tin chất liệu và đặc điểm nổi bật.</p></div>
                                    </div>
                                    <div class="product-fields">
                                        <label class="admin-field"><span>Mô tả sản phẩm</span><textarea name="description" rows="4" placeholder="Mô tả chất liệu, kiểu dáng và đặc điểm nổi bật..."><?= $e($editProduct['description'] ?? '') ?></textarea></label>
                                    </div>
                                </section>
                                <footer class="editor-footer">
                                    <span class="editor-footer-hint">Các trường có dấu * là bắt buộc.</span>
                                    <div class="admin-actions">
                                        <?php if ($editProduct): ?><a class="btn-secondary" href="admin.php?tab=products">Hủy sửa</a><?php endif; ?>
                                        <button class="btn-primary" type="submit">
                                            <?= $icon('check', 16) ?>
                                            <span><?= $editProduct ? 'Lưu thay đổi' : 'Tạo sản phẩm' ?></span>
                                        </button>
                                    </div>
                                </footer>
                            </form>
                        </div>
                    </details>

                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Danh sách sản phẩm</h2>
                                <p class="card-subtitle">Hiển thị <?= $e(count($products)) ?> sản phẩm<?= $hasProductFilters ? ' theo bộ lọc' : '' ?></p>
                            </div>
                        </div>
                        <?php if (!$products): ?>
                            <div class="empty-state">
                                <?= $icon('products', 30) ?>
                                <p>Không tìm thấy sản phẩm nào phù hợp.</p>
                                <?php if ($hasProductFilters): ?>
                                    <a class="btn-secondary btn-sm" href="admin.php?tab=products">Đặt lại bộ lọc</a>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="vast-table">
                                    <thead>
                                        <tr>
                                            <th>Sản phẩm</th>
                                            <th>Danh mục</th>
                                            <th>Bộ sưu tập</th>
                                            <th>Giá bán</th>
                                            <th>Size / Màu</th>
                                            <th>Tồn kho</th>
                                            <th>Đã bán</th>
                                            <th>Trạng thái</th>
                                            <th style="text-align:right">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($products as $product):
                                            $thumb = $product['image'] ?: ($product['fallback_image'] ?? '');
                                            $stock = (int)$product['stock'];
                                            $stockBadge = $stock === 0
                                                ? ['Hết hàng', 'badge-danger']
                                                : ($stock <= 10 ? [$stock . ' (Sắp hết)', 'badge-warning'] : [$stock . ' cái', 'badge-success']);
                                        ?>
                                            <tr>
                                                <td>
                                                    <div class="product-cell">
                                                        <?php if ($thumb): ?>
                                                            <img class="product-thumb" src="<?= $e($thumb) ?>" alt="<?= $e($product['name']) ?>">
                                                        <?php else: ?>
                                                            <span class="thumb-placeholder"><?= $icon('image', 18) ?></span>
                                                        <?php endif; ?>
                                                        <div>
                                                            <div class="product-meta-title"><?= $e($product['name']) ?></div>
                                                            <div class="product-meta-sku"><?= $e($product['sku']) ?></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><span class="badge badge-purple"><?= $e($product['category']) ?></span></td>
                                                <td><?= $e($product['collection'] ?: '—') ?></td>
                                                <td>
                                                    <span class="price-display"><?= $money($product['price']) ?></span>
                                                    <?php if ($product['original_price']): ?>
                                                        <br><span class="original-price" style="margin-left:0"><?= $money($product['original_price']) ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div style="font-size:.8rem;color:var(--text-primary)"><strong>Size:</strong> <?= $e(implode(', ', $product['sizes']) ?: '—') ?></div>
                                                    <div style="font-size:.74rem;color:var(--text-muted)"><?= $e(implode(', ', $product['colors']) ?: '—') ?></div>
                                                </td>
                                                <td><span class="badge <?= $stockBadge[1] ?>"><?= $e($stockBadge[0]) ?></span></td>
                                                <td><strong><?= $e($product['sales_count']) ?></strong></td>
                                                <td>
                                                    <span class="badge <?= $product['status'] === 'active' ? 'badge-success' : 'badge-neutral' ?>">
                                                        <?= $product['status'] === 'active' ? 'Đang bán' : 'Bản nháp' ?>
                                                    </span>
                                                </td>
                                                <td style="text-align:right">
                                                    <div class="actions-cell" style="justify-content:flex-end">
                                                        <a class="btn-icon-sm" title="Chỉnh sửa sản phẩm" href="admin.php?tab=products&amp;edit_product=<?= rawurlencode($product['id']) ?>">
                                                            <?= $icon('edit', 15) ?>
                                                        </a>
                                                        <details class="delete-confirm">
                                                            <summary class="btn-icon-sm delete-btn" title="Xóa sản phẩm">
                                                                <span class="delete-confirm-label-closed" style="display:inline-flex"><?= $icon('trash', 15) ?></span>
                                                                <span class="delete-confirm-label-open">Hủy</span>
                                                            </summary>
                                                            <form method="post" class="admin-inline">
                                                                <?= $formAction('product_delete') ?>
                                                                <input type="hidden" name="id" value="<?= $e($product['id']) ?>">
                                                                <button class="btn-danger btn-xs" type="submit">Xác nhận xóa</button>
                                                            </form>
                                                        </details>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>

                <?php elseif ($tab === 'orders'): ?>
                    <?php
                    $orderFilterTabs = ['all' => 'Tất cả'] + $statusLabels + ['returns_group' => 'Nhóm đổi trả'];
                    ?>
                    <section class="card">
                        <div class="card-body" style="display:grid;gap:16px">
                            <nav class="filter-pills" aria-label="Lọc trạng thái đơn hàng">
                                <?php foreach ($orderFilterTabs as $key => $label): ?>
                                    <a class="filter-pill <?= $orderFilters['status'] === $key ? 'active' : '' ?>" href="admin.php?tab=orders&amp;status=<?= $e($key) ?>">
                                        <span><?= $e($label) ?></span>
                                        <span class="badge badge-neutral" style="padding:1px 7px;font-size:.7rem"><?= $e($orderCounts[$key] ?? 0) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </nav>

                            <form method="get" class="admin-filters admin-filters--search">
                                <input type="hidden" name="tab" value="orders">
                                <input type="hidden" name="status" value="<?= $e($orderFilters['status']) ?>">
                                <label class="admin-field">
                                    <span>Tìm kiếm đơn hàng</span>
                                    <input name="order_search" value="<?= $e($orderFilters['search']) ?>" placeholder="Nhập mã đơn (VAST-...), tên khách hàng hoặc SĐT...">
                                </label>
                                <div class="admin-filter-actions">
                                    <button class="btn-primary" type="submit">
                                        <?= $icon('search', 15) ?>
                                        <span>Tìm kiếm</span>
                                    </button>
                                    <?php if ($hasOrderFilters): ?>
                                        <a class="btn-secondary" href="admin.php?tab=orders">Đặt lại</a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </section>

                    <?php if ($selectedOrder):
                        $selStatus = (string)$selectedOrder['order_status'];
                        $selMeta = $statusMeta[$selStatus] ?? ['label' => $selStatus, 'badge' => 'badge-neutral', 'icon' => 'clock'];
                        $selPayStage = $selectedOrder['payment_stage'] ?? OrderWorkflow::resolvePaymentStage($selectedOrder);
                        $selPayLabel = $selPayStage['label'] ?? ($paymentLabels[$selectedOrder['payment_status']] ?? $selectedOrder['payment_status']);
                        $selPayBadge = $selPayStage['badge'] ?? $paymentBadgeClass($selectedOrder['payment_status']);
                        $nextStep = OrderWorkflow::nextAdminFulfillmentStep($selStatus);
                        $canAdminCancel = OrderWorkflow::canAdminDirectCancel($selStatus);
                        $latestCancelReq = $selectedOrder['cancel_requests'][0] ?? null;
                    ?>
                        <section class="card order-detail-banner">
                            <div class="card-header">
                                <div>
                                    <div class="admin-inline">
                                        <h2 class="card-title">Chi tiết đơn hàng #<?= $e($selectedOrder['id']) ?></h2>
                                        <span class="badge <?= $selMeta['badge'] ?>">
                                            <?= $icon($selMeta['icon'], 13) ?>
                                            <span><?= $e($selMeta['label']) ?></span>
                                        </span>
                                    </div>
                                    <p class="order-detail-kicker">
                                        Đặt lúc: <?= $e($formatDateTime($selectedOrder['created_at'])) ?>
                                        <?php if (!empty($selectedOrder['confirmed_at'])): ?> · Xác nhận: <?= $e($formatDateTime($selectedOrder['confirmed_at'])) ?><?php endif; ?>
                                        <?php if (!empty($selectedOrder['delivered_at'])): ?> · Giao thành công: <?= $e($formatDateTime($selectedOrder['delivered_at'])) ?><?php endif; ?>
                                        <?php if (!empty($selectedOrder['customer_confirmed_at'])): ?> · Khách xác nhận Hoàn tất: <?= $e($formatDateTime($selectedOrder['customer_confirmed_at'])) ?><?php endif; ?>
                                    </p>
                                </div>
                                <a class="btn-secondary btn-sm" href="admin.php?tab=orders&amp;status=<?= $e($orderFilters['status']) ?>">
                                    <?= $icon('x', 15) ?>
                                    <span>Đóng chi tiết</span>
                                </a>
                            </div>
                            <div class="card-body">
                                <?php if ($selStatus !== 'cancelled'):
                                    $adminStepOrder = ['pending' => 1, 'cancel_requested' => 1, 'confirmed' => 2, 'processing' => 3, 'shipping' => 4, 'delivered' => 5, 'awaiting_confirmation' => 5, 'completed' => 6, 'return_requested' => 5, 'return_awaiting_shipment' => 5, 'return_received' => 5, 'return_completed' => 6];
                                    $adminCurIdx = $adminStepOrder[$selStatus] ?? 1;
                                    $adminSteps = [
                                        1 => ['title' => 'Chờ xác nhận', 'time' => $formatDateTime($selectedOrder['created_at'])],
                                        2 => ['title' => 'Đã xác nhận', 'time' => !empty($selectedOrder['confirmed_at']) ? $formatDateTime($selectedOrder['confirmed_at']) : 'Bước duyệt đơn'],
                                        3 => ['title' => 'Đang xử lý / đóng gói', 'time' => !empty($selectedOrder['processing_at']) ? $formatDateTime($selectedOrder['processing_at']) : 'Chuẩn bị hàng'],
                                        4 => ['title' => 'Đang giao hàng', 'time' => !empty($selectedOrder['shipped_at']) ? $formatDateTime($selectedOrder['shipped_at']) : 'Bàn giao ĐVVC'],
                                        5 => ['title' => 'Giao thành công', 'time' => !empty($selectedOrder['delivered_at']) ? $formatDateTime($selectedOrder['delivered_at']) : 'Chờ giao xong'],
                                        6 => ['title' => 'Khách nhận Hoàn tất', 'time' => !empty($selectedOrder['customer_confirmed_at']) ? $formatDateTime($selectedOrder['customer_confirmed_at']) : 'Khách tự xác nhận'],
                                    ];
                                ?>
                                    <div class="admin-shopee-stepper" aria-label="Quy trình xác nhận từng bước">
                                        <?php foreach ($adminSteps as $stIdx => $stData):
                                            $doneCls = ($stIdx < $adminCurIdx || ($adminCurIdx === 6 && $stIdx === 6)) ? 'is-done' : ($stIdx === $adminCurIdx ? 'is-current' : '');
                                        ?>
                                            <div class="admin-shopee-step <?= $doneCls ?>">
                                                <span class="admin-shopee-dot"><?= str_contains($doneCls, 'is-done') ? '✓' : $e($stIdx) ?></span>
                                                <div style="min-width:0">
                                                    <div><?= $e($stData['title']) ?></div>
                                                    <div style="font-size:.69rem;color:var(--text-muted);margin-top:2px"><?= $e($stData['time']) ?></div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <div class="order-workflow-grid">
                                    <div class="order-workflow-box">
                                        <span class="order-detail-cell-label">Thông tin đơn hàng &amp; thanh toán</span>
                                        <div style="font-size:.83rem"><strong>Mã đơn:</strong> <span class="mono-id"><?= $e($selectedOrder['id']) ?></span></div>
                                        <div style="font-size:.83rem"><strong>Phương thức:</strong> <?= $e($selectedOrder['payment_method'] ?: '—') ?></div>
                                        <div style="font-size:.83rem"><strong>TT thanh toán:</strong> <span class="badge <?= $e($selPayBadge) ?>"><?= $e($selPayLabel) ?></span></div>
                                        <div style="font-size:.78rem"><a href="admin.php?tab=payments&amp;pay_search=<?= rawurlencode($selectedOrder['id']) ?>" style="text-decoration:underline;font-weight:600">Mở trong mục Quản lý Thanh toán →</a></div>
                                        <?php if (!empty($selectedOrder['payment_transaction_code'])): ?>
                                            <div style="font-size:.83rem"><strong>Mã GD SePay / NH:</strong> <span class="mono-id"><?= $e($selectedOrder['payment_transaction_code']) ?></span></div>
                                        <?php endif; ?>
                                        <div style="font-size:.83rem"><strong>Vận chuyển:</strong> <?= $e($selectedOrder['shipping_method'] ?: '—') ?></div>
                                        <div style="font-size:.83rem"><strong>Mã giảm giá:</strong> <?= $e($selectedOrder['coupon_code'] ?: 'Không dùng') ?></div>
                                        <?php if ((float)($selectedOrder['refunded_amount'] ?? 0) > 0): ?>
                                            <div style="font-size:.83rem;color:var(--status-danger-text)"><strong>Đã hoàn tiền:</strong> <?= $money($selectedOrder['refunded_amount']) ?></div>
                                        <?php endif; ?>
                                        <?php if ($selectedOrder['payment_status'] === 'pending' && $selStatus !== 'cancelled' && !empty($sepayConfig['isDemoAccount'])): ?>
                                            <form method="post" style="margin-top:8px" onsubmit="return confirm('Giả lập Webhook SePay ghi nhận giao dịch thử cho đơn #<?= $e($selectedOrder['id']) ?>?')">
                                                <?= $formAction('sepay_simulate') ?>
                                                <input type="hidden" name="order_code" value="<?= $e($selectedOrder['id']) ?>">
                                                <input type="hidden" name="return_tab" value="orders">
                                                <button class="btn-secondary btn-xs" type="submit"><?= $icon('checkCircle', 14) ?> Test giả lập SePay nhận tiền</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($selectedOrder['payment_status'] === 'pending' && $selStatus !== OrderWorkflow::STATUS_CANCELLED): ?>
                                            <form method="post" style="display:grid;gap:8px;margin-top:8px" onsubmit="return confirm('Xác nhận đã nhận đủ tiền cho đơn #<?= $e($selectedOrder['id']) ?>?')">
                                                <?= $formAction('payment_confirm') ?>
                                                <input type="hidden" name="id" value="<?= $e($selectedOrder['id']) ?>">
                                                <label class="admin-field">
                                                    <span>Ghi chú đối soát (tùy chọn)</span>
                                                    <input name="note" maxlength="500" placeholder="VD: Đã kiểm tra giao dịch ngân hàng...">
                                                </label>
                                                <button class="btn-primary btn-sm" type="submit">
                                                    <?= $icon('checkCircle', 15) ?>
                                                    <span>Xác nhận đã thanh toán</span>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if (!empty($selectedOrder['payment_history'])): ?>
                                            <div style="margin-top:8px">
                                                <strong style="font-size:.78rem">Lịch sử thanh toán</strong>
                                                <?php foreach ($selectedOrder['payment_history'] as $paymentEvent): ?>
                                                    <div style="font-size:.75rem;color:var(--text-secondary);margin-top:4px">
                                                        <?= $e($paymentLabels[$paymentEvent['status']] ?? $paymentEvent['status']) ?>
                                                        · <?= $e($formatDateTime($paymentEvent['created_at'])) ?>
                                                        <?php if (!empty($paymentEvent['gateway_response'])): ?>
                                                            · <?= $e($paymentEvent['gateway_response']) ?>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (stripos((string)($selectedOrder['payment_method'] ?? ''), 'cod') !== false):
                                        $selCodStatus = (string)($selectedOrder['cod_status'] ?? 'uncollected');
                                        $selCodMeta = OrderWorkflow::codStatusMeta($selCodStatus);
                                    ?>
                                        <div class="order-workflow-box">
                                            <span class="order-detail-cell-label">Đối soát Ship COD</span>
                                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap">
                                                <span class="badge <?= $e($selCodMeta['badge']) ?>"><?= $e($selCodMeta['label']) ?></span>
                                                <a href="admin.php?tab=cod&amp;cod_search=<?= rawurlencode($selectedOrder['id']) ?>" style="font-size:.78rem;text-decoration:underline;font-weight:600">Mở trong mục Ship COD →</a>
                                            </div>
                                            <div style="font-size:.82rem"><strong>Đơn vị VC:</strong> <?= $e($selectedOrder['cod_carrier'] ?: 'Chưa gán') ?> · <strong>Mã vận đơn:</strong> <span class="mono-id"><?= $e($selectedOrder['cod_tracking_code'] ?: '—') ?></span></div>
                                            <div style="font-size:.82rem"><strong>Phí thu hộ COD:</strong> <?= (float)($selectedOrder['cod_fee'] ?? 0) > 0 ? $money($selectedOrder['cod_fee']) : 'Miễn phí' ?> · <strong>Shipper cần thu:</strong> <?= $money($selectedOrder['total']) ?></div>
                                            <?php if ((float)($selectedOrder['cod_collected_amount'] ?? 0) > 0): ?>
                                                <div style="font-size:.82rem;color:var(--status-success-text)"><strong>Đã thu:</strong> <?= $money($selectedOrder['cod_collected_amount']) ?><?= !empty($selectedOrder['cod_collected_at']) ? ' · ' . $e($formatDateTime($selectedOrder['cod_collected_at'])) : '' ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($selectedOrder['cod_note'])): ?>
                                                <div style="font-size:.78rem;color:var(--text-secondary)">Ghi chú COD: <?= $e($selectedOrder['cod_note']) ?></div>
                                            <?php endif; ?>
                                            <?php if ($selStatus !== OrderWorkflow::STATUS_CANCELLED && ($selectedOrder['payment_status'] ?? 'pending') !== 'paid'): ?>
                                                <div class="admin-actions" style="margin-top:6px">
                                                    <form method="post" onsubmit="return confirm('Xác nhận đã thu đủ tiền COD <?= $e($money($selectedOrder['total'])) ?> cho đơn #<?= $e($selectedOrder['id']) ?>?')">
                                                        <?= $formAction('admin_cod_confirm_collected') ?>
                                                        <input type="hidden" name="order_code" value="<?= $e($selectedOrder['id']) ?>">
                                                        <input type="hidden" name="return_tab" value="orders">
                                                        <button class="btn-success-sm" type="submit"><?= $icon('checkCircle', 14) ?> Xác nhận đã thu tiền COD</button>
                                                    </form>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="order-workflow-box">
                                        <span class="order-detail-cell-label">Thông tin khách hàng</span>
                                        <strong style="font-size:.95rem;color:var(--text-primary)"><?= $e($selectedOrder['customer_name']) ?></strong>
                                        <div style="font-size:.82rem;color:var(--text-secondary)">SĐT: <?= $e($selectedOrder['customer_phone'] ?: '—') ?></div>
                                        <div style="font-size:.8rem;color:var(--text-muted)">Email: <?= $e($selectedOrder['customer_email'] ?: '—') ?></div>
                                        <div style="font-size:.82rem;color:var(--text-primary);line-height:1.45;margin-top:4px"><strong>Địa chỉ:</strong> <?= $e($selectedOrder['shipping_address'] ?: '—') ?></div>
                                        <?php if (!empty($selectedOrder['note'])): ?>
                                            <div class="order-detail-note"><strong>Ghi chú khách hàng:</strong> <?= $e($selectedOrder['note']) ?></div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="order-workflow-box">
                                        <span class="order-detail-cell-label">Điều khiển trạng thái (Từng bước)</span>
                                        <?php if ($selStatus === 'pending' && ($selectedOrder['payment_status'] ?? 'pending') === 'pending' && !empty($selPayStage['isOnline'])): ?>
                                            <div class="admin-alert admin-alert--warning" style="padding:10px 12px;font-size:.78rem">
                                                Đơn thanh toán Online đang ở trạng thái <strong><?= $e($selPayStage['shortLabel']) ?></strong>. Khuyến nghị dùng nút <strong>Duyệt xác nhận đã thanh toán</strong> ở khung đối soát bên dưới (sẽ tự động chuyển đơn sang Đã xác nhận).
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($nextStep !== null): ?>
                                            <form method="post" style="display:grid;gap:8px" <?= ($selStatus === 'pending' && ($selectedOrder['payment_status'] ?? 'pending') === 'pending' && !empty($selPayStage['isOnline'])) ? 'onsubmit="return confirm(\'Đơn thanh toán Online này CHƯA được duyệt thanh toán. Bạn vẫn muốn xác nhận đơn trước?\')"' : '' ?>>
                                                <?= $formAction('order_advance') ?>
                                                <input type="hidden" name="id" value="<?= $e($selectedOrder['id']) ?>">
                                                <input type="hidden" name="target_status" value="<?= $e($nextStep) ?>">
                                                <label class="admin-field">
                                                    <span>Ghi chú cập nhật (tùy chọn)</span>
                                                    <input name="note" placeholder="VD: Đã bàn giao GHTK mã vận đơn...">
                                                </label>
                                                <button class="btn-primary btn-sm" type="submit">
                                                    <?= $icon('arrowRight', 15) ?>
                                                    <span>Chuyển sang: <?= $e(OrderWorkflow::statusLabel($nextStep)) ?></span>
                                                </button>
                                            </form>
                                        <?php elseif (in_array($selStatus, ['delivered', 'awaiting_confirmation'], true)): ?>
                                            <div class="admin-alert admin-alert--info" style="padding:10px 12px;font-size:.78rem">
                                                Admin chỉ cập nhật tối đa đến <strong>Giao hàng thành công</strong> / <strong>Chờ xác nhận nhận hàng</strong>. Khách hàng phải tự xác nhận đã nhận hàng hoặc yêu cầu đổi trả.
                                            </div>
                                        <?php else: ?>
                                            <div class="admin-muted" style="font-size:.8rem">Không có bước chuyển tiếp trực tiếp ở trạng thái hiện tại.</div>
                                        <?php endif; ?>

                                        <?php if ($canAdminCancel): ?>
                                            <details style="margin-top:6px">
                                                <summary style="cursor:pointer;font-size:.8rem;color:var(--status-danger-text);font-weight:600">Hủy đơn hàng (Admin)</summary>
                                                <form method="post" style="display:grid;gap:8px;margin-top:8px" onsubmit="return confirm('Xác nhận hủy đơn #<?= $e($selectedOrder['id']) ?>?')">
                                                    <?= $formAction('order_cancel') ?>
                                                    <input type="hidden" name="id" value="<?= $e($selectedOrder['id']) ?>">
                                                    <label class="admin-field">
                                                        <span>Lý do hủy bắt buộc *</span>
                                                        <textarea name="reason" rows="2" required minlength="5" placeholder="Nhập lý do hủy đơn..."></textarea>
                                                    </label>
                                                    <button class="btn-danger-sm" type="submit">Xác nhận hủy đơn</button>
                                                </form>
                                            </details>
                                        <?php endif; ?>

                                        <?php if (!empty($selectedOrder['cancel_reason']) && $selStatus === 'cancelled'): ?>
                                            <div class="order-detail-note" style="background:var(--status-danger-bg);color:var(--status-danger-text)">
                                                <strong>Đã hủy:</strong> <?= $e($selectedOrder['cancel_reason']) ?><br>
                                                <small>Người hủy: <?= $e($selectedOrder['cancelled_by'] ?: '—') ?> · <?= $e($formatDateTime($selectedOrder['cancelled_at'])) ?></small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php
                                $selProofs = $selectedOrder['payment_proofs'] ?? [];
                                $selSepayTxs = $selectedOrder['sepay_transactions'] ?? [];
                                $selIsOnlinePay = stripos((string)($selectedOrder['payment_method'] ?? ''), 'cod') === false;
                                if ($selIsOnlinePay || $selProofs || $selSepayTxs):
                                    $latestMatchedSepay = null;
                                    foreach ($selSepayTxs as $stRow) {
                                        if (in_array((string)($stRow['match_status'] ?? ''), ['matched', 'overpaid'], true)) {
                                            $latestMatchedSepay = $stRow;
                                            break;
                                        }
                                    }
                                ?>
                                    <div class="order-workflow-box" style="margin-bottom:20px;display:grid;gap:12px">
                                        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
                                            <div>
                                                <span class="order-detail-cell-label">Đối soát SePay &amp; Duyệt Bill Chuyển Khoản (Chống tranh chấp)</span>
                                                <div style="font-size:.82rem;color:var(--text-secondary);margin-top:4px">
                                                    <?php if ($selectedOrder['payment_status'] === 'paid'): ?>
                                                        <span class="badge badge-success">Admin đã duyệt xác nhận thanh toán</span>
                                                        <?php if (!empty($selectedOrder['payment_transaction_code'])): ?>
                                                            · Mã GD: <span class="mono-id"><?= $e($selectedOrder['payment_transaction_code']) ?></span>
                                                        <?php endif; ?>
                                                    <?php elseif ($latestMatchedSepay): ?>
                                                        <span class="badge badge-info">SePay đã ghi nhận +<?= $e($money($latestMatchedSepay['transfer_amount'])) ?></span>
                                                        · Cổng: <strong><?= $e($latestMatchedSepay['gateway']) ?></strong>
                                                        · Mã GD: <span class="mono-id"><?= $e($latestMatchedSepay['reference_code'] ?: ('#' . $latestMatchedSepay['sepay_id'])) ?></span>
                                                        — <strong>Đang chờ Admin duyệt xác nhận</strong>
                                                    <?php else: ?>
                                                        <span class="badge badge-warning">Chờ Admin đối soát &amp; xác nhận thanh toán</span>
                                                        · Chưa thấy giao dịch khớp trên SePay API/Webhook.
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>

                                        <?php if ($selProofs): ?>
                                            <div style="display:grid;gap:8px">
                                                <strong style="font-size:.83rem">Ảnh bill khách hàng đã tải lên (<?= $e(count($selProofs)) ?>):</strong>
                                                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:10px">
                                                    <?php foreach ($selProofs as $pf):
                                                        $pfStatus = (string)($pf['status'] ?? 'pending_review');
                                                        $pfBadge = $pfStatus === 'approved' ? ['Đã duyệt', 'badge-success'] : ($pfStatus === 'rejected' ? ['Từ chối', 'badge-danger'] : ['Chờ duyệt', 'badge-warning']);
                                                    ?>
                                                        <div style="border:1px solid var(--border-color);border-radius:8px;padding:10px;background:var(--bg-subtle);display:flex;gap:10px;align-items:flex-start">
                                                            <a href="<?= $e($pf['file_path']) ?>" target="_blank" rel="noopener" title="Bấm xem ảnh gốc kích thước đầy đủ">
                                                                <img src="<?= $e($pf['file_path']) ?>" alt="Bill <?= $e($selectedOrder['id']) ?>" style="width:72px;height:86px;object-fit:cover;border-radius:6px;border:1px solid var(--border-color)">
                                                            </a>
                                                            <div style="flex:1;min-width:0;font-size:.78rem;display:grid;gap:4px">
                                                                <div><span class="badge <?= $pfBadge[1] ?>"><?= $e($pfBadge[0]) ?></span></div>
                                                                <div class="admin-muted">Gửi lúc: <?= $e($formatDateTime($pf['created_at'])) ?></div>
                                                                <?php if (!empty($pf['note'])): ?>
                                                                    <div><strong>Khách ghi chú:</strong> <?= $e($pf['note']) ?></div>
                                                                <?php endif; ?>
                                                                <?php if (!empty($pf['admin_note'])): ?>
                                                                    <div style="color:<?= $pfStatus === 'rejected' ? 'var(--status-danger-text)' : 'var(--status-success-text)' ?>">
                                                                        <strong>Admin:</strong> <?= $e($pf['admin_note']) ?>
                                                                    </div>
                                                                <?php endif; ?>
                                                                <a href="<?= $e($pf['file_path']) ?>" target="_blank" rel="noopener" style="text-decoration:underline;font-weight:600">Mở ảnh lớn →</a>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="admin-muted" style="font-size:.82rem">Khách hàng chưa tải ảnh bill chuyển khoản lên cho đơn này.</div>
                                        <?php endif; ?>

                                        <?php if ($selectedOrder['payment_status'] === 'pending' && $selStatus !== 'cancelled'): ?>
                                            <div class="form-grid-2" style="padding-top:6px;border-top:1px dashed var(--border-color)">
                                                <form method="post" style="display:grid;gap:8px" onsubmit="return confirm('Xác nhận ĐÃ NHẬN ĐỦ TIỀN <?= $e($money($selectedOrder['total'])) ?> cho đơn #<?= $e($selectedOrder['id']) ?>?')">
                                                    <?= $formAction('admin_approve_qr_payment') ?>
                                                    <input type="hidden" name="order_code" value="<?= $e($selectedOrder['id']) ?>">
                                                    <input type="hidden" name="return_tab" value="orders">
                                                    <label class="admin-field">
                                                        <span>Ghi chú duyệt thanh toán (tùy chọn)</span>
                                                        <input name="note" placeholder="VD: Đã kiểm tra bill &amp; biến động số dư MBBank...">
                                                    </label>
                                                    <button class="btn-success-sm" type="submit">
                                                        <?= $icon('checkCircle', 14) ?>
                                                        <span>Duyệt xác nhận đã thanh toán<?= $selStatus === 'pending' ? ' &amp; Xác nhận đơn' : '' ?></span>
                                                    </button>
                                                </form>

                                                <form method="post" style="display:grid;gap:8px" onsubmit="return confirm('Từ chối bill thanh toán đơn #<?= $e($selectedOrder['id']) ?> và yêu cầu khách gửi lại?')">
                                                    <?= $formAction('admin_reject_qr_payment') ?>
                                                    <input type="hidden" name="order_code" value="<?= $e($selectedOrder['id']) ?>">
                                                    <input type="hidden" name="return_tab" value="orders">
                                                    <label class="admin-field">
                                                        <span>Lý do từ chối bill / chưa xác nhận *</span>
                                                        <input name="reason" required minlength="3" placeholder="VD: Ảnh bill bị mờ, chưa thấy tiền về STK...">
                                                    </label>
                                                    <button class="btn-danger-sm" type="submit">Từ chối bill / Yêu cầu khách tải lại</button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ($selStatus === 'cancel_requested'): ?>
                                    <div class="admin-alert admin-alert--warning" style="display:grid;gap:12px;margin-bottom:20px;align-items:stretch">
                                        <div>
                                            <strong>Khách hàng đã gửi yêu cầu hủy đơn hàng</strong>
                                            <?php if ($latestCancelReq): ?>
                                                <div style="margin-top:4px;font-size:.84rem">
                                                    <strong>Lý do của khách:</strong> <?= $e($latestCancelReq['reason']) ?>
                                                    <span class="admin-muted">(lúc <?= $e($formatDateTime($latestCancelReq['created_at'])) ?>)</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="form-grid-2">
                                            <form method="post" style="display:grid;gap:8px;background:var(--bg-surface);padding:12px;border-radius:8px;border:1px solid var(--border-color)" onsubmit="return confirm('Đồng ý hủy đơn #<?= $e($selectedOrder['id']) ?>, hoàn tồn kho và hoàn tiền nếu đã thanh toán?')">
                                                <?= $formAction('cancel_request_resolve') ?>
                                                <input type="hidden" name="id" value="<?= $e($selectedOrder['id']) ?>">
                                                <input type="hidden" name="decision" value="approve">
                                                <label class="admin-field">
                                                    <span>Đồng ý hủy — Ghi chú phản hồi</span>
                                                    <input name="note" placeholder="Chấp thuận hủy đơn và hoàn kho...">
                                                </label>
                                                <button class="btn-success-sm" type="submit"><?= $icon('check', 14) ?> Đồng ý hủy đơn</button>
                                            </form>

                                            <form method="post" style="display:grid;gap:8px;background:var(--bg-surface);padding:12px;border-radius:8px;border:1px solid var(--border-color)">
                                                <?= $formAction('cancel_request_resolve') ?>
                                                <input type="hidden" name="id" value="<?= $e($selectedOrder['id']) ?>">
                                                <input type="hidden" name="decision" value="reject">
                                                <label class="admin-field">
                                                    <span>Từ chối hủy — Lý do từ chối bắt buộc *</span>
                                                    <input name="note" required minlength="5" placeholder="VD: Đơn hàng đã đóng gói xong chuẩn bị bàn giao vận chuyển...">
                                                </label>
                                                <button class="btn-danger-sm" type="submit"><?= $icon('xCircle', 14) ?> Từ chối hủy &amp; khôi phục đơn</button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <h3 style="font-size:.92rem;font-weight:700;margin-bottom:12px;font-family:var(--font-heading)">
                                    Sản phẩm trong đơn (<?= $e(count($selectedOrder['items'])) ?> — lưu giữ theo thời điểm đặt)
                                </h3>
                                <div class="table-responsive" style="margin-bottom:16px">
                                    <table class="vast-table">
                                        <thead>
                                            <tr>
                                                <th>Sản phẩm</th>
                                                <th>SKU</th>
                                                <th>Biến thể</th>
                                                <th>SL</th>
                                                <th>Đơn giá</th>
                                                <th style="text-align:right">Thành tiền</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($selectedOrder['items'] as $item): ?>
                                                <tr>
                                                    <td>
                                                        <div style="display:flex;align-items:center;gap:10px">
                                                            <?php if (!empty($item['image'])): ?>
                                                                <img src="<?= $e($item['image']) ?>" alt="<?= $e($item['name']) ?>" style="width:42px;height:42px;border-radius:6px;object-fit:cover;border:1px solid var(--border-color)">
                                                            <?php else: ?>
                                                                <span class="thumb-placeholder" style="width:42px;height:42px"><?= $icon('package', 16) ?></span>
                                                            <?php endif; ?>
                                                            <strong style="font-size:.84rem"><?= $e($item['name']) ?></strong>
                                                        </div>
                                                    </td>
                                                    <td><span class="mono-id"><?= $e($item['sku'] ?: '—') ?></span></td>
                                                    <td>Size <?= $e($item['size'] ?: '—') ?> · Màu <?= $e($item['color'] ?: '—') ?></td>
                                                    <td><strong>×<?= $e($item['quantity']) ?></strong></td>
                                                    <td><?= $money($item['price']) ?></td>
                                                    <td style="text-align:right"><strong class="price-display"><?= $money($item['total_price'] ?? ($item['price'] * $item['quantity'])) ?></strong></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="order-summary-box" style="margin-bottom:20px">
                                    <?php
                                    $ordShipDisc = (float)($selectedOrder['shipping_discount'] ?? 0);
                                    $ordRawShip = (float)($selectedOrder['shipping_fee'] ?? 0) + $ordShipDisc;
                                    $ordVoucherLabel = match ((string)($selectedOrder['voucher_type'] ?? '')) {
                                        'freeship' => 'Free Ship',
                                        'combined' => 'Giảm giá + Free Ship',
                                        'discount' => 'Giảm giá đơn',
                                        default => 'Voucher',
                                    };
                                    ?>
                                    <div class="summary-line">
                                        <span>Tổng tiền hàng (Tạm tính)</span>
                                        <span><?= $money($selectedOrder['subtotal']) ?></span>
                                    </div>
                                    <div class="summary-line">
                                        <span><?= $ordShipDisc > 0 ? 'Phí vận chuyển ban đầu' : 'Phí vận chuyển' ?></span>
                                        <span><?= $ordRawShip == 0.0 ? '<strong style="color:var(--status-success-text)">Miễn phí</strong>' : $money($ordRawShip) ?></span>
                                    </div>
                                    <?php if ($ordShipDisc > 0): ?>
                                        <div class="summary-line" style="color:var(--status-success-text)">
                                            <span>Voucher Free Ship (<?= $e($selectedOrder['coupon_code'] ?: '') ?>)</span>
                                            <span>-<?= $money($ordShipDisc) ?></span>
                                        </div>
                                        <div class="summary-line">
                                            <span>Phí vận chuyển sau giảm</span>
                                            <span><?= (float)$selectedOrder['shipping_fee'] == 0.0 ? '<strong style="color:var(--status-success-text)">Miễn phí</strong>' : $money($selectedOrder['shipping_fee']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ((float)$selectedOrder['discount'] > 0): ?>
                                        <div class="summary-line" style="color:var(--status-danger-text)">
                                            <span>Giảm giá<?= !empty($selectedOrder['coupon_code']) ? ' (' . $e($selectedOrder['coupon_code']) . ' · ' . $e($ordVoucherLabel) . ')' : '' ?></span>
                                            <span>-<?= $money($selectedOrder['discount']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <div class="summary-line summary-total">
                                        <span>Tổng thanh toán</span>
                                        <span><?= $money($selectedOrder['total']) ?></span>
                                    </div>
                                </div>

                                <div class="form-grid-2">
                                    <div>
                                        <h3 style="font-size:.9rem;font-weight:700;margin-bottom:8px;font-family:var(--font-heading)">Lịch sử xử lý đơn hàng</h3>
                                        <div class="order-timeline">
                                            <?php foreach ($selectedOrder['history'] ?? [] as $h): ?>
                                                <div class="order-timeline-item">
                                                    <span class="order-timeline-dot"></span>
                                                    <div style="font-size:.82rem;font-weight:700;color:var(--text-primary)">
                                                        <?= $e(OrderWorkflow::statusLabel((string)$h['status'])) ?>
                                                        <span class="admin-muted" style="font-weight:500;margin-left:6px"><?= $e($formatDateTime($h['created_at'])) ?></span>
                                                    </div>
                                                    <div style="font-size:.78rem;color:var(--text-secondary)">
                                                        <?= $e($h['note'] ?: 'Cập nhật trạng thái') ?> · <em>Người thực hiện: <?= $e($h['resolved_actor'] ?? 'Hệ thống') ?></em>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <div>
                                        <?php
                                        $logsByTemplate = [];
                                        foreach ($selectedOrder['email_logs'] ?? [] as $row) {
                                            $tpl = (string)($row['template_code'] ?? '');
                                            if ($tpl !== '') {
                                                $logsByTemplate[$tpl][] = $row;
                                            }
                                        }
                                        $emailChannels = [
                                            [
                                                'title' => 'Email xác nhận đơn hàng',
                                                'template' => 'order_confirmed_customer',
                                                'action' => 'resend_order_confirmed_email',
                                                'eligible' => !in_array($selStatus, [OrderWorkflow::STATUS_PENDING, OrderWorkflow::STATUS_CANCELLED], true),
                                                'disabled_hint' => 'Khả dụng sau khi đơn hàng được chuyển sang Đã xác nhận.',
                                            ],
                                            [
                                                'title' => 'Email xác nhận thanh toán',
                                                'template' => 'sepay_payment_confirmed',
                                                'action' => 'resend_payment_confirmation_email',
                                                'eligible' => ($selectedOrder['payment_status'] ?? 'pending') === 'paid',
                                                'disabled_hint' => 'Khả dụng khi đơn hàng ở trạng thái Đã thanh toán.',
                                            ],
                                        ];
                                        ?>
                                        <h3 style="font-size:.9rem;font-weight:700;margin-bottom:8px;font-family:var(--font-heading)">THÔNG BÁO EMAIL</h3>
                                        <div style="display:grid;gap:10px;margin-bottom:16px">
                                            <?php foreach ($emailChannels as $ch):
                                                $chLogs = $logsByTemplate[$ch['template']] ?? [];
                                                $latest = $chLogs[0] ?? null;
                                                $recEmail = trim((string)($latest['recipient_email'] ?? $selectedOrder['customer_email'] ?? ''));
                                                $st = (string)($latest['status'] ?? 'not_sent');
                                                $stLabel = match ($st) {
                                                    'sent' => 'Đã gửi',
                                                    'failed' => 'Thất bại',
                                                    'pending' => 'Đang chờ',
                                                    default => 'Chưa gửi',
                                                };
                                                $stBadge = match ($st) {
                                                    'sent' => 'badge-success',
                                                    'failed' => 'badge-danger',
                                                    'pending' => 'badge-warning',
                                                    default => 'badge-neutral',
                                                };
                                                $sentAtStr = $latest ? ($latest['sent_at'] ?: ($latest['last_attempt_at'] ?? '')) : '';
                                                $canResend = $ch['eligible'] && $recEmail !== '';
                                            ?>
                                                <div style="border:1px solid var(--border-color);border-radius:var(--radius-md);padding:12px 14px;background:var(--bg-subtle);display:grid;gap:8px">
                                                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
                                                        <strong style="font-size:.82rem;color:var(--text-primary)"><?= $e($ch['title']) ?></strong>
                                                        <span class="badge <?= $stBadge ?>"><?= $e($stLabel) ?></span>
                                                    </div>
                                                    <div style="font-size:.8rem">
                                                        <strong>Email người nhận:</strong>
                                                        <span><?= $e($recEmail !== '' ? $recEmail : 'Chưa có email khách hàng') ?></span>
                                                    </div>
                                                    <div style="font-size:.77rem;color:var(--text-secondary)">
                                                        <strong>Thời gian gửi:</strong>
                                                        <span><?= $sentAtStr !== '' ? $e($formatDateTime($sentAtStr)) : 'Chưa gửi' ?></span>
                                                        <?php if ($latest): ?>
                                                            · Số lần thử: <strong><?= $e((string)($latest['attempts'] ?? 1)) ?></strong>
                                                            <?php if (count($chLogs) > 1): ?>
                                                                · Tổng lượt: <strong><?= $e((string)count($chLogs)) ?></strong>
                                                            <?php endif; ?>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if (!empty($latest['error_message'])): ?>
                                                        <div style="font-size:.75rem;color:var(--status-danger-text);background:rgba(220,38,38,.08);border:1px solid rgba(220,38,38,.25);padding:7px 10px;border-radius:var(--radius-sm)">
                                                            <strong>Lỗi gửi email:</strong> <?= $e($latest['error_message']) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($latest['body_html'])): ?>
                                                        <details style="margin-top:2px">
                                                            <summary style="cursor:pointer;font-size:.77rem;font-weight:600;color:var(--brand-gold)">Xem nội dung mẫu email đã gửi</summary>
                                                            <div style="margin-top:8px;border:1px solid var(--border-color);border-radius:var(--radius-sm);overflow:hidden;background:#ffffff">
                                                                <iframe sandbox="" srcdoc="<?= $e($latest['body_html']) ?>" title="Xem trước <?= $e($ch['title']) ?> #<?= $e($selectedOrder['id']) ?>" style="width:100%;height:320px;border:0;display:block;background:#ffffff"></iframe>
                                                            </div>
                                                        </details>
                                                    <?php endif; ?>
                                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding-top:6px;border-top:1px dashed var(--border-color)">
                                                        <form method="post" style="margin:0">
                                                            <?= $formAction($ch['action']) ?>
                                                            <input type="hidden" name="order_code" value="<?= $e($selectedOrder['id']) ?>">
                                                            <button class="btn-primary btn-xs" type="submit" <?= $canResend ? '' : 'disabled' ?>>
                                                                <?= $icon('mail', 14) ?>
                                                                <span>GỬI LẠI EMAIL XÁC NHẬN</span>
                                                            </button>
                                                        </form>
                                                        <span class="admin-muted" style="font-size:.73rem">
                                                            <?= $e($canResend ? 'Gửi lại không thay đổi trạng thái đơn hàng hoặc thanh toán.' : $ch['disabled_hint']) ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>

                                        <h3 style="font-size:.9rem;font-weight:700;margin-bottom:8px;font-family:var(--font-heading)">Nhật ký Email &amp; Đổi trả liên quan</h3>
                                        <?php if (!empty($selectedOrder['return_requests'])): ?>
                                            <div style="display:grid;gap:8px;margin-bottom:12px">
                                                <?php foreach ($selectedOrder['return_requests'] as $ret): ?>
                                                    <div class="notif-row">
                                                        <div>
                                                            <strong class="mono-id"><?= $e($ret['return_code']) ?></strong>
                                                            <span class="badge badge-warning" style="margin-left:6px"><?= $e(OrderWorkflow::returnStatusLabel((string)$ret['status'])) ?></span>
                                                            <div style="font-size:.76rem;color:var(--text-secondary);margin-top:4px"><?= $e($ret['reason_text']) ?></div>
                                                        </div>
                                                        <a class="btn-secondary btn-xs" href="admin.php?tab=returns&amp;return=<?= rawurlencode($ret['return_code']) ?>">Xử lý đổi trả</a>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (empty($selectedOrder['email_logs'])): ?>
                                            <p class="admin-muted" style="font-size:.8rem">Chưa có bản ghi email nào cho đơn hàng này.</p>
                                        <?php else: ?>
                                            <div style="display:grid;gap:8px">
                                                <?php foreach ($selectedOrder['email_logs'] as $elog): ?>
                                                    <div class="notif-row">
                                                        <div style="min-width:0">
                                                            <div style="font-size:.78rem;font-weight:600;color:var(--text-primary);word-break:break-word"><?= $e($elog['subject']) ?></div>
                                                            <div style="font-size:.73rem;color:var(--text-muted)">
                                                                Tới: <?= $e($elog['recipient_email']) ?> ·
                                                                <span class="badge <?= $elog['status'] === 'sent' ? 'badge-success' : 'badge-danger' ?>"><?= $e($elog['status']) ?></span>
                                                            </div>
                                                            <?php if (!empty($elog['error_message'])): ?>
                                                                <div style="font-size:.72rem;color:var(--status-danger-text);margin-top:2px"><?= $e($elog['error_message']) ?></div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if ($elog['status'] !== 'sent'): ?>
                                                            <form method="post" style="margin:0">
                                                                <?= $formAction('email_retry') ?>
                                                                <input type="hidden" name="email_log_id" value="<?= $e($elog['id']) ?>">
                                                                <input type="hidden" name="return_tab" value="orders">
                                                                <input type="hidden" name="return_order" value="<?= $e($selectedOrder['id']) ?>">
                                                                <button class="btn-secondary btn-xs" type="submit">Gửi lại</button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </section>
                    <?php elseif (isset($_GET['order'])): ?>
                        <div class="admin-alert admin-alert--error" role="alert">
                            <span class="admin-alert-icon"><?= $icon('alert', 18) ?></span>
                            <span>Không tìm thấy đơn hàng này.</span>
                        </div>
                    <?php endif; ?>

                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Danh sách đơn hàng</h2>
                                <p class="card-subtitle">Hiển thị <?= $e(count($orders)) ?> đơn hàng · Tuân thủ chuyển trạng thái từng bước</p>
                            </div>
                        </div>
                        <?php if (!$orders): ?>
                            <div class="empty-state">
                                <?= $icon('orders', 30) ?>
                                <p>Không có đơn hàng nào phù hợp.</p>
                                <?php if ($hasOrderFilters): ?>
                                    <a class="btn-secondary btn-sm" href="admin.php?tab=orders">Xem tất cả đơn hàng</a>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="vast-table">
                                    <thead>
                                        <tr>
                                            <th>Mã đơn &amp; Thời gian</th>
                                            <th>Khách hàng</th>
                                            <th>Tổng tiền</th>
                                            <th>Thanh toán</th>
                                            <th>Trạng thái &amp; Bước tiếp</th>
                                            <th style="text-align:right">Chi tiết</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($orders as $order):
                                            $rowPayStage = $order['payment_stage'] ?? OrderWorkflow::resolvePaymentStage($order);
                                            $payLabel = $rowPayStage['shortLabel'] ?? ($paymentLabels[$order['payment_status']] ?? $order['payment_status']);
                                            $payBadge = $rowPayStage['badge'] ?? $paymentBadgeClass($order['payment_status']);
                                            $rowProofsCount = count($order['payment_proofs'] ?? []);
                                            $rowMeta = $statusMeta[$order['order_status']] ?? ['label' => $order['order_status'], 'badge' => 'badge-neutral', 'icon' => 'clock'];
                                            $rowNext = OrderWorkflow::nextAdminFulfillmentStep((string)$order['order_status']);
                                            $isSelected = $selectedOrder && $selectedOrder['id'] === $order['id'];
                                        ?>
                                            <tr <?= $isSelected ? 'style="background:var(--bg-surface-hover)"' : '' ?>>
                                                <td>
                                                    <a class="mono-id" href="admin.php?tab=orders&amp;status=<?= $e($orderFilters['status']) ?>&amp;order=<?= rawurlencode($order['id']) ?>"><?= $e($order['id']) ?></a>
                                                    <div style="font-size:.75rem;color:var(--text-muted);margin-top:4px"><?= $e($formatDateTime($order['created_at'])) ?></div>
                                                </td>
                                                <td>
                                                    <div class="product-meta-title"><?= $e($order['customer_name']) ?></div>
                                                    <div style="font-size:.76rem;color:var(--text-muted)"><?= $e($order['customer_phone'] ?: '—') ?></div>
                                                </td>
                                                <td><span class="price-display"><?= $money($order['total']) ?></span></td>
                                                <td>
                                                    <div style="font-size:.8rem;color:var(--text-primary);margin-bottom:4px"><?= $e($order['payment_method'] ?? '—') ?></div>
                                                    <span class="badge <?= $e($payBadge) ?>"><?= $e($payLabel) ?></span>
                                                    <?php if ($rowProofsCount > 0): ?>
                                                        <div style="font-size:.72rem;color:var(--text-muted);margin-top:3px"><?= $e($rowProofsCount) ?> ảnh bill</div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="admin-actions">
                                                        <span class="badge <?= $rowMeta['badge'] ?>">
                                                            <?= $icon($rowMeta['icon'], 13) ?>
                                                            <span><?= $e($rowMeta['label']) ?></span>
                                                        </span>
                                                        <?php if ($rowNext !== null): ?>
                                                            <form method="post" style="margin:0">
                                                                <?= $formAction('order_advance') ?>
                                                                <input type="hidden" name="id" value="<?= $e($order['id']) ?>">
                                                                <input type="hidden" name="target_status" value="<?= $e($rowNext) ?>">
                                                                <button class="btn-primary btn-xs" type="submit" title="Chuyển từng bước">→ <?= $e(OrderWorkflow::statusLabel($rowNext)) ?></button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td style="text-align:right">
                                                    <a class="btn-secondary btn-xs" href="admin.php?tab=orders&amp;status=<?= $e($orderFilters['status']) ?>&amp;order=<?= rawurlencode($order['id']) ?>">
                                                        <?= $icon('eye', 14) ?>
                                                        <span>Chi tiết</span>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>

                <?php elseif ($tab === 'payments'): ?>
                    <?php
                    $payCounts = $paymentSummary['counts'] ?? [];
                    $payAmounts = $paymentSummary['amounts'] ?? [];
                    $payStageFilters = OrderWorkflow::paymentStageOptions();
                    $curPayStatus = (string)($paymentFilters['status'] ?? 'all');
                    ?>
                    <section class="stats-grid">
                        <a class="stat-card" href="admin.php?tab=payments&amp;pay_status=awaiting_approval" style="text-decoration:none;color:inherit">
                            <div class="stat-header">
                                <span class="stat-title">Cần Admin duyệt (Có bill / SePay)</span>
                                <div class="stat-icon-wrap" style="color: var(--text-secondary); background: var(--bg-subtle); border: 1px solid var(--border-color);">
                                    <?= $icon('alert', 18) ?>
                                </div>
                            </div>
                            <div class="stat-value"><?= $e($payCounts['awaiting_approval'] ?? 0) ?> đơn</div>
                            <div class="stat-footer">
                                <span class="admin-muted">Tổng giá trị: <strong><?= $money($payAmounts['awaiting_approval_total'] ?? 0) ?></strong></span>
                            </div>
                        </a>

                        <a class="stat-card" href="admin.php?tab=payments&amp;pay_status=awaiting_payment" style="text-decoration:none;color:inherit">
                            <div class="stat-header">
                                <span class="stat-title">Chờ khách thanh toán QR</span>
                                <div class="stat-icon-wrap" style="color: var(--text-secondary); background: var(--bg-subtle); border: 1px solid var(--border-color);">
                                    <?= $icon('clock', 18) ?>
                                </div>
                            </div>
                            <div class="stat-value"><?= $e($payCounts['awaiting_payment'] ?? 0) ?> đơn</div>
                            <div class="stat-footer">
                                <span class="admin-muted">Tổng giá trị: <strong><?= $money($payAmounts['awaiting_payment_total'] ?? 0) ?></strong></span>
                            </div>
                        </a>

                        <a class="stat-card" href="admin.php?tab=payments&amp;pay_status=paid" style="text-decoration:none;color:inherit">
                            <div class="stat-header">
                                <span class="stat-title">Đã thanh toán xác nhận</span>
                                <div class="stat-icon-wrap" style="color: var(--text-secondary); background: var(--bg-subtle); border: 1px solid var(--border-color);">
                                    <?= $icon('checkCircle', 18) ?>
                                </div>
                            </div>
                            <div class="stat-value"><?= $money($payAmounts['paid_total'] ?? 0) ?></div>
                            <div class="stat-footer">
                                <span class="badge badge-success"><?= $e($payCounts['paid'] ?? 0) ?> đơn đã thu</span>
                            </div>
                        </a>

                        <a class="stat-card" href="admin.php?tab=payments&amp;pay_status=cod_pending" style="text-decoration:none;color:inherit">
                            <div class="stat-header">
                                <span class="stat-title">COD chờ thu / Hoàn tiền</span>
                                <div class="stat-icon-wrap" style="color: var(--text-secondary); background: var(--bg-subtle);">
                                    <?= $icon('dollar', 18) ?>
                                </div>
                            </div>
                            <div class="stat-value"><?= $e($payCounts['cod_pending'] ?? 0) ?> đơn COD</div>
                            <div class="stat-footer">
                                <span class="admin-muted">Đã hoàn tiền: <?= $e($payCounts['refunded'] ?? 0) ?> đơn (<?= $money($payAmounts['refunded_total'] ?? 0) ?>)</span>
                            </div>
                        </a>
                    </section>

                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Quản lý Thanh toán &amp; Duyệt Bill (Đồng bộ Bước 3 Khách hàng)</h2>
                                <p class="card-subtitle">Theo dõi trạng thái thanh toán của từng đơn hàng, đối soát SePay &amp; ảnh bill khách gửi để duyệt xác nhận trước khi giao</p>
                            </div>
                            <div class="admin-actions">
                                <?php if (!empty($sepayConfig['apiToken'])): ?>
                                    <form method="post" style="display:inline-flex">
                                        <?= $formAction('sepay_sync_now') ?>
                                        <input type="hidden" name="return_tab" value="payments">
                                        <button class="btn-success-sm" type="submit">Đồng bộ SePay ngay</button>
                                    </form>
                                <?php endif; ?>
                                <a class="btn-secondary btn-sm" href="admin.php?tab=sepay">Lịch sử Webhook SePay →</a>
                            </div>
                        </div>
                        <div class="card-body" style="display:grid;gap:16px">
                            <nav class="filter-pills" aria-label="Lọc trạng thái thanh toán">
                                <?php foreach ($payStageFilters as $pk => $pl): ?>
                                    <a class="filter-pill <?= $curPayStatus === $pk ? 'active' : '' ?>" href="admin.php?tab=payments&amp;pay_status=<?= $e($pk) ?><?= ($paymentFilters['search'] ?? '') !== '' ? '&amp;pay_search=' . rawurlencode($paymentFilters['search']) : '' ?>">
                                        <span><?= $e($pl) ?></span>
                                        <span class="badge badge-neutral" style="padding:1px 7px;font-size:.7rem"><?= $e($payCounts[$pk] ?? 0) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </nav>

                            <form method="get" class="admin-filters admin-filters--search">
                                <input type="hidden" name="tab" value="payments">
                                <input type="hidden" name="pay_status" value="<?= $e($curPayStatus) ?>">
                                <label class="admin-field">
                                    <span>Tìm kiếm giao dịch thanh toán</span>
                                    <input name="pay_search" value="<?= $e($paymentFilters['search'] ?? '') ?>" placeholder="Nhập mã đơn (VAST-...), tên khách, SĐT hoặc mã giao dịch...">
                                </label>
                                <div class="admin-filter-actions">
                                    <button class="btn-primary" type="submit">
                                        <?= $icon('search', 15) ?>
                                        <span>Tìm kiếm</span>
                                    </button>
                                    <?php if ($hasPaymentFilters): ?>
                                        <a class="btn-secondary" href="admin.php?tab=payments">Đặt lại</a>
                                    <?php endif; ?>
                                </div>
                            </form>

                            <?php if (empty($paymentRecords)): ?>
                                <div class="empty-state">
                                    <?= $icon('dollar', 30) ?>
                                    <p>Không có bản ghi thanh toán nào khớp bộ lọc hiện tại.</p>
                                    <?php if ($hasPaymentFilters): ?>
                                        <a class="btn-secondary btn-sm" href="admin.php?tab=payments">Xem tất cả thanh toán</a>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="vast-table">
                                        <thead>
                                            <tr>
                                                <th>Đơn hàng &amp; Trạng thái đơn</th>
                                                <th>Khách hàng</th>
                                                <th>Số tiền &amp; Hình thức</th>
                                                <th>Trạng thái thanh toán</th>
                                                <th>Đối soát SePay &amp; Bill</th>
                                                <th style="text-align:right">Thao tác Admin</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($paymentRecords as $rec):
                                                $recStage = $rec['payment_stage'] ?? OrderWorkflow::resolvePaymentStage($rec);
                                                $recOrderMeta = $statusMeta[$rec['order_status']] ?? ['label' => $rec['order_status'], 'badge' => 'badge-neutral'];
                                                $recProofs = $rec['payment_proofs'] ?? [];
                                                $latestProof = $recProofs[0] ?? null;
                                                $recTx = $rec['sepay_tx'] ?? null;
                                                $canAdminReviewPay = !empty($recStage['isOnline']) && ($rec['payment_status'] ?? 'pending') === 'pending' && ($rec['order_status'] ?? '') !== 'cancelled';
                                            ?>
                                                <tr>
                                                    <td>
                                                        <a class="mono-id" href="admin.php?tab=orders&amp;order=<?= rawurlencode($rec['id']) ?>" style="font-weight:700"><?= $e($rec['id']) ?></a>
                                                        <div style="margin-top:4px"><span class="badge <?= $e($recOrderMeta['badge']) ?>"><?= $e($recOrderMeta['label']) ?></span></div>
                                                        <div class="admin-muted" style="font-size:.74rem;margin-top:3px"><?= $e($formatDateTime($rec['created_at'])) ?></div>
                                                    </td>
                                                    <td>
                                                        <div class="product-meta-title"><?= $e($rec['customer_name']) ?></div>
                                                        <div class="admin-muted" style="font-size:.76rem"><?= $e($rec['customer_phone'] ?: '—') ?></div>
                                                    </td>
                                                    <td>
                                                        <strong class="price-display"><?= $money($rec['total']) ?></strong>
                                                        <div style="font-size:.78rem;color:var(--text-secondary);margin-top:3px"><?= $e($rec['payment_method'] ?: '—') ?></div>
                                                        <?php if (!empty($rec['payment_transaction_code'])): ?>
                                                            <div style="font-size:.73rem;margin-top:2px">GD: <span class="mono-id"><?= $e($rec['payment_transaction_code']) ?></span></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge <?= $e($recStage['badge']) ?>"><?= $e($recStage['label']) ?></span>
                                                        <?php if ((float)($rec['refunded_amount'] ?? 0) > 0): ?>
                                                            <div style="font-size:.74rem;color:var(--status-danger-text);margin-top:4px">Hoàn: <?= $money($rec['refunded_amount']) ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td style="min-width:210px">
                                                        <div style="display:grid;gap:6px">
                                                            <?php if ($recTx): ?>
                                                                <div style="font-size:.76rem">
                                                                    <span class="badge <?= ($recTx['match_status'] ?? '') === 'underpaid' ? 'badge-warning' : 'badge-info' ?>">
                                                                        SePay +<?= $e($money($recTx['transfer_amount'])) ?>
                                                                    </span>
                                                                    <span class="admin-muted"> · <?= $e($recTx['gateway']) ?></span>
                                                                </div>
                                                            <?php endif; ?>
                                                            <?php if ($latestProof):
                                                                $lpSt = (string)($latestProof['status'] ?? 'pending_review');
                                                                $lpBadge = $lpSt === 'approved' ? ['Đã duyệt', 'badge-success'] : ($lpSt === 'rejected' ? ['Từ chối', 'badge-danger'] : ['Chờ duyệt', 'badge-warning']);
                                                            ?>
                                                                <div style="display:flex;align-items:center;gap:8px">
                                                                    <a href="<?= $e($latestProof['file_path']) ?>" target="_blank" rel="noopener" title="Xem ảnh bill đầy đủ">
                                                                        <img src="<?= $e($latestProof['file_path']) ?>" alt="Bill <?= $e($rec['id']) ?>" style="width:42px;height:48px;object-fit:cover;border-radius:4px;border:1px solid var(--border-color)">
                                                                    </a>
                                                                    <div style="font-size:.74rem">
                                                                        <span class="badge <?= $lpBadge[1] ?>"><?= $e($lpBadge[0]) ?> (<?= $e(count($recProofs)) ?>)</span>
                                                                        <?php if (!empty($latestProof['note'])): ?>
                                                                            <div class="admin-muted" style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= $e($latestProof['note']) ?>"><?= $e($latestProof['note']) ?></div>
                                                                        <?php endif; ?>
                                                                        <?php if (!empty($latestProof['admin_note'])): ?>
                                                                            <div style="color:<?= $lpSt === 'rejected' ? 'var(--status-danger-text)' : 'var(--status-success-text)' ?>">Admin: <?= $e($latestProof['admin_note']) ?></div>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                </div>
                                                            <?php elseif (!$recTx): ?>
                                                                <span class="admin-muted" style="font-size:.76rem">Chưa có bill / GD SePay</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td style="text-align:right">
                                                        <div style="display:grid;gap:6px;justify-items:end">
                                                            <?php if ($canAdminReviewPay): ?>
                                                                <div class="admin-actions" style="justify-content:flex-end">
                                                                    <form method="post" onsubmit="return confirm('Duyệt xác nhận ĐÃ THANH TOÁN <?= $e($money($rec['total'])) ?> cho đơn #<?= $e($rec['id']) ?>?')">
                                                                        <?= $formAction('admin_approve_qr_payment') ?>
                                                                        <input type="hidden" name="order_code" value="<?= $e($rec['id']) ?>">
                                                                        <input type="hidden" name="return_tab" value="payments">
                                                                        <input type="hidden" name="return_pay_status" value="<?= $e($curPayStatus) ?>">
                                                                        <button class="btn-success-sm" type="submit">Duyệt thanh toán</button>
                                                                    </form>
                                                                    <a class="btn-secondary btn-xs" href="admin.php?tab=orders&amp;order=<?= rawurlencode($rec['id']) ?>">Chi tiết</a>
                                                                </div>
                                                                <details style="text-align:right">
                                                                    <summary style="cursor:pointer;font-size:.75rem;color:var(--status-danger-text);font-weight:600">Từ chối bill</summary>
                                                                    <form method="post" style="display:flex;gap:6px;margin-top:6px;align-items:center">
                                                                        <?= $formAction('admin_reject_qr_payment') ?>
                                                                        <input type="hidden" name="order_code" value="<?= $e($rec['id']) ?>">
                                                                        <input type="hidden" name="return_tab" value="payments">
                                                                        <input type="hidden" name="return_pay_status" value="<?= $e($curPayStatus) ?>">
                                                                        <input name="reason" required minlength="3" placeholder="Lý do từ chối..." style="font-size:.75rem;padding:4px 8px;width:165px">
                                                                        <button class="btn-danger-sm" type="submit" style="padding:4px 8px;font-size:.75rem">Gửi</button>
                                                                    </form>
                                                                </details>
                                                            <?php else: ?>
                                                                <div class="admin-actions" style="justify-content:flex-end">
                                                                    <?php if (($recStage['code'] ?? '') === 'cod_pending' && ($rec['order_status'] ?? '') !== 'cancelled'): ?>
                                                                        <form method="post" onsubmit="return confirm('Xác nhận đã thu đủ tiền COD <?= $e($money($rec['total'])) ?> cho đơn #<?= $e($rec['id']) ?>?')">
                                                                            <?= $formAction('admin_cod_confirm_collected') ?>
                                                                            <input type="hidden" name="order_code" value="<?= $e($rec['id']) ?>">
                                                                            <input type="hidden" name="return_tab" value="payments">
                                                                            <button class="btn-success-sm" type="submit">Xác nhận thu COD</button>
                                                                        </form>
                                                                    <?php endif; ?>
                                                                    <a class="btn-secondary btn-xs" href="admin.php?tab=orders&amp;order=<?= rawurlencode($rec['id']) ?>">
                                                                        <?= $icon('eye', 14) ?>
                                                                        <span>Chi tiết</span>
                                                                    </a>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>

                <?php elseif ($tab === 'cod'):
                    $codCounts = $codSummary['counts'] ?? [];
                    $codAmounts = $codSummary['amounts'] ?? [];
                    $curCodStatus = (string)($codFilters['status'] ?? 'all');
                    $codStatusesMeta = OrderWorkflow::codStatuses();
                ?>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <span class="stat-label">Đơn COD chưa giao / chờ xuất</span>
                            <span class="stat-value"><?= $e($codCounts['uncollected'] ?? 0) ?></span>
                            <span class="stat-meta">Giá trị thu hộ: <?= $money($codAmounts['uncollected_total'] ?? 0) ?></span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-label">Shipper đang thu hộ</span>
                            <span class="stat-value" style="color:var(--status-warning-text)"><?= $e($codCounts['collecting'] ?? 0) ?></span>
                            <span class="stat-meta">Cần đối soát: <?= $money($codAmounts['collecting_total'] ?? 0) ?></span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-label">Đã thu tiền COD</span>
                            <span class="stat-value" style="color:var(--status-success-text)"><?= $e($codCounts['collected'] ?? 0) ?></span>
                            <span class="stat-meta">Tổng đã thu: <?= $money($codAmounts['collected_total'] ?? 0) ?></span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-label">Trạng thái dịch vụ Ship COD</span>
                            <span class="stat-value" style="font-size:1.1rem">
                                <span class="badge <?= !empty($settings['codEnabled']) ? 'badge-success' : 'badge-danger' ?>">
                                    <?= !empty($settings['codEnabled']) ? 'ĐANG BẬT' : 'ĐANG TẮT' ?>
                                </span>
                            </span>
                            <span class="stat-meta">
                                Phí COD: <?= (float)($settings['codFee'] ?? 0) > 0 ? $money($settings['codFee']) : 'Miễn phí' ?>
                                · <?= !empty($settings['codAllowInspection']) ? 'Cho đồng kiểm' : 'Không đồng kiểm' ?>
                            </span>
                        </div>
                    </div>

                    <details class="panel-disclosure" <?= empty($settings['codEnabled']) ? 'open' : '' ?>>
                        <summary>
                            <span>Cấu hình Ship COD &amp; Phí vận chuyển (đồng bộ SQL &amp; Checkout)</span>
                            <span class="admin-muted" style="font-size:.82rem">
                                Tiêu chuẩn: <?= $money($settings['defaultShippingFee'] ?? 30000) ?> · Hỏa tốc: <?= $money($settings['expressShippingFee'] ?? 50000) ?> · Phí COD: <?= (float)($settings['codFee'] ?? 0) > 0 ? $money($settings['codFee']) : '0 ₫' ?>
                            </span>
                        </summary>
                        <div class="panel-disclosure-body">
                            <form method="post" class="admin-stack">
                                <?= $formAction('cod_settings_save') ?>
                                <div class="form-row-2">
                                    <label class="admin-field" style="display:flex;align-items:center;gap:10px;padding:10px 14px;border:1px solid var(--border-color);border-radius:var(--radius-md);background:var(--bg-subtle);cursor:pointer">
                                        <input type="checkbox" name="codEnabled" value="1" <?= !empty($settings['codEnabled']) ? 'checked' : '' ?> style="width:18px;height:18px;min-height:unset">
                                        <span><strong>Bật thanh toán Ship COD</strong> ngoài trang Checkout</span>
                                    </label>
                                    <label class="admin-field" style="display:flex;align-items:center;gap:10px;padding:10px 14px;border:1px solid var(--border-color);border-radius:var(--radius-md);background:var(--bg-subtle);cursor:pointer">
                                        <input type="checkbox" name="codAllowInspection" value="1" <?= !empty($settings['codAllowInspection']) ? 'checked' : '' ?> style="width:18px;height:18px;min-height:unset">
                                        <span><strong>Cho phép đồng kiểm hàng</strong> trước khi trả tiền shipper</span>
                                    </label>
                                </div>
                                <div class="form-row-2">
                                    <label class="admin-field">
                                        <span>Phí thu hộ COD mặc định (₫) — 0 để miễn phí</span>
                                        <input type="number" min="0" step="1000" name="codFee" value="<?= $e($settings['codFee'] ?? 0) ?>">
                                    </label>
                                    <label class="admin-field">
                                        <span>Miễn phí thu hộ COD cho đơn từ (₫) — 0 nếu không áp dụng</span>
                                        <input type="number" min="0" step="10000" name="codFreeThreshold" value="<?= $e($settings['codFreeThreshold'] ?? 0) ?>">
                                    </label>
                                </div>
                                <div class="form-row-2">
                                    <label class="admin-field">
                                        <span>Hạn mức đơn COD tối đa (₫) — 0 = không giới hạn</span>
                                        <input type="number" min="0" step="50000" name="codMaxAmount" value="<?= $e($settings['codMaxAmount'] ?? 0) ?>">
                                    </label>
                                    <label class="admin-field">
                                        <span>Ngưỡng miễn phí Ship Tiêu chuẩn (₫)</span>
                                        <input type="number" min="0" step="10000" name="freeShippingThreshold" value="<?= $e($settings['freeShippingThreshold'] ?? 500000) ?>">
                                    </label>
                                </div>
                                <div class="form-row-2">
                                    <label class="admin-field">
                                        <span>Phí Ship Tiêu chuẩn (2–3 ngày) (₫)</span>
                                        <input type="number" min="0" step="1000" name="defaultShippingFee" value="<?= $e($settings['defaultShippingFee'] ?? 30000) ?>">
                                    </label>
                                    <label class="admin-field">
                                        <span>Phí Ship Hỏa tốc Express (₫)</span>
                                        <input type="number" min="0" step="1000" name="expressShippingFee" value="<?= $e($settings['expressShippingFee'] ?? 50000) ?>">
                                    </label>
                                </div>
                                <div>
                                    <button class="btn-primary" type="submit"><?= $icon('check', 16) ?> Lưu cấu hình Ship COD</button>
                                </div>
                            </form>
                        </div>
                    </details>

                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Quản lý vận đơn &amp; Đối soát Ship COD (<?= $e(count($codRecords)) ?>)</h2>
                                <p class="card-subtitle">Theo dõi mã vận đơn, đơn vị giao hàng và xác nhận tiền thu hộ từ shipper — đồng bộ trực tiếp với bảng đơn hàng &amp; SQL</p>
                            </div>
                            <div class="admin-actions">
                                <?php foreach (['all' => 'Tất cả', 'uncollected' => 'Chờ xuất kho', 'collecting' => 'Đang thu hộ', 'collected' => 'Đã thu tiền', 'failed' => 'Thu thất bại', 'cancelled' => 'Đã hủy'] as $stKey => $stLabel):
                                    $cnt = $codCounts[$stKey] ?? 0;
                                    $isCur = $curCodStatus === $stKey;
                                ?>
                                    <a class="btn-xs <?= $isCur ? 'btn-primary' : 'btn-secondary' ?>" href="admin.php?tab=cod&amp;cod_status=<?= $e($stKey) ?><?= $codFilters['search'] !== '' ? '&amp;cod_search=' . rawurlencode($codFilters['search']) : '' ?>">
                                        <?= $e($stLabel) ?> (<?= $e($cnt) ?>)
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="card-body">
                            <form method="get" class="admin-filters admin-filters--simple" style="margin-bottom:16px">
                                <input type="hidden" name="tab" value="cod">
                                <label class="admin-field">
                                    <span>Tìm mã đơn, tên khách, SĐT, đơn vị vận chuyển hoặc mã vận đơn</span>
                                    <input type="search" name="cod_search" value="<?= $e($codFilters['search']) ?>" placeholder="VD: VS2026..., GHN, GHTK, 09...">
                                </label>
                                <label class="admin-field">
                                    <span>Trạng thái COD</span>
                                    <select name="cod_status">
                                        <option value="all" <?= $curCodStatus === 'all' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                                        <?php foreach ($codStatusesMeta as $stKey => $stMeta): ?>
                                            <option value="<?= $e($stKey) ?>" <?= $curCodStatus === $stKey ? 'selected' : '' ?>><?= $e($stMeta['label']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <div class="admin-filter-actions">
                                    <button class="btn-secondary" type="submit"><?= $icon('search', 16) ?> Lọc</button>
                                    <?php if ($hasCodFilters): ?>
                                        <a class="btn-secondary" href="admin.php?tab=cod">Đặt lại</a>
                                    <?php endif; ?>
                                </div>
                            </form>

                            <?php if (!$codRecords): ?>
                                <div class="empty-state">Chưa có đơn hàng Ship COD nào khớp điều kiện lọc.</div>
                            <?php else: ?>
                                <div class="admin-table-wrap">
                                    <table class="vast-table">
                                        <thead>
                                            <tr>
                                                <th>Đơn hàng</th>
                                                <th>Khách hàng &amp; Giao đến</th>
                                                <th>Tiền thu hộ &amp; Phí COD</th>
                                                <th>Đơn vị VC &amp; Vận đơn</th>
                                                <th>Trạng thái COD</th>
                                                <th style="text-align:right">Thao tác đối soát</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($codRecords as $cRow):
                                                $cCodStatus = (string)($cRow['resolved_cod_status'] ?? 'uncollected');
                                                $cCodMeta = OrderWorkflow::codStatusMeta($cCodStatus);
                                                $cOrdMeta = $statusMeta[$cRow['order_status']] ?? ['label' => $cRow['order_status'], 'badge' => 'badge-neutral'];
                                                $canActionCod = $cCodStatus !== 'collected' && $cCodStatus !== 'cancelled' && ($cRow['order_status'] ?? '') !== 'cancelled';
                                            ?>
                                                <tr>
                                                    <td>
                                                        <a class="mono-id" href="admin.php?tab=orders&amp;order=<?= rawurlencode($cRow['id']) ?>" style="font-weight:700"><?= $e($cRow['id']) ?></a>
                                                        <div style="margin-top:4px"><span class="badge <?= $e($cOrdMeta['badge']) ?>"><?= $e($cOrdMeta['label']) ?></span></div>
                                                        <div class="admin-muted" style="font-size:.74rem;margin-top:3px"><?= $e($formatDateTime($cRow['created_at'])) ?></div>
                                                    </td>
                                                    <td style="min-width:190px">
                                                        <div class="product-meta-title"><?= $e($cRow['customer_name']) ?></div>
                                                        <div class="admin-muted" style="font-size:.76rem"><?= $e($cRow['customer_phone'] ?: '—') ?></div>
                                                        <div class="admin-muted" style="font-size:.74rem;max-width:240px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="<?= $e($cRow['shipping_address']) ?>"><?= $e($cRow['shipping_address']) ?></div>
                                                    </td>
                                                    <td>
                                                        <strong class="price-display"><?= $money($cRow['total']) ?></strong>
                                                        <div style="font-size:.76rem;color:var(--text-secondary);margin-top:3px">
                                                            Phí COD: <?= (float)($cRow['cod_fee'] ?? 0) > 0 ? $money($cRow['cod_fee']) : 'Miễn phí' ?>
                                                            · <?= ($cRow['shipping_method'] ?? 'standard') === 'express' ? 'Hỏa tốc' : 'Tiêu chuẩn' ?>
                                                        </div>
                                                        <?php if ((float)($cRow['cod_collected_amount'] ?? 0) > 0): ?>
                                                            <div style="font-size:.75rem;color:var(--status-success-text);margin-top:2px">Đã thu: <?= $money($cRow['cod_collected_amount']) ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td style="min-width:185px">
                                                        <?php if (!empty($cRow['cod_carrier']) || !empty($cRow['cod_tracking_code'])): ?>
                                                            <div style="font-size:.8rem;font-weight:600"><?= $e($cRow['cod_carrier'] ?: 'Chưa rõ HVC') ?></div>
                                                            <div style="font-size:.76rem;margin-top:2px">Mã: <span class="mono-id"><?= $e($cRow['cod_tracking_code'] ?: '—') ?></span></div>
                                                        <?php else: ?>
                                                            <span class="admin-muted" style="font-size:.76rem">Chưa gán vận đơn</span>
                                                        <?php endif; ?>
                                                        <?php if (!empty($cRow['cod_note'])): ?>
                                                            <div class="admin-muted" style="font-size:.74rem;margin-top:3px" title="<?= $e($cRow['cod_note']) ?>"><?= $e($cRow['cod_note']) ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge <?= $e($cCodMeta['badge']) ?>"><?= $e($cCodMeta['label']) ?></span>
                                                        <?php if (!empty($cRow['cod_collected_at'])): ?>
                                                            <div class="admin-muted" style="font-size:.72rem;margin-top:4px"><?= $e($formatDateTime($cRow['cod_collected_at'])) ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td style="text-align:right">
                                                        <div style="display:grid;gap:6px;justify-items:end">
                                                            <div class="admin-actions" style="justify-content:flex-end">
                                                                <?php if ($canActionCod): ?>
                                                                    <form method="post" onsubmit="return confirm('Xác nhận đã thu đủ tiền COD <?= $e($money($cRow['total'])) ?> từ shipper cho đơn #<?= $e($cRow['id']) ?>?')">
                                                                        <?= $formAction('admin_cod_confirm_collected') ?>
                                                                        <input type="hidden" name="order_code" value="<?= $e($cRow['id']) ?>">
                                                                        <input type="hidden" name="return_tab" value="cod">
                                                                        <input type="hidden" name="return_cod_status" value="<?= $e($curCodStatus) ?>">
                                                                        <button class="btn-success-sm" type="submit">Đã thu tiền COD</button>
                                                                    </form>
                                                                <?php endif; ?>
                                                                <a class="btn-secondary btn-xs" href="admin.php?tab=orders&amp;order=<?= rawurlencode($cRow['id']) ?>">Chi tiết</a>
                                                            </div>
                                                            <?php if ($canActionCod): ?>
                                                                <details style="text-align:right">
                                                                    <summary style="cursor:pointer;font-size:.75rem;color:var(--text-secondary);font-weight:600">Cập nhật vận đơn / Thất bại</summary>
                                                                    <form method="post" style="display:grid;gap:6px;margin-top:8px;min-width:220px;text-align:left">
                                                                        <?= $formAction('admin_cod_update_dispatch') ?>
                                                                        <input type="hidden" name="order_code" value="<?= $e($cRow['id']) ?>">
                                                                        <input type="hidden" name="return_tab" value="cod">
                                                                        <input type="hidden" name="return_cod_status" value="<?= $e($curCodStatus) ?>">
                                                                        <input name="cod_carrier" value="<?= $e($cRow['cod_carrier'] ?? '') ?>" placeholder="Đơn vị VC (GHN, GHTK, Viettel...)" style="font-size:.75rem;padding:5px 8px">
                                                                        <input name="cod_tracking_code" value="<?= $e($cRow['cod_tracking_code'] ?? '') ?>" placeholder="Mã vận đơn..." style="font-size:.75rem;padding:5px 8px">
                                                                        <input name="cod_note" value="<?= $e($cRow['cod_note'] ?? '') ?>" placeholder="Ghi chú shipper / đồng kiểm..." style="font-size:.75rem;padding:5px 8px">
                                                                        <button class="btn-primary btn-xs" type="submit">Lưu vận đơn</button>
                                                                    </form>
                                                                    <form method="post" style="display:flex;gap:6px;margin-top:6px;align-items:center" onsubmit="return confirm('Đánh dấu thu hộ COD thất bại cho đơn #<?= $e($cRow['id']) ?>?')">
                                                                        <?= $formAction('admin_cod_mark_failed') ?>
                                                                        <input type="hidden" name="order_code" value="<?= $e($cRow['id']) ?>">
                                                                        <input type="hidden" name="return_tab" value="cod">
                                                                        <input type="hidden" name="return_cod_status" value="<?= $e($curCodStatus) ?>">
                                                                        <input name="reason" required minlength="3" placeholder="Lý do giao/thu thất bại..." style="font-size:.74rem;padding:4px 8px;flex:1">
                                                                        <button class="btn-danger-sm" type="submit" style="padding:4px 8px;font-size:.74rem">Thất bại</button>
                                                                    </form>
                                                                </details>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>

                <?php elseif ($tab === 'collections'): ?>
                    <details class="panel-disclosure">
                        <summary>
                            <span class="panel-disclosure-left">
                                <span class="panel-disclosure-mark"><?= $icon('plus', 18) ?></span>
                                <span class="panel-disclosure-copy">
                                    <strong>Tạo bộ sưu tập mới</strong>
                                    <small>Thêm chiến dịch hoặc lookbook mới cho VAST STUDIO</small>
                                </span>
                            </span>
                            <span class="panel-disclosure-right">
                                <span class="panel-disclosure-chevron" aria-hidden="true"></span>
                            </span>
                        </summary>
                        <div class="panel-disclosure-body">
                            <form method="post">
                                <?= $formAction('collection_save') ?>
                                <div class="form-grid-2">
                                    <label class="admin-field">
                                        <span>Tên bộ sưu tập *</span>
                                        <input name="name" required placeholder="VD: Summer Streetwear Drop 2026">
                                    </label>
                                    <label class="admin-field">
                                        <span>URL ảnh banner</span>
                                        <input type="url" name="banner" placeholder="https://images.unsplash.com/...">
                                    </label>
                                    <label class="admin-field form-span-full">
                                        <span>Mô tả bộ sưu tập</span>
                                        <textarea name="description" rows="3" placeholder="Ý tưởng thiết kế, chất liệu chủ đạo..."></textarea>
                                    </label>
                                </div>
                                <div class="editor-footer" style="margin-top:16px">
                                    <span class="editor-footer-hint">Bộ sưu tập mới sẽ ở trạng thái đang hoạt động.</span>
                                    <button class="btn-primary" type="submit">
                                        <?= $icon('check', 16) ?>
                                        <span>Tạo bộ sưu tập</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </details>

                    <?php if (!$collections): ?>
                        <section class="card">
                            <div class="empty-state">
                                <?= $icon('collections', 30) ?>
                                <p>Chưa có bộ sưu tập nào.</p>
                            </div>
                        </section>
                    <?php else: ?>
                        <section class="collections-grid">
                            <?php foreach ($collections as $collection): ?>
                                <article class="collection-card">
                                    <?php if (!empty($collection['banner'])): ?>
                                        <img class="collection-banner" src="<?= $e($collection['banner']) ?>" alt="<?= $e($collection['name']) ?>">
                                    <?php else: ?>
                                        <div class="collection-banner-placeholder">
                                            <span>VAST STUDIO COLLECTION</span>
                                            <strong><?= $e($collection['name']) ?></strong>
                                        </div>
                                    <?php endif; ?>
                                    <div class="collection-body">
                                        <div>
                                            <h2 class="collection-name"><?= $e($collection['name']) ?></h2>
                                            <p class="collection-desc"><?= $e($collection['description'] ?: 'Bộ sưu tập thời trang thiết kế bởi VAST STUDIO.') ?></p>
                                        </div>
                                        <div class="collection-meta">
                                            <span><strong><?= $e($collection['products_count']) ?></strong> sản phẩm</span>
                                            <span class="badge <?= ($collection['status'] ?? 'active') === 'active' ? 'badge-success' : 'badge-neutral' ?>">
                                                <?= ($collection['status'] ?? 'active') === 'active' ? 'Đang mở bán' : $e($collection['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </section>
                    <?php endif; ?>

                <?php elseif ($tab === 'customers'): ?>
                    <section class="card">
                        <div class="card-body">
                            <form method="get" class="admin-filters admin-filters--simple">
                                <input type="hidden" name="tab" value="customers">
                                <label class="admin-field">
                                    <span>Tìm kiếm khách hàng</span>
                                    <input name="customer_search" value="<?= $e($customerFilters['search']) ?>" placeholder="Tên, email hoặc số điện thoại...">
                                </label>
                                <label class="admin-field">
                                    <span>Hạng thành viên</span>
                                    <select name="tier">
                                        <option value="all">Tất cả hạng</option>
                                        <?php foreach (['VIP Black Card', 'Gold Member', 'Silver Member', 'Standard'] as $tier): ?>
                                            <option value="<?= $e($tier) ?>" <?= $customerFilters['tier'] === $tier ? 'selected' : '' ?>><?= $e($tier) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <div class="admin-filter-actions">
                                    <button class="btn-primary" type="submit">
                                        <?= $icon('search', 15) ?>
                                        <span>Lọc</span>
                                    </button>
                                    <?php if ($hasCustomerFilters): ?>
                                        <a class="btn-secondary" href="admin.php?tab=customers">Đặt lại</a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </section>

                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Danh sách khách hàng</h2>
                                <p class="card-subtitle">Hiển thị <?= $e(count($customers)) ?> khách hàng</p>
                            </div>
                        </div>
                        <?php if (!$customers): ?>
                            <div class="empty-state">
                                <?= $icon('customers', 30) ?>
                                <p>Không tìm thấy khách hàng nào.</p>
                                <?php if ($hasCustomerFilters): ?>
                                    <a class="btn-secondary btn-sm" href="admin.php?tab=customers">Đặt lại bộ lọc</a>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="vast-table">
                                    <thead>
                                        <tr>
                                            <th>Mã KH</th>
                                            <th>Khách hàng</th>
                                            <th>Liên hệ</th>
                                            <th>Khu vực</th>
                                            <th>Hạng thành viên</th>
                                            <th>Số đơn</th>
                                            <th>Tổng chi tiêu</th>
                                            <th>Mua gần nhất</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($customers as $customer): ?>
                                            <tr>
                                                <td><span class="mono-id"><?= $e($customer['id']) ?></span></td>
                                                <td><div class="product-meta-title"><?= $e($customer['name']) ?></div></td>
                                                <td>
                                                    <div style="color:var(--text-primary);font-size:.82rem"><?= $e($customer['phone'] ?: '—') ?></div>
                                                    <div style="color:var(--text-muted);font-size:.75rem"><?= $e($customer['email'] ?: '—') ?></div>
                                                </td>
                                                <td><?= $e($customer['city'] ?: '—') ?></td>
                                                <td><span class="badge <?= $tierBadgeClass($customer['tier']) ?>"><?= $e($customer['tier']) ?></span></td>
                                                <td><strong><?= $e($customer['orders_count']) ?></strong></td>
                                                <td><span class="price-display"><?= $money($customer['total_spent']) ?></span></td>
                                                <td><span class="admin-muted" style="font-size:.78rem"><?= $e($formatDateTime($customer['last_order'] ?: '')) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>

                <?php elseif ($tab === 'coupons'):
                    $ec = $editCoupon ?? null;
                    $ecCat = (string)($ec['voucher_category'] ?? 'discount');
                    $ecType = (string)($ec['type'] ?? 'fixed');
                    $ecShipMode = (!empty($ec['shipping_discount']) && (float)$ec['shipping_discount'] > 0) ? 'capped' : 'all';
                ?>
                    <details class="panel-disclosure" <?= $ec ? 'open' : '' ?>>
                        <summary>
                            <span class="panel-disclosure-left">
                                <span class="panel-disclosure-mark"><?= $icon($ec ? 'edit' : 'plus', 18) ?></span>
                                <span class="panel-disclosure-copy">
                                    <strong><?= $ec ? 'Chỉnh sửa voucher: ' . $e($ec['code']) : 'Tạo mã khuyến mãi / Free Ship mới' ?></strong>
                                    <small>Hỗ trợ Giảm giá đơn hàng, Miễn phí vận chuyển (Free Ship) hoặc kết hợp cả hai</small>
                                </span>
                            </span>
                            <span class="panel-disclosure-right">
                                <span class="panel-disclosure-chevron" aria-hidden="true"></span>
                            </span>
                        </summary>
                        <div class="panel-disclosure-body">
                            <form method="post" id="admin-coupon-form">
                                <?= $formAction('coupon_save') ?>
                                <input type="hidden" name="id" value="<?= $e($ec['id'] ?? '') ?>">
                                <div class="form-grid-3">
                                    <label class="admin-field">
                                        <span>Mã voucher *</span>
                                        <input name="code" required value="<?= $e($ec['code'] ?? '') ?>" placeholder="VD: VAST50FREESHIP">
                                    </label>
                                    <label class="admin-field" style="grid-column:span 2">
                                        <span>Mô tả ưu đãi *</span>
                                        <input name="description" required value="<?= $e($ec['description'] ?? '') ?>" placeholder="VD: Giảm 50.000₫ + Miễn phí vận chuyển cho đơn từ 500.000₫">
                                    </label>

                                    <label class="admin-field">
                                        <span>Loại voucher *</span>
                                        <select name="voucher_category" id="cp-category" onchange="syncCouponFormFields()">
                                            <option value="discount" <?= $ecCat === 'discount' ? 'selected' : '' ?>>Giảm giá đơn hàng</option>
                                            <option value="freeship" <?= $ecCat === 'freeship' ? 'selected' : '' ?>>Miễn phí vận chuyển (Free Ship)</option>
                                            <option value="combined" <?= $ecCat === 'combined' ? 'selected' : '' ?>>Giảm giá + Free Ship</option>
                                        </select>
                                    </label>

                                    <label class="admin-field">
                                        <span>Trạng thái hoạt động</span>
                                        <select name="status">
                                            <option value="active" <?= ($ec['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                                            <option value="inactive" <?= ($ec['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Tạm tắt</option>
                                        </select>
                                    </label>

                                    <label class="admin-field">
                                        <span>Đơn hàng tối thiểu (₫) *</span>
                                        <input type="number" min="0" step="1000" name="min_order" required value="<?= $e(isset($ec['min_order']) ? (int)$ec['min_order'] : 0) ?>" placeholder="500000">
                                    </label>
                                </div>

                                <div class="form-grid-3" id="cp-discount-fields" style="margin-top:14px;">
                                    <label class="admin-field">
                                        <span>Kiểu giảm giá đơn</span>
                                        <select name="type" id="cp-type" onchange="syncCouponFormFields()">
                                            <option value="fixed" <?= $ecType === 'fixed' ? 'selected' : '' ?>>Số tiền cố định (₫)</option>
                                            <option value="percent" <?= $ecType === 'percent' ? 'selected' : '' ?>>Phần trăm (%)</option>
                                        </select>
                                    </label>
                                    <label class="admin-field">
                                        <span id="cp-value-label">Giá trị giảm *</span>
                                        <input type="number" min="0" step="1" name="value" id="cp-value" value="<?= $e(isset($ec['value']) && (float)$ec['value'] > 0 ? rtrim(rtrim((string)$ec['value'], '0'), '.') : '') ?>" placeholder="50000">
                                    </label>
                                    <label class="admin-field" id="cp-max-discount-wrap">
                                        <span id="cp-max-discount-label">Mức giảm tối đa (₫)</span>
                                        <input type="number" min="0" step="1000" name="max_discount" id="cp-max-discount" value="<?= $e(!empty($ec['max_discount']) ? (int)$ec['max_discount'] : '') ?>" placeholder="VD: 100000">
                                    </label>
                                </div>

                                <div class="form-grid-3" id="cp-freeship-fields" style="margin-top:14px;">
                                    <label class="admin-field">
                                        <span>Phạm vi Free Ship</span>
                                        <select name="free_ship_mode" id="cp-ship-mode" onchange="syncCouponFormFields()">
                                            <option value="all" <?= $ecShipMode === 'all' ? 'selected' : '' ?>>Miễn phí toàn bộ phí vận chuyển</option>
                                            <option value="capped" <?= $ecShipMode === 'capped' ? 'selected' : '' ?>>Giới hạn số tiền ship được giảm (₫)</option>
                                        </select>
                                    </label>
                                    <label class="admin-field" id="cp-ship-cap-wrap" style="grid-column:span 2">
                                        <span>Giá trị giảm phí vận chuyển tối đa (₫) *</span>
                                        <input type="number" min="1000" step="1000" name="shipping_discount" id="cp-ship-cap" value="<?= $e(!empty($ec['shipping_discount']) ? (int)$ec['shipping_discount'] : '') ?>" placeholder="VD: 30000">
                                    </label>
                                </div>

                                <div class="form-grid-4" style="margin-top:14px;">
                                    <label class="admin-field">
                                        <span>Giới hạn lượt sử dụng *</span>
                                        <input type="number" min="1" name="usage_limit" required value="<?= $e($ec['usage_limit'] ?? 200) ?>" placeholder="200">
                                    </label>
                                    <label class="admin-field">
                                        <span>Số lần dùng / mỗi khách *</span>
                                        <input type="number" min="0" name="per_user_limit" required value="<?= $e($ec['per_user_limit'] ?? 1) ?>" placeholder="1 (0 = không giới hạn)">
                                    </label>
                                    <label class="admin-field">
                                        <span>Ngày bắt đầu</span>
                                        <input type="date" name="start_date" value="<?= $e($ec['start_date'] ?? date('Y-m-d')) ?>">
                                    </label>
                                    <label class="admin-field">
                                        <span>Ngày hết hạn *</span>
                                        <input type="date" name="expiry_date" required value="<?= $e($ec['expiry_date'] ?? date('Y-m-d', strtotime('+30 days'))) ?>">
                                    </label>
                                </div>

                                <div class="editor-footer" style="margin-top:16px">
                                    <span class="editor-footer-hint" id="cp-form-hint">Giảm theo phần trăm bắt buộc nhập Mức giảm tối đa. Lượt sử dụng chỉ tăng khi đơn hàng thanh toán thành công.</span>
                                    <div style="display:flex;gap:8px;">
                                        <?php if ($ec): ?>
                                            <a href="admin.php?tab=coupons" class="btn-secondary" style="text-decoration:none;">Hủy sửa</a>
                                        <?php endif; ?>
                                        <button class="btn-primary" type="submit">
                                            <?= $icon('check', 16) ?>
                                            <span><?= $ec ? 'Cập nhật voucher' : 'Tạo voucher' ?></span>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </details>

                    <script>
                    function syncCouponFormFields() {
                        const catEl = document.getElementById('cp-category');
                        const typeEl = document.getElementById('cp-type');
                        const shipModeEl = document.getElementById('cp-ship-mode');
                        if (!catEl || !typeEl || !shipModeEl) return;

                        const cat = catEl.value;
                        const needDiscount = (cat === 'discount' || cat === 'combined');
                        const needShip = (cat === 'freeship' || cat === 'combined');
                        const isPercent = typeEl.value === 'percent';
                        const shipCapped = shipModeEl.value === 'capped';

                        const discWrap = document.getElementById('cp-discount-fields');
                        const shipWrap = document.getElementById('cp-freeship-fields');
                        const valEl = document.getElementById('cp-value');
                        const maxWrap = document.getElementById('cp-max-discount-wrap');
                        const maxEl = document.getElementById('cp-max-discount');
                        const shipCapWrap = document.getElementById('cp-ship-cap-wrap');
                        const shipCapEl = document.getElementById('cp-ship-cap');

                        if (discWrap) discWrap.style.display = needDiscount ? 'grid' : 'none';
                        if (shipWrap) shipWrap.style.display = needShip ? 'grid' : 'none';

                        if (valEl) {
                            valEl.required = needDiscount;
                            document.getElementById('cp-value-label').textContent = isPercent ? 'Phần trăm giảm (1–100%) *' : 'Giá trị giảm đơn (₫) *';
                            valEl.placeholder = isPercent ? '15' : '50000';
                            valEl.max = isPercent ? '100' : '';
                        }
                        if (maxWrap && maxEl) {
                            maxWrap.style.display = (needDiscount && isPercent) ? '' : 'none';
                            maxEl.required = needDiscount && isPercent;
                        }
                        if (shipCapWrap && shipCapEl) {
                            shipCapWrap.style.display = (needShip && shipCapped) ? '' : 'none';
                            shipCapEl.required = needShip && shipCapped;
                        }
                    }
                    syncCouponFormFields();
                    </script>

                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Danh sách mã khuyến mãi</h2>
                                <p class="card-subtitle">Tổng cộng <?= $e(count($coupons)) ?> mã ưu đãi (Lượt sử dụng tự động cập nhật sau khi đơn thanh toán thành công)</p>
                            </div>
                        </div>
                        <?php if (!$coupons): ?>
                            <div class="empty-state">
                                <?= $icon('coupons', 30) ?>
                                <p>Chưa có mã khuyến mãi nào.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="vast-table">
                                    <thead>
                                        <tr>
                                            <th>Mã / Loại</th>
                                            <th>Mô tả ưu đãi</th>
                                            <th>Chi tiết ưu đãi</th>
                                            <th>Đơn tối thiểu</th>
                                            <th>Lượt sử dụng</th>
                                            <th>Hiệu lực &amp; Trạng thái</th>
                                            <th style="text-align:right">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($coupons as $coupon):
                                            $used = (int)($coupon['used_count'] ?? 0);
                                            $limit = (int)($coupon['usage_limit'] ?? 0);
                                            $perUser = (int)($coupon['per_user_limit'] ?? 1);
                                            $usagePct = $limit > 0 ? min(100, (int)round($used / $limit * 100)) : 0;
                                            $today = date('Y-m-d');
                                            $isExpired = !empty($coupon['expiry_date']) && $coupon['expiry_date'] < $today;
                                            $notStarted = !empty($coupon['start_date']) && $coupon['start_date'] > $today;
                                            $isActive = ($coupon['status'] ?? 'active') === 'active';
                                            $cat = (string)($coupon['voucher_category'] ?? 'discount');
                                            $catMeta = match ($cat) {
                                                'freeship' => ['Free Ship', 'badge-info'],
                                                'combined' => ['Giảm giá + Free Ship', 'badge-purple'],
                                                default => ['Giảm giá đơn', 'badge-warning'],
                                            };
                                        ?>
                                            <tr>
                                                <td>
                                                    <div style="display:grid;gap:5px;justify-items:start;">
                                                        <span class="coupon-code-chip"><?= $e($coupon['code']) ?></span>
                                                        <span class="badge <?= $catMeta[1] ?>" style="font-size:.7rem;"><?= $e($catMeta[0]) ?></span>
                                                    </div>
                                                </td>
                                                <td style="color:var(--text-primary);max-width:250px"><?= $e($coupon['description']) ?></td>
                                                <td>
                                                    <div style="display:grid;gap:4px;">
                                                        <?php if ($cat !== 'freeship'): ?>
                                                            <span class="badge badge-success" style="font-size:.75rem;justify-self:start;">
                                                                Giảm <?= $coupon['type'] === 'percent' ? $e(rtrim(rtrim((string)$coupon['value'], '0'), '.')) . '%' : $money($coupon['value']) ?>
                                                                <?= !empty($coupon['max_discount']) ? ' (tối đa ' . $money($coupon['max_discount']) . ')' : '' ?>
                                                            </span>
                                                        <?php endif; ?>
                                                        <?php if (in_array($cat, ['freeship', 'combined'], true)): ?>
                                                            <span class="badge badge-info" style="font-size:.75rem;justify-self:start;">
                                                                <?= !empty($coupon['shipping_discount']) && (float)$coupon['shipping_discount'] > 0
                                                                    ? 'Free Ship tối đa ' . $money($coupon['shipping_discount'])
                                                                    : 'Free Ship 100%' ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td><?= $money($coupon['min_order']) ?></td>
                                                <td>
                                                    <div class="usage-meter">
                                                        <span style="font-size:.78rem"><strong><?= $e($used) ?></strong> / <?= $limit > 0 ? $e($limit) : '∞' ?></span>
                                                        <?php if ($limit > 0): ?>
                                                            <div class="usage-meter-track">
                                                                <div class="usage-meter-fill" style="width:<?= $usagePct ?>%"></div>
                                                            </div>
                                                        <?php endif; ?>
                                                        <small class="admin-muted" style="font-size:.7rem;">
                                                            <?= $perUser > 0 ? $e($perUser) . ' lần/khách' : 'Không giới hạn/khách' ?>
                                                        </small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div style="display:grid;gap:4px;justify-items:start;">
                                                        <span class="badge <?= !$isActive ? 'badge-neutral' : ($isExpired ? 'badge-danger' : ($notStarted ? 'badge-warning' : 'badge-success')) ?>">
                                                            <?= !$isActive ? 'Đang tắt' : ($isExpired ? 'Hết hạn' : ($notStarted ? 'Chưa bắt đầu' : 'Đang hoạt động')) ?>
                                                        </span>
                                                        <small class="admin-muted" style="font-size:.72rem;">
                                                            <?= !empty($coupon['start_date']) ? $e($formatDateOnly($coupon['start_date'])) . ' → ' : '' ?><?= $e($formatDateOnly($coupon['expiry_date'] ?: '')) ?>
                                                        </small>
                                                    </div>
                                                </td>
                                                <td style="text-align:right">
                                                    <div class="actions-cell" style="justify-content:flex-end">
                                                        <a class="btn-icon-sm" href="admin.php?tab=coupons&amp;edit_coupon=<?= $e(urlencode((string)$coupon['id'])) ?>" title="Chỉnh sửa voucher">
                                                            <?= $icon('edit', 15) ?>
                                                        </a>
                                                        <form method="post" class="admin-inline">
                                                            <?= $formAction('coupon_toggle_status') ?>
                                                            <input type="hidden" name="id" value="<?= $e($coupon['id']) ?>">
                                                            <button class="btn-secondary btn-xs" type="submit" title="<?= $isActive ? 'Tạm tắt voucher' : 'Bật lại voucher' ?>">
                                                                <?= $isActive ? 'Tắt' : 'Bật' ?>
                                                            </button>
                                                        </form>
                                                        <details class="delete-confirm">
                                                            <summary class="btn-icon-sm delete-btn" title="Xóa mã khuyến mãi">
                                                                <span class="delete-confirm-label-closed" style="display:inline-flex"><?= $icon('trash', 15) ?></span>
                                                                <span class="delete-confirm-label-open">Hủy</span>
                                                            </summary>
                                                            <form method="post" class="admin-inline">
                                                                <?= $formAction('coupon_delete') ?>
                                                                <input type="hidden" name="id" value="<?= $e($coupon['id']) ?>">
                                                                <button class="btn-danger btn-xs" type="submit">Xác nhận xóa</button>
                                                            </form>
                                                        </details>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>

                <?php elseif ($tab === 'settings'): ?>
                    <form method="post">
                        <?= $formAction('settings_save') ?>
                        <div class="settings-grid">
                            <section class="card">
                                <div class="card-header">
                                    <div>
                                        <h2 class="card-title">Thông tin thương hiệu &amp; Showroom</h2>
                                        <p class="card-subtitle">Thông tin liên hệ và địa chỉ hiển thị cho khách hàng</p>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label class="admin-field">
                                            <span>Tên cửa hàng *</span>
                                            <input name="storeName" required value="<?= $e($settings['storeName'] ?? 'VAST STUDIO') ?>">
                                        </label>
                                    </div>
                                    <div class="form-group">
                                        <label class="admin-field">
                                            <span>Slogan thương hiệu</span>
                                            <input name="tagline" value="<?= $e($settings['tagline'] ?? '') ?>">
                                        </label>
                                    </div>
                                    <div class="form-row-2 form-group">
                                        <label class="admin-field">
                                            <span>Hotline CSKH</span>
                                            <input name="hotline" value="<?= $e($settings['hotline'] ?? '') ?>">
                                        </label>
                                        <label class="admin-field">
                                            <span>Email hỗ trợ</span>
                                            <input type="email" name="email" value="<?= $e($settings['email'] ?? '') ?>">
                                        </label>
                                    </div>
                                    <div class="form-group">
                                        <label class="admin-field">
                                            <span>Địa chỉ Hà Nội</span>
                                            <input name="addressHanoi" value="<?= $e($settings['addressHanoi'] ?? '') ?>">
                                        </label>
                                    </div>
                                    <div class="form-group" style="margin-bottom:0">
                                        <label class="admin-field">
                                            <span>Địa chỉ TP. Hồ Chí Minh</span>
                                            <input name="addressHcm" value="<?= $e($settings['addressHcm'] ?? '') ?>">
                                        </label>
                                    </div>
                                </div>
                            </section>

                            <section class="card">
                                <div class="card-header">
                                    <div>
                                        <h2 class="card-title">Vận chuyển &amp; Thanh toán Ngân hàng</h2>
                                        <p class="card-subtitle">Cấu hình phí giao hàng và tài khoản nhận chuyển khoản</p>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="form-row-2 form-group">
                                        <label class="admin-field">
                                            <span>Ngưỡng miễn phí vận chuyển (₫)</span>
                                            <input type="number" min="0" name="freeShippingThreshold" value="<?= $e($settings['freeShippingThreshold'] ?? 500000) ?>">
                                        </label>
                                        <label class="admin-field">
                                            <span>Phí giao hàng tiêu chuẩn (₫)</span>
                                            <input type="number" min="0" name="defaultShippingFee" value="<?= $e($settings['defaultShippingFee'] ?? 30000) ?>">
                                        </label>
                                    </div>
                                    <div class="form-row-2 form-group">
                                        <label class="admin-field">
                                            <span>Phí giao hàng hỏa tốc Express (₫)</span>
                                            <input type="number" min="0" name="expressShippingFee" value="<?= $e($settings['expressShippingFee'] ?? 50000) ?>">
                                        </label>
                                        <label class="admin-field">
                                            <span>Phí thu hộ Ship COD (₫)</span>
                                            <input type="number" min="0" name="codFee" value="<?= $e($settings['codFee'] ?? 0) ?>">
                                            <small class="admin-muted">Bật/tắt COD, đồng kiểm &amp; hạn mức COD trong <a href="admin.php?tab=cod" style="text-decoration:underline">mục Ship COD</a>.</small>
                                        </label>
                                    </div>
                                    <div class="form-group">
                                        <label class="admin-field">
                                            <span>Tên ngân hàng hiển thị</span>
                                            <input name="bankName" value="<?= $e($settings['bankName'] ?? '') ?>">
                                        </label>
                                    </div>
                                    <div class="form-row-2 form-group">
                                        <label class="admin-field">
                                            <span>Số tài khoản / VA SePay *</span>
                                            <input name="bankAccount" value="<?= $e($settings['bankAccount'] ?? '') ?>" placeholder="VD: 1017588888">
                                        </label>
                                        <label class="admin-field">
                                            <span>Chủ tài khoản *</span>
                                            <input name="bankOwner" value="<?= $e($settings['bankOwner'] ?? '') ?>">
                                        </label>
                                    </div>
                                    <div class="form-row-2 form-group">
                                        <label class="admin-field">
                                            <span>Mã ngân hàng chuẩn SePay (VietQR)</span>
                                            <select name="sepayBankCode">
                                                <?php $curBankCode = $sepayConfig['bankCode'] ?? 'Vietcombank';
                                                foreach ($sepayBanks ?? [] as $bCode => $bLabel): ?>
                                                    <option value="<?= $e($bCode) ?>" <?= $curBankCode === $bCode ? 'selected' : '' ?>><?= $e($bLabel) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </label>
                                        <label class="admin-field">
                                            <span>Tiền tố nội dung CK</span>
                                            <input name="sepayPrefix" value="<?= $e($sepayConfig['prefix'] ?? 'VAST') ?>" placeholder="VAST">
                                        </label>
                                    </div>
                                    <div class="form-group">
                                        <label class="admin-field">
                                            <span>Link quản trị công ty SePay</span>
                                            <input name="sepayCompanyUrl" value="<?= $e($sepayConfig['companyUrl'] ?? 'https://my.sepay.vn/company/ordersuccess') ?>">
                                        </label>
                                    </div>
                                    <div class="form-group">
                                        <label class="admin-field">
                                            <span>SePay API Token — Khuyên dùng cho Localhost (lấy tại Cấu hình Công ty → API Access)</span>
                                            <input type="password" name="sepayApiToken" autocomplete="off" placeholder="<?= !empty($sepayConfig['apiToken']) ? '•••••••• (Đã thiết lập — bỏ trống nếu giữ nguyên)' : 'Dán API Token từ my.sepay.vn để tự động check giao dịch cả trên localhost' ?>">
                                        </label>
                                    </div>
                                    <div class="form-group">
                                        <label class="admin-field">
                                            <span>SePay Webhook API Key (tùy chọn — nhập mới để cập nhật)</span>
                                            <input type="password" name="sepayWebhookToken" autocomplete="off" placeholder="<?= !empty($sepayConfig['apiKey']) ? '•••••••• (Đã thiết lập — bỏ trống nếu giữ nguyên)' : 'Dán API Key cấu hình tại mục Webhooks trên my.sepay.vn' ?>">
                                        </label>
                                    </div>
                                    <div style="display:grid;gap:8px;margin-bottom:10px;font-size:.82rem">
                                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                                            <input type="checkbox" name="sepayEnabled" value="1" <?= !empty($sepayConfig['enabled']) ? 'checked' : '' ?>>
                                            <span>Bật thanh toán QR tự động qua SePay (`qr.sepay.vn`)</span>
                                        </label>
                                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                                            <input type="checkbox" name="sepayRequireAuth" value="1" <?= !empty($sepayConfig['requireAuth']) ? 'checked' : '' ?>>
                                            <span>Bắt buộc xác thực Header <code>Authorization: Apikey</code> khi nhận Webhook</span>
                                        </label>
                                    </div>
                                    <div class="admin-alert admin-alert--info" style="font-size:.78rem;display:grid;gap:4px">
                                        <strong>URL Webhook gắn lên SePay (<a href="<?= $e($sepayConfig['companyUrl'] ?? 'https://my.sepay.vn/company/ordersuccess') ?>" target="_blank" rel="noopener">Mở my.sepay.vn →</a>):</strong>
                                        <code><?= $e($sepayConfig['webhookUrl'] ?? '') ?></code>
                                    </div>
                                </div>
                            </section>

                            <section class="card" id="oauth-settings" style="grid-column:1 / -1;">
                                <div class="card-header">
                                    <div>
                                        <h2 class="card-title">Đăng nhập Google, Facebook &amp; OTP SĐT (OAuth 2.0 Thật)</h2>
                                        <p class="card-subtitle">Nhập Client ID / Secret thật (ưu tiên lấy từ <code>.env</code> nếu đã khai báo) để chuyển hướng thẳng sang trang đăng nhập tài khoản Google / Facebook thật</p>
                                    </div>
                                    <span class="badge <?= !empty($oauthConfig['googleConfigured']) ? 'badge-success' : 'badge-warning' ?>">
                                        <?= !empty($oauthConfig['googleConfigured']) ? 'Google OAuth Sẵn sàng' : 'Chưa gắn Google OAuth' ?>
                                    </span>
                                </div>
                                <div class="card-body">
                                    <div class="form-row-2 form-group">
                                        <label class="admin-field">
                                            <span>Google Client ID (<a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener" style="text-decoration:underline">Google Cloud Console →</a>)</span>
                                            <input name="googleClientId" value="<?= $e($settings['googleClientId'] ?? '') ?>" placeholder="1234567890-xxxx.apps.googleusercontent.com">
                                        </label>
                                        <label class="admin-field">
                                            <span>Google Client Secret</span>
                                            <input type="password" name="googleClientSecret" autocomplete="off" placeholder="<?= !empty($settings['googleClientSecret']) ? '•••••••• (Đã lưu — bỏ trống nếu giữ nguyên)' : 'GOCSPX-...' ?>">
                                        </label>
                                    </div>
                                    <div class="form-row-2 form-group">
                                        <label class="admin-field">
                                            <span>Facebook App ID (<a href="https://developers.facebook.com/apps/" target="_blank" rel="noopener" style="text-decoration:underline">Meta for Developers →</a>)</span>
                                            <input name="facebookAppId" value="<?= $e($settings['facebookAppId'] ?? '') ?>" placeholder="VD: 123456789012345">
                                        </label>
                                        <label class="admin-field">
                                            <span>Facebook App Secret</span>
                                            <input type="password" name="facebookAppSecret" autocomplete="off" placeholder="<?= !empty($settings['facebookAppSecret']) ? '•••••••• (Đã lưu — bỏ trống nếu giữ nguyên)' : 'Dán Facebook App Secret...' ?>">
                                        </label>
                                    </div>
                                    <div class="form-row-2 form-group">
                                        <label class="admin-field">
                                            <span>SMS Gateway Webhook URL (gửi OTP thật qua SMS)</span>
                                            <input name="smsWebhookUrl" value="<?= $e($settings['smsWebhookUrl'] ?? '') ?>" placeholder="https://sms-gateway.example.com/send">
                                        </label>
                                        <label class="admin-field">
                                            <span>SMS API Key (tùy chọn)</span>
                                            <input type="password" name="smsApiKey" autocomplete="off" placeholder="<?= !empty($settings['smsApiKey']) ? '•••••••• (Đã lưu — bỏ trống nếu giữ nguyên)' : 'Bearer token nếu SMS gateway yêu cầu' ?>">
                                        </label>
                                    </div>
                                    <div class="admin-alert admin-alert--info" style="font-size:.78rem;display:grid;gap:4px;margin-bottom:0">
                                        <strong>Authorized Redirect URI cần dán vào Google Cloud / Facebook App:</strong>
                                        <div>Google: <code><?= $e($oauthConfig['googleCallback'] ?? '') ?></code></div>
                                        <div>Facebook: <code><?= $e($oauthConfig['facebookCallback'] ?? '') ?></code></div>
                                    </div>
                                </div>
                            </section>
                        </div>

                        <div class="settings-submit-bar">
                            <span class="editor-footer-hint">Các thay đổi sẽ áp dụng cho cấu hình cửa hàng trong cơ sở dữ liệu.</span>
                            <button class="btn-primary" type="submit">
                                <?= $icon('check', 16) ?>
                                <span>Lưu cài đặt cửa hàng</span>
                            </button>
                        </div>
                    </form>

                <?php elseif ($tab === 'returns'): ?>
                    <section class="card">
                        <div class="card-body">
                            <nav class="filter-pills" aria-label="Lọc trạng thái đổi trả">
                                <?php foreach (['all' => 'Tất cả'] + $returnStatusLabels as $rKey => $rLabel): ?>
                                    <a class="filter-pill <?= ($returnFilter ?? 'all') === $rKey ? 'active' : '' ?>" href="admin.php?tab=returns&amp;return_status=<?= $e($rKey) ?>">
                                        <span><?= $e($rLabel) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </nav>
                        </div>
                    </section>

                    <?php if ($selectedReturn):
                        $retMeta = $returnStatusMeta[$selectedReturn['status']] ?? ['label' => $selectedReturn['status'], 'badge' => 'badge-neutral'];
                    ?>
                        <section class="card order-detail-banner">
                            <div class="card-header">
                                <div>
                                    <div class="admin-inline">
                                        <h2 class="card-title">Phiếu đổi trả #<?= $e($selectedReturn['return_code']) ?></h2>
                                        <span class="badge <?= $retMeta['badge'] ?>"><?= $e($retMeta['label']) ?></span>
                                    </div>
                                    <p class="order-detail-kicker">
                                        Đơn hàng: <a class="mono-id" href="admin.php?tab=orders&amp;order=<?= rawurlencode($selectedReturn['order_code']) ?>"><?= $e($selectedReturn['order_code']) ?></a>
                                        · Khách hàng: <strong><?= $e($selectedReturn['customer_name']) ?></strong> (<?= $e($selectedReturn['customer_phone']) ?>)
                                        · Gửi lúc: <?= $e($formatDateTime($selectedReturn['created_at'])) ?>
                                    </p>
                                </div>
                                <a class="btn-secondary btn-sm" href="admin.php?tab=returns&amp;return_status=<?= $e($returnFilter ?? 'all') ?>">Đóng</a>
                            </div>
                            <div class="card-body" style="display:grid;gap:18px">
                                <div class="form-grid-2">
                                    <div class="order-workflow-box">
                                        <span class="order-detail-cell-label">Lý do &amp; Mô tả từ khách hàng</span>
                                        <div><strong>Lý do:</strong> <?= $e($selectedReturn['reason_text']) ?></div>
                                        <div style="font-size:.84rem;color:var(--text-secondary);line-height:1.5"><?= $e($selectedReturn['description']) ?></div>
                                        <?php if (!empty($selectedReturn['images'])): ?>
                                            <div style="margin-top:8px">
                                                <strong style="font-size:.8rem">Hình ảnh khách gửi (<?= $e(count($selectedReturn['images'])) ?>):</strong>
                                                <div class="return-thumbs">
                                                    <?php foreach ($selectedReturn['images'] as $img): ?>
                                                        <a href="<?= $e($img['file_path']) ?>" target="_blank" rel="noopener" title="<?= $e($img['original_name']) ?>">
                                                            <img src="<?= $e($img['file_path']) ?>" alt="Ảnh đổi trả">
                                                        </a>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="order-workflow-box">
                                        <span class="order-detail-cell-label">Xử lý yêu cầu đổi trả</span>
                                        <?php if ($selectedReturn['status'] === 'pending_review'): ?>
                                            <form method="post" style="display:grid;gap:8px;padding-bottom:12px;border-bottom:1px dashed var(--border-color)">
                                                <?= $formAction('return_approve') ?>
                                                <input type="hidden" name="return_code" value="<?= $e($selectedReturn['return_code']) ?>">
                                                <label class="admin-field">
                                                    <span>Chấp thuận — Hướng dẫn khách gửi hàng về</span>
                                                    <textarea name="note" rows="2" placeholder="VD: Vui lòng đóng gói nguyên tem gửi về VAST STUDIO (24 Hàng Bông, Hoàn Kiếm, HN)..."></textarea>
                                                </label>
                                                <button class="btn-success-sm" type="submit"><?= $icon('check', 15) ?> Chấp thuận đổi trả</button>
                                            </form>

                                            <form method="post" style="display:grid;gap:8px">
                                                <?= $formAction('return_reject') ?>
                                                <input type="hidden" name="return_code" value="<?= $e($selectedReturn['return_code']) ?>">
                                                <label class="admin-field">
                                                    <span>Từ chối — Lý do từ chối bắt buộc *</span>
                                                    <textarea name="reject_reason" rows="2" required minlength="5" placeholder="Nhập lý do từ chối yêu cầu đổi trả..."></textarea>
                                                </label>
                                                <button class="btn-danger-sm" type="submit"><?= $icon('xCircle', 15) ?> Từ chối đổi trả</button>
                                            </form>
                                        <?php elseif (in_array($selectedReturn['status'], ['awaiting_shipment', 'approved'], true)): ?>
                                            <form method="post" style="display:grid;gap:10px">
                                                <?= $formAction('return_confirm_received') ?>
                                                <input type="hidden" name="return_code" value="<?= $e($selectedReturn['return_code']) ?>">
                                                <label class="admin-field">
                                                    <span>Tình trạng hàng khi shop nhận được</span>
                                                    <textarea name="condition_note" rows="2" placeholder="VD: Đã nhận kiện hàng đổi trả, sản phẩm còn nguyên tem mác..."></textarea>
                                                </label>
                                                <button class="btn-primary btn-sm" type="submit"><?= $icon('package', 15) ?> Xác nhận đã nhận hàng đổi trả</button>
                                            </form>
                                        <?php elseif (in_array($selectedReturn['status'], ['received', 'processing_exchange'], true)): ?>
                                            <form method="post" style="display:grid;gap:10px" onsubmit="return confirm('Xác nhận hoàn tất xử lý phiếu đổi trả <?= $e($selectedReturn['return_code']) ?>?')">
                                                <?= $formAction('return_complete') ?>
                                                <input type="hidden" name="return_code" value="<?= $e($selectedReturn['return_code']) ?>">
                                                <label class="admin-field">
                                                    <span>Hình thức hoàn tất *</span>
                                                    <select name="resolution_type">
                                                        <option value="exchange">Đổi sản phẩm mới (Gửi hàng đổi cho khách)</option>
                                                        <option value="refund">Hoàn tiền (Tính lại doanh thu đơn hàng)</option>
                                                    </select>
                                                </label>
                                                <label style="display:flex;align-items:center;gap:8px;font-size:.82rem;cursor:pointer">
                                                    <input type="checkbox" name="restock_approved" value="1">
                                                    <span>Nhập lại số lượng sản phẩm vào tồn kho sau khi kiểm tra đạt chuẩn</span>
                                                </label>
                                                <label class="admin-field">
                                                    <span>Ghi chú hoàn tất</span>
                                                    <textarea name="note" rows="2" placeholder="Ghi chú mã vận đơn mới hoặc thông tin hoàn tiền..."></textarea>
                                                </label>
                                                <button class="btn-success-sm" type="submit"><?= $icon('checkCircle', 15) ?> Hoàn tất xử lý đổi trả</button>
                                            </form>
                                        <?php else: ?>
                                            <div style="font-size:.83rem"><strong>Hướng xử lý:</strong> <?= $e($selectedReturn['resolution_type'] ?: '—') ?></div>
                                            <?php if ((float)($selectedReturn['refund_amount'] ?? 0) > 0): ?>
                                                <div style="font-size:.83rem"><strong>Số tiền hoàn:</strong> <?= $money($selectedReturn['refund_amount']) ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($selectedReturn['reject_reason'])): ?>
                                                <div class="order-detail-note" style="background:var(--status-danger-bg);color:var(--status-danger-text)"><strong>Lý do từ chối:</strong> <?= $e($selectedReturn['reject_reason']) ?></div>
                                            <?php elseif (!empty($selectedReturn['admin_note'])): ?>
                                                <div style="font-size:.83rem"><strong>Ghi chú Admin:</strong> <?= $e($selectedReturn['admin_note']) ?></div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div>
                                    <h3 style="font-size:.9rem;font-weight:700;margin-bottom:8px;font-family:var(--font-heading)">Sản phẩm yêu cầu đổi trả</h3>
                                    <div class="table-responsive">
                                        <table class="vast-table">
                                            <thead>
                                                <tr>
                                                    <th>Sản phẩm</th>
                                                    <th>SKU</th>
                                                    <th>Biến thể</th>
                                                    <th>SL đổi trả</th>
                                                    <th style="text-align:right">Đơn giá</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($selectedReturn['items'] ?? [] as $ri): ?>
                                                    <tr>
                                                        <td><strong><?= $e($ri['product_name']) ?></strong></td>
                                                        <td><span class="mono-id"><?= $e($ri['product_sku'] ?: '—') ?></span></td>
                                                        <td>Size <?= $e($ri['size'] ?: '—') ?> · Màu <?= $e($ri['color'] ?: '—') ?></td>
                                                        <td><strong>×<?= $e($ri['quantity']) ?></strong></td>
                                                        <td style="text-align:right"><?= $money($ri['unit_price']) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </section>
                    <?php endif; ?>

                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Danh sách yêu cầu đổi trả</h2>
                                <p class="card-subtitle">Tổng cộng <?= $e(count($returnRequests ?? [])) ?> phiếu đổi trả</p>
                            </div>
                        </div>
                        <?php if (empty($returnRequests)): ?>
                            <div class="empty-state">
                                <?= $icon('rotateCcw', 28) ?>
                                <p>Chưa có yêu cầu đổi trả nào.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="vast-table">
                                    <thead>
                                        <tr>
                                            <th>Mã đổi trả</th>
                                            <th>Đơn hàng</th>
                                            <th>Khách hàng</th>
                                            <th>Lý do</th>
                                            <th>Ảnh</th>
                                            <th>Trạng thái</th>
                                            <th style="text-align:right">Xử lý</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($returnRequests as $req):
                                            $rm = $returnStatusMeta[$req['status']] ?? ['label' => $req['status'], 'badge' => 'badge-neutral'];
                                        ?>
                                            <tr>
                                                <td>
                                                    <a class="mono-id" href="admin.php?tab=returns&amp;return=<?= rawurlencode($req['return_code']) ?>"><?= $e($req['return_code']) ?></a>
                                                    <div style="font-size:.73rem;color:var(--text-muted);margin-top:4px"><?= $e($formatDateTime($req['created_at'])) ?></div>
                                                </td>
                                                <td><a class="mono-id" href="admin.php?tab=orders&amp;order=<?= rawurlencode($req['order_code']) ?>"><?= $e($req['order_code']) ?></a></td>
                                                <td>
                                                    <div class="product-meta-title"><?= $e($req['customer_name']) ?></div>
                                                    <div style="font-size:.75rem;color:var(--text-muted)"><?= $e($req['customer_phone']) ?></div>
                                                </td>
                                                <td><?= $e($req['reason_text']) ?></td>
                                                <td><?= $e(count($req['images'] ?? [])) ?> ảnh</td>
                                                <td><span class="badge <?= $rm['badge'] ?>"><?= $e($rm['label']) ?></span></td>
                                                <td style="text-align:right">
                                                    <a class="btn-secondary btn-xs" href="admin.php?tab=returns&amp;return=<?= rawurlencode($req['return_code']) ?>">Chi tiết</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>

                <?php elseif ($tab === 'emails'): ?>
                    <section class="card">
                        <div class="card-body" style="display:grid;gap:14px">
                            <?php if (!empty($smtpConfigured)): ?>
                                <div class="admin-alert admin-alert--success">
                                    <span class="admin-alert-icon"><?= $icon('checkCircle', 18) ?></span>
                                    <span><strong>SMTP đã cấu hình:</strong> Hệ thống đang gửi email tự động qua máy chủ SMTP.</span>
                                </div>
                            <?php else: ?>
                                <div class="admin-alert admin-alert--warning">
                                    <span class="admin-alert-icon"><?= $icon('alert', 18) ?></span>
                                    <span>
                                        <strong>Chưa cấu hình SMTP thật:</strong> Vui lòng cấu hình Gmail SMTP (<code>SMTP_HOST=smtp.gmail.com</code>, <code>SMTP_PORT=587</code>, <code>SMTP_USERNAME</code>, <code>SMTP_PASSWORD</code>) trong file <code>.env</code> hoặc <code>includes/smtp.local.php</code> để gửi email thật. Mọi email vẫn được lưu tại đây để gửi lại sau khi cấu hình.
                                    </span>
                                </div>
                            <?php endif; ?>

                            <nav class="filter-pills" aria-label="Lọc nhật ký email">
                                <?php foreach (['all' => 'Tất cả', 'sent' => 'Đã gửi', 'failed' => 'Thất bại', 'pending' => 'Đang chờ'] as $ek => $el): ?>
                                    <a class="filter-pill <?= ($emailFilter ?? 'all') === $ek ? 'active' : '' ?>" href="admin.php?tab=emails&amp;email_status=<?= $e($ek) ?>">
                                        <span><?= $e($el) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </nav>
                        </div>
                    </section>

                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Nhật ký gửi Email SMTP</h2>
                                <p class="card-subtitle">Hiển thị tối đa <?= $e(count($emailLogs ?? [])) ?> bản ghi gần nhất (chống gửi trùng khi F5 và hỗ trợ gửi lại khi lỗi)</p>
                            </div>
                        </div>
                        <?php if (empty($emailLogs)): ?>
                            <div class="empty-state">
                                <?= $icon('mail', 28) ?>
                                <p>Chưa có bản ghi email nào.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="vast-table">
                                    <thead>
                                        <tr>
                                            <th>Đơn hàng</th>
                                            <th>Người nhận &amp; Tiêu đề</th>
                                            <th>Mẫu</th>
                                            <th>Trạng thái &amp; Lỗi</th>
                                            <th>Số lần</th>
                                            <th style="text-align:right">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($emailLogs as $elog): ?>
                                            <tr>
                                                <td>
                                                    <?php if (!empty($elog['order_code'])): ?>
                                                        <a class="mono-id" href="admin.php?tab=orders&amp;order=<?= rawurlencode($elog['order_code']) ?>"><?= $e($elog['order_code']) ?></a>
                                                    <?php else: ?>
                                                        <span class="admin-muted">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div style="font-weight:600;font-size:.84rem"><?= $e($elog['subject']) ?></div>
                                                    <div style="font-size:.75rem;color:var(--text-muted)"><?= $e($elog['recipient_email']) ?> · <?= $e($formatDateTime($elog['sent_at'] ?: $elog['last_attempt_at'])) ?></div>
                                                </td>
                                                <td><span class="mono-id"><?= $e($elog['template_code'] ?: 'email') ?></span></td>
                                                <td>
                                                    <span class="badge <?= $elog['status'] === 'sent' ? 'badge-success' : ($elog['status'] === 'failed' ? 'badge-danger' : 'badge-warning') ?>"><?= $e($elog['status']) ?></span>
                                                    <?php if (!empty($elog['error_message'])): ?>
                                                        <div style="font-size:.73rem;color:var(--status-danger-text);margin-top:4px;max-width:260px"><?= $e($elog['error_message']) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= $e($elog['attempts'] ?? 0) ?></td>
                                                <td style="text-align:right">
                                                    <?php if ($elog['status'] !== 'sent'): ?>
                                                        <form method="post" style="margin:0">
                                                            <?= $formAction('email_retry') ?>
                                                            <input type="hidden" name="email_log_id" value="<?= $e($elog['id']) ?>">
                                                            <input type="hidden" name="return_tab" value="emails">
                                                            <button class="btn-primary btn-xs" type="submit">Gửi lại</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="admin-muted" style="font-size:.76rem">Đã gửi</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>

                <?php elseif ($tab === 'sepay'): ?>
                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Tích hợp SePay VietQR &amp; Duyệt Thanh Toán QR</h2>
                                <p class="card-subtitle">Đối soát biến động số dư SePay, kiểm tra ảnh bill khách tải lên và duyệt xác nhận qua Admin để tránh tranh chấp</p>
                            </div>
                            <div class="admin-actions">
                                <?php if (!empty($sepayConfig['apiToken'])): ?>
                                    <form method="post" style="display:inline-flex">
                                        <?= $formAction('sepay_sync_now') ?>
                                        <button class="btn-success-sm" type="submit">Đồng bộ SePay ngay</button>
                                    </form>
                                <?php endif; ?>
                                <a class="btn-secondary btn-sm" href="admin.php?tab=payments">Quản lý Thanh toán →</a>
                                <a class="btn-secondary btn-sm" href="<?= $e($sepayConfig['companyUrl'] ?? 'https://my.sepay.vn/company/ordersuccess') ?>" target="_blank" rel="noopener">Mở SePay Dashboard</a>
                                <a class="btn-primary btn-sm" href="admin.php?tab=settings">Cấu hình tài khoản SePay</a>
                            </div>
                        </div>
                        <div class="card-body" style="display:grid;gap:14px">
                            <div class="order-workflow-grid" style="margin-bottom:0">
                                <div class="order-workflow-box">
                                    <span class="order-detail-cell-label">Ngân hàng thụ hưởng</span>
                                    <strong><?= $e($sepayConfig['bankCode'] ?? 'Vietcombank') ?> — <?= $e($sepayConfig['bankAccount'] ?: 'Chưa nhập STK') ?></strong>
                                    <div style="font-size:.8rem;color:var(--text-secondary)"><?= $e($sepayConfig['bankOwner'] ?? '') ?></div>
                                </div>
                                <div class="order-workflow-box">
                                    <span class="order-detail-cell-label">Endpoint nhận Webhook SePay</span>
                                    <code style="font-size:.78rem;word-break:break-all"><?= $e($sepayConfig['webhookUrl'] ?? '') ?></code>
                                    <div style="font-size:.75rem;color:var(--text-muted)">Sự kiện: Tiền vào (`transferType = in`) · Cú pháp: <code><?= $e($sepayConfig['prefix'] ?? 'VAST') ?>xxxx</code></div>
                                </div>
                                <div class="order-workflow-box">
                                    <span class="order-detail-cell-label">Bảo mật &amp; Trạng thái kết nối</span>
                                    <div class="admin-actions">
                                        <span class="badge <?= !empty($sepayConfig['apiToken']) ? 'badge-success' : 'badge-warning' ?>">
                                            <?= !empty($sepayConfig['apiToken']) ? 'API Access: Đã kết nối' : 'API Access: Chưa gắn Token' ?>
                                        </span>
                                        <span class="badge <?= !empty($sepayConfig['apiKey']) ? 'badge-success' : 'badge-neutral' ?>">
                                            <?= !empty($sepayConfig['apiKey']) ? 'Webhook Key: Đã đặt' : 'Webhook Key: Chưa đặt' ?>
                                        </span>
                                    </div>
                                    <div style="font-size:.75rem;color:var(--text-muted)">
                                        <?php if (!empty($sepayConfig['apiToken'])): ?>
                                            Hệ thống tự đồng bộ giao dịch thật từ <code>my.sepay.vn/userapi/transactions/list</code> và luôn yêu cầu Admin duyệt trước khi chốt thanh toán.
                                        <?php elseif (strpos((string)($sepayConfig['webhookUrl'] ?? ''), 'localhost') !== false || strpos((string)($sepayConfig['webhookUrl'] ?? ''), '127.0.0.1') !== false): ?>
                                            Trên <code>localhost</code>, gắn <strong>SePay API Token</strong> trong Cài đặt Shop để tự đối soát giao dịch thật, hoặc kiểm tra ảnh bill khách tải lên để duyệt trực tiếp.
                                        <?php else: ?>
                                            Sẵn sàng nhận webhook từ <code>my.sepay.vn</code> và duyệt thanh toán QR qua Admin.
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="card" style="margin:0;border:1px solid var(--border-color)">
                                <div class="card-header">
                                    <div>
                                        <h3 class="card-title" style="font-size:1rem">Đơn thanh toán QR / Bill chờ Admin duyệt (<?= $e(count($sepayPendingApprovals ?? [])) ?>)</h3>
                                        <p class="card-subtitle">Kiểm tra ảnh bill khách gửi hoặc biến động SePay rồi bấm duyệt xác nhận</p>
                                    </div>
                                </div>
                                <?php if (empty($sepayPendingApprovals)): ?>
                                    <div class="empty-state" style="padding:20px">
                                        <p style="margin:0">Hiện không có đơn QR nào chờ duyệt thanh toán.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="vast-table">
                                            <thead>
                                                <tr>
                                                    <th>Đơn hàng</th>
                                                    <th>Khách hàng</th>
                                                    <th>Số tiền</th>
                                                    <th>Đối soát SePay</th>
                                                    <th>Bill khách tải lên</th>
                                                    <th style="text-align:right">Duyệt qua Admin</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($sepayPendingApprovals as $pa):
                                                    $paProof = $pa['proofs'][0] ?? null;
                                                    $paTx = $pa['sepay_tx'] ?? null;
                                                ?>
                                                    <tr>
                                                        <td>
                                                            <a href="admin.php?tab=orders&amp;order=<?= rawurlencode($pa['order_code']) ?>" class="mono-id" style="font-weight:700"><?= $e($pa['order_code']) ?></a>
                                                            <div class="admin-muted" style="font-size:.75rem"><?= $e($formatDateTime($pa['created_at'])) ?></div>
                                                        </td>
                                                        <td>
                                                            <strong><?= $e($pa['customer_name']) ?></strong>
                                                            <div class="admin-muted" style="font-size:.76rem"><?= $e($pa['customer_phone']) ?></div>
                                                        </td>
                                                        <td><strong><?= $money($pa['total_amount']) ?></strong></td>
                                                        <td>
                                                            <?php if ($paTx): ?>
                                                                <span class="badge badge-info">Đã khớp +<?= $e($money($paTx['amount'])) ?></span>
                                                                <div class="admin-muted" style="font-size:.74rem"><?= $e($paTx['gateway']) ?> · <?= $e($paTx['referenceCode']) ?></div>
                                                            <?php else: ?>
                                                                <span class="badge badge-neutral">Chưa thấy trên SePay</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php if ($paProof): ?>
                                                                <div style="display:flex;align-items:center;gap:8px">
                                                                    <a href="<?= $e($paProof['file_path']) ?>" target="_blank" rel="noopener">
                                                                        <img src="<?= $e($paProof['file_path']) ?>" alt="Bill" style="width:42px;height:48px;object-fit:cover;border-radius:4px;border:1px solid var(--border-color)">
                                                                    </a>
                                                                    <div style="font-size:.75rem">
                                                                        <span class="badge <?= $paProof['status'] === 'rejected' ? 'badge-danger' : 'badge-warning' ?>">
                                                                            <?= $paProof['status'] === 'rejected' ? 'Đã từ chối' : 'Chờ duyệt' ?> (<?= $e(count($pa['proofs'])) ?> ảnh)
                                                                        </span>
                                                                        <div class="admin-muted"><?= $e($formatDateTime($paProof['created_at'])) ?></div>
                                                                    </div>
                                                                </div>
                                                            <?php else: ?>
                                                                <span class="admin-muted" style="font-size:.76rem">Chưa tải bill</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td style="text-align:right">
                                                            <div class="admin-actions" style="justify-content:flex-end">
                                                                <form method="post" onsubmit="return confirm('Duyệt xác nhận đã thanh toán <?= $e($money($pa['total_amount'])) ?> cho đơn #<?= $e($pa['order_code']) ?>?')">
                                                                    <?= $formAction('admin_approve_qr_payment') ?>
                                                                    <input type="hidden" name="order_code" value="<?= $e($pa['order_code']) ?>">
                                                                    <input type="hidden" name="return_tab" value="sepay">
                                                                    <button class="btn-success-sm" type="submit">Duyệt thanh toán</button>
                                                                </form>
                                                                <a class="btn-secondary btn-xs" href="admin.php?tab=orders&amp;order=<?= rawurlencode($pa['order_code']) ?>">Chi tiết</a>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($sepayConfig['apiToken']) && is_array($sepayApiAccounts ?? null)): ?>
                                <?php if (empty($sepayApiAccounts['ok'])): ?>
                                    <div class="flash flash-error" style="margin:0">
                                        <span>Không truy vấn được SePay User API: <?= $e($sepayApiAccounts['error'] ?? 'Lỗi kết nối') ?></span>
                                    </div>
                                <?php elseif (empty($sepayApiAccounts['accounts'])): ?>
                                    <div class="flash" style="margin:0;background:rgba(245,158,11,.12);border-color:rgba(245,158,11,.35);color:inherit">
                                        <span><strong>SePay API Token đã xác thực (HTTP 200)</strong>, nhưng tài khoản SePay hiện chưa liên kết số tài khoản ngân hàng nào (<code>0 STK</code>). Hãy vào <a href="<?= $e($sepayConfig['companyUrl'] ?? 'https://my.sepay.vn/company/ordersuccess') ?>" target="_blank" rel="noopener" style="text-decoration:underline;font-weight:700">my.sepay.vn → Ngân hàng → Liên kết tài khoản</a> rồi bấm <strong>Đồng bộ SePay ngay</strong> để tự nhận diện STK thật.</span>
                                    </div>
                                <?php else: ?>
                                    <div class="flash flash-success" style="margin:0">
                                        <span>
                                            <strong>SePay đang liên kết <?= $e(count($sepayApiAccounts['accounts'])) ?> tài khoản ngân hàng:</strong>
                                            <?php foreach ($sepayApiAccounts['accounts'] as $idx => $sAcc): ?>
                                                <?= $idx > 0 ? ' · ' : ' ' ?><code><?= $e($sAcc['bankShortName'] ?: $sAcc['bankCode']) ?></code> — <strong><?= $e($sAcc['accountNumber']) ?></strong> (<?= $e($sAcc['accountHolder']) ?>)
                                            <?php endforeach; ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>

                            <form method="post" class="admin-filters" style="grid-template-columns:minmax(220px,1.5fr) minmax(160px,1fr) auto">
                                <?= $formAction('sepay_simulate') ?>
                                <input type="hidden" name="return_tab" value="sepay">
                                <label class="admin-field">
                                    <span>Test giả lập Webhook SePay (Chọn / Nhập mã đơn)</span>
                                    <input name="order_code" list="sepay-unpaid-orders" required placeholder="VD: VAST-12345">
                                    <datalist id="sepay-unpaid-orders">
                                        <?php foreach ($orders ?? [] as $ord):
                                            if ($ord['payment_status'] === 'pending' && $ord['order_status'] !== 'cancelled'): ?>
                                                <option value="<?= $e($ord['id']) ?>"><?= $e($ord['id']) ?> — <?= $e($ord['customer_name']) ?> (<?= $e($money($ord['total'])) ?>)</option>
                                            <?php endif;
                                        endforeach; ?>
                                    </datalist>
                                </label>
                                <label class="admin-field">
                                    <span>Số tiền chuyển (₫ — bỏ trống = đủ tiền)</span>
                                    <input type="number" min="0" step="1000" name="amount" placeholder="Tự lấy tổng đơn">
                                </label>
                                <div class="admin-filter-actions">
                                    <button class="btn-success-sm" type="submit" style="min-height:40px">Bắn giả lập SePay</button>
                                </div>
                            </form>

                            <nav class="filter-pills" aria-label="Lọc giao dịch SePay">
                                <?php foreach ([
                                    'all' => 'Tất cả',
                                    'matched' => 'Khớp đủ tiền',
                                    'overpaid' => 'Chuyển dư',
                                    'underpaid' => 'Chuyển thiếu',
                                    'unmatched' => 'Chưa khớp đơn',
                                    'already_paid' => 'Đã thanh toán trước',
                                    'ignored_out' => 'Bỏ qua',
                                ] as $sk => $sl): ?>
                                    <a class="filter-pill <?= ($sepayFilter ?? 'all') === $sk ? 'active' : '' ?>" href="admin.php?tab=sepay&amp;sepay_status=<?= $e($sk) ?>"><?= $e($sl) ?></a>
                                <?php endforeach; ?>
                            </nav>
                        </div>
                    </section>

                    <section class="card">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Lịch sử Webhook SePay</h2>
                                <p class="card-subtitle">Hiển thị <?= $e(count($sepayTransactions ?? [])) ?> giao dịch gần nhất (chống trùng lặp theo `sepay_id`)</p>
                            </div>
                        </div>
                        <?php if (empty($sepayTransactions)): ?>
                            <div class="empty-state">
                                <?= $icon('dollar', 28) ?>
                                <p>Chưa có giao dịch Webhook SePay nào.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="vast-table">
                                    <thead>
                                        <tr>
                                            <th>SePay ID / Mã GD</th>
                                            <th>Ngân hàng &amp; STK</th>
                                            <th>Số tiền</th>
                                            <th>Nội dung CK</th>
                                            <th>Đơn hàng</th>
                                            <th>Kết quả</th>
                                            <th>Thời gian</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($sepayTransactions as $stx):
                                            $mSt = (string)$stx['match_status'];
                                            $mBadge = match ($mSt) {
                                                'matched', 'overpaid' => 'badge-success',
                                                'underpaid', 'unmatched' => 'badge-warning',
                                                'ignored_cancelled' => 'badge-danger',
                                                default => 'badge-neutral',
                                            };
                                        ?>
                                            <tr>
                                                <td>
                                                    <span class="mono-id">#<?= $e($stx['sepay_id']) ?></span>
                                                    <div style="font-size:.73rem;color:var(--text-muted);margin-top:3px"><?= $e($stx['reference_code']) ?></div>
                                                </td>
                                                <td>
                                                    <strong><?= $e($stx['gateway']) ?></strong>
                                                    <div style="font-size:.74rem;color:var(--text-muted)"><?= $e($stx['account_number'] ?: '—') ?></div>
                                                </td>
                                                <td><span class="price-display"><?= $money($stx['transfer_amount']) ?></span></td>
                                                <td style="max-width:240px;font-size:.8rem">
                                                    <div><?= $e($stx['content'] ?: $stx['description']) ?></div>
                                                    <?php if (!empty($stx['note'])): ?>
                                                        <div style="font-size:.72rem;color:var(--text-muted);margin-top:2px"><?= $e($stx['note']) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if (!empty($stx['order_code'])): ?>
                                                        <a class="mono-id" href="admin.php?tab=orders&amp;order=<?= rawurlencode($stx['order_code']) ?>"><?= $e($stx['order_code']) ?></a>
                                                    <?php else: ?>
                                                        <span class="admin-muted">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><span class="badge <?= $mBadge ?>"><?= $e($mSt) ?></span></td>
                                                <td style="font-size:.76rem;color:var(--text-muted)"><?= $e($formatDateTime($stx['transaction_date'] ?: $stx['created_at'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
</body>
</html>
