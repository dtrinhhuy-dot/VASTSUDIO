<?php

class AdminStoreModel
{
    private PDO $db;
    private bool $legacySchema;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->legacySchema = (bool)$this->db->query("SHOW COLUMNS FROM products LIKE 'stock_quantity'")->fetch();
    }

    public function getProducts(array $filters = []): array
    {
        $sql = $this->legacySchema
            ? "SELECT p.*, p.stock_quantity AS stock, p.sizes_json AS sizes,
                      p.colors_json AS colors, COALESCE(p.image_url, p.fallback_image) AS image,
                      COALESCE(NULLIF(p.status, ''), IF(p.is_active = 1, 'active', 'draft')) AS status,
                      p.collection_name AS collection_name
               FROM products p WHERE 1 = 1"
            : 'SELECT p.*, c.name AS collection_name
               FROM products p
               LEFT JOIN collections c ON c.id = p.collection_id
               WHERE 1 = 1';
        $params = [];

        if ($filters['search'] !== '') {
            $sql .= ' AND (p.name LIKE :product_name_search OR p.sku LIKE :product_sku_search)';
            $params['product_name_search'] = '%' . $filters['search'] . '%';
            $params['product_sku_search'] = '%' . $filters['search'] . '%';
        }
        if ($filters['category'] !== 'all') {
            $sql .= ' AND p.category = :category';
            $params['category'] = $filters['category'];
        }
        if ($filters['stock'] === 'in_stock') {
            $sql .= $this->legacySchema ? ' AND p.stock_quantity > 10' : ' AND p.stock > 10';
        } elseif ($filters['stock'] === 'low_stock') {
            $sql .= $this->legacySchema ? ' AND p.stock_quantity BETWEEN 1 AND 10' : ' AND p.stock BETWEEN 1 AND 10';
        } elseif ($filters['stock'] === 'out_of_stock') {
            $sql .= $this->legacySchema ? ' AND p.stock_quantity = 0' : ' AND p.stock = 0';
        }

        $sorts = [
            'price_asc' => 'p.price ASC',
            'price_desc' => 'p.price DESC',
            'stock_desc' => $this->legacySchema ? 'p.stock_quantity DESC' : 'p.stock DESC',
            'sales_desc' => 'p.sales_count DESC',
            'newest' => 'p.created_at DESC, p.id DESC',
        ];
        $sql .= ' ORDER BY ' . ($sorts[$filters['sort']] ?? $sorts['newest']);

        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return array_map([$this, 'mapProduct'], $statement->fetchAll());
    }

    public function authenticateAdmin(string $email, string $password): ?array
    {
        $nameColumn = $this->legacySchema
            ? "COALESCE(NULLIF(full_name, ''), email)"
            : 'name';
        $activeCondition = $this->legacySchema ? ' AND is_active = 1' : '';
        $statement = $this->db->prepare(
            "SELECT id, {$nameColumn} AS name, email, password_hash
             FROM users
             WHERE email = :email AND role = 'admin'{$activeCondition}
             LIMIT 1"
        );
        $statement->execute(['email' => strtolower(trim($email))]);
        $user = $statement->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }
        unset($user['password_hash']);
        return $user;
    }

    public function getProduct(string $id): ?array
    {
        $sql = $this->legacySchema
            ? "SELECT p.*, p.stock_quantity AS stock, p.sizes_json AS sizes,
                      p.colors_json AS colors, COALESCE(p.image_url, p.fallback_image) AS image,
                      COALESCE(NULLIF(p.status, ''), IF(p.is_active = 1, 'active', 'draft')) AS status,
                      p.collection_name AS collection_name
               FROM products p WHERE p.id = :id"
            : 'SELECT p.*, c.name AS collection_name
               FROM products p
               LEFT JOIN collections c ON c.id = p.collection_id
               WHERE p.id = :id';
        $statement = $this->db->prepare($sql);
        $statement->execute(['id' => $id]);
        $product = $statement->fetch();
        return $product ? $this->mapProduct($product) : null;
    }

    public function saveProduct(array $input): void
    {
        if ($this->legacySchema) {
            $this->saveLegacyProduct($input);
            return;
        }

        $collectionId = $this->findCollectionId(trim($input['collection'] ?? ''));
        $values = [
            'name' => trim($input['name']),
            'sku' => strtoupper(trim($input['sku'])),
            'category' => trim($input['category']),
            'collection_id' => $collectionId,
            'price' => max(0, (float)$input['price']),
            'original_price' => ($input['original_price'] ?? '') === '' ? null : max(0, (float)$input['original_price']),
            'stock' => max(0, (int)$input['stock']),
            'sizes' => json_encode($this->splitList($input['sizes']), JSON_UNESCAPED_UNICODE),
            'colors' => json_encode($this->splitList($input['colors']), JSON_UNESCAPED_UNICODE),
            'color_images_json' => $this->encodeColorImages($input['color_images'] ?? ''),
            'image' => trim($input['image'] ?? '') ?: null,
            'description' => trim($input['description'] ?? ''),
            'status' => ($input['status'] ?? '') === 'draft' ? 'draft' : 'active',
        ];

        if (($input['id'] ?? '') !== '') {
            $values['id'] = $input['id'];
            $statement = $this->db->prepare(
                'UPDATE products SET name = :name, sku = :sku, category = :category,
                 collection_id = :collection_id, price = :price, original_price = :original_price,
                 stock = :stock, sizes = :sizes, colors = :colors, color_images_json = :color_images_json,
                 image = :image,
                 description = :description, status = :status WHERE id = :id'
            );
            $statement->execute($values);
            return;
        }

        $values['id'] = 'PRD-' . strtoupper(bin2hex(random_bytes(4)));
        $values['sales_count'] = 0;
        $values['created_at'] = date('Y-m-d');
        $statement = $this->db->prepare(
            'INSERT INTO products
             (id, name, sku, category, collection_id, price, original_price, stock,
              sizes, colors, color_images_json, image, description, status, sales_count, created_at)
             VALUES
             (:id, :name, :sku, :category, :collection_id, :price, :original_price, :stock,
              :sizes, :colors, :color_images_json, :image, :description, :status, :sales_count, :created_at)'
        );
        $statement->execute($values);
    }

    public function deleteProduct(string $id): void
    {
        $statement = $this->db->prepare('DELETE FROM products WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function getOrders(array $filters = []): array
    {
        if ($this->legacySchema) {
            $sql = $this->legacyOrderSelect() . ' WHERE 1 = 1';
            $params = [];
            if ($filters['status'] === 'returns_group') {
                $sql .= " AND o.current_status IN ('return_requested','return_awaiting_shipment','return_received','return_completed')";
            } elseif ($filters['status'] !== 'all') {
                $sql .= ' AND o.current_status = :status';
                $params['status'] = $filters['status'];
            }
            if ($filters['search'] !== '') {
                $sql .= " AND (o.order_code LIKE :order_code_search
                               OR COALESCE(NULLIF(o.customer_name, ''), u.full_name) LIKE :customer_name_search
                               OR COALESCE(NULLIF(o.customer_phone, ''), u.phone) LIKE :customer_phone_search)";
                $term = '%' . $filters['search'] . '%';
                $params['order_code_search'] = $term;
                $params['customer_name_search'] = $term;
                $params['customer_phone_search'] = $term;
            }
            $sql .= ' ORDER BY o.created_at DESC';
            $statement = $this->db->prepare($sql);
            $statement->execute($params);
            $rows = array_map([$this, 'mapOrder'], $statement->fetchAll());
            return $this->hydrateOrdersPaymentData($rows);
        }

        $sql = 'SELECT o.* FROM orders o WHERE 1 = 1';
        $params = [];
        if ($filters['status'] === 'returns_group') {
            $sql .= " AND o.order_status IN ('return_requested','return_awaiting_shipment','return_received','return_completed')";
        } elseif ($filters['status'] !== 'all') {
            $sql .= ' AND o.order_status = :status';
            $params['status'] = $filters['status'];
        }
        if ($filters['search'] !== '') {
            $sql .= ' AND (o.id LIKE :order_id_search OR o.customer_name LIKE :customer_name_search OR o.customer_phone LIKE :customer_phone_search)';
            $term = '%' . $filters['search'] . '%';
            $params['order_id_search'] = $term;
            $params['customer_name_search'] = $term;
            $params['customer_phone_search'] = $term;
        }
        $sql .= ' ORDER BY o.created_at DESC';
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return array_map([$this, 'mapOrder'], $statement->fetchAll());
    }

    public function getOrderCounts(): array
    {
        require_once __DIR__ . '/OrderWorkflow.php';
        $counts = ['all' => 0, 'returns_group' => 0];
        foreach (array_keys(OrderWorkflow::orderStatuses()) as $st) {
            $counts[$st] = 0;
        }

        $statusColumn = $this->legacySchema ? 'current_status' : 'order_status';
        $rows = $this->db->query(
            'SELECT ' . $statusColumn . ' AS order_status, COUNT(*) AS total
             FROM orders GROUP BY ' . $statusColumn
        )->fetchAll();
        foreach ($rows as $row) {
            $status = (string)$row['order_status'];
            $total = (int)$row['total'];
            if (!isset($counts[$status])) {
                $counts[$status] = 0;
            }
            $counts[$status] += $total;
            $counts['all'] += $total;
            if (str_starts_with($status, 'return_')) {
                $counts['returns_group'] += $total;
            }
        }
        return $counts;
    }

    public function getOrder(string $id): ?array
    {
        if ($this->legacySchema) {
            require_once __DIR__ . '/OrderService.php';
            return (new OrderService($this->db))->getOrderFullDetail($id);
        }

        $statement = $this->db->prepare('SELECT * FROM orders WHERE id = :id');
        $statement->execute(['id' => $id]);
        $order = $statement->fetch();
        if (!$order) {
            return null;
        }
        $order = $this->mapOrder($order);
        $items = $this->db->prepare('SELECT * FROM order_items WHERE order_id = :id ORDER BY id');
        $items->execute(['id' => $id]);
        $order['items'] = array_map(static function (array $item): array {
            return [
                'name' => $item['product_name'],
                'sku' => $item['product_sku'] ?? '',
                'size' => $item['size'] ?? '',
                'color' => $item['color'] ?? '',
                'price' => (float)$item['price'],
                'quantity' => (int)$item['quantity'],
                'image' => $item['image'] ?? '',
            ];
        }, $items->fetchAll());
        $order['history'] = [];
        $order['cancel_requests'] = [];
        $order['return_requests'] = [];
        $order['email_logs'] = [];
        return $order;
    }

    public function updateOrderStatus(string $id, string $status): bool
    {
        throw new InvalidArgumentException('Thao tác cập nhật trạng thái tự do đã bị khóa. Vui lòng sử dụng quy trình xử lý từng bước.');
    }

    public function updatePaymentStatus(string $id, string $status): void
    {
        if (!in_array($status, ['pending', 'paid', 'refunded'], true)) {
            throw new InvalidArgumentException('Trạng thái thanh toán không hợp lệ.');
        }

        if ($this->legacySchema) {
            $order = $this->db->prepare("SELECT id FROM orders WHERE order_code = :id LIMIT 1");
            $order->execute(['id' => $id]);
            $numericId = $order->fetchColumn();
            if ($numericId === false) {
                throw new InvalidArgumentException('Không tìm thấy đơn hàng.');
            }
            $this->db->prepare("UPDATE payments SET status = :status WHERE order_id = :id")
                ->execute(['status' => $status, 'id' => (int)$numericId]);
            return;
        }

        $order = $this->db->prepare("UPDATE orders SET payment_status = :status WHERE id = :id");
        $order->execute(['status' => $status, 'id' => $id]);
        if ($order->rowCount() === 0) {
            throw new InvalidArgumentException('Không tìm thấy đơn hàng.');
        }
        $this->db->prepare("UPDATE payments SET status = :status WHERE order_id = :id")
            ->execute(['status' => $status, 'id' => $id]);
    }

    public function getCollections(): array
    {
        if ($this->legacySchema) {
            return $this->db->query(
                'SELECT c.*, COUNT(p.id) AS products_count
                 FROM collections c
                 LEFT JOIN products p ON p.collection_name = c.name
                 GROUP BY c.id ORDER BY c.created_at DESC'
            )->fetchAll();
        }

        return $this->db->query(
            'SELECT c.*, COUNT(p.id) AS products_count
             FROM collections c LEFT JOIN products p ON p.collection_id = c.id
             GROUP BY c.id ORDER BY c.created_at DESC'
        )->fetchAll();
    }

    public function saveCollection(array $input): void
    {
        $name = trim($input['name']);
        $transliterated = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) : false;
        $slugSource = $transliterated === false ? $name : $transliterated;
        $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $slugSource), '-'));
        if ($slug === '') {
            $slug = 'collection';
        }
        if ($this->legacySchema) {
            $statement = $this->db->prepare(
                'INSERT INTO collections (id, name, slug, description, banner)
                 VALUES (:id, :name, :slug, :description, :banner)'
            );
            $statement->execute([
                'id' => 'COL-' . strtoupper(bin2hex(random_bytes(6))),
                'name' => $name,
                'slug' => $slug . '-' . substr(bin2hex(random_bytes(3)), 0, 6),
                'description' => trim($input['description'] ?? ''),
                'banner' => trim($input['banner'] ?? '') ?: null,
            ]);
            return;
        }

        $statement = $this->db->prepare(
            'INSERT INTO collections (name, slug, description, banner)
             VALUES (:name, :slug, :description, :banner)'
        );
        $statement->execute([
            'name' => $name,
            'slug' => $slug . '-' . substr(bin2hex(random_bytes(3)), 0, 6),
            'description' => trim($input['description'] ?? ''),
            'banner' => trim($input['banner'] ?? '') ?: null,
        ]);
    }

    public function getCustomers(array $filters = []): array
    {
        if ($this->legacySchema) {
            $sql = "SELECT CONCAT('CUS-', u.id) AS id,
                           COALESCE(NULLIF(u.full_name, ''), u.email) AS name,
                           u.email, u.phone, '' AS address, 'standard' AS tier,
                           COALESCE(SUM(o.total_amount), 0) AS total_spent,
                           DATE(u.created_at) AS joined_at, u.created_at,
                           COUNT(o.id) AS orders_count, MAX(o.created_at) AS last_order
                    FROM users u LEFT JOIN orders o ON o.user_id = u.id
                    WHERE u.role = 'customer'";
            $params = [];
            if ($filters['search'] !== '') {
                $sql .= ' AND (u.full_name LIKE :customer_name_search
                               OR u.email LIKE :customer_email_search
                               OR u.phone LIKE :customer_phone_search)';
                $term = '%' . $filters['search'] . '%';
                $params['customer_name_search'] = $term;
                $params['customer_email_search'] = $term;
                $params['customer_phone_search'] = $term;
            }
            if ($filters['tier'] !== 'all' && strtolower($filters['tier']) !== 'standard') {
                return [];
            }
            $sql .= ' GROUP BY u.id ORDER BY u.created_at DESC';
            $statement = $this->db->prepare($sql);
            $statement->execute($params);
            return array_map(static function (array $customer): array {
                $customer['city'] = '—';
                $customer['tier'] = 'Standard';
                $customer['total_spent'] = (float)$customer['total_spent'];
                return $customer;
            }, $statement->fetchAll());
        }

        $sql = 'SELECT c.*,
                       COUNT(o.id) AS orders_count,
                       MAX(o.created_at) AS last_order
                FROM customers c LEFT JOIN orders o ON o.customer_id = c.id
                WHERE 1 = 1';
        $params = [];
        if ($filters['search'] !== '') {
            $sql .= ' AND (c.name LIKE :customer_name_search OR c.email LIKE :customer_email_search OR c.phone LIKE :customer_phone_search)';
            $term = '%' . $filters['search'] . '%';
            $params['customer_name_search'] = $term;
            $params['customer_email_search'] = $term;
            $params['customer_phone_search'] = $term;
        }
        if ($filters['tier'] !== 'all') {
            $sql .= ' AND LOWER(c.tier) = LOWER(:tier)';
            $params['tier'] = $filters['tier'];
        }
        $sql .= ' GROUP BY c.id ORDER BY c.created_at DESC';
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return array_map(static function (array $customer): array {
            $customer['city'] = trim((string)($customer['address'] ?? '')) ?: '—';
            $customer['tier'] = ucfirst(str_replace('_', ' ', $customer['tier']));
            return $customer;
        }, $statement->fetchAll());
    }

    public function getCoupons(): array
    {
        $sql = $this->legacySchema
            ? 'SELECT c.*, c.usage_count AS used_count FROM coupons c ORDER BY c.created_at DESC'
            : 'SELECT * FROM coupons ORDER BY created_at DESC';
        return $this->db->query($sql)->fetchAll();
    }

    public function getCoupon(string $id): ?array
    {
        $sql = $this->legacySchema
            ? 'SELECT c.*, c.usage_count AS used_count FROM coupons c WHERE c.id = :id LIMIT 1'
            : 'SELECT * FROM coupons WHERE id = :id LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function saveCoupon(array $input): void
    {
        $id = trim((string)($input['id'] ?? ''));
        $category = (string)($input['voucher_category'] ?? 'discount');
        if (!in_array($category, ['discount', 'freeship', 'combined'], true)) {
            $category = 'discount';
        }
        $isFreeshipOnly = ($category === 'freeship');
        $type = $isFreeshipOnly ? 'fixed' : (($input['type'] ?? 'fixed') === 'percent' ? 'percent' : 'fixed');
        $value = $isFreeshipOnly ? 0.0 : max(0.0, (float)($input['value'] ?? 0));
        $maxDiscountRaw = trim((string)($input['max_discount'] ?? ''));
        $maxDiscount = (!$isFreeshipOnly && $maxDiscountRaw !== '' && (float)$maxDiscountRaw > 0)
            ? (float)$maxDiscountRaw
            : null;

        $shippingDiscount = null;
        if (in_array($category, ['freeship', 'combined'], true)) {
            $shipMode = (string)($input['free_ship_mode'] ?? 'all');
            $shipCapRaw = trim((string)($input['shipping_discount'] ?? ''));
            if ($shipMode === 'capped' && $shipCapRaw !== '' && (float)$shipCapRaw > 0) {
                $shippingDiscount = (float)$shipCapRaw;
            }
        }

        $startDate = trim((string)($input['start_date'] ?? ''));
        $expiryDate = trim((string)($input['expiry_date'] ?? ''));
        $status = ($input['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $perUserLimit = isset($input['per_user_limit']) && $input['per_user_limit'] !== ''
            ? max(0, (int)$input['per_user_limit'])
            : 1;

        $params = [
            'code' => strtoupper(trim((string)$input['code'])),
            'description' => trim((string)$input['description']),
            'voucher_category' => $category,
            'type' => $type,
            'value' => $value,
            'max_discount' => $maxDiscount,
            'shipping_discount' => $shippingDiscount,
            'min_order' => max(0.0, (float)($input['min_order'] ?? 0)),
            'usage_limit' => max(1, (int)($input['usage_limit'] ?? 1)),
            'per_user_limit' => $perUserLimit,
            'start_date' => $startDate !== '' ? $startDate : null,
            'expiry_date' => $expiryDate !== '' ? $expiryDate : null,
            'status' => $status,
        ];

        if ($id !== '') {
            $statement = $this->db->prepare(
                'UPDATE coupons
                 SET code = :code, description = :description, voucher_category = :voucher_category,
                     type = :type, value = :value, max_discount = :max_discount,
                     shipping_discount = :shipping_discount, min_order = :min_order,
                     usage_limit = :usage_limit, per_user_limit = :per_user_limit,
                     start_date = :start_date, expiry_date = :expiry_date, status = :status
                 WHERE id = :id'
            );
            $statement->execute($params + ['id' => $id]);
            return;
        }

        $statement = $this->db->prepare(
            'INSERT INTO coupons
             (id, code, description, voucher_category, type, value, max_discount, shipping_discount,
              min_order, usage_limit, per_user_limit, start_date, expiry_date, status)
             VALUES
             (:id, :code, :description, :voucher_category, :type, :value, :max_discount, :shipping_discount,
              :min_order, :usage_limit, :per_user_limit, :start_date, :expiry_date, :status)'
        );
        $statement->execute($params + ['id' => 'CPN-' . strtoupper(bin2hex(random_bytes(4)))]);
    }

    public function toggleCouponStatus(string $id): string
    {
        $stmt = $this->db->prepare('SELECT status FROM coupons WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $current = $stmt->fetchColumn();
        if ($current === false) {
            throw new InvalidArgumentException('Không tìm thấy mã voucher.');
        }
        $next = $current === 'active' ? 'inactive' : 'active';
        $this->db->prepare('UPDATE coupons SET status = :status WHERE id = :id')
            ->execute(['status' => $next, 'id' => $id]);
        return $next;
    }

    public function deleteCoupon(string $id): void
    {
        $statement = $this->db->prepare('DELETE FROM coupons WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function getSettings(): array
    {
        require_once __DIR__ . '/OrderService.php';
        $raw = OrderService::readMergedSettings($this->db);
        return array_merge($raw, OrderService::normalizeShippingCodSettings($raw));
    }

    public function saveSettings(array $settings): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO settings (setting_key, setting_value) VALUES ("storefront", :value)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        $statement->execute([
            'value' => json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    public function getDashboardStats(): array
    {
        $revenueSql = $this->confirmedRevenueSqlParts();
        if ($this->legacySchema) {
            $paymentSummary = $this->getPaymentSummary();
            return [
                'revenue' => (float)$this->db->query(
                    "SELECT COALESCE(SUM({$revenueSql['amount']}), 0)
                     FROM orders o
                     WHERE {$revenueSql['payment_status']} IN ('paid', 'refunded')
                       AND YEAR({$revenueSql['date']}) = YEAR(CURRENT_DATE())
                       AND MONTH({$revenueSql['date']}) = MONTH(CURRENT_DATE())"
                )->fetchColumn(),
                'orders' => (int)$this->db->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
                'pending' => (int)$this->db->query(
                    "SELECT COUNT(*) FROM orders WHERE current_status IN ('pending', 'confirmed', 'processing', 'cancel_requested')"
                )->fetchColumn(),
                'pending_cancels' => (int)$this->db->query(
                    "SELECT COUNT(*) FROM order_cancel_requests WHERE status = 'pending'"
                )->fetchColumn(),
                'pending_returns' => (int)$this->db->query(
                    "SELECT COUNT(*) FROM order_return_requests WHERE status IN ('pending_review','approved','awaiting_shipment','received','processing_exchange')"
                )->fetchColumn(),
                'pending_payment_approvals' => (int)($paymentSummary['counts']['awaiting_approval'] ?? 0),
                'pending_payments_online' => (int)(($paymentSummary['counts']['awaiting_approval'] ?? 0) + ($paymentSummary['counts']['awaiting_payment'] ?? 0)),
                'pending_cod' => (int)($paymentSummary['counts']['cod_pending'] ?? 0),
                'failed_emails' => (int)$this->db->query(
                    "SELECT COUNT(*) FROM email_logs WHERE status = 'failed'"
                )->fetchColumn(),
                'inventory' => (int)$this->db->query(
                    'SELECT COALESCE(SUM(stock_quantity), 0) FROM products'
                )->fetchColumn(),
                'low_stock' => (int)$this->db->query(
                    'SELECT COUNT(*) FROM products WHERE stock_quantity <= 10'
                )->fetchColumn(),
                'customers' => (int)$this->db->query(
                    "SELECT COUNT(*) FROM users WHERE role = 'customer'"
                )->fetchColumn(),
            ];
        }

        $stats = [
            'revenue' => (float)$this->db->query(
                "SELECT COALESCE(SUM({$revenueSql['amount']}), 0)
                 FROM orders o
                 WHERE {$revenueSql['payment_status']} IN ('paid', 'refunded')
                   AND YEAR({$revenueSql['date']}) = YEAR(CURRENT_DATE())
                   AND MONTH({$revenueSql['date']}) = MONTH(CURRENT_DATE())"
            )->fetchColumn(),
            'orders' => (int)$this->db->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
            'pending' => (int)$this->db->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('pending', 'confirmed', 'processing', 'cancel_requested')")->fetchColumn(),
            'pending_cancels' => 0,
            'pending_returns' => 0,
            'failed_emails' => 0,
            'inventory' => (int)$this->db->query('SELECT COALESCE(SUM(stock), 0) FROM products')->fetchColumn(),
            'low_stock' => (int)$this->db->query('SELECT COUNT(*) FROM products WHERE stock <= 10')->fetchColumn(),
            'customers' => (int)$this->db->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
        ];
        return $stats;
    }

    public function getRevenueHistory(int $days): array
    {
        $days = $days === 30 ? 30 : 7;
        $start = (new DateTimeImmutable('today'))->modify('-' . ($days - 1) . ' days');
        $revenueSql = $this->confirmedRevenueSqlParts();
        $statement = $this->db->prepare(
            "SELECT DATE(revenue_date) AS sale_date,
                    SUM(revenue_amount) AS revenue
             FROM (
                 SELECT {$revenueSql['date']} AS revenue_date,
                        {$revenueSql['amount']} AS revenue_amount
                 FROM orders o
                 WHERE {$revenueSql['payment_status']} IN ('paid', 'refunded')
             ) confirmed_revenue
             WHERE revenue_date >= :start
             GROUP BY DATE(revenue_date)
             ORDER BY sale_date"
        );
        $statement->execute(['start' => $start->format('Y-m-d 00:00:00')]);
        $rows = [];
        foreach ($statement->fetchAll() as $row) {
            $rows[$row['sale_date']] = (float)$row['revenue'];
        }

        $history = [];
        for ($offset = 0; $offset < $days; $offset++) {
            $date = $start->modify('+' . $offset . ' days');
            $key = $date->format('Y-m-d');
            $history[] = [
                'label' => $date->format('d/m'),
                'value' => $rows[$key] ?? 0,
            ];
        }
        return $history;
    }

    private function confirmedRevenueSqlParts(): array
    {
        $totalColumn = $this->legacySchema ? 'o.total_amount' : 'o.total';
        $paymentStatus = "(SELECT p.status
                          FROM payments p
                          WHERE p.order_id = o.id
                          ORDER BY p.id DESC
                          LIMIT 1)";
        $paymentId = '(SELECT p.id
                       FROM payments p
                       WHERE p.order_id = o.id
                       ORDER BY p.id DESC
                       LIMIT 1)';

        return [
            'amount' => "GREATEST(0, {$totalColumn} - COALESCE(o.refunded_amount, 0))",
            'payment_status' => $paymentStatus,
            'date' => "COALESCE(
                (SELECT MAX(h.created_at)
                 FROM payment_status_history h
                 WHERE h.payment_id = {$paymentId}
                   AND h.status = 'paid'),
                (SELECT p.updated_at
                 FROM payments p
                 WHERE p.id = {$paymentId}
                   AND p.status IN ('paid', 'refunded')),
                o.customer_confirmed_at,
                o.created_at
            )",
        ];
    }

    public function getRecentOrders(): array
    {
        $statement = $this->db->query(
            $this->legacySchema
                ? $this->legacyOrderSelect() . ' ORDER BY o.created_at DESC LIMIT 5'
                : 'SELECT * FROM orders ORDER BY created_at DESC LIMIT 5'
        );
        return array_map([$this, 'mapOrder'], $statement->fetchAll());
    }

    public function getTopProducts(): array
    {
        $sql = $this->legacySchema
            ? "SELECT p.*, p.stock_quantity AS stock, p.sizes_json AS sizes,
                      p.colors_json AS colors, COALESCE(p.image_url, p.fallback_image) AS image,
                      COALESCE(NULLIF(p.status, ''), IF(p.is_active = 1, 'active', 'draft')) AS status,
                      p.collection_name AS collection_name
               FROM products p ORDER BY p.sales_count DESC LIMIT 4"
            : 'SELECT p.*, c.name AS collection_name
               FROM products p LEFT JOIN collections c ON c.id = p.collection_id
               ORDER BY p.sales_count DESC LIMIT 4';
        $statement = $this->db->query($sql);
        return array_map([$this, 'mapProduct'], $statement->fetchAll());
    }

    private function saveLegacyProduct(array $input): void
    {
        $collection = trim($input['collection'] ?? '');
        if ($collection !== '') {
            $collectionCheck = $this->db->prepare('SELECT 1 FROM collections WHERE name = :name LIMIT 1');
            $collectionCheck->execute(['name' => $collection]);
            if (!$collectionCheck->fetchColumn()) {
                throw new InvalidArgumentException('Bộ sưu tập đã chọn không tồn tại.');
            }
        }

        $values = [
            'name' => trim($input['name']),
            'sku' => strtoupper(trim($input['sku'])),
            'category' => trim($input['category']),
            'collection_name' => $collection !== '' ? $collection : null,
            'price' => max(0, (float)$input['price']),
            'original_price' => ($input['original_price'] ?? '') === ''
                ? null
                : max(0, (float)$input['original_price']),
            'stock_quantity' => max(0, (int)$input['stock']),
            'sizes_json' => json_encode($this->splitList($input['sizes']), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'colors_json' => json_encode($this->splitList($input['colors']), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'color_images_json' => $this->encodeColorImages($input['color_images'] ?? ''),
            'image_url' => trim($input['image'] ?? '') ?: null,
            'description' => trim($input['description'] ?? ''),
            'status' => ($input['status'] ?? '') === 'draft' ? 'draft' : 'active',
        ];
        $values['is_active'] = $values['status'] === 'active' ? 1 : 0;

        if (($input['id'] ?? '') !== '') {
            $values['id'] = $input['id'];
            $statement = $this->db->prepare(
                'UPDATE products
                 SET name = :name, sku = :sku, category = :category,
                     collection_name = :collection_name, price = :price,
                     original_price = :original_price, stock_quantity = :stock_quantity,
                     sizes_json = :sizes_json, colors_json = :colors_json, color_images_json = :color_images_json,
                     image_url = :image_url, description = :description,
                     status = :status, is_active = :is_active
                 WHERE id = :id'
            );
            $statement->execute($values);
            $this->syncProductVariants((int)$values['id'], $values['sku'], $this->splitList($input['sizes']), $this->splitList($input['colors']), $values['stock_quantity']);
            return;
        }

        $values['sales_count'] = 0;
        $statement = $this->db->prepare(
            'INSERT INTO products
             (name, sku, category, collection_name, price, original_price, stock_quantity,
              sizes_json, colors_json, color_images_json, image_url, description, status, is_active, sales_count)
             VALUES
             (:name, :sku, :category, :collection_name, :price, :original_price, :stock_quantity,
              :sizes_json, :colors_json, :color_images_json, :image_url, :description, :status, :is_active, :sales_count)'
        );
        $statement->execute($values);
        $newId = (int)$this->db->lastInsertId();
        $this->syncProductVariants($newId, $values['sku'], $this->splitList($input['sizes']), $this->splitList($input['colors']), $values['stock_quantity']);
    }

    private function syncProductVariants(int $productId, string $sku, array $sizes, array $colors, int $totalStock): void
    {
        if ($productId <= 0) {
            return;
        }
        $sizes = $sizes ?: ['Freesize'];
        $colors = $colors ?: ['Tiêu chuẩn'];
        $existsStmt = $this->db->prepare('SELECT COUNT(*) FROM product_variants WHERE product_id = :pid');
        $existsStmt->execute(['pid' => $productId]);
        $hasExisting = (int)$existsStmt->fetchColumn() > 0;

        $insert = $this->db->prepare(
            'INSERT IGNORE INTO product_variants (product_id, size, color, sku_variant, stock_quantity)
             VALUES (:pid, :size, :color, :sku_var, :stock)'
        );
        $combos = [];
        foreach ($sizes as $s) {
            foreach ($colors as $c) {
                $combos[] = [$s, $c];
            }
        }
        $count = count($combos);
        $base = $count > 0 ? intdiv($totalStock, $count) : 0;
        $rem = $count > 0 ? ($totalStock % $count) : 0;
        foreach ($combos as $idx => [$s, $c]) {
            $insert->execute([
                'pid' => $productId,
                'size' => $s,
                'color' => $c,
                'sku_var' => $sku . '-' . strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $s)) . '-' . ($idx + 1),
                'stock' => $hasExisting ? max(1, $base) : ($base + ($idx < $rem ? 1 : 0)),
            ]);
        }
    }

    public function getPaymentRecords(array $filters = []): array
    {
        if (!$this->legacySchema) {
            return [];
        }

        $statusFilter = (string)($filters['status'] ?? 'all');
        $search = trim((string)($filters['search'] ?? ''));

        $sql = $this->legacyOrderSelect() . ' WHERE 1 = 1';
        $params = [];
        if ($search !== '') {
            $sql .= " AND (o.order_code LIKE :pay_order_search
                           OR COALESCE(NULLIF(o.customer_name, ''), u.full_name) LIKE :pay_name_search
                           OR COALESCE(NULLIF(o.customer_phone, ''), u.phone) LIKE :pay_phone_search
                           OR EXISTS (SELECT 1 FROM payments p WHERE p.order_id = o.id AND p.transaction_code LIKE :pay_tx_search))";
            $term = '%' . $search . '%';
            $params['pay_order_search'] = $term;
            $params['pay_name_search'] = $term;
            $params['pay_phone_search'] = $term;
            $params['pay_tx_search'] = $term;
        }
        $sql .= ' ORDER BY o.id DESC';
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        $records = $this->hydrateOrdersPaymentData(array_map([$this, 'mapOrder'], $statement->fetchAll()));

        if ($statusFilter !== 'all') {
            $records = array_values(array_filter($records, static function (array $row) use ($statusFilter): bool {
                $code = (string)($row['payment_stage']['code'] ?? '');
                if ($statusFilter === 'awaiting_approval') {
                    return in_array($code, ['sepay_detected', 'proof_uploaded', 'proof_rejected'], true);
                }
                return $code === $statusFilter;
            }));
        }

        return $records;
    }

    public function getPaymentSummary(): array
    {
        require_once __DIR__ . '/OrderWorkflow.php';
        $counts = [];
        foreach (array_keys(OrderWorkflow::paymentStageOptions()) as $k) {
            $counts[$k] = 0;
        }
        $amounts = [
            'paid_total' => 0.0,
            'awaiting_approval_total' => 0.0,
            'awaiting_payment_total' => 0.0,
            'refunded_total' => 0.0,
        ];

        if (!$this->legacySchema) {
            return ['counts' => $counts, 'amounts' => $amounts];
        }

        $rows = $this->hydrateOrdersPaymentData(array_map(
            [$this, 'mapOrder'],
            $this->db->query($this->legacyOrderSelect() . ' ORDER BY o.id DESC')->fetchAll()
        ));

        foreach ($rows as $row) {
            $code = (string)($row['payment_stage']['code'] ?? 'awaiting_payment');
            $total = (float)($row['total'] ?? 0);
            $counts['all'] += 1;
            if (!isset($counts[$code])) {
                $counts[$code] = 0;
            }
            $counts[$code] += 1;

            if (in_array($code, ['sepay_detected', 'proof_uploaded', 'proof_rejected'], true)) {
                $counts['awaiting_approval'] += 1;
                $amounts['awaiting_approval_total'] += $total;
            } elseif ($code === 'awaiting_payment') {
                $amounts['awaiting_payment_total'] += $total;
            } elseif ($code === 'paid') {
                $amounts['paid_total'] += max(0.0, $total - (float)($row['refunded_amount'] ?? 0));
            } elseif ($code === 'refunded') {
                $amounts['refunded_total'] += max(0.0, (float)($row['refunded_amount'] ?? $total));
            }
        }

        return ['counts' => $counts, 'amounts' => $amounts];
    }

    public function getCodRecords(array $filters = []): array
    {
        if (!$this->legacySchema) {
            return [];
        }

        $search = trim((string)($filters['search'] ?? ''));
        $statusFilter = (string)($filters['status'] ?? 'all');

        $sql = $this->legacyOrderSelect() . "
            WHERE COALESCE((SELECT LOWER(pm.code)
                            FROM payments p
                            JOIN payment_methods pm ON pm.id = p.payment_method_id
                            WHERE p.order_id = o.id ORDER BY p.id DESC LIMIT 1), 'cod') = 'cod'";
        $params = [];
        if ($search !== '') {
            $sql .= " AND (o.order_code LIKE :cs_code
                           OR COALESCE(NULLIF(o.customer_name, ''), u.full_name) LIKE :cs_name
                           OR COALESCE(NULLIF(o.customer_phone, ''), u.phone) LIKE :cs_phone
                           OR COALESCE(o.cod_tracking_code, '') LIKE :cs_track
                           OR COALESCE(o.cod_carrier, '') LIKE :cs_carrier)";
            $term = '%' . $search . '%';
            $params = [
                'cs_code' => $term,
                'cs_name' => $term,
                'cs_phone' => $term,
                'cs_track' => $term,
                'cs_carrier' => $term,
            ];
        }
        $sql .= ' ORDER BY o.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = array_map(function (array $row): array {
            $mapped = $this->mapOrder($row);
            $mapped['resolved_cod_status'] = self::resolveCodStatus($mapped);
            return $mapped;
        }, $stmt->fetchAll());

        if ($statusFilter !== 'all') {
            $rows = array_values(array_filter($rows, static fn (array $r): bool => $r['resolved_cod_status'] === $statusFilter));
        }
        return $rows;
    }

    public function getCodSummary(): array
    {
        $counts = ['all' => 0, 'uncollected' => 0, 'collecting' => 0, 'collected' => 0, 'failed' => 0, 'cancelled' => 0];
        $amounts = ['uncollected_total' => 0.0, 'collecting_total' => 0.0, 'collected_total' => 0.0, 'cod_fee_total' => 0.0];
        foreach ($this->getCodRecords() as $row) {
            $st = $row['resolved_cod_status'];
            $total = (float)($row['total'] ?? 0);
            $counts['all'] += 1;
            $counts[$st] = ($counts[$st] ?? 0) + 1;
            $amounts['cod_fee_total'] += (float)($row['cod_fee'] ?? 0);
            if ($st === 'uncollected') {
                $amounts['uncollected_total'] += $total;
            } elseif ($st === 'collecting') {
                $amounts['collecting_total'] += $total;
            } elseif ($st === 'collected') {
                $amt = (float)($row['cod_collected_amount'] ?? 0);
                $amounts['collected_total'] += $amt > 0 ? $amt : $total;
            }
        }
        return ['counts' => $counts, 'amounts' => $amounts];
    }

    private static function resolveCodStatus(array $row): string
    {
        if (($row['payment_status'] ?? 'pending') === 'paid' || ($row['cod_status'] ?? '') === 'collected') {
            return 'collected';
        }
        if (($row['order_status'] ?? '') === 'cancelled' || ($row['cod_status'] ?? '') === 'cancelled') {
            return 'cancelled';
        }
        if (($row['cod_status'] ?? '') === 'failed') {
            return 'failed';
        }
        if (($row['cod_status'] ?? '') === 'collecting' || in_array($row['order_status'] ?? '', ['shipping', 'delivered', 'awaiting_confirmation'], true)) {
            return 'collecting';
        }
        return 'uncollected';
    }

    private function hydrateOrdersPaymentData(array $orders): array
    {
        if (!$orders) {
            return [];
        }
        require_once __DIR__ . '/OrderWorkflow.php';

        $numericIds = [];
        $orderCodes = [];
        foreach ($orders as $order) {
            if (!empty($order['numeric_id'])) {
                $numericIds[] = (int)$order['numeric_id'];
            }
            if (!empty($order['id'])) {
                $orderCodes[] = (string)$order['id'];
            }
        }

        $proofsByOrderId = [];
        if ($numericIds) {
            try {
                $hasProofsTable = (bool)$this->db->query("SHOW TABLES LIKE 'order_payment_proofs'")->fetchColumn();
                if ($hasProofsTable) {
                    $idList = implode(',', array_unique(array_map('intval', $numericIds)));
                    foreach ($this->db->query("SELECT * FROM order_payment_proofs WHERE order_id IN ({$idList}) ORDER BY id DESC") as $pf) {
                        $proofsByOrderId[(int)$pf['order_id']][] = $pf;
                    }
                }
            } catch (Throwable $e) {
            }
        }

        $txByCode = [];
        if ($orderCodes) {
            try {
                $hasSepayTable = (bool)$this->db->query("SHOW TABLES LIKE 'sepay_transactions'")->fetchColumn();
                if ($hasSepayTable) {
                    $placeholders = implode(',', array_fill(0, count($orderCodes), '?'));
                    $stmt = $this->db->prepare(
                        "SELECT sepay_id, gateway, reference_code, transfer_amount, transaction_date, match_status, order_code
                         FROM sepay_transactions
                         WHERE order_code IN ({$placeholders})
                           AND match_status IN ('matched', 'overpaid', 'underpaid')
                         ORDER BY id DESC"
                    );
                    $stmt->execute(array_values($orderCodes));
                    foreach ($stmt->fetchAll() as $tx) {
                        $code = (string)$tx['order_code'];
                        if (!isset($txByCode[$code])) {
                            $txByCode[$code] = $tx;
                        }
                    }
                }
            } catch (Throwable $e) {
            }
        }

        foreach ($orders as &$order) {
            $nid = (int)($order['numeric_id'] ?? 0);
            $code = (string)($order['id'] ?? '');
            $order['payment_proofs'] = $proofsByOrderId[$nid] ?? [];
            $tx = $txByCode[$code] ?? null;
            $order['sepay_tx'] = $tx;
            $order['sepay_detected'] = $tx && in_array((string)$tx['match_status'], ['matched', 'overpaid'], true);
            $order['payment_stage'] = OrderWorkflow::resolvePaymentStage($order);
        }
        unset($order);

        return $orders;
    }

    private function legacyOrderSelect(): string
    {
        return <<<'SQL'
            SELECT o.id AS numeric_id,
                   o.order_code AS id,
                   COALESCE(NULLIF(o.customer_name, ''), NULLIF(u.full_name, ''), u.email, 'Khách hàng') AS customer_name,
                   COALESCE(NULLIF(o.customer_phone, ''), u.phone) AS customer_phone,
                   COALESCE(NULLIF(o.customer_email, ''), u.email) AS customer_email,
                   o.shipping_address,
                   COALESCE(o.subtotal, 0) AS subtotal_raw,
                   COALESCE(NULLIF(o.subtotal, 0), o.total_amount) AS subtotal,
                   COALESCE(o.shipping_fee, 0) AS shipping_fee,
                   COALESCE(o.cod_fee, 0) AS cod_fee,
                   o.cod_status,
                   COALESCE(o.cod_collected_amount, 0) AS cod_collected_amount,
                   o.cod_carrier,
                   o.cod_tracking_code,
                   o.cod_note,
                   o.cod_collected_at,
                   COALESCE(o.discount_amount, 0) AS discount,
                   COALESCE(o.refunded_amount, 0) AS refunded_amount,
                   o.coupon_code,
                   o.total_amount AS total,
                   (SELECT pm.name
                    FROM payments p
                    JOIN payment_methods pm ON pm.id = p.payment_method_id
                    WHERE p.order_id = o.id ORDER BY p.id DESC LIMIT 1) AS payment_method,
                   COALESCE((SELECT p.status FROM payments p
                             WHERE p.order_id = o.id ORDER BY p.id DESC LIMIT 1), 'pending') AS payment_status,
                   (SELECT p.transaction_code FROM payments p
                    WHERE p.order_id = o.id ORDER BY p.id DESC LIMIT 1) AS payment_transaction_code,
                   (SELECT p.updated_at FROM payments p
                    WHERE p.order_id = o.id ORDER BY p.id DESC LIMIT 1) AS payment_updated_at,
                   o.current_status AS order_status,
                   o.note,
                   o.cancel_reason,
                   o.created_at
            FROM orders o
            LEFT JOIN users u ON u.id = o.user_id
            SQL;
    }

    private function findCollectionId(string $name): ?int
    {
        if ($name === '') {
            return null;
        }
        $statement = $this->db->prepare('SELECT id FROM collections WHERE name = :name LIMIT 1');
        $statement->execute(['name' => $name]);
        $id = $statement->fetchColumn();
        if ($id === false) {
            throw new InvalidArgumentException('Bộ sưu tập đã chọn không tồn tại.');
        }
        return (int)$id;
    }

    private function splitList(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value)), static function (string $item): bool {
            return $item !== '';
        }));
    }

    private function encodeColorImages(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return json_encode([], JSON_UNESCAPED_UNICODE);
        }
        $decoded = json_decode($value, true);
        if (!is_array($decoded)) {
            throw new InvalidArgumentException('Ảnh theo màu phải là JSON hợp lệ.');
        }
        $result = [];
        foreach ($decoded as $color => $url) {
            $color = trim((string)$color);
            if ($color === '') {
                continue;
            }
            if (!is_string($url)) {
                throw new InvalidArgumentException("URL ảnh của màu '{$color}' phải là chuỗi.");
            }
            $url = trim($url);
            if ($url === '') {
                continue;
            }
            if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
                throw new InvalidArgumentException("URL ảnh của màu '{$color}' không hợp lệ.");
            }
            $result[$color] = $url;
        }
        return json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function mapProduct(array $product): array
    {
        $product['sizes'] = json_decode($product['sizes'] ?? '[]', true) ?: [];
        $product['colors'] = json_decode($product['colors'] ?? '[]', true) ?: [];
        $storedColorImages = $product['color_images_json'] ?? null;
        $colorImages = json_decode((string)($storedColorImages ?? '[]'), true);
        if (($storedColorImages === null || $storedColorImages === '') && isset($product['gallery_json'])) {
            $legacyImages = json_decode($product['gallery_json'], true);
            $colorImages = is_array($legacyImages) && !array_is_list($legacyImages) ? $legacyImages : [];
        }
        $product['color_images_json'] = is_array($colorImages)
            ? json_encode($colorImages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : '';
        $product['price'] = (float)$product['price'];
        $product['original_price'] = $product['original_price'] === null ? null : (float)$product['original_price'];
        $product['stock'] = (int)$product['stock'];
        $product['sales_count'] = (int)$product['sales_count'];
        $product['collection'] = $product['collection_name'] ?? '';
        return $product;
    }

    private function mapOrder(array $order): array
    {
        $order['total'] = (float)$order['total'];
        $order['subtotal'] = (float)$order['subtotal'];
        $order['shipping_fee'] = (float)$order['shipping_fee'];
        $order['discount'] = (float)$order['discount'];
        return $order;
    }
}
