<?php

require_once __DIR__ . '/../models/StoreOrderModel.php';
require_once __DIR__ . '/../../includes/config.php';

class CheckoutController
{
    public function getOrderStatus(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Allow: POST');
            $this->respond(405, ['message' => 'Phương thức yêu cầu không được hỗ trợ.']);
            return;
        }

        $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
        if ($contentType !== 'application/json') {
            $this->respond(415, ['message' => 'Định dạng dữ liệu không được hỗ trợ.']);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $orderId = is_array($input) ? ($input['order'] ?? null) : null;
        $phone = is_array($input) ? ($input['phone'] ?? null) : null;
        if (!is_string($orderId) || !is_string($phone)) {
            $this->respond(400, ['message' => 'Cần cung cấp mã đơn và số điện thoại đặt hàng.']);
            return;
        }

        try {
            $order = (new StoreOrderModel(getDatabaseConnection()))->getOrderStatus($orderId, $phone);
            if ($order === null) {
                $this->respond(404, ['message' => 'Không tìm thấy đơn hàng phù hợp.']);
                return;
            }
            $this->respond(200, ['order' => $order]);
        } catch (PDOException $exception) {
            error_log('Order status database error: ' . $exception->getMessage());
            $this->respond(503, ['message' => 'Không thể cập nhật trạng thái đơn hàng lúc này.']);
        }
    }

    public function createOrder(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Allow: POST');
            $this->respond(405, ['message' => 'Phương thức yêu cầu không được hỗ trợ.']);
            return;
        }

        if ((int)($_SESSION['customer_user_id'] ?? 0) <= 0) {
            $this->respond(401, ['message' => 'Vui lòng đăng nhập để đặt hàng.']);
            return;
        }

        $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
        if ($contentType !== 'application/json') {
            $this->respond(415, ['message' => 'Định dạng dữ liệu không được hỗ trợ.']);
            return;
        }

        $rawBody = file_get_contents('php://input');
        $input = json_decode($rawBody, true);
        if (!is_array($input)) {
            $this->respond(400, ['message' => 'Dữ liệu đơn hàng không hợp lệ.']);
            return;
        }

        try {
            $order = (new StoreOrderModel(getDatabaseConnection()))->createOrder($input);
            $this->respond(201, ['order' => $order]);
        } catch (InvalidArgumentException $exception) {
            $this->respond(422, ['message' => $exception->getMessage()]);
        } catch (PDOException $exception) {
            error_log('Checkout database error: ' . $exception->getMessage());
            $this->respond(503, ['message' => 'Không thể lưu đơn hàng lúc này. Vui lòng thử lại sau.']);
        } catch (RuntimeException $exception) {
            error_log('Checkout configuration error: ' . $exception->getMessage());
            $this->respond(503, ['message' => 'Thanh toán hiện chưa được cấu hình. Vui lòng thử lại sau.']);
        }
    }

    private function respond(int $status, array $payload): void
    {
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
