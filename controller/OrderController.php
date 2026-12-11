<?php
/**
 * Controller Đặt hàng, Thanh toán và Lịch sử đơn hàng phía Khách hàng (Client)
 */
include_once __DIR__ . '/../model/Category.php';
include_once __DIR__ . '/../model/User.php';
include_once __DIR__ . '/../model/ProductVariant.php';
include_once __DIR__ . '/../model/Order.php';
include_once __DIR__ . '/../model/Review.php';

class OrderController
{
    /**
     * Hiển thị trang xác nhận đặt hàng (/checkout)
     */
    public function checkout()
    {
        requireClientLogin();

        $sessionCart = (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) ? $_SESSION['cart'] : [];
        if (empty($sessionCart)) {
            setFlash('warning', 'Giỏ hàng của bạn đang trống, vui lòng chọn sản phẩm trước khi đặt hàng.');
            header('Location: ' . viewUrl('/cart'));
            exit;
        }

        // Tải lại giá & tồn kho thực tế từ database để tính tổng chính xác
        $variantsMap = getVariantsByIds(array_keys($sessionCart));
        $items       = [];
        $totalAmount = 0.0;

        foreach ($sessionCart as $variantId => $qty) {
            $variantId = (int) $variantId;
            $qty       = (int) $qty;

            if ($qty <= 0 || !isset($variantsMap[$variantId])) {
                setFlash('danger', 'Có sản phẩm trong giỏ hàng không còn tồn tại.');
                header('Location: ' . viewUrl('/cart'));
                exit;
            }

            $v = $variantsMap[$variantId];
            if ($v['product_status'] !== 'dang_ban' || (int) $v['is_on_sale'] !== 1 || (int) ($v['category_visible'] ?? 0) !== 1) {
                setFlash('danger', 'Sản phẩm "' . $v['product_name'] . '" đã ngừng bán.');
                header('Location: ' . viewUrl('/cart'));
                exit;
            }

            if ((int) $v['stock_quantity'] < $qty) {
                setFlash('danger', 'Sản phẩm "' . $v['product_name'] . '" chỉ còn ' . (int) $v['stock_quantity'] . ' máy trong kho.');
                header('Location: ' . viewUrl('/cart'));
                exit;
            }

            $subtotal     = (float) $v['unit_price'] * $qty;
            $totalAmount += $subtotal;

            $items[] = [
                'variant_id'    => $variantId,
                'product_name'  => $v['product_name'],
                'category_name' => $v['category_name'],
                'primary_image' => $v['primary_image'],
                'ram'           => $v['ram_text'],
                'storage'       => $v['storage_text'],
                'color'         => $v['color'],
                'unit_price'    => (float) $v['unit_price'],
                'quantity'      => $qty,
                'subtotal'      => $subtotal,
            ];
        }

        $sessionUser   = viewGetUser();
        $userId        = (int) ($sessionUser['user_id'] ?? $sessionUser['id'] ?? 0);
        $user          = getUserById($userId) ?? $sessionUser;
        $navCategories = getVisibleCategories();
        $pageTitle     = 'Đặt hàng & Thanh toán | ' . APP_NAME;

        include APP_PATH . '/client/layout/header.php';
        include APP_PATH . '/client/orders/checkout.php';
        include APP_PATH . '/client/layout/footer.php';
    }

