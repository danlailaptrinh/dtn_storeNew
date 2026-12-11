<?php
/**
 * Model Quản lý Biến thể & Tồn kho phía Admin
 * Bảng sử dụng: product_variants, products, order_details
 */
require_once __DIR__ . '/../../config/pdo.php';

/**
 * Lấy danh sách tất cả biến thể của 1 sản phẩm
 */
function getAdminVariantsByProductId($productId)
{
    $sql = "SELECT *
            FROM product_variants
            WHERE product_id = ?
            ORDER BY variant_id DESC";

    return pdo_query($sql, (int) $productId);
}

/**
 * Lấy thông tin 1 biến thể theo ID
 */
function getAdminVariantById($variantId)
{
    $sql = "SELECT *
            FROM product_variants
            WHERE variant_id = ?
            LIMIT 1";

    return pdo_query_one($sql, (int) $variantId);
}

/**
 * Kiểm tra tổ hợp (RAM + Dung lượng + Màu sắc) đã tồn tại trong cùng sản phẩm chưa
 * Nếu truyền $excludeVariantId (khi sửa) sẽ bỏ qua chính biến thể đó
 */
function variantCombinationExists($productId, $ram, $storage, $color, $excludeVariantId = null)
{
    if ($excludeVariantId !== null) {
        $sql = "SELECT COUNT(*)
                FROM product_variants
                WHERE product_id = ?
                  AND ram = ?
                  AND storage = ?
                  AND LOWER(TRIM(color)) = LOWER(?)
                  AND variant_id <> ?";

        return (int) pdo_query_value($sql, (int) $productId, (int) $ram, (int) $storage, trim($color), (int) $excludeVariantId) > 0;
    }

    $sql = "SELECT COUNT(*)
            FROM product_variants
            WHERE product_id = ?
              AND ram = ?
              AND storage = ?
              AND LOWER(TRIM(color)) = LOWER(?)";

    return (int) pdo_query_value($sql, (int) $productId, (int) $ram, (int) $storage, trim($color)) > 0;
}

/**
 * Kiểm tra mã SKU đã tồn tại trong bảng product_variants chưa
 * Nếu truyền $excludeVariantId (khi sửa) sẽ bỏ qua chính biến thể đó
 */
function variantSkuExists($sku, $excludeVariantId = null)
{
    if ($excludeVariantId !== null) {
        $sql = "SELECT COUNT(*) FROM product_variants WHERE sku = ? AND variant_id <> ?";
        return (int) pdo_query_value($sql, trim($sku), (int) $excludeVariantId) > 0;
    }

    $sql = "SELECT COUNT(*) FROM product_variants WHERE sku = ?";
    return (int) pdo_query_value($sql, trim($sku)) > 0;
}

/**
 * Thêm mới 1 biến thể cho sản phẩm
 */
function createAdminVariant($productId, $data)
{
    $stock = max(0, (int) $data['stock_quantity']);
    $price = max(0, (float) $data['sale_price']);

    $sql = "INSERT INTO product_variants
                (product_id, sku, ram, storage, color, sale_price, stock_quantity, is_on_sale)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?)";

    return pdo_execute_return_id(
        $sql,
        (int) $productId,
        $data['sku'],
        (int) $data['ram'],
        (int) $data['storage'],
        $data['color'],
        $price,
        $stock,
        (int) $data['is_on_sale']
    );
}

/**
 * Cập nhật thông tin biến thể (cấu hình, SKU, giá bán, tồn kho, trạng thái) trong Transaction
 * Khóa bản ghi biến thể để tránh ghi đè tồn kho sai khi có đơn hàng đang đặt đồng thời
 */
function updateAdminVariant($variantId, $data)
{
    $stock = (int) $data['stock_quantity'];
    $price = (float) $data['sale_price'];
    if ($stock < 0 || $price <= 0) {
        throw new InvalidArgumentException('Giá bán phải lớn hơn 0 và tồn kho không được âm.');
    }

    $conn = pdo_get_connection();

    try {
        $conn->beginTransaction();

        $stmt = $conn->prepare("SELECT variant_id FROM product_variants WHERE variant_id = ? FOR UPDATE");
        $stmt->execute([(int) $variantId]);
        if (!$stmt->fetchColumn()) {
            $conn->rollBack();
            return false;
        }

        $sql = "UPDATE product_variants
                SET sku = ?,
                    ram = ?,
                    storage = ?,
                    color = ?,
                    sale_price = ?,
                    stock_quantity = ?,
                    is_on_sale = ?
                WHERE variant_id = ?";

        $ok = pdo_execute(
            $sql,
            $data['sku'],
            (int) $data['ram'],
            (int) $data['storage'],
            $data['color'],
            $price,
            $stock,
            (int) $data['is_on_sale'],
            (int) $variantId
        );

        $conn->commit();
        return $ok;
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        throw $e;
    }
}

/**
 * Đếm số lượng biến thể của 1 sản phẩm
 */
function countAdminVariantsByProductId($productId)
{
    $sql = "SELECT COUNT(*) FROM product_variants WHERE product_id = ?";
    return (int) pdo_query_value($sql, (int) $productId);
}

/**
 * Kiểm tra biến thể đã có trong đơn hàng nào chưa
 */
function variantHasOrders($variantId)
{
    $sql = "SELECT COUNT(*) FROM order_details WHERE variant_id = ?";
    return (int) pdo_query_value($sql, (int) $variantId) > 0;
}

/**
 * Xóa biến thể an toàn trong Transaction
 * Không cho xóa biến thể cuối cùng của sản phẩm hoặc biến thể đã phát sinh đơn hàng
 * Trả về mã kết quả: 'ok', 'not_found', 'last_variant', 'has_orders', hoặc 'failed'
 */
function deleteVariantSafely($variantId)
{
    $variant = getAdminVariantById($variantId);
    if (!$variant) {
        return 'not_found';
    }

    $productId = (int) $variant['product_id'];
    $conn      = pdo_get_connection();

    try {
        $conn->beginTransaction();

        // Khóa sản phẩm để tránh 2 yêu cầu xóa biến thể cùng lúc
        $stmt = $conn->prepare("SELECT product_id FROM products WHERE product_id = ? FOR UPDATE");
        $stmt->execute([$productId]);

        if (countAdminVariantsByProductId($productId) <= 1) {
            $conn->rollBack();
            return 'last_variant';
        }

        if (variantHasOrders($variantId)) {
            $conn->rollBack();
            return 'has_orders';
        }

        pdo_execute("DELETE FROM product_variants WHERE variant_id = ?", (int) $variantId);

        $conn->commit();
        return 'ok';
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Lỗi xóa biến thể: ' . $e->getMessage());
        return 'failed';
    }
}
