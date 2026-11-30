<?php

class StoreOrderModel
{
    private PDO $db;
    private bool $legacySchema;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->legacySchema = (bool)$this->db->query(
            "SHOW COLUMNS FROM products LIKE 'stock_quantity'"
        )->fetch();
    }

    public function createOrder(array $input): array
    {
        $name = $this->requiredString($input, 'name', 100);
        $phone = preg_replace('/[\s.-]+/', '', $this->requiredString($input, 'phone', 30));
        if (!preg_match('/^0[35789][0-9]{8}$/', $phone)) {
            throw new InvalidArgumentException('Số điện thoại không hợp lệ.');
        }

        $emailInput = $input['email'] ?? '';
        if (!is_string($emailInput)) {
            throw new InvalidArgumentException('Email không hợp lệ.');
        }
        $email = trim($emailInput);
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191)) {
            throw new InvalidArgumentException('Email không hợp lệ.');
        }

        $city = $this->requiredString($input, 'city', 100);
        $ward = $this->requiredString($input, 'ward', 100);
        $addressDetail = $this->requiredString($input, 'addressDetail', 500);
        $noteInput = $input['note'] ?? '';
        if (!is_string($noteInput)) {
            throw new InvalidArgumentException('Ghi chú không hợp lệ.');
        }
        $note = trim($noteInput);
        if ($this->stringLength($note) > 1000) {
            throw new InvalidArgumentException('Ghi chú không được vượt quá 1000 ký tự.');
        }

        $paymentChoice = $input['paymentMethod'] ?? '';
        if (!is_string($paymentChoice)) {
            throw new InvalidArgumentException('Phương thức thanh toán không hợp lệ.');
        }
        if (!in_array($paymentChoice, ['QR', 'COD'], true)) {
            throw new InvalidArgumentException('Phương thức thanh toán không hợp lệ.');
        }
        $shippingChoice = $input['shippingMethod'] ?? 'standard';
        if (!is_string($shippingChoice)) {
            throw new InvalidArgumentException('Phương thức vận chuyển không hợp lệ.');
        }
        if (!in_array($shippingChoice, ['standard', 'express'], true)) {
            throw new InvalidArgumentException('Phương thức vận chuyển không hợp lệ.');
        }

        $items = $input['items'] ?? null;
        if (!is_array($items) || count($items) < 1 || count($items) > 30) {
            throw new InvalidArgumentException('Giỏ hàng không hợp lệ hoặc đã trống.');
        }

        $couponInput = $input['couponCode'] ?? '';
        if (!is_string($couponInput)) {
            throw new InvalidArgumentException('Mã giảm giá không hợp lệ.');
        }
        $couponCode = trim($couponInput);
        if (strlen($couponCode) > 100) {
            throw new InvalidArgumentException('Mã giảm giá không hợp lệ.');
        }

        $this->db->beginTransaction();
        try {
            $productQuery = $this->db->prepare($this->legacySchema
                ? "SELECT id, code, name, price, stock_quantity AS stock, sizes_json AS sizes,
                          colors_json AS colors, COALESCE(image_url, fallback_image) AS image
                   FROM products
                   WHERE (CAST(id AS CHAR) = :id OR code = :code) AND status = 'active'
                   FOR UPDATE"
                : "SELECT id, name, price, stock, sizes, colors, image
                   FROM products
                   WHERE id = :id AND status = 'active'
                   FOR UPDATE");
            $normalizedItems = [];
            $subtotal = 0.0;

            foreach ($items as $item) {
                if (!is_array($item)) {
                    throw new InvalidArgumentException('Thông tin sản phẩm trong giỏ hàng không hợp lệ.');
                }

                if (!is_string($item['id'] ?? null)) {
                    throw new InvalidArgumentException('Mã sản phẩm không hợp lệ.');
                }
                $productId = trim($item['id']);
                $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
                $sizeInput = $item['size'] ?? '';
                $colorInput = $item['color'] ?? '';
                if (!is_string($sizeInput) || !is_string($colorInput)) {
                    throw new InvalidArgumentException('Size hoặc màu sản phẩm không hợp lệ.');
                }
                $size = trim($sizeInput);
                $color = trim($colorInput);
                if ($productId === '' || $quantity === false || $quantity < 1 || $quantity > 99) {
                    throw new InvalidArgumentException('Số lượng hoặc mã sản phẩm không hợp lệ.');
                }

                $productQuery->execute($this->legacySchema
                    ? ['id' => $productId, 'code' => $productId]
                    : ['id' => $productId]);
                $product = $productQuery->fetch();
                if (!$product) {
                    throw new InvalidArgumentException('Một sản phẩm trong giỏ không còn bán. Vui lòng tải lại trang.');
                }

                $sizes = json_decode((string)($product['sizes'] ?? '[]'), true) ?: [];
                $colors = json_decode((string)($product['colors'] ?? '[]'), true) ?: [];
                if (($sizes && !in_array($size, $sizes, true)) || ($colors && !in_array($color, $colors, true))) {
                    throw new InvalidArgumentException('Size hoặc màu của sản phẩm không còn hợp lệ.');
                }
                if ((int)$product['stock'] < $quantity) {
                    throw new InvalidArgumentException('Sản phẩm "' . $product['name'] . '" không đủ tồn kho.');
                }

                $price = (float)$product['price'];
                $subtotal += $price * $quantity;
                $normalizedItems[] = [
                    'id' => $this->legacySchema && !empty($product['code'])
                        ? $product['code']
                        : (string)$product['id'],
                    'productId' => $product['id'],
                    'name' => $product['name'],
                    'size' => $size,
                    'color' => $color,
                    'price' => $price,
                    'quantity' => $quantity,
                    'image' => is_string($item['image'] ?? null) && trim((string)$item['image']) !== ''
                        ? trim((string)$item['image'])
                        : ($product['image'] ?? ''),
                ];
            }

            $shippingFee = $shippingChoice === 'express'
                ? 50000
                : ($subtotal >= 500000 ? 0 : 30000);
            $discount = 0.0;
            if ($couponCode !== '') {
                $couponQuery = $this->db->prepare($this->legacySchema
                    ? 'SELECT id, code, type, value, min_order, usage_limit,
                              usage_count AS used_count, NULL AS start_date, expiry_date, status
                       FROM coupons WHERE UPPER(code) = UPPER(:code) FOR UPDATE'
                    : 'SELECT id, code, type, value, min_order, usage_limit, used_count, start_date, expiry_date, status
                       FROM coupons WHERE UPPER(code) = UPPER(:code) FOR UPDATE');
                $couponQuery->execute(['code' => $couponCode]);
                $coupon = $couponQuery->fetch();
                $today = date('Y-m-d');
                if (
                    !$coupon ||
                    $coupon['status'] !== 'active' ||
                    ($coupon['start_date'] && $coupon['start_date'] > $today) ||
                    ($coupon['expiry_date'] && $coupon['expiry_date'] < $today) ||
                    ($coupon['usage_limit'] !== null &&
                        (int)$coupon['usage_limit'] > 0 &&
                        (int)$coupon['used_count'] >= (int)$coupon['usage_limit'])
                ) {
                    throw new InvalidArgumentException('Mã giảm giá không hợp lệ hoặc đã hết hạn.');
                }
                if ($subtotal < (float)$coupon['min_order']) {
                    throw new InvalidArgumentException('Đơn hàng chưa đạt giá trị tối thiểu của mã giảm giá.');
                }

                if ($coupon['type'] === 'fixed') {
                    $discount = (float)$coupon['value'];
                } elseif ($coupon['type'] === 'percent' && (float)$coupon['value'] > 0 && (float)$coupon['value'] <= 100) {
                    $discount = round($subtotal * (float)$coupon['value'] / 100);
                } else {
                    throw new InvalidArgumentException('Cấu hình mã giảm giá không hợp lệ.');
                }
                $discount = min($discount, $subtotal);

                $useCoupon = $this->db->prepare($this->legacySchema
                    ? 'UPDATE coupons SET usage_count = usage_count + 1
                       WHERE id = :id AND (usage_limit = 0 OR usage_count < usage_limit)'
                    : 'UPDATE coupons SET used_count = used_count + 1
                       WHERE id = :id AND (usage_limit IS NULL OR used_count < usage_limit)');
                $useCoupon->execute(['id' => $coupon['id']]);
                if ($useCoupon->rowCount() !== 1) {
                    throw new InvalidArgumentException('Mã giảm giá vừa hết lượt sử dụng.');
                }
                $couponCode = $coupon['code'];
            } else {
                $couponCode = null;
            }

            $total = max(0, $subtotal - $discount + $shippingFee);
            $orderId = $this->generateOrderId();
            $shippingMethod = $shippingChoice === 'express'
                ? 'Giao Hỏa Tốc Express (2-4 giờ)'
                : 'Giao Tiêu Chuẩn (2-3 ngày)';
            $paymentMethod = $paymentChoice === 'QR'
                ? 'Chuyển khoản VietQR (Vietcombank)'
                : 'COD (Thanh toán khi nhận hàng)';
            $address = $addressDetail . ', ' . $ward . ', ' . $city;

            if ($this->legacySchema) {
                $guestUserId = $this->createGuestUser($name, $phone, $email);
                $orderInsert = $this->db->prepare(
                    "INSERT INTO orders (user_id, order_code, total_amount, current_status, shipping_address)
                     VALUES (:user_id, :order_code, :total_amount, 'pending', :shipping_address)"
                );
                $orderInsert->execute([
                    'user_id' => $guestUserId,
                    'order_code' => $orderId,
                    'total_amount' => $total,
                    'shipping_address' => $address,
                ]);
                $databaseOrderId = (int)$this->db->lastInsertId();

                $methodQuery = $this->db->prepare(
                    'SELECT id FROM payment_methods WHERE code = :code AND is_active = 1 LIMIT 1'
                );
                $methodQuery->execute(['code' => $paymentChoice === 'QR' ? 'qr' : 'cod']);
                $paymentMethodId = $methodQuery->fetchColumn();
                if ($paymentMethodId === false) {
                    throw new RuntimeException('Không tìm thấy phương thức thanh toán đang hoạt động.');
                }
                $paymentInsert = $this->db->prepare(
                    "INSERT INTO payments (order_id, payment_method_id, amount, status)
                     VALUES (:order_id, :payment_method_id, :amount, 'pending')"
                );
                $paymentInsert->execute([
                    'order_id' => $databaseOrderId,
                    'payment_method_id' => $paymentMethodId,
                    'amount' => $total,
                ]);

                $itemInsert = $this->db->prepare(
                    'INSERT INTO order_items (order_id, product_id, quantity, unit_price, total_price)
                     VALUES (:order_id, :product_id, :quantity, :unit_price, :total_price)'
                );
                $stockUpdate = $this->db->prepare(
                    'UPDATE products SET stock_quantity = stock_quantity - :quantity
                     WHERE id = :id AND stock_quantity >= :available_quantity'
                );
            } else {
                $orderInsert = $this->db->prepare(
                    "INSERT INTO orders
                     (id, customer_name, customer_phone, customer_email, shipping_address, subtotal,
                      shipping_fee, discount, coupon_code, total, payment_method, payment_status, order_status, note, stock_deducted)
                     VALUES
                     (:id, :customer_name, :customer_phone, :customer_email, :shipping_address, :subtotal,
                      :shipping_fee, :discount, :coupon_code, :total, :payment_method, 'pending', 'pending', :note, 1)"
                );
                $orderInsert->execute([
                    'id' => $orderId,
                    'customer_name' => $name,
                    'customer_phone' => $phone,
                    'customer_email' => $email === '' ? null : $email,
                    'shipping_address' => $address,
                    'subtotal' => $subtotal,
                    'shipping_fee' => $shippingFee,
                    'discount' => $discount,
                    'coupon_code' => $couponCode,
                    'total' => $total,
                    'payment_method' => $paymentMethod,
                    'note' => $note,
                ]);

                $paymentMethodId = $this->db->prepare(
                    'SELECT id FROM payment_methods WHERE code = :code AND is_active = 1 LIMIT 1'
                );
                $paymentMethodId->execute(['code' => $paymentChoice === 'QR' ? 'qr' : 'cod']);
                $paymentMethod = $paymentMethodId->fetchColumn();
                if ($paymentMethod === false) {
                    throw new RuntimeException('Không tìm thấy phương thức thanh toán đang hoạt động.');
                }
                $this->db->prepare(
                    "INSERT INTO payments (order_id, payment_method_id, amount, status)
                     VALUES (:order_id, :payment_method_id, :amount, 'pending')"
                )->execute([
                    'order_id' => $orderId,
                    'payment_method_id' => $paymentMethod,
                    'amount' => $total,
                ]);

                $itemInsert = $this->db->prepare(
                    'INSERT INTO order_items (order_id, product_id, product_name, size, color, price, quantity, image)
                     VALUES (:order_id, :product_id, :product_name, :size, :color, :price, :quantity, :image)'
                );
                $stockUpdate = $this->db->prepare(
                    'UPDATE products SET stock = stock - :quantity
                     WHERE id = :id AND stock >= :available_quantity'
                );
            }
            foreach ($normalizedItems as $item) {
                if ($this->legacySchema) {
                    $itemInsert->execute([
                        'order_id' => $databaseOrderId,
                        'product_id' => $item['productId'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['price'],
                        'total_price' => $item['price'] * $item['quantity'],
                    ]);
                } else {
                    $itemInsert->execute([
                        'order_id' => $orderId,
                        'product_id' => $item['productId'],
                        'product_name' => $item['name'],
                        'size' => $item['size'],
                        'color' => $item['color'],
                        'price' => $item['price'],
                        'quantity' => $item['quantity'],
                        'image' => $item['image'],
                    ]);
                }
                $stockUpdate->execute([
                    'quantity' => $item['quantity'],
                    'id' => $item['productId'],
                    'available_quantity' => $item['quantity'],
                ]);
                if ($stockUpdate->rowCount() !== 1) {
                    throw new InvalidArgumentException('Tồn kho vừa thay đổi. Vui lòng kiểm tra giỏ hàng và thử lại.');
                }
                if (!$this->legacySchema) {
                    $variantUpdate = $this->db->prepare(
                        'UPDATE product_variants SET stock_quantity = stock_quantity - :quantity
                         WHERE product_id = :id AND size = :size AND color = :color
                           AND stock_quantity >= :available_quantity'
                    );
                    $variantUpdate->execute([
                        'quantity' => $item['quantity'],
                        'id' => $item['productId'],
                        'size' => $item['size'],
                        'color' => $item['color'],
                        'available_quantity' => $item['quantity'],
                    ]);
                }
            }

            $this->db->commit();
            return [
                'id' => $orderId,
                'customerName' => $name,
                'customerPhone' => $phone,
                'customerEmail' => $email,
                'shippingAddress' => $address,
                'shippingMethod' => $shippingMethod,
                'items' => array_map(static function (array $item): array {
                    unset($item['productId']);
                    return $item;
                }, $normalizedItems),
                'subtotal' => $subtotal,
                'shippingFee' => $shippingFee,
                'discount' => $discount,
                'couponCode' => $couponCode,
                'total' => $total,
                'paymentMethod' => $paymentMethod,
                'paymentStatus' => 'Chờ xác nhận thanh toán',
                'orderStatus' => 'pending',
                'note' => $note,
                'createdAt' => date('Y-m-d H:i'),
            ];
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    public function getOrderStatus(string $orderId, string $phone): ?array
    {
        $orderId = strtoupper(trim($orderId));
        $phone = preg_replace('/\D+/', '', $phone);
        if (!preg_match('/^VAST-[A-Z0-9]{4,8}$/', $orderId) || !preg_match('/^0[35789][0-9]{8}$/', $phone)) {
            return null;
        }

        if ($this->legacySchema) {
            $statement = $this->db->prepare(
                "SELECT o.order_code AS id, u.phone AS customer_phone,
                        COALESCE((SELECT p.status FROM payments p
                                  WHERE p.order_id = o.id ORDER BY p.id DESC LIMIT 1), 'pending') AS payment_status,
                        o.current_status AS order_status
                 FROM orders o
                 LEFT JOIN users u ON u.id = o.user_id
                 WHERE o.order_code = :id LIMIT 1"
            );
        } else {
            $statement = $this->db->prepare(
                'SELECT id, customer_phone, payment_status, order_status
                 FROM orders WHERE id = :id LIMIT 1'
            );
        }
        $statement->execute(['id' => $orderId]);
        $order = $statement->fetch();
        if (!$order || preg_replace('/\D+/', '', (string)$order['customer_phone']) !== $phone) {
            return null;
        }

        return [
            'id' => $orderId,
            'paymentStatus' => (string)$order['payment_status'],
            'orderStatus' => (string)$order['order_status'],
        ];
    }

    private function requiredString(array $input, string $key, int $maxLength): string
    {
        $rawValue = $input[$key] ?? null;
        if (!is_string($rawValue)) {
            throw new InvalidArgumentException('Thông tin giao hàng không hợp lệ: ' . $key . '.');
        }
        $value = trim($rawValue);
        if ($value === '' || $this->stringLength($value) > $maxLength) {
            throw new InvalidArgumentException('Thông tin giao hàng không hợp lệ: ' . $key . '.');
        }
        return $value;
    }

    private function stringLength(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    private function generateOrderId(): string
    {
        $check = $this->db->prepare($this->legacySchema
            ? 'SELECT 1 FROM orders WHERE order_code = :id'
            : 'SELECT 1 FROM orders WHERE id = :id');
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $id = 'VAST-' . random_int(1000, 9999);
            $check->execute(['id' => $id]);
            if (!$check->fetchColumn()) {
                return $id;
            }
        }
        throw new RuntimeException('Không tạo được mã đơn hàng mới.');
    }

    private function createGuestUser(string $name, string $phone, string $email): int
    {
        $guestEmail = $email;
        if ($guestEmail !== '') {
            $emailCheck = $this->db->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
            $emailCheck->execute(['email' => $guestEmail]);
            if ($emailCheck->fetchColumn()) {
                $guestEmail = '';
            }
        }
        if ($guestEmail === '') {
            $guestEmail = 'guest-' . bin2hex(random_bytes(12)) . '@orders.vaststudio.invalid';
        }

        $insert = $this->db->prepare(
            "INSERT INTO users (email, password_hash, full_name, phone, role, is_active)
             VALUES (:email, :password_hash, :full_name, :phone, 'customer', 1)"
        );
        $insert->execute([
            'email' => $guestEmail,
            'password_hash' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
            'full_name' => $name,
            'phone' => $phone,
        ]);
        return (int)$this->db->lastInsertId();
    }
}
