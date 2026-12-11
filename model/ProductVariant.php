<?php
/**
 * Model Biến thể sản phẩm phía Khách hàng (Client)
 * Bảng sử dụng: product_variants, products, categories
 */
require_once __DIR__ . '/../config/pdo.php';

/**
 * Định dạng hiển thị dung lượng bộ nhớ (VD: 256 -> 256GB, 1024 -> 1TB)
 */
function formatStorageText($storageGb)
{
    $storageInt = (int) $storageGb;
    if ($storageInt >= 1024 && $storageInt % 1024 === 0) {
        return ($storageInt / 1024) . 'TB';
    }
    return $storageInt . 'GB';
}

/**
 * Lấy danh sách biến thể đang mở bán của 1 sản phẩm (dùng ở trang Chi tiết sản phẩm)
 */
function getVariantsByProductId($productId)
{
    $sql = "SELECT
                variant_id,
                sku,
                ram,
                storage,
                color,
                sale_price,
                discount_price,
                stock_quantity
            FROM product_variants
            WHERE product_id = ?
              AND is_on_sale = 1
            ORDER BY ram ASC, storage ASC, variant_id ASC";

    $rows   = pdo_query($sql, (int) $productId);
    $result = [];

    foreach ($rows as $v) {
        $result[] = [
            'id'             => (int) $v['variant_id'],
            'sku'            => (string) $v['sku'],
            'ram'            => (int) $v['ram'] . 'GB',
            'storage'        => formatStorageText($v['storage']),
            'color'          => (string) $v['color'],
            'price'          => (float) $v['sale_price'],
            'sale_price'     => $v['discount_price'] !== null ? (float) $v['discount_price'] : null,
            'stock_quantity' => (int) $v['stock_quantity'],
        ];
    }

    return $result;
}

/**
 * Lấy thông tin đầy đủ 1 biến thể kèm sản phẩm & danh mục (dùng cho Giỏ hàng và Kiểm tra tồn kho)
 */
function getVariantDetailById($variantId)
{
    $sql = "SELECT
                pv.variant_id,
                pv.product_id,
                pv.sku,
                pv.ram,
                pv.storage,
                pv.color,
                pv.sale_price,
                pv.discount_price,
                pv.stock_quantity,
                pv.is_on_sale,
                p.product_name,
                p.slug AS product_slug,
                p.image_list,
                p.status AS product_status,
                p.brand,
                c.category_name,
                c.is_visible AS category_visible
            FROM product_variants pv
            INNER JOIN products p ON pv.product_id = p.product_id
            LEFT JOIN categories c ON p.category_id = c.category_id
            WHERE pv.variant_id = ?
            LIMIT 1";

    $row = pdo_query_one($sql, (int) $variantId);
    if (!$row) {
        return null;
    }

    // Tính đơn giá thực tế: ưu tiên giá giảm nếu hợp lệ
    $salePrice     = (float) $row['sale_price'];
    $discountPrice = ($row['discount_price'] !== null && (float) $row['discount_price'] > 0 && (float) $row['discount_price'] < $salePrice)
        ? (float) $row['discount_price']
        : null;

    // Lấy ảnh đại diện đầu tiên
    $decoded   = json_decode((string) ($row['image_list'] ?? '[]'), true);
    $imageList = is_array($decoded) ? ($decoded['anh_san_pham'] ?? $decoded) : [];
    $primary   = is_array($imageList) ? trim((string) ($imageList[0] ?? '')) : '';
    if ($primary !== '' && !str_contains($primary, '/')) {
        $primary = 'assets/images/products/' . $primary;
    }

    $row['unit_price']    = $discountPrice ?? $salePrice;
    $row['ram_text']      = (int) $row['ram'] . 'GB';
    $row['storage_text']  = formatStorageText($row['storage']);
    $row['primary_image'] = $primary;
    $row['product_slug']  = !empty($row['product_slug']) ? (string) $row['product_slug'] : (string) $row['product_id'];
    $row['category_name'] = (string) ($row['category_name'] ?? $row['brand'] ?? '');

    return $row;
}

/**
 * Lấy danh sách thông tin biến thể theo mảng ID (dùng khi hiển thị Giỏ hàng / Thanh toán)
 * Trả về mảng có khóa là variant_id để tra cứu nhanh
 */
function getVariantsByIds($variantIds)
{
    $cleanIds = [];
    foreach ($variantIds as $id) {
        $id = (int) $id;
        if ($id > 0) {
            $cleanIds[] = $id;
        }
    }
    $cleanIds = array_values(array_unique($cleanIds));

    if (empty($cleanIds)) {
        return [];
    }

    $result = [];
    foreach ($cleanIds as $id) {
        $variant = getVariantDetailById($id);
        if ($variant) {
            $result[$id] = $variant;
        }
    }

    return $result;
}
