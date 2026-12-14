<?php
/**
 * Controller Giỏ hàng phía Khách hàng (Client)
 * Lưu giỏ hàng cơ bản trong $_SESSION['cart'] dạng [variant_id => quantity]
 */
include_once __DIR__ . '/../model/Category.php';
include_once __DIR__ . '/../model/ProductVariant.php';

class CartController
{
    /**
     * Hiển thị trang giỏ hàng (/cart)
     */
    public function index()
    {
        requireClientLogin('Vui lòng đăng nhập để sử dụng chức năng giỏ hàng.');

        $navCategories = getVisibleCategories();
        $sessionCart   = (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) ? $_SESSION['cart'] : [];

        $cartItems  = [];
        $grandTotal = 0.0;

        if (!empty($sessionCart)) {
            $variantsMap = getVariantsByIds(array_keys($sessionCart));

            foreach ($sessionCart as $variantId => $qty) {
                $variantId = (int) $variantId;
                $qty       = (int) $qty;

                // Loại bỏ biến thể không còn tồn tại hoặc ngừng bán
                if ($qty <= 0 || !isset($variantsMap[$variantId])) {
                    unset($_SESSION['cart'][$variantId]);
                    continue;
                }

                $v = $variantsMap[$variantId];
                if ($v['product_status'] !== 'dang_ban' || (int) $v['is_on_sale'] !== 1 || (int) ($v['category_visible'] ?? 0) !== 1 || (int) $v['stock_quantity'] <= 0) {
                    unset($_SESSION['cart'][$variantId]);
                    continue;
                }

                // Không để số lượng vượt quá tồn kho thực tế
                if ($qty > (int) $v['stock_quantity']) {
                    $qty                         = (int) $v['stock_quantity'];
                    $_SESSION['cart'][$variantId] = $qty;
                }

                $subtotal    = (float) $v['unit_price'] * $qty;
                $grandTotal += $subtotal;

                $cartItems[] = [
                    'variant_id'     => $variantId,
                    'product_name'   => $v['product_name'],
                    'product_slug'   => $v['product_slug'],
                    'category_name'  => $v['category_name'],
                    'primary_image'  => $v['primary_image'],
                    'ram'            => $v['ram_text'],
                    'storage'        => $v['storage_text'],
                    'color'          => $v['color'],
                    'unit_price'     => (float) $v['unit_price'],
                    'quantity'       => $qty,
                    'stock_quantity' => (int) $v['stock_quantity'],
                    'subtotal'       => $subtotal,
                ];
            }
        }

        $pageTitle = 'Giỏ hàng | ' . APP_NAME;

        include APP_PATH . '/client/layout/header.php';
        include APP_PATH . '/client/cart/index.php';
        include APP_PATH . '/client/layout/footer.php';
    }

