<?php
$assignmentFilter = $filters['assignment_status'] ?? '';
if ($assignmentFilter === 'dang_xu_ly') {
    $listSummaryText = 'đơn hàng đang được phân công cho bạn xử lý';
} elseif ($assignmentFilter === 'ket_thuc') {
    $listSummaryText = 'đơn hàng đã kết thúc phân công (lịch sử)';
} else {
    $listSummaryText = 'đơn hàng (bao gồm đơn đang phụ trách và đơn đã kết thúc phân công)';
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1">Đơn hàng được giao</h1>
        <p class="text-muted small mb-0">Hiện có <strong><?= (int) $totalItems ?></strong> <?= viewE($listSummaryText) ?></p>
    </div>
</div>

<!-- TÌM KIẾM & LỌC -->
<form action="<?= viewUrl('/employee/orders') ?>" method="GET" class="card border-0 shadow-sm mb-4">
    <input type="hidden" name="route" value="/employee/orders">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Tìm kiếm (Mã đơn, Tên hoặc SĐT khách)</label>
                <input
                    type="text"
                    name="keyword"
                    class="form-control"
                    placeholder="Nhập từ khóa..."
                    value="<?= viewE($filters['keyword'] ?? '') ?>"
                >
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">Phân công</label>
                <select name="assignment_status" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="dang_xu_ly" <?= $assignmentFilter === 'dang_xu_ly' ? 'selected' : '' ?>>Đang phụ trách</option>
                    <option value="ket_thuc"   <?= $assignmentFilter === 'ket_thuc'   ? 'selected' : '' ?>>Đã kết thúc (Lịch sử)</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">Lọc theo trạng thái đơn</label>
                <select name="status" class="form-select">
                    <option value="">Tất cả trạng thái</option>
                    <option value="pending"   <?= in_array($filters['status'] ?? '', ['pending', 'cho_xac_nhan'], true) ? 'selected' : '' ?>>Chờ xác nhận</option>
                    <option value="confirmed" <?= ($filters['status'] ?? '') === 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                    <option value="shipping"  <?= ($filters['status'] ?? '') === 'shipping'  ? 'selected' : '' ?>>Đang giao hàng</option>
                    <option value="delivered" <?= ($filters['status'] ?? '') === 'delivered' ? 'selected' : '' ?>>Đã giao hàng</option>
                    <option value="cancelled" <?= ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Lọc</button>
                <a href="<?= viewUrl('/employee/orders') ?>" class="btn btn-outline-secondary" title="Đặt lại">Đặt lại</a>
            </div>
        </div>
    </div>
</form>

<!-- DANH SÁCH ĐƠN ĐƯỢC GIAO -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase">
                <tr>
                    <th>Mã đơn</th>
                    <th>Người nhận</th>
                    <th class="text-end">Tổng tiền</th>
                    <th>Thanh toán</th>
                    <th>Trạng thái đơn</th>
                    <th>Phân công</th>
                    <th>Thời gian nhận việc</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $order): ?>
                        <?php
                        $orderBadge         = viewOrderStatusBadge($order['status'] ?? 'pending');
                        $paymentBadge       = viewPaymentStatusBadge($order['payment_status'] ?? 'unpaid');
                        $methodText         = ($order['payment_method'] ?? 'cod') === 'qr_simulation' ? 'QR mô phỏng' : 'COD';
                        $isActiveAssignment = (($order['assignment_status'] ?? '') === 'dang_xu_ly');
                        $canProcess         = $isActiveAssignment && !in_array($order['status'] ?? '', ['delivered', 'cancelled'], true);
                        ?>
                        <tr>
                            <td class="fw-bold text-danger">#<?= viewE($order['order_code']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= viewE($order['receiver_name']) ?></div>
                                <div class="small text-muted"><?= viewE($order['receiver_phone']) ?></div>
                            </td>
                            <td class="text-end fw-bold text-danger"><?= viewPrice($order['total_amount']) ?></td>
                            <td>
                                <div class="small text-muted mb-1"><?= viewE($methodText) ?></div>
                                <span class="badge <?= viewE($paymentBadge['class']) ?>">
                                    <?= viewE($paymentBadge['label']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= viewE($orderBadge['class']) ?>">
                                    <?= viewE($orderBadge['label']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($isActiveAssignment): ?>
                                    <span class="badge bg-success">Đang phụ trách</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Đã kết thúc</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted">
                                <?= viewE(date('d/m/Y H:i', strtotime($order['assigned_at']))) ?>
                            </td>
                            <td class="text-end">
                                <?php if ($canProcess): ?>
                                    <a href="<?= viewUrl('/employee/orders/' . (int) $order['id']) ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-clipboard-check me-1"></i>Xem &amp; Xử lý
                                    </a>
                                <?php else: ?>
                                    <a href="<?= viewUrl('/employee/orders/' . (int) $order['id']) ?>" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-eye me-1"></i>Xem chi tiết
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Không tìm thấy đơn hàng nào phù hợp.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($totalPages > 1): ?>
    <nav class="mt-4 d-flex justify-content-center">
        <ul class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php
                $url = viewUrl('/employee/orders?' . http_build_query(array_filter([
                    'keyword'           => $filters['keyword'] ?? '',
                    'assignment_status' => $filters['assignment_status'] ?? '',
                    'status'            => $filters['status'] ?? '',
                    'page'              => $i,
                ], fn($v) => $v !== '' && $v !== null)));
                ?>
                <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                    <a class="page-link" href="<?= viewE($url) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>
