<?php
/**
 * Model Quản lý Sản phẩm phía Admin
 * Bảng sử dụng: products, categories, product_variants, order_details
 */
require_once __DIR__ . '/../../config/pdo.php';

/**
 * Lấy danh sách sản phẩm cho trang Quản lý sản phẩm (có tìm kiếm & lọc theo danh mục)
 */
function getAdminProductList($keyword = '', $categoryId = 0)
{
    $sql = "SELECT
                p.product_id AS id,
                p.product_name AS name,
                p.brand,
                p.category_id,
                c.category_name,
                p.image_list,
                p.is_featured,
                CASE WHEN p.status = 'dang_ban' THEN 1 ELSE 0 END AS status,
                COUNT(v.variant_id) AS variant_count,
                MIN(v.sale_price) AS min_price,
                MAX(v.sale_price) AS max_price
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN product_variants v ON p.product_id = v.product_id
            WHERE 1 = 1";

    $params = [];

    if ($keyword !== '') {
        $sql     .= " AND p.product_name LIKE ?";
        $params[] = '%' . $keyword . '%';
    }

    if ((int) $categoryId > 0) {
        $sql     .= " AND p.category_id = ?";
        $params[] = (int) $categoryId;
    }

    $sql .= " GROUP BY p.product_id, c.category_name, p.is_featured
              ORDER BY p.product_id DESC";

    return pdo_query($sql, $params);
}

/**
 * Lấy toàn bộ sản phẩm kèm tên danh mục
 */
function getAllAdminProducts()
{
    $sql = "SELECT p.*, c.category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            ORDER BY p.product_id DESC";

    return pdo_query($sql);
}

/**
 * Lấy thông tin 1 sản phẩm theo ID (kèm tên danh mục)
 */
function getAdminProductById($id)
{
    $sql = "SELECT p.*, c.category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            WHERE p.product_id = ?
            LIMIT 1";

    return pdo_query_one($sql, (int) $id);
}

/**
 * Lấy danh sách danh mục đổ vào dropdown chọn danh mục khi thêm/sửa sản phẩm
 */
function getCategoryOptionsForProduct()
{
    $sql = "SELECT category_id AS id, category_name AS name
            FROM categories
            ORDER BY category_name ASC";

    return pdo_query($sql);
}

/**
 * Tạo slug đơn giản từ tên sản phẩm và ID (VD: iphone-17-pro-16)
 */
function buildProductSlug($productName, $productId)
{
    $text = mb_strtolower(trim((string) $productName), 'UTF-8');
    $map  = [
        'a' => 'á|à|ả|ã|ạ|ă|ắ|ằ|ẳ|ẵ|ặ|â|ấ|ầ|ẩ|ẫ|ậ',
        'd' => 'đ',
        'e' => 'é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ',
        'i' => 'í|ì|ỉ|ĩ|ị',
        'o' => 'ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ',
        'u' => 'ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự',
        'y' => 'ý|ỳ|ỷ|ỹ|ỵ',
    ];

    foreach ($map as $ascii => $pattern) {
        $text = preg_replace('/(' . $pattern . ')/u', $ascii, $text) ?? $text;
    }

    $text = trim(preg_replace('/[^a-z0-9]+/', '-', $text) ?? '', '-');
    if ($text === '') {
        $text = 'san-pham';
    }

    return $text . '-' . (int) $productId;
}

/**
 * Thêm sản phẩm mới cùng với biến thể đầu tiên trong 1 Transaction
 * Trả về product_id vừa tạo
 */
function createProductWithVariant($product, $variant)
{
    $conn = pdo_get_connection();

    try {
        $conn->beginTransaction();

        // 1. Lưu thông tin sản phẩm
        $sqlProduct = "INSERT INTO products (
                            category_id, product_name, brand, description,
                            image_list, status, list_price, old_price,
                            screen, chip, promotion_label
                       ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $productId = pdo_execute_return_id(
            $sqlProduct,
            (int) $product['category_id'],
            $product['product_name'],
            $product['brand'],
            $product['description'],
            $product['image_list'],
            $product['status'],
            $product['list_price'],
            $product['old_price'],
            $product['screen'],
            $product['chip'],
            $product['promotion_label']
        );

        // Cập nhật slug duy nhất gắn kèm product_id
        $slug = buildProductSlug($product['product_name'], $productId);
        pdo_execute("UPDATE products SET slug = ? WHERE product_id = ?", $slug, $productId);

        // 2. Lưu biến thể đầu tiên
        $sqlVariant = "INSERT INTO product_variants (
                            product_id, sku, ram, storage, color,
                            sale_price, stock_quantity, is_on_sale
                       ) VALUES (?, ?, ?, ?, ?, ?, ?, 1)";

        pdo_execute(
            $sqlVariant,
            $productId,
            $variant['sku'],
            (int) $variant['ram'],
            (int) $variant['storage'],
            $variant['color'],
            $variant['sale_price'],
            (int) $variant['stock_quantity']
        );

        $conn->commit();
        return $productId;
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        throw $e;
    }
}

/**
 * Cập nhật thông tin sản phẩm theo ID
 */
function updateAdminProduct($id, $data)
{
    $sql = "UPDATE products
            SET product_name = ?,
                category_id = ?,
                brand = ?,
                description = ?,
                screen = ?,
                chip = ?,
                list_price = ?,
                old_price = ?,
                promotion_label = ?,
                status = ?,
                is_featured = ?,
                image_list = ?
            WHERE product_id = ?";

    return pdo_execute(
        $sql,
        $data['product_name'],
        (int) $data['category_id'],
        $data['brand'],
        $data['description'],
        $data['screen'],
        $data['chip'],
        $data['list_price'],
        $data['old_price'],
        $data['promotion_label'],
        $data['status'],
        (int) ($data['is_featured'] ?? 0),
        $data['image_list'],
        (int) $id
    );
}

/**
 * Kiểm tra sản phẩm đã phát sinh đơn hàng hay chưa
 */
function productHasOrders($productId)
{
    $sql = "SELECT COUNT(*)
            FROM order_details od
            INNER JOIN product_variants pv ON od.variant_id = pv.variant_id
            WHERE pv.product_id = ?";

    return (int) pdo_query_value($sql, (int) $productId) > 0;
}

/**
 * Xóa sản phẩm và toàn bộ biến thể liên quan trong Transaction
 * Trả về mã kết quả: 'ok', 'not_found', 'has_orders', hoặc 'failed'
 */
function deleteProductSafely($productId)
{
    $conn = pdo_get_connection();

    try {
        $conn->beginTransaction();

        // Khóa sản phẩm để kiểm tra tồn tại
        $stmt = $conn->prepare("SELECT product_id FROM products WHERE product_id = ? FOR UPDATE");
        $stmt->execute([(int) $productId]);
        if (!$stmt->fetchColumn()) {
            $conn->rollBack();
            return 'not_found';
        }

        // Chặn xóa nếu đã có đơn hàng
        if (productHasOrders($productId)) {
            $conn->rollBack();
            return 'has_orders';
        }

        // Xóa đánh giá (nếu có), biến thể rồi xóa sản phẩm
        pdo_execute("DELETE FROM reviews WHERE product_id = ?", (int) $productId);
        pdo_execute("DELETE FROM product_variants WHERE product_id = ?", (int) $productId);
        pdo_execute("DELETE FROM products WHERE product_id = ?", (int) $productId);

        $conn->commit();
        return 'ok';
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Lỗi xóa sản phẩm: ' . $e->getMessage());
        return 'failed';
    }
}