    /**
     * Thêm biến thể sản phẩm vào giỏ hàng (/cart/add)
     */
    public function add()
    {
        requireClientLogin('Vui lòng đăng nhập để sử dụng chức năng giỏ hàng.');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . viewUrl('/cart'));
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Phiên làm việc không hợp lệ, vui lòng thử lại.');
            header('Location: ' . viewUrl('/products'));
            exit;
        }

        $variantId = (int) ($_POST['variant_id'] ?? 0);
        $quantity  = (int) ($_POST['quantity'] ?? 1);

        if ($variantId <= 0 || $quantity <= 0) {
            setFlash('danger', 'Vui lòng chọn phiên bản sản phẩm và số lượng hợp lệ.');
            header('Location: ' . viewUrl('/products'));
            exit;
        }

        // Kiểm tra biến thể trong database
        $variant = getVariantDetailById($variantId);
        if (!$variant || $variant['product_status'] !== 'dang_ban' || (int) $variant['is_on_sale'] !== 1 || (int) ($variant['category_visible'] ?? 0) !== 1) {
            setFlash('danger', 'Phiên bản sản phẩm không tồn tại hoặc đã ngừng bán.');
            header('Location: ' . viewUrl('/products'));
            exit;
        }

        $productUrl = viewUrl('/product/' . $variant['product_slug']);
        $stock      = (int) $variant['stock_quantity'];

        if ($stock <= 0) {
            setFlash('danger', 'Phiên bản sản phẩm này hiện đã hết hàng.');
            header('Location: ' . $productUrl);
            exit;
        }

        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $currentQty = (int) ($_SESSION['cart'][$variantId] ?? 0);
        $newQty     = $currentQty + $quantity;

        if ($newQty > $stock) {
            setFlash('danger', 'Số lượng đặt vượt quá tồn kho hiện có (chỉ còn ' . $stock . ' máy trong kho).');
            header('Location: ' . $productUrl);
            exit;
        }

        $_SESSION['cart'][$variantId] = $newQty;
        setFlash('success', 'Đã thêm "' . $variant['product_name'] . '" vào giỏ hàng!');

        header('Location: ' . viewUrl('/cart'));
        exit;
    }

    /**
     * Cập nhật số lượng các sản phẩm trong giỏ hàng (/cart/update)
     */
    public function update()
    {
        requireClientLogin('Vui lòng đăng nhập để sử dụng chức năng giỏ hàng.');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . viewUrl('/cart'));
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Phiên làm việc không hợp lệ.');
            header('Location: ' . viewUrl('/cart'));
            exit;
        }

        $quantities = $_POST['quantities'] ?? [];
        if (!is_array($quantities)) {
            header('Location: ' . viewUrl('/cart'));
            exit;
        }

        $warnings = [];

        foreach ($quantities as $variantId => $qty) {
            $variantId = (int) $variantId;
            $qty       = (int) $qty;

            if ($variantId <= 0 || !isset($_SESSION['cart'][$variantId])) {
                continue;
            }

            if ($qty <= 0) {
                unset($_SESSION['cart'][$variantId]);
                continue;
            }

            $variant = getVariantDetailById($variantId);
            if (!$variant || $variant['product_status'] !== 'dang_ban' || (int) $variant['is_on_sale'] !== 1 || (int) ($variant['category_visible'] ?? 0) !== 1 || (int) $variant['stock_quantity'] <= 0) {
                unset($_SESSION['cart'][$variantId]);
                $warnings[] = 'Một sản phẩm đã hết hàng hoặc ngừng bán nên được xóa khỏi giỏ.';
                continue;
            }

            $stock = (int) $variant['stock_quantity'];
            if ($qty > $stock) {
                $_SESSION['cart'][$variantId] = $stock;
                $warnings[]                   = $variant['product_name'] . ' chỉ còn ' . $stock . ' máy trong kho.';
            } else {
                $_SESSION['cart'][$variantId] = $qty;
            }
        }

        if (!empty($warnings)) {
            setFlash('warning', 'Đã cập nhật giỏ hàng. Lưu ý: ' . implode(' ', $warnings));
        } else {
            setFlash('success', 'Cập nhật giỏ hàng thành công!');
        }

        header('Location: ' . viewUrl('/cart'));
        exit;
    }

    /**
     * Xóa 1 biến thể sản phẩm khỏi giỏ hàng (/cart/remove)
     */
    public function remove()
    {
        requireClientLogin('Vui lòng đăng nhập để sử dụng chức năng giỏ hàng.');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . viewUrl('/cart'));
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Phiên làm việc không hợp lệ.');
            header('Location: ' . viewUrl('/cart'));
            exit;
        }

        $variantId = (int) ($_POST['variant_id'] ?? 0);
        if ($variantId > 0 && isset($_SESSION['cart'][$variantId])) {
            unset($_SESSION['cart'][$variantId]);
            setFlash('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
        }

        header('Location: ' . viewUrl('/cart'));
        exit;
    }
}
