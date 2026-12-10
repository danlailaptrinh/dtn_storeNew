<?php
/**
 * Model Danh mục phía Khách hàng (Client)
 * Bảng sử dụng: categories
 */
require_once __DIR__ . '/../config/pdo.php';

/**
 * Lấy danh sách tất cả danh mục đang hiển thị cho menu và bộ lọc
 */
function getVisibleCategories()
{
    $sql = "SELECT
                category_id AS id,
                category_name AS name,
                slug,
                description
            FROM categories
            WHERE is_visible = 1
            ORDER BY category_id ASC";

    return pdo_query($sql);
}

/**
 * Lấy thông tin 1 danh mục đang hiển thị theo slug (VD: apple, samsung)
 */
function getCategoryBySlug($slug)
{
    $sql = "SELECT
                category_id AS id,
                category_name AS name,
                slug,
                description
            FROM categories
            WHERE slug = ? AND is_visible = 1
            LIMIT 1";

    return pdo_query_one($sql, $slug);
}

/**
 * Lấy thông tin 1 danh mục đang hiển thị theo ID
 */
function getCategoryById($categoryId)
{
    $sql = "SELECT
                category_id AS id,
                category_name AS name,
                slug,
                description
            FROM categories
            WHERE category_id = ? AND is_visible = 1
            LIMIT 1";

    return pdo_query_one($sql, (int) $categoryId);
}