    /**
     * Xử lý tạo đơn hàng mới (/checkout/place)
     */
    public function place()
    {
        requireClientLogin();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . viewUrl('/checkout'));
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Phiên làm việc không hợp lệ, vui lòng thử lại.');
            header('Location: ' . viewUrl('/checkout'));
            exit;
        }

        $sessionCart = (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) ? $_SESSION['cart'] : [];
        if (empty($sessionCart)) {
            setFlash('warning', 'Giỏ hàng đang trống.');
            header('Location: ' . viewUrl('/cart'));
            exit;
        }

        $receiverName    = trim((string) ($_POST['receiver_name'] ?? ''));
        $receiverPhone   = trim((string) ($_POST['receiver_phone'] ?? ''));
        $shippingAddress = trim((string) ($_POST['shipping_address'] ?? ''));
        $note            = trim((string) ($_POST['note'] ?? ''));
        $paymentMethod   = trim((string) ($_POST['payment_method'] ?? 'cod'));

        // Kiểm tra dữ liệu người nhận hàng
        if (mb_strlen($receiverName, 'UTF-8') < 2) {
            setFlash('danger', 'Vui lòng nhập họ tên người nhận hợp lệ.');
            header('Location: ' . viewUrl('/checkout'));
            exit;
        }

        if (!preg_match('/^[0-9+\-\s]{9,15}$/', $receiverPhone)) {
            setFlash('danger', 'Số điện thoại nhận hàng không hợp lệ.');
            header('Location: ' . viewUrl('/checkout'));
            exit;
        }

        if ($shippingAddress === '') {
            setFlash('danger', 'Vui lòng nhập địa chỉ giao hàng chi tiết.');
            header('Location: ' . viewUrl('/checkout'));
            exit;
        }

        if (!in_array($paymentMethod, ['cod', 'qr_simulation'], true)) {
            $paymentMethod = 'cod';
        }

        $sessionUser = viewGetUser();
        $userId      = (int) ($sessionUser['user_id'] ?? $sessionUser['id'] ?? 0);

        // Tạo đơn hàng và trừ tồn kho trong Transaction
        $result = createOrderWithItems(
            $userId,
            $receiverName,
            $receiverPhone,
            $shippingAddress,
            $note,
            $paymentMethod,
            $sessionCart
        );

        if (!$result['success']) {
            setFlash('danger', $result['message']);
            header('Location: ' . viewUrl('/cart'));
            exit;
        }

        // Xóa giỏ hàng ngay sau khi đặt thành công để tránh đặt trùng hoặc trừ kho lặp
        unset($_SESSION['cart']);

        $orderId = (int) $result['order_id'];
        if ($paymentMethod === 'qr_simulation') {
            setFlash('success', 'Đơn hàng #' . $result['order_code'] . ' đã được tạo. Vui lòng hoàn tất thanh toán QR mô phỏng.');
            header('Location: ' . viewUrl('/orders/' . $orderId . '/qr'));
        } else {
            setFlash('success', 'Đặt hàng thành công! Mã đơn của bạn là #' . $result['order_code'] . '.');
            header('Location: ' . viewUrl('/orders/' . $orderId . '/success'));
        }
        exit;
    }

    /**
     * Hiển thị trang quét mã QR thanh toán mô phỏng (/orders/{id}/qr)
     */
    public function qrPayment($orderId)
    {
        requireClientLogin();

        $sessionUser = viewGetUser();
        $userId      = (int) ($sessionUser['user_id'] ?? $sessionUser['id'] ?? 0);
        $order       = getOrderDetailForCustomer($orderId, $userId);

        if (!$order) {
            setFlash('danger', 'Không tìm thấy đơn hàng hoặc bạn không có quyền truy cập.');
            header('Location: ' . viewUrl('/orders'));
            exit;
        }

        if ($order['payment_method'] !== 'qr_simulation') {
            header('Location: ' . viewUrl('/orders/' . (int) $orderId));
            exit;
        }

        $navCategories = getVisibleCategories();
        $pageTitle     = 'Thanh toán QR đơn #' . $order['order_code'] . ' | ' . APP_NAME;

        include APP_PATH . '/client/layout/header.php';
        include APP_PATH . '/client/orders/qr_payment.php';
        include APP_PATH . '/client/layout/footer.php';
    }

    /**
     * Xử lý xác nhận đã chuyển khoản QR mô phỏng (/orders/{id}/qr-confirm)
     */
    public function confirmQr($orderId)
    {
        requireClientLogin();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . viewUrl('/orders/' . (int) $orderId . '/qr'));
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Phiên làm việc không hợp lệ.');
            header('Location: ' . viewUrl('/orders/' . (int) $orderId . '/qr'));
            exit;
        }

        $sessionUser = viewGetUser();
        $userId      = (int) ($sessionUser['user_id'] ?? $sessionUser['id'] ?? 0);
        $result      = confirmQrPayment($orderId, $userId);

        if ($result['success']) {
            setFlash('success', $result['message']);
            header('Location: ' . viewUrl('/orders/' . (int) $orderId . '/success'));
        } else {
            setFlash('danger', $result['message']);
            header('Location: ' . viewUrl('/orders/' . (int) $orderId . '/qr'));
        }
        exit;
    }

    /**
     * Hiển thị trang đặt hàng thành công (/orders/{id}/success)
     */
    public function success($orderId)
    {
        requireClientLogin();

        $sessionUser = viewGetUser();
        $userId      = (int) ($sessionUser['user_id'] ?? $sessionUser['id'] ?? 0);
        $order       = getOrderDetailForCustomer($orderId, $userId);

        if (!$order) {
            setFlash('danger', 'Không tìm thấy đơn hàng.');
            header('Location: ' . viewUrl('/orders'));
            exit;
        }

        $navCategories = getVisibleCategories();
        $pageTitle     = 'Đặt hàng thành công | ' . APP_NAME;

        include APP_PATH . '/client/layout/header.php';
        include APP_PATH . '/client/orders/success.php';
        include APP_PATH . '/client/layout/footer.php';
    }

    /**
     * Hiển thị lịch sử đơn hàng của khách hàng (/orders)
     */
    public function history()
    {
        requireClientLogin();

        $sessionUser = viewGetUser();
        $userId      = (int) ($sessionUser['user_id'] ?? $sessionUser['id'] ?? 0);

        $perPage     = 10;
        $totalItems  = countOrdersByUserId($userId);
        $totalPages  = max(1, (int) ceil($totalItems / $perPage));
        $currentPage = max(1, (int) ($_GET['page'] ?? 1));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset = ($currentPage - 1) * $perPage;

        $orders                = getOrdersByUserId($userId, $perPage, $offset);
        $pendingReviewProducts = getPendingReviewProductsByUserId($userId);
        $navCategories         = getVisibleCategories();
        $pageTitle             = 'Lịch sử đơn hàng | ' . APP_NAME;

        include APP_PATH . '/client/layout/header.php';
        include APP_PATH . '/client/orders/history.php';
        include APP_PATH . '/client/layout/footer.php';
    }

    /**
     * Hiển thị chi tiết 1 đơn hàng của khách hàng (/orders/{id})
     */
    public function detail($orderId)
    {
        requireClientLogin();

        $sessionUser = viewGetUser();
        $userId      = (int) ($sessionUser['user_id'] ?? $sessionUser['id'] ?? 0);
        $order       = getOrderDetailForCustomer($orderId, $userId);

        if (!$order) {
            setFlash('danger', 'Không tìm thấy đơn hàng hoặc bạn không có quyền xem đơn hàng này.');
            header('Location: ' . viewUrl('/orders'));
            exit;
        }

        $details               = getOrderItems($orderId);
        $pendingReviewProducts = getPendingReviewProductsByUserId($userId);
        $reviewedProductIds    = [];
        $pendingReviewMap      = [];

        // Chỉ kiểm tra trạng thái đánh giá sản phẩm cho đơn hàng đã giao thành công
        if (($order['status'] ?? '') === 'delivered') {
            $reviewedProductIds = getReviewedProductIdsByUserId($userId);
            foreach ($pendingReviewProducts as $pendingItem) {
                $pendingReviewMap[(int) $pendingItem['product_id']] = true;
            }
        }

        $navCategories = getVisibleCategories();
        $pageTitle     = 'Chi tiết đơn #' . $order['order_code'] . ' | ' . APP_NAME;

        include APP_PATH . '/client/layout/header.php';
        include APP_PATH . '/client/orders/detail.php';
        include APP_PATH . '/client/layout/footer.php';
    }

    /**
     * Khách hàng hủy đơn hàng đang chờ xác nhận (/orders/{id}/cancel)
     */
    public function cancel($orderId)
    {
        requireClientLogin();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . viewUrl('/orders/' . (int) $orderId));
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Phiên làm việc không hợp lệ.');
            header('Location: ' . viewUrl('/orders/' . (int) $orderId));
            exit;
        }

        $sessionUser = viewGetUser();
        $userId      = (int) ($sessionUser['user_id'] ?? $sessionUser['id'] ?? 0);
        $result      = cancelOrderByCustomer($orderId, $userId);

        setFlash($result['success'] ? 'success' : 'danger', $result['message']);
        header('Location: ' . viewUrl('/orders/' . (int) $orderId));
        exit;
    }
}
