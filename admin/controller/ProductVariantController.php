<?php
/**
 * Controller Quản lý Biến thể & Tồn kho phía Admin
 */
include_once __DIR__ . '/../model/Product.php';
include_once __DIR__ . '/../model/ProductVariant.php';

class ProductVariantController
{
    /**
     * Hiển thị danh sách biến thể và form thêm biến thể mới cho 1 sản phẩm
     */
    public function index($productId)
    {
        $product = getAdminProductById($productId);
        if (!$product) {
            setFlash('danger', 'Không tìm thấy sản phẩm.');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        $variants    = getAdminVariantsByProductId($productId);
        $activeMenu  = 'products';
        $pageTitle   = 'Quản lý biến thể | ' . APP_NAME;
        $currentUser = viewGetUser();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/variants/index.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Xử lý thêm biến thể mới
     */
    public function store($productId)
    {
        $redirectUrl = viewUrl('/admin/products/' . (int) $productId . '/variants');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        if (!getAdminProductById($productId)) {
            setFlash('danger', 'Không tìm thấy sản phẩm.');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        $sku        = trim((string) ($_POST['sku'] ?? ''));
        $color      = trim((string) ($_POST['color'] ?? ''));
        $ram        = filter_var($_POST['ram'] ?? null, FILTER_VALIDATE_INT);
        $storage    = filter_var($_POST['storage'] ?? null, FILTER_VALIDATE_INT);
        $stock      = filter_var($_POST['stock_quantity'] ?? null, FILTER_VALIDATE_INT);
        $salePrice  = trim((string) ($_POST['sale_price'] ?? ''));
        $isOnSale   = ((string) ($_POST['is_on_sale'] ?? '1') === '0') ? 0 : 1;

        if (
            $sku === '' || strlen($sku) > 100 || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $sku)
            || $color === '' || mb_strlen($color, 'UTF-8') > 80
            || $ram === false || $ram <= 0
            || $storage === false || $storage <= 0
            || $stock === false || $stock < 0
            || !is_numeric($salePrice) || (float) $salePrice <= 0
        ) {
            setFlash('danger', 'Thông tin biến thể chưa hợp lệ (RAM > 0, dung lượng > 0, màu sắc không rỗng, giá bán > 0, tồn kho >= 0, mã SKU không dấu).');
            header('Location: ' . $redirectUrl);
            exit;
        }

        if (variantSkuExists($sku)) {
            setFlash('danger', 'Mã SKU "' . $sku . '" đã được sử dụng cho biến thể khác.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        if (variantCombinationExists($productId, (int) $ram, (int) $storage, $color)) {
            setFlash('danger', 'Biến thể có cùng RAM, dung lượng và màu sắc đã tồn tại.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        try {
            createAdminVariant($productId, [
                'sku'            => $sku,
                'ram'            => (int) $ram,
                'storage'        => (int) $storage,
                'color'          => $color,
                'sale_price'     => (float) $salePrice,
                'stock_quantity' => (int) $stock,
                'is_on_sale'     => $isOnSale,
            ]);

            setFlash('success', 'Đã thêm biến thể mới thành công!');
        } catch (PDOException $e) {
            error_log('Lỗi thêm biến thể: ' . $e->getMessage());
            setFlash('danger', 'Không thể lưu biến thể, có thể mã SKU đã được sử dụng.');
        }

        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * Hiển thị form sửa biến thể
     */
    public function edit($variantId)
    {
        $variant = getAdminVariantById($variantId);
        if (!$variant) {
            setFlash('danger', 'Không tìm thấy biến thể.');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        $product = getAdminProductById((int) $variant['product_id']);
        if (!$product) {
            setFlash('danger', 'Không tìm thấy sản phẩm.');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        $activeMenu  = 'products';
        $pageTitle   = 'Sửa biến thể | ' . APP_NAME;
        $currentUser = viewGetUser();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/variants/edit.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Xử lý cập nhật biến thể & số lượng tồn kho
     */
    public function update($variantId)
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . viewUrl('/admin/variants/edit/' . (int) $variantId));
            exit;
        }

        $variant = getAdminVariantById($variantId);
        if (!$variant) {
            setFlash('danger', 'Không tìm thấy biến thể.');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        $productId = (int) $variant['product_id'];
        $editUrl   = viewUrl('/admin/variants/edit/' . (int) $variantId);
        $listUrl   = viewUrl('/admin/products/' . $productId . '/variants');

        $sku       = trim((string) ($_POST['sku'] ?? ''));
        $color     = trim((string) ($_POST['color'] ?? ''));
        $ram       = filter_var($_POST['ram'] ?? null, FILTER_VALIDATE_INT);
        $storage   = filter_var($_POST['storage'] ?? null, FILTER_VALIDATE_INT);
        $stock     = filter_var($_POST['stock_quantity'] ?? null, FILTER_VALIDATE_INT);
        $salePrice = trim((string) ($_POST['sale_price'] ?? ''));
        $isOnSale  = ((string) ($_POST['is_on_sale'] ?? '1') === '0') ? 0 : 1;

        if (
            $sku === '' || strlen($sku) > 100 || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $sku)
            || $color === '' || mb_strlen($color, 'UTF-8') > 80
            || $ram === false || $ram <= 0
            || $storage === false || $storage <= 0
            || $stock === false || $stock < 0
            || !is_numeric($salePrice) || (float) $salePrice <= 0
        ) {
            setFlash('danger', 'Thông tin biến thể chưa hợp lệ (RAM > 0, dung lượng > 0, màu sắc không rỗng, giá bán > 0, tồn kho >= 0, mã SKU không dấu).');
            header('Location: ' . $editUrl);
            exit;
        }

        if (variantSkuExists($sku, (int) $variantId)) {
            setFlash('danger', 'Mã SKU "' . $sku . '" đã được sử dụng cho biến thể khác.');
            header('Location: ' . $editUrl);
            exit;
        }

        if (variantCombinationExists($productId, (int) $ram, (int) $storage, $color, (int) $variantId)) {
            setFlash('danger', 'Biến thể có cùng RAM, dung lượng và màu sắc đã tồn tại.');
            header('Location: ' . $editUrl);
            exit;
        }

        try {
            updateAdminVariant($variantId, [
                'sku'            => $sku,
                'ram'            => (int) $ram,
                'storage'        => (int) $storage,
                'color'          => $color,
                'sale_price'     => (float) $salePrice,
                'stock_quantity' => (int) $stock,
                'is_on_sale'     => $isOnSale,
            ]);

            setFlash('success', 'Cập nhật biến thể thành công!');
            header('Location: ' . $listUrl);
            exit;
        } catch (PDOException $e) {
            error_log('Lỗi cập nhật biến thể: ' . $e->getMessage());
            setFlash('danger', 'Không thể cập nhật biến thể, có thể mã SKU đã được sử dụng.');
            header('Location: ' . $editUrl);
            exit;
        }
    }

    /**
     * Xử lý xóa biến thể (chặn xóa biến thể cuối hoặc đã có đơn hàng)
     */
    public function delete()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        $variantId = (int) ($_POST['variant_id'] ?? 0);
        $variant   = getAdminVariantById($variantId);

        if (!$variant) {
            setFlash('danger', 'Không tìm thấy biến thể.');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        $listUrl = viewUrl('/admin/products/' . (int) $variant['product_id'] . '/variants');
        $result  = deleteVariantSafely($variantId);

        if ($result === 'ok') {
            setFlash('success', 'Đã xóa biến thể thành công!');
        } elseif ($result === 'last_variant') {
            setFlash('danger', 'Không thể xóa biến thể cuối cùng của sản phẩm.');
        } elseif ($result === 'has_orders') {
            setFlash('danger', 'Không thể xóa biến thể đã phát sinh đơn hàng.');
        } else {
            setFlash('danger', 'Xóa biến thể thất bại.');
        }

        header('Location: ' . $listUrl);
        exit;
    }
}
