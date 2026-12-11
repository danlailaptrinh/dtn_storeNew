<?php

$orderBadge   = viewOrderStatusBadge($order['status'] ?? 'pending');
$paymentBadge = viewPaymentStatusBadge($order['payment_status'] ?? 'unpaid');
$methodLabel  = ($order['payment_method'] ?? 'cod') === 'qr_simulation'
    ? 'Chuyển khoản QR mô phỏng'
    : 'Thanh toán khi nhận hàng (COD)';

$statusLabels = [
    'pending'   => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'shipping'  => 'Đang giao hàng',
    'delivered' => 'Đã giao hàng',
    'cancelled' => 'Đã hủy',
];

$employeeAllowedMap = [
    'pending'   => ['confirmed'],
    'confirmed' => ['shipping'],
    'shipping'  => ['delivered'],
    'delivered' => [],
    'cancelled' => [],
];
$normalizedOrderStatus = ($order['status'] === 'cho_xac_nhan') ? 'pending' : $order['status'];
$allowedNextStatuses   = $employeeAllowedMap[$normalizedOrderStatus] ?? [];
$isActiveAssignment    = (($order['assignment_status'] ?? '') === 'dang_xu_ly');
$isUnpaidPayment       = in_array($order['payment_status'] ?? 'unpaid', ['unpaid', 'cho_thanh_toan'], true);
$orderReviews          = $orderReviews ?? [];
$currentEmployeeId     = (int) ($employeeId ?? $currentUser['user_id'] ?? $currentUser['id'] ?? 0);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <a href="<?= viewUrl('/employee/orders') ?>" class="text-decoration-none text-muted small">
            <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách đơn được giao
        </a>
        <h1 class="h4 fw-bold mb-0 mt-1">Xử lý đơn hàng #<?= viewE($order['order_code']) ?></h1>
        <div class="small text-muted">
            Được giao lúc: <?= viewE(($order['assigned_at'] ? date('d/m/Y H:i', strtotime($order['assigned_at'])) : 'Chưa phân công')) ?>
            bởi <?= viewE($order['assigned_by_name']) ?>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <?php if ($isActiveAssignment): ?>
            <span class="badge bg-success px-3 py-2">
                Phân công: Đang phụ trách
            </span>
        <?php else: ?>
            <span class="badge bg-secondary px-3 py-2">
                Phân công: Đã kết thúc
            </span>
        <?php endif; ?>
        <span class="badge <?= viewE($orderBadge['class']) ?> px-3 py-2">
            Đơn hàng: <?= viewE($orderBadge['label']) ?>
        </span>
        <span class="badge <?= viewE($paymentBadge['class']) ?> px-3 py-2">
            Thanh toán: <?= viewE($paymentBadge['label']) ?>
        </span>
    </div>
</div>

