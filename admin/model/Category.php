<?php
/**
 * Model Quản lý Danh mục phía Admin
 * Bảng sử dụng: categories, products
 */
require_once __DIR__ . '/../../config/pdo.php';

/**
 * Lấy danh sách tất cả danh mục (có hỗ trợ tìm kiếm theo tên, slug, mô tả)
 */
function getAllCategories($keyword = '')
{
    $sql = "SELECT
                c.category_id AS id,
                c.category_name AS name,
                c.slug,
                c.description,
                c.is_visible AS status,
                COUNT(p.product_id) AS product_count
            FROM categories c
            LEFT JOIN products p ON c.category_id = p.category_id
            WHERE 1 = 1";

    $params = [];

    if ($keyword !== '') {
        $sql     .= " AND (c.category_name LIKE ? OR c.slug LIKE ? OR c.description LIKE ?)";
        $like     = '%' . $keyword . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $sql .= " GROUP BY c.category_id, c.category_name, c.slug, c.description, c.is_visible
              ORDER BY c.category_id DESC";

    return pdo_query($sql, $params);
}

/**
 * Lấy thông tin 1 danh mục theo ID
 */
function getCategoryById($id)
{
    $sql = "SELECT
                category_id AS id,
                category_name AS name,
                slug,
                description,
                is_visible AS status
            FROM categories
            WHERE category_id = ?
            LIMIT 1";

    return pdo_query_one($sql, (int) $id);
}

/**
 * Kiểm tra slug danh mục đã tồn tại hay chưa
 */
function categorySlugExists($slug, $excludeId = null)
{
    if ($excludeId !== null) {
        $sql = "SELECT COUNT(*) FROM categories WHERE slug = ? AND category_id <> ?";
        return (int) pdo_query_value($sql, $slug, (int) $excludeId) > 0;
    }

    $sql = "SELECT COUNT(*) FROM categories WHERE slug = ?";
    return (int) pdo_query_value($sql, $slug) > 0;
}

/**
 * Chuyển chuỗi tiếng Việt có dấu thành slug không dấu dùng cho URL
 */
function convertCategoryNameToSlug($text)
{
    $text = mb_strtolower(trim((string) $text), 'UTF-8');

    $vietnameseMap = [
        'a' => 'á|à|ả|ã|ạ|ă|ắ|ằ|ẳ|ẵ|ặ|â|ấ|ầ|ẩ|ẫ|ậ',
        'd' => 'đ',
        'e' => 'é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ',
        'i' => 'í|ì|ỉ|ĩ|ị',
        'o' => 'ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ',
        'u' => 'ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự',
        'y' => 'ý|ỳ|ỷ|ỹ|ỵ',
    ];

    foreach ($vietnameseMap as $ascii => $pattern) {
        $text = preg_replace('/(' . $pattern . ')/u', $ascii, $text) ?? $text;
    }

    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? $text;
    return trim($text, '-');
}

/**
 * Tạo slug duy nhất không bị trùng trong bảng categories
 */
function createUniqueCategorySlug($name, $excludeId = null)
{
    $baseSlug = convertCategoryNameToSlug($name);
    if ($baseSlug === '') {
        $baseSlug = 'danh-muc';
    }

    $slug    = $baseSlug;
    $counter = 2;

    while (categorySlugExists($slug, $excludeId)) {
        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }

    return $slug;
}

/**
 * Thêm mới danh mục
 */
function createCategory($name, $slug, $isVisible = 1, $description = null)
{
    $sql  = "INSERT INTO categories (category_name, slug, is_visible, description)
             VALUES (?, ?, ?, ?)";
    $desc = ($description !== null && trim($description) !== '') ? trim($description) : null;

    return pdo_execute_return_id($sql, $name, $slug, ((int) $isVisible === 1 ? 1 : 0), $desc);
}

/**
 * Cập nhật thông tin danh mục
 */
function updateCategory($id, $name, $slug, $isVisible = 1, $description = null)
{
    $sql  = "UPDATE categories
             SET category_name = ?, slug = ?, is_visible = ?, description = ?
             WHERE category_id = ?";
    $desc = ($description !== null && trim($description) !== '') ? trim($description) : null;

    return pdo_execute($sql, $name, $slug, ((int) $isVisible === 1 ? 1 : 0), $desc, (int) $id);
}

/**
 * Đếm số sản phẩm đang thuộc danh mục (dùng để chặn xóa danh mục có sản phẩm)
 */
function countProductsInCategory($id)
{
    $sql = "SELECT COUNT(*) FROM products WHERE category_id = ?";
    return (int) pdo_query_value($sql, (int) $id);
}

/**
 * Xóa danh mục an toàn trong Transaction (chặn xóa nếu đang có sản phẩm thuộc danh mục)
 * Trả về true nếu xóa thành công, false nếu không tìm thấy hoặc còn sản phẩm
 */
function deleteCategory($id)
{
    $conn = pdo_get_connection();

    try {
        $conn->beginTransaction();

        $stmt = $conn->prepare("SELECT category_id FROM categories WHERE category_id = ? FOR UPDATE");
        $stmt->execute([(int) $id]);
        if (!$stmt->fetchColumn()) {
            $conn->rollBack();
            return false;
        }

        if (countProductsInCategory($id) > 0) {
            $conn->rollBack();
            return false;
        }

        pdo_execute("DELETE FROM categories WHERE category_id = ?", (int) $id);
        $conn->commit();
        return true;
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Lỗi xóa danh mục: ' . $e->getMessage());
        return false;
    }
}
