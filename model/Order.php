<?php
/**
 * Model Đơn hàng & Thanh toán phía Khách hàng (Client)
 * Bảng sử dụng: orders, order_details, payments, order_status_history, product_variants, products, categories
 */
require_once __DIR__ . '/../config/pdo.php';
require_once __DIR__ . '/ProductVariant.php';

/**
 * Tạo đơn hàng mới trong Transaction:
 * 1. Kiểm tra lại từng biến thể & tồn kho trong database
 * 2. Tính tổng tiền trực tiếp từ giá database (không tin tổng tiền từ trình duyệt)
 * 3. Lưu bảng orders, order_details, payments, order_status_history
 * 4. Trừ tồn kho an toàn (tránh âm kho hoặc trừ lặp)
 *
 * Tham số $cartQuantities có dạng: [variant_id => quantity, ...]
 * Trả về mảng ['success' => true, 'order_id' => ..., 'order_code' => ...]
 * hoặc ['success' => false, 'message' => '...']
 */
function createOrderWithItems($userId, $receiverName, $receiverPhone, $shippingAddress, $note, $paymentMethod, $cartQuantities)
{
    if (empty($cartQuantities) || !is_array($cartQuantities)) {
        return ['success' => false, 'message' => 'Giỏ hàng đang trống.'];
    }

    $paymentMethod = ($paymentMethod === 'qr_simulation') ? 'qr_simulation' : 'cod';
    $conn          = pdo_get_connection();

    try {
        $conn->beginTransaction();

        $orderLines  = [];
        $totalAmount = 0.0;

        // Bước 1: Khóa và kiểm tra từng biến thể trong giỏ hàng
        foreach ($cartQuantities as $variantId => $qty) {
            $variantId = (int) $variantId;
            $qty       = (int) $qty;

            if ($variantId <= 0 || $qty <= 0) {
                continue;
            }

            // Khóa dòng biến thể để kiểm tra tồn kho chính xác
            $stmtLock = $conn->prepare("
                SELECT
                    pv.variant_id,
                    pv.product_id,
                    pv.ram,
                    pv.storage,
                    pv.color,
                    pv.sale_price,
                    pv.discount_price,
                    pv.stock_quantity,
                    pv.is_on_sale,
                    p.product_name,
                    p.brand,
                    p.image_list,
                    p.status AS product_status,
                    c.category_name,
                    c.is_visible AS category_visible
                FROM product_variants pv
                INNER JOIN products p ON pv.product_id = p.product_id
                LEFT JOIN categories c ON p.category_id = c.category_id
                WHERE pv.variant_id = ?
                FOR UPDATE
            ");
            $stmtLock->execute([$variantId]);
            $variant = $stmtLock->fetch(PDO::FETCH_ASSOC);

            if (!$variant || $variant['product_status'] !== 'dang_ban' || (int) $variant['is_on_sale'] !== 1 || (int) ($variant['category_visible'] ?? 0) !== 1) {
                $conn->rollBack();
                return ['success' => false, 'message' => 'Có sản phẩm trong giỏ hàng đã ngừng bán hoặc không tồn tại.'];
            }

            if ((int) $variant['stock_quantity'] < $qty) {
                $conn->rollBack();
                $msg = 'Sản phẩm "' . $variant['product_name'] . '" (' . $variant['color'] . ') chỉ còn ' . (int) $variant['stock_quantity'] . ' máy trong kho.';
                return ['success' => false, 'message' => $msg];
            }

            // Tính đơn giá thực tế từ database
            $salePrice = (float) $variant['sale_price'];
            $unitPrice = ($variant['discount_price'] !== null && (float) $variant['discount_price'] > 0 && (float) $variant['discount_price'] < $salePrice)
                ? (float) $variant['discount_price']
                : $salePrice;

            // Ảnh đại diện snapshot
            $decoded   = json_decode((string) ($variant['image_list'] ?? '[]'), true);
            $imageList = is_array($decoded) ? ($decoded['anh_san_pham'] ?? $decoded) : [];
            $primary   = is_array($imageList) ? trim((string) ($imageList[0] ?? '')) : '';
            if ($primary !== '' && !str_contains($primary, '/')) {
                $primary = 'assets/images/products/' . $primary;
            }

            $configText = (int) $variant['ram'] . 'GB / ' . formatStorageText($variant['storage']) . ' / ' . $variant['color'];

            $orderLines[] = [
                'variant_id'    => $variantId,
                'product_name'  => $variant['product_name'],
                'configuration' => $configText,
                'unit_price'    => $unitPrice,
                'quantity'      => $qty,
                'category_name' => $variant['category_name'] ?: $variant['brand'],
                'product_image' => $primary,
            ];

            $totalAmount += $unitPrice * $qty;
        }

        if (empty($orderLines)) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Không có sản phẩm hợp lệ để đặt hàng.'];
        }

        // Bước 2: Tạo mã đơn hàng duy nhất và lưu vào bảng orders
        $orderCode = 'DTD' . date('YmdHis') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        $sqlOrder = "INSERT INTO orders
                        (user_id, order_code, recipient_name, recipient_phone, shipping_address, total_amount, status, note)
                     VALUES
                        (?, ?, ?, ?, ?, ?, 'pending', ?)";
        $orderId = pdo_execute_return_id(
            $sqlOrder,
            (int) $userId,
            $orderCode,
            $receiverName,
            $receiverPhone,
            $shippingAddress,
            $totalAmount,
            $note !== '' ? $note : null
        );

        // Bước 3: Lưu từng sản phẩm vào order_details và trừ tồn kho
        $stmtDetail = $conn->prepare("
            INSERT INTO order_details
                (order_id, variant_id, product_name, configuration, unit_price, quantity, category_name, product_image)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmtStock = $conn->prepare("
            UPDATE product_variants
            SET stock_quantity = stock_quantity - ?
            WHERE variant_id = ? AND stock_quantity >= ?
        ");

        foreach ($orderLines as $line) {
            $stmtDetail->execute([
                $orderId,
                $line['variant_id'],
                $line['product_name'],
                $line['configuration'],
                $line['unit_price'],
                $line['quantity'],
                $line['category_name'],
                $line['product_image'],
            ]);

            $stmtStock->execute([
                $line['quantity'],
                $line['variant_id'],
                $line['quantity'],
            ]);

            if ($stmtStock->rowCount() !== 1) {
                $conn->rollBack();
                return ['success' => false, 'message' => 'Tồn kho vừa thay đổi, vui lòng kiểm tra lại giỏ hàng.'];
            }
        }

        // Bước 4: Lưu thông tin thanh toán ban đầu vào bảng payments
        $isSimulated = ($paymentMethod === 'qr_simulation') ? 1 : 0;
        $qrContent   = ($paymentMethod === 'qr_simulation') ? ('DTDSTORE ' . $orderCode) : null;

        $sqlPayment = "INSERT INTO payments
                          (order_id, method, amount, status, qr_content, is_simulated)
                       VALUES
                          (?, ?, ?, 'unpaid', ?, ?)";
        pdo_execute($sqlPayment, $orderId, $paymentMethod, $totalAmount, $qrContent, $isSimulated);

        // Bước 5: Ghi lịch sử trạng thái khởi tạo
        $sqlHistory = "INSERT INTO order_status_history
                          (order_id, updated_by_id, old_status, new_status, note)
                       VALUES
                          (?, ?, NULL, 'pending', 'Khách hàng đặt đơn mới')";
        pdo_execute($sqlHistory, $orderId, (int) $userId);

        $conn->commit();

        return [
            'success'    => true,
            'order_id'   => $orderId,
            'order_code' => $orderCode,
        ];
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Lỗi tạo đơn hàng: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Không thể tạo đơn hàng. Vui lòng thử lại sau.'];
    }
}

/**
 * Lấy danh sách lịch sử đơn hàng của khách hàng (có phân trang)
 */
function getOrdersByUserId($userId, $limit = 10, $offset = 0)
{
    $limit  = max(1, (int) $limit);
    $offset = max(0, (int) $offset);

    $sql = "SELECT
                o.order_id AS id,
                o.order_code,
                o.recipient_name AS receiver_name,
                o.recipient_phone AS receiver_phone,
                o.total_amount,
                o.status,
                o.ordered_at AS created_at,
                COALESCE(p.method, 'cod') AS payment_method,
                COALESCE(p.status, 'unpaid') AS payment_status
            FROM orders o
            LEFT JOIN payments p ON p.payment_id = (
                SELECT MAX(p2.payment_id)
                FROM payments p2
                WHERE p2.order_id = o.order_id
            )
            WHERE o.user_id = ?
            ORDER BY o.ordered_at DESC, o.order_id DESC
            LIMIT $limit OFFSET $offset";

    return pdo_query($sql, (int) $userId);
}

/**
 * Đếm tổng số đơn hàng của khách hàng
 */
function countOrdersByUserId($userId)
{
    $sql = "SELECT COUNT(*) FROM orders WHERE user_id = ?";
    return (int) pdo_query_value($sql, (int) $userId);
}

/**
 * Lấy thông tin chi tiết 1 đơn hàng thuộc về đúng khách hàng đó
 */
function getOrderDetailForCustomer($orderId, $userId)
{
    $sql = "SELECT
                o.order_id AS id,
                o.user_id,
                o.order_code,
                o.recipient_name AS receiver_name,
                o.recipient_phone AS receiver_phone,
                o.shipping_address,
                o.total_amount,
                o.status,
                o.ordered_at AS created_at,
                o.note,
                COALESCE(p.method, 'cod') AS payment_method,
                COALESCE(p.amount, o.total_amount) AS payment_amount,
                COALESCE(p.status, 'unpaid') AS payment_status,
                p.qr_content AS transfer_content,
                p.paid_at AS payment_confirmed_at,
                p.note AS payment_note
            FROM orders o
            LEFT JOIN payments p ON p.payment_id = (
                SELECT MAX(p2.payment_id)
                FROM payments p2
                WHERE p2.order_id = o.order_id
            )
            WHERE o.order_id = ? AND o.user_id = ?
            LIMIT 1";

    return pdo_query_one($sql, (int) $orderId, (int) $userId);
}

/**
 * Lấy danh sách sản phẩm snapshot trong 1 đơn hàng
 */
function getOrderItems($orderId)
{
    $sql = "SELECT
                od.order_detail_id AS id,
                od.variant_id,
                od.product_name,
                od.category_name,
                od.configuration,
                od.unit_price,
                od.quantity,
                od.line_total AS subtotal,
                od.product_image,
                pv.ram,
                pv.storage,
                pv.color,
                p.slug AS product_slug,
                p.product_id
            FROM order_details od
            LEFT JOIN product_variants pv ON pv.variant_id = od.variant_id
            LEFT JOIN products p ON p.product_id = pv.product_id
            WHERE od.order_id = ?
            ORDER BY od.order_detail_id ASC";

    $rows = pdo_query($sql, (int) $orderId);

    foreach ($rows as &$item) {
        $item['ram']          = $item['ram'] !== null ? ((int) $item['ram'] . 'GB') : '';
        $item['storage']      = $item['storage'] !== null ? formatStorageText($item['storage']) : '';
        $item['color']        = (string) ($item['color'] ?? '');
        $item['product_slug'] = !empty($item['product_slug']) ? (string) $item['product_slug'] : (string) ($item['product_id'] ?? '');
    }
    unset($item);

    return $rows;
}

/**
 * Xác nhận thanh toán QR mô phỏng cho đơn hàng của khách hàng trong Transaction
 * - Khóa đơn hàng và bản ghi thanh toán mới nhất bằng SELECT ... FOR UPDATE để tránh xác nhận 2 lần cùng lúc
 * - Không xác nhận cho đơn đã hủy hoặc không phải phương thức qr_simulation
 * - Hỗ trợ cả trạng thái thanh toán 'unpaid' và 'cho_thanh_toan'
 * - Kiểm tra rowCount() sau UPDATE, không trả về thành công nếu không có bản ghi nào được cập nhật
 * - Không tự ý thay đổi trạng thái xử lý đơn hàng
 */
function confirmQrPayment($orderId, $userId)
{
    $conn = pdo_get_connection();

    try {
        $conn->beginTransaction();

        // Bước 1: Khóa đơn hàng của đúng khách hàng để tránh hủy đơn và thanh toán xảy ra cùng lúc
        $stmtOrder = $conn->prepare("
            SELECT order_id, status
            FROM orders
            WHERE order_id = ? AND user_id = ?
            FOR UPDATE
        ");
        $stmtOrder->execute([(int) $orderId, (int) $userId]);
        $order = $stmtOrder->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Không tìm thấy đơn hàng.'];
        }

        if ($order['status'] === 'cancelled') {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Đơn hàng đã bị hủy nên không thể thanh toán.'];
        }

        // Bước 2: Khóa bản ghi thanh toán mới nhất của đơn hàng
        $stmtPayment = $conn->prepare("
            SELECT payment_id, method, status
            FROM payments
            WHERE order_id = ?
            ORDER BY payment_id DESC
            LIMIT 1
            FOR UPDATE
        ");
        $stmtPayment->execute([(int) $orderId]);
        $payment = $stmtPayment->fetch(PDO::FETCH_ASSOC);

        if (!$payment || $payment['method'] !== 'qr_simulation') {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Đơn hàng này không sử dụng phương thức thanh toán QR.'];
        }

        if (!in_array((string) $payment['status'], ['unpaid', 'cho_thanh_toan'], true)) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Đơn hàng này đã được xác nhận thanh toán trước đó.'];
        }

        // Bước 3: Cập nhật đúng bản ghi thanh toán đang chờ và kiểm tra số dòng cập nhật thực tế
        $txCode     = 'SIM-' . date('YmdHis') . '-' . (int) $orderId . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $stmtUpdate = $conn->prepare("
            UPDATE payments
            SET status = 'simulated_confirmed',
                transaction_code = ?,
                paid_at = NOW(),
                note = 'Khách hàng xác nhận đã chuyển khoản QR mô phỏng'
            WHERE payment_id = ?
              AND method = 'qr_simulation'
              AND status IN ('unpaid', 'cho_thanh_toan')
        ");
        $stmtUpdate->execute([$txCode, (int) $payment['payment_id']]);

        if ($stmtUpdate->rowCount() !== 1) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Không thể xác nhận thanh toán cho đơn hàng này.'];
        }

        $conn->commit();
        return ['success' => true, 'message' => 'Đã ghi nhận xác nhận thanh toán QR mô phỏng!'];
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Lỗi xác nhận thanh toán QR: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Không thể xác nhận thanh toán lúc này. Vui lòng thử lại.'];
    }
}

/**
 * Khách hàng hủy đơn hàng (chỉ cho phép khi đơn đang chờ xác nhận và chưa thanh toán)
 * Hoàn trả lại số lượng tồn kho 1 lần duy nhất trong Transaction
 */
function cancelOrderByCustomer($orderId, $userId)
{
    $conn = pdo_get_connection();

    try {
        $conn->beginTransaction();

        // Khóa đơn hàng để tránh bấm hủy nhiều lần dẫn đến cộng tồn kho nhiều lần
        $stmt = $conn->prepare("
            SELECT o.order_id, o.status, COALESCE(p.status, 'unpaid') AS payment_status
            FROM orders o
            LEFT JOIN payments p ON p.payment_id = (
                SELECT MAX(p2.payment_id) FROM payments p2 WHERE p2.order_id = o.order_id
            )
            WHERE o.order_id = ? AND o.user_id = ?
            FOR UPDATE
        ");
        $stmt->execute([(int) $orderId, (int) $userId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Không tìm thấy đơn hàng.'];
        }

        $oldStatus        = (string) $order['status'];
        $normalizedStatus = ($oldStatus === 'cho_xac_nhan') ? 'pending' : $oldStatus;

        if ($normalizedStatus !== 'pending') {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Chỉ có thể hủy đơn hàng đang ở trạng thái Chờ xác nhận.'];
        }

        if (!in_array((string) $order['payment_status'], ['unpaid', 'cho_thanh_toan'], true)) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Đơn hàng đã xác nhận thanh toán, vui lòng liên hệ cửa hàng để được hỗ trợ hủy.'];
        }

        // Cập nhật trạng thái đơn sang đã hủy
        pdo_execute("UPDATE orders SET status = 'cancelled' WHERE order_id = ?", (int) $orderId);

        // Hoàn trả tồn kho cho từng biến thể đã mua trong đơn
        $details = pdo_query("SELECT variant_id, quantity FROM order_details WHERE order_id = ?", (int) $orderId);
        foreach ($details as $item) {
            pdo_execute(
                "UPDATE product_variants SET stock_quantity = stock_quantity + ? WHERE variant_id = ?",
                (int) $item['quantity'],
                (int) $item['variant_id']
            );
        }

        // Kết thúc phân công nhân viên nếu có
        pdo_execute(
            "UPDATE order_assignments SET status = 'ket_thuc', ended_at = NOW() WHERE order_id = ? AND status = 'dang_xu_ly'",
            (int) $orderId
        );

        // Ghi lịch sử trạng thái
        pdo_execute(
            "INSERT INTO order_status_history (order_id, updated_by_id, old_status, new_status, note)
             VALUES (?, ?, ?, 'cancelled', 'Khách hàng tự hủy đơn hàng')",
            (int) $orderId,
            (int) $userId,
            $oldStatus
        );

        $conn->commit();
        return ['success' => true, 'message' => 'Đã hủy đơn hàng và hoàn trả tồn kho thành công.'];
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Lỗi hủy đơn hàng: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Không thể hủy đơn hàng lúc này.'];
    }
}