<div class="row g-4">
    <!-- Cột trái: Thông tin giao hàng & Sản phẩm -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-geo-alt text-primary me-2"></i>Thông tin giao hàng</h2>
            </div>
            <div class="card-body small">
                <div class="row g-2">
                    <div class="col-md-6"><strong>Người nhận:</strong> <?= viewE($order['receiver_name']) ?></div>
                    <div class="col-md-6"><strong>Số điện thoại:</strong> <?= viewE($order['receiver_phone']) ?></div>
                    <div class="col-12"><strong>Địa chỉ:</strong> <?= viewE($order['shipping_address']) ?></div>
                    <?php if (!empty($order['note'])): ?>
                        <div class="col-12"><strong>Ghi chú khách hàng:</strong> <?= viewE($order['note']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($order['assignment_note'])): ?>
                        <div class="col-12"><strong>Ghi chú phân công từ Admin:</strong> <?= viewE($order['assignment_note']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-phone text-primary me-2"></i>Sản phẩm cần giao</h2>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>Sản phẩm</th>
                            <th class="text-end">Đơn giá</th>
                            <th class="text-center">SL</th>
                            <th class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($details as $item): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img
                                            src="<?= viewImage($item['product_image']) ?>"
                                            alt="<?= viewE($item['product_name']) ?>"
                                            class="border rounded p-1 bg-white"
                                            style="width: 52px; height: 52px; object-fit: contain;"
                                        >
                                        <div>
                                            <div class="fw-semibold"><?= viewE($item['product_name']) ?></div>
                                            <?php
                                            $categoryName  = trim((string) ($item['category_name'] ?? ''));
                                            $configuration = trim((string) ($item['configuration'] ?? ''));
                                            ?>
                                            <?php if ($categoryName !== '' || $configuration !== ''): ?>
                                                <div class="small text-muted">
                                                    <?php if ($categoryName !== ''): ?>
                                                        <?= viewE($categoryName) ?>
                                                    <?php endif; ?>
                                                    <?php if ($categoryName !== '' && $configuration !== ''): ?>
                                                        •
                                                    <?php endif; ?>
                                                    <?php if ($configuration !== ''): ?>
                                                        Cấu hình: <?= viewE($configuration) ?>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end"><?= viewPrice($item['unit_price']) ?></td>
                                <td class="text-center"><?= (int) $item['quantity'] ?></td>
                                <td class="text-end fw-bold text-danger"><?= viewPrice($item['subtotal']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="3" class="text-end fw-bold">Tổng giá trị đơn hàng:</td>
                            <td class="text-end fs-5 fw-bold text-danger"><?= viewPrice($order['total_amount']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <?php if ($normalizedOrderStatus === 'delivered'): ?>
            <!-- Đánh giá của khách hàng cho đơn hàng đã giao thành công -->
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-chat-left-text text-primary me-2"></i>Đánh giá khách hàng cho đơn này</h2>
                    <span class="small text-muted"><?= count($orderReviews) ?> đánh giá</span>
                </div>
                <div class="card-body">
                    <?php if (!empty($orderReviews)): ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($orderReviews as $rev): ?>
                                <?php
                                $hasReply   = trim((string) ($rev['reply_content'] ?? '')) !== '';
                                $isOwnReply = $hasReply && (int) ($rev['replied_by_id'] ?? 0) === $currentEmployeeId;
                                ?>
                                <div class="border rounded p-3">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                        <div class="fw-semibold small">
                                            <?= viewE($rev['product_name']) ?> — <?= viewE($rev['customer_name']) ?>
                                        </div>
                                        <div class="text-warning small">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <i class="bi <?= $s <= (int) $rev['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <div class="small text-secondary mb-2"><?= nl2br(viewE($rev['comment'])) ?></div>

                                    <?php if ($hasReply): ?>
                                        <div class="border-start border-3 border-primary bg-light rounded-end p-2 mb-2 small">
                                            <div class="fw-semibold text-primary">
                                                Phản hồi của <?= viewE($rev['replied_by_name'] ?: 'Nhân viên') ?>
                                                <?php if (!empty($rev['replied_at'])): ?>
                                                    <span class="text-muted fw-normal ms-1">(<?= viewE(date('d/m/Y H:i', strtotime($rev['replied_at']))) ?>)</span>
                                                <?php endif; ?>
                                            </div>
                                            <div><?= nl2br(viewE($rev['reply_content'])) ?></div>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!$hasReply): ?>
                                        <form action="<?= viewUrl('/employee/reviews/reply') ?>" method="POST">
                                            <?= viewCsrfField() ?>
                                            <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                                            <input type="hidden" name="redirect_order_id" value="<?= (int) $order['id'] ?>">
                                            <textarea
                                                name="reply_content"
                                                rows="2"
                                                class="form-control form-control-sm mb-2"
                                                minlength="5"
                                                maxlength="1000"
                                                placeholder="Nhập câu trả lời cho khách hàng..."
                                                required
                                            ></textarea>
                                            <button type="submit" class="btn btn-primary btn-sm">Gửi trả lời</button>
                                        </form>
                                    <?php elseif ($isOwnReply): ?>
                                        <div class="d-flex flex-wrap gap-2 align-items-start">
                                            <details class="flex-grow-1">
                                                <summary class="btn btn-outline-primary btn-sm">Sửa câu trả lời</summary>
                                                <form action="<?= viewUrl('/employee/reviews/reply') ?>" method="POST" class="mt-2">
                                                    <?= viewCsrfField() ?>
                                                    <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                                                    <input type="hidden" name="redirect_order_id" value="<?= (int) $order['id'] ?>">
                                                    <textarea
                                                        name="reply_content"
                                                        rows="2"
                                                        class="form-control form-control-sm mb-2"
                                                        minlength="5"
                                                        maxlength="1000"
                                                        required
                                                    ><?= viewE($rev['reply_content']) ?></textarea>
                                                    <button type="submit" class="btn btn-primary btn-sm">Lưu thay đổi</button>
                                                </form>
                                            </details>
                                            <form action="<?= viewUrl('/employee/reviews/reply-delete') ?>" method="POST" onsubmit="return confirm('Xóa câu trả lời này?');">
                                                <?= viewCsrfField() ?>
                                                <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                                                <input type="hidden" name="redirect_order_id" value="<?= (int) $order['id'] ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">Xóa phản hồi</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <div class="small text-muted">Câu trả lời này thuộc người khác nên bạn không thể sửa hoặc xóa.</div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="small text-muted">Khách hàng chưa gửi đánh giá cho đơn hàng này.</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Cột phải: Cập nhật tiến độ xử lý & Thông tin thanh toán (chỉ xem) -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-clipboard-check text-primary me-2"></i>Cập nhật tiến độ xử lý</h2>
            </div>
            <div class="card-body">
                <div class="small mb-3">
                    Trạng thái hiện tại:
                    <span class="badge <?= viewE($orderBadge['class']) ?> ms-1">
                        <?= viewE($orderBadge['label']) ?>
                    </span>
                </div>

                <?php if ($isActiveAssignment && !empty($allowedNextStatuses)): ?>
                    <form action="<?= viewUrl('/employee/orders/' . (int) $order['id'] . '/status') ?>" method="POST">
                        <?= viewCsrfField() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Chuyển tiến độ sang</label>
                            <select name="status" class="form-select">
                                <?php foreach ($allowedNextStatuses as $st): ?>
                                    <option value="<?= viewE($st) ?>">
                                        <?= viewE($statusLabels[$st] ?? $st) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 btn-sm">
                            Cập nhật trạng thái đơn
                        </button>
                    </form>
                <?php elseif (!$isActiveAssignment): ?>
                    <div class="alert alert-light border small mb-0">
                        Lượt phân công xử lý đơn hàng này đã kết thúc (trạng thái đơn: <strong><?= viewE($orderBadge['label']) ?></strong>), bạn chỉ có thể xem thông tin lịch sử.
                    </div>
                <?php else: ?>
                    <div class="alert alert-light border small mb-0">
                        Đơn hàng đang ở trạng thái <strong><?= viewE($orderBadge['label']) ?></strong> nên không thể cập nhật thêm.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-credit-card text-primary me-2"></i>Thông tin thanh toán (Chỉ xem)</h2>
            </div>
            <div class="card-body small">
                <div class="mb-2"><strong>Phương thức:</strong> <?= viewE($methodLabel) ?></div>
                <div class="mb-2">
                    <strong>Trạng thái:</strong>
                    <span class="badge <?= viewE($paymentBadge['class']) ?> ms-1">
                        <?= viewE($paymentBadge['label']) ?>
                    </span>
                </div>
                <?php if (!empty($order['transfer_content'])): ?>
                    <div class="mb-2"><strong>Nội dung CK:</strong> <span class="font-monospace"><?= viewE($order['transfer_content']) ?></span></div>
                <?php endif; ?>
                <?php if ($order['payment_method'] === 'cod' && $isUnpaidPayment && $normalizedOrderStatus !== 'cancelled'): ?>
                    <div class="alert alert-warning mb-0 mt-2">
                        <i class="bi bi-cash-coin me-1"></i>
                        Đơn COD chưa thu tiền: cần thu <strong><?= viewPrice($order['total_amount']) ?></strong> khi giao hàng (Admin sẽ xác nhận thanh toán COD).
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
