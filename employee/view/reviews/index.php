<?php
$currentEmployeeId = (int) ($employeeId ?? $currentUser['user_id'] ?? $currentUser['id'] ?? 0);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1">Đánh giá khách hàng từ đơn bạn phụ trách</h1>
        <p class="text-muted small mb-0">
            Hiện có <strong><?= (int) $totalItems ?></strong> đánh giá từ các đơn hàng đã giao thành công do bạn phụ trách cuối cùng
        </p>
    </div>
</div>

<!-- TÌM KIẾM & LỌC -->
<form action="<?= viewUrl('/employee/reviews') ?>" method="GET" class="card border-0 shadow-sm mb-4">
    <input type="hidden" name="route" value="/employee/reviews">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Tìm kiếm (Mã đơn, Sản phẩm, Khách hàng, Nội dung)</label>
                <input
                    type="text"
                    name="keyword"
                    class="form-control"
                    placeholder="Nhập từ khóa..."
                    value="<?= viewE($filters['keyword'] ?? '') ?>"
                >
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Trạng thái phản hồi</label>
                <select name="reply_status" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="unreplied" <?= ($filters['reply_status'] ?? '') === 'unreplied' ? 'selected' : '' ?>>Chưa trả lời</option>
                    <option value="replied"   <?= ($filters['reply_status'] ?? '') === 'replied'   ? 'selected' : '' ?>>Đã trả lời</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Lọc</button>
                <a href="<?= viewUrl('/employee/reviews') ?>" class="btn btn-outline-secondary">Đặt lại</a>
            </div>
        </div>
    </div>
</form>

<!-- DANH SÁCH ĐÁNH GIÁ -->
<?php if (!empty($reviews)): ?>
    <div class="d-flex flex-column gap-3">
        <?php foreach ($reviews as $review): ?>
            <?php
            $hasReply    = trim((string) ($review['reply_content'] ?? '')) !== '';
            $isOwnReply  = $hasReply && (int) ($review['replied_by_id'] ?? 0) === $currentEmployeeId;
            $isOtherReply = $hasReply && !$isOwnReply;
            ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="fw-bold">
                                <?= viewE($review['product_name']) ?>
                                <a href="<?= viewUrl('/employee/orders/' . (int) $review['order_id']) ?>" class="badge bg-light text-danger border text-decoration-none ms-1">
                                    Đơn #<?= viewE($review['order_code']) ?>
                                </a>
                            </div>
                            <div class="small text-muted mt-1">
                                Khách hàng: <strong><?= viewE($review['customer_name']) ?></strong> •
                                <?= viewE(date('d/m/Y H:i', strtotime($review['created_at']))) ?>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-warning small">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <i class="bi <?= $s <= (int) $review['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                                <?php endfor; ?>
                            </span>
                            <?php if ($hasReply): ?>
                                <span class="badge bg-success">Đã trả lời</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Chưa trả lời</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="bg-light rounded p-3 small mb-3">
                        <?= nl2br(viewE($review['comment'])) ?>
                    </div>

                    <?php if ($hasReply): ?>
                        <div class="border-start border-3 border-primary bg-primary bg-opacity-10 rounded-end p-3 mb-3 small">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                <strong class="text-primary">
                                    <i class="bi bi-reply-fill me-1"></i>Phản hồi của <?= viewE($review['replied_by_name'] ?: 'Nhân viên') ?>
                                </strong>
                                <?php if (!empty($review['replied_at'])): ?>
                                    <span class="text-muted"><?= viewE(date('d/m/Y H:i', strtotime($review['replied_at']))) ?></span>
                                <?php endif; ?>
                            </div>
                            <div><?= nl2br(viewE($review['reply_content'])) ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if (!$hasReply): ?>
                        <form action="<?= viewUrl('/employee/reviews/reply') ?>" method="POST">
                            <?= viewCsrfField() ?>
                            <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Trả lời khách hàng</label>
                                <textarea
                                    name="reply_content"
                                    rows="2"
                                    class="form-control form-control-sm"
                                    minlength="5"
                                    maxlength="1000"
                                    placeholder="Nhập phản hồi hỗ trợ, cảm ơn khách hàng..."
                                    required
                                ></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="bi bi-send me-1"></i>Gửi trả lời
                            </button>
                        </form>
                    <?php elseif ($isOwnReply): ?>
                        <div class="d-flex flex-wrap gap-2 align-items-start">
                            <details class="flex-grow-1">
                                <summary class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-pencil-square me-1"></i>Sửa câu trả lời của tôi
                                </summary>
                                <form action="<?= viewUrl('/employee/reviews/reply') ?>" method="POST" class="mt-2">
                                    <?= viewCsrfField() ?>
                                    <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                    <textarea
                                        name="reply_content"
                                        rows="2"
                                        class="form-control form-control-sm mb-2"
                                        minlength="5"
                                        maxlength="1000"
                                        required
                                    ><?= viewE($review['reply_content']) ?></textarea>
                                    <button type="submit" class="btn btn-primary btn-sm">Lưu thay đổi</button>
                                </form>
                            </details>

                            <form action="<?= viewUrl('/employee/reviews/reply-delete') ?>" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa câu trả lời này?');">
                                <?= viewCsrfField() ?>
                                <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-trash me-1"></i>Xóa phản hồi
                                </button>
                            </form>
                        </div>
                    <?php elseif ($isOtherReply): ?>
                        <div class="small text-muted">
                            <i class="bi bi-lock me-1"></i>Câu trả lời này thuộc người khác, bạn không thể chỉnh sửa hoặc xóa.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center text-muted py-5">
            Chưa có đánh giá nào từ các đơn hàng đã giao thành công do bạn phụ trách.
        </div>
    </div>
<?php endif; ?>

<?php if ($totalPages > 1): ?>
    <nav class="mt-4 d-flex justify-content-center">
        <ul class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php
                $url = viewUrl('/employee/reviews?' . http_build_query(array_filter([
                    'keyword'      => $filters['keyword'] ?? '',
                    'reply_status' => $filters['reply_status'] ?? '',
                    'page'         => $i,
                ], fn($v) => $v !== '' && $v !== null)));
                ?>
                <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                    <a class="page-link" href="<?= viewE($url) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>
