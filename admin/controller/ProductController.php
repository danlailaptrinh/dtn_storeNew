<?php
/**
 * Controller Quản lý Sản phẩm & Hình ảnh phía Admin
 */
include_once __DIR__ . '/../model/Product.php';

class ProductController
{
    /**
     * Đọc mảng đường dẫn ảnh từ cột JSON image_list
     */
    private function decodeImageList($jsonText)
    {
        $decoded = json_decode((string) ($jsonText ?? '[]'), true);
        if (!is_array($decoded)) {
            return [];
        }
        $list = $decoded['anh_san_pham'] ?? $decoded;
        return is_array($list) ? array_values($list) : [];
    }

    /**
     * Xử lý upload nhiều ảnh sản phẩm vào thư mục assets/uploads/products/
     */
    private function uploadProductImages()
    {
        $savedPaths = [];
        if (empty($_FILES['images']) || !is_array($_FILES['images']['error'] ?? null)) {
            return [];
        }

        $files = $_FILES['images'];
        if (count($files['error']) > 10) {
            throw new RuntimeException('Chỉ được tải lên tối đa 10 ảnh mỗi lần.');
        }

        $uploadDir = dirname(__DIR__, 2) . '/assets/uploads/products/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

        try {
            foreach ($files['error'] as $i => $error) {
                if ($error === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if ($error !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('Có lỗi khi tải ảnh lên.');
                }

                $tmpName = $files['tmp_name'][$i];
                $size    = (int) $files['size'][$i];
                $ext     = strtolower(pathinfo((string) $files['name'][$i], PATHINFO_EXTENSION));

                if (!in_array($ext, $allowedExtensions, true)) {
                    throw new RuntimeException('Chỉ chấp nhận định dạng ảnh JPG, JPEG, PNG, WEBP.');
                }
                if ($size <= 0 || $size > 5 * 1024 * 1024) {
                    throw new RuntimeException('Dung lượng mỗi ảnh tối đa là 5MB.');
                }
                if (@getimagesize($tmpName) === false) {
                    throw new RuntimeException('File tải lên không phải là hình ảnh hợp lệ.');
                }

                $fileName = 'phone_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (!move_uploaded_file($tmpName, $uploadDir . $fileName)) {
                    throw new RuntimeException('Không thể lưu file ảnh vào máy chủ.');
                }

                $savedPaths[] = 'assets/uploads/products/' . $fileName;
            }
        } catch (Throwable $e) {
            // Dọn các ảnh đã lưu trước đó nếu có ảnh bị lỗi giữa chừng
            foreach ($savedPaths as $path) {
                $fullPath = dirname(__DIR__, 2) . '/' . $path;
                if (is_file($fullPath)) {
                    unlink($fullPath);
                }
            }
            throw $e;
        }

        return $savedPaths;
    }

    /**
     * Hiển thị danh sách sản phẩm kèm tìm kiếm, lọc theo danh mục và phân trang
     */
    public function index()
    {
        $keyword    = trim((string) ($_GET['keyword'] ?? ''));
        $categoryId = max(0, (int) ($_GET['category_id'] ?? 0));

        $products   = getAdminProductList($keyword, $categoryId);
        $categories = getCategoryOptionsForProduct();

        // Lấy ảnh đại diện đầu tiên cho từng sản phẩm
        foreach ($products as &$product) {
            $images = $this->decodeImageList($product['image_list'] ?? '[]');
            $first  = (string) ($images[0] ?? '');
            if ($first !== '' && !str_contains($first, '/')) {
                $first = 'assets/images/products/' . $first;
            }
            $product['primary_image'] = $first;
        }
        unset($product);

        // Phân trang (10 sản phẩm / trang)
        $perPage     = 10;
        $totalItems  = count($products);
        $totalPages  = max(1, (int) ceil($totalItems / $perPage));
        $currentPage = max(1, (int) ($_GET['page'] ?? 1));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset   = ($currentPage - 1) * $perPage;
        $products = array_slice($products, $offset, $perPage);

        $pageTitle   = 'Quản lý sản phẩm | ' . APP_NAME;
        $activeMenu  = 'products';
        $currentUser = viewGetUser();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/products/index.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Hiển thị form thêm sản phẩm mới
     */
    public function create()
    {
        $categories  = getCategoryOptionsForProduct();
        $pageTitle   = 'Thêm sản phẩm | ' . APP_NAME;
        $activeMenu  = 'products';
        $currentUser = viewGetUser();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/products/create.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Xử lý lưu sản phẩm mới kèm biến thể đầu tiên và hình ảnh
     */
    public function store()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Phiên làm việc không hợp lệ.');
            header('Location: ' . viewUrl('/admin/products/create'));
            exit;
        }

        // 1. Lấy dữ liệu sản phẩm
        $productName    = trim((string) ($_POST['product_name'] ?? ''));
        $categoryId     = (int) ($_POST['category_id'] ?? 0);
        $brand          = trim((string) ($_POST['brand'] ?? ''));
        $description    = trim((string) ($_POST['description'] ?? ''));
        $screen         = trim((string) ($_POST['screen'] ?? ''));
        $chip           = trim((string) ($_POST['chip'] ?? ''));
        $promotionLabel = trim((string) ($_POST['promotion_label'] ?? ''));
        $status         = ($_POST['status'] ?? 'dang_ban') === 'ngung_ban' ? 'ngung_ban' : 'dang_ban';
        $listPrice      = trim((string) ($_POST['list_price'] ?? ''));
        $oldPrice       = trim((string) ($_POST['old_price'] ?? ''));

        // 2. Lấy dữ liệu biến thể đầu tiên
        $sku       = trim((string) ($_POST['init_sku'] ?? ''));
        $color     = trim((string) ($_POST['init_color'] ?? ''));
        $ram       = filter_var($_POST['init_ram'] ?? null, FILTER_VALIDATE_INT);
        $storage   = filter_var($_POST['init_storage'] ?? null, FILTER_VALIDATE_INT);
        $stock     = filter_var($_POST['init_stock'] ?? null, FILTER_VALIDATE_INT);
        $salePrice = trim((string) ($_POST['init_sale_price'] ?? ''));

        // 3. Kiểm tra dữ liệu đầu vào bắt buộc & tính hợp lệ của giá, tồn kho, danh mục
        if ($productName === '' || mb_strlen($productName, 'UTF-8') > 255 || $categoryId <= 0 || $brand === '' || mb_strlen($brand, 'UTF-8') > 120) {
            setFlash('danger', 'Vui lòng nhập đầy đủ tên điện thoại, danh mục và thương hiệu hợp lệ.');
            header('Location: ' . viewUrl('/admin/products/create'));
            exit;
        }

        // Kiểm tra danh mục có tồn tại trong database không
        $validCatIds = array_map('intval', array_column(getCategoryOptionsForProduct(), 'id'));
        if (!in_array($categoryId, $validCatIds, true)) {
            setFlash('danger', 'Danh mục được chọn không tồn tại.');
            header('Location: ' . viewUrl('/admin/products/create'));
            exit;
        }

        // Kiểm tra giá niêm yết và giá cũ không âm
        $listPriceVal = null;
        if ($listPrice !== '') {
            if (!is_numeric($listPrice) || (float) $listPrice <= 0) {
                setFlash('danger', 'Giá niêm yết phải là số dương hợp lệ.');
                header('Location: ' . viewUrl('/admin/products/create'));
                exit;
            }
            $listPriceVal = (float) $listPrice;
        }

        $oldPriceVal = null;
        if ($oldPrice !== '') {
            if (!is_numeric($oldPrice) || (float) $oldPrice <= 0) {
                setFlash('danger', 'Giá cũ phải là số dương hợp lệ.');
                header('Location: ' . viewUrl('/admin/products/create'));
                exit;
            }
            $oldPriceVal = (float) $oldPrice;
        }

        // Kiểm tra thông tin biến thể đầu tiên
        if (
            $sku === '' || strlen($sku) > 100 || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $sku)
            || $color === '' || mb_strlen($color, 'UTF-8') > 80
            || $ram === false || $ram <= 0
            || $storage === false || $storage <= 0
            || $stock === false || $stock < 0
            || !is_numeric($salePrice) || (float) $salePrice <= 0
        ) {
            setFlash('danger', 'Thông tin biến thể đầu tiên chưa hợp lệ (RAM > 0, dung lượng > 0, giá bán > 0, tồn kho >= 0, mã SKU không dấu).');
            header('Location: ' . viewUrl('/admin/products/create'));
            exit;
        }

        $salePriceVal = (float) $salePrice;

        // Kiểm tra quan hệ hợp lý giữa giá cũ, giá niêm yết và giá bán
        if ($oldPriceVal !== null && $listPriceVal !== null && $oldPriceVal < $listPriceVal) {
            setFlash('danger', 'Giá cũ không được nhỏ hơn giá niêm yết.');
            header('Location: ' . viewUrl('/admin/products/create'));
            exit;
        }
        if ($oldPriceVal !== null && $oldPriceVal < $salePriceVal) {
            setFlash('danger', 'Giá cũ không được nhỏ hơn giá bán của biến thể.');
            header('Location: ' . viewUrl('/admin/products/create'));
            exit;
        }

        $savedImages = [];
        try {
            $savedImages = $this->uploadProductImages();

            $productData = [
                'category_id'     => $categoryId,
                'product_name'    => $productName,
                'brand'           => $brand,
                'description'     => $description,
                'image_list'      => json_encode($savedImages, JSON_UNESCAPED_SLASHES),
                'status'          => $status,
                'list_price'      => $listPriceVal,
                'old_price'       => $oldPriceVal,
                'screen'          => $screen,
                'chip'            => $chip,
                'promotion_label' => $promotionLabel,
            ];

            $variantData = [
                'sku'            => $sku,
                'ram'            => (int) $ram,
                'storage'        => (int) $storage,
                'color'          => $color,
                'sale_price'     => $salePriceVal,
                'stock_quantity' => (int) $stock,
            ];

            createProductWithVariant($productData, $variantData);

            setFlash('success', 'Thêm điện thoại mới thành công!');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        } catch (Throwable $e) {
            // Xóa file ảnh đã tải lên nếu lưu database thất bại
            foreach ($savedImages as $path) {
                $fullPath = dirname(__DIR__, 2) . '/' . $path;
                if (is_file($fullPath)) {
                    unlink($fullPath);
                }
            }
            error_log('Lỗi thêm sản phẩm: ' . $e->getMessage());
            setFlash('danger', 'Không thể lưu sản phẩm (kiểm tra mã SKU có bị trùng hoặc định dạng ảnh).');
            header('Location: ' . viewUrl('/admin/products/create'));
            exit;
        }
    }

    /**
     * Hiển thị form sửa sản phẩm
     */
    public function edit($id)
    {
        $product = getAdminProductById($id);
        if (!$product) {
            setFlash('danger', 'Không tìm thấy sản phẩm.');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        $categories  = getCategoryOptionsForProduct();
        $pageTitle   = 'Sửa sản phẩm | ' . APP_NAME;
        $activeMenu  = 'products';
        $currentUser = viewGetUser();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/products/edit.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Xử lý cập nhật thông tin sản phẩm
     */
    public function update($id)
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Phiên làm việc không hợp lệ.');
            header('Location: ' . viewUrl('/admin/products/edit/' . (int) $id));
            exit;
        }

        $old = getAdminProductById($id);
        if (!$old) {
            setFlash('danger', 'Không tìm thấy sản phẩm.');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        $productName = trim((string) ($_POST['product_name'] ?? ''));
        $categoryId  = (int) ($_POST['category_id'] ?? 0);
        $description = trim((string) ($_POST['description'] ?? ''));
        $status      = ($_POST['status'] ?? 'dang_ban') === 'ngung_ban' ? 'ngung_ban' : 'dang_ban';
        $isFeatured  = (isset($_POST['is_featured']) && (string) $_POST['is_featured'] === '1') ? 1 : 0;

        if ($productName === '' || mb_strlen($productName, 'UTF-8') > 255 || $categoryId <= 0) {
            setFlash('danger', 'Vui lòng nhập tên sản phẩm và chọn danh mục hợp lệ.');
            header('Location: ' . viewUrl('/admin/products/edit/' . (int) $id));
            exit;
        }

        // Kiểm tra danh mục được chọn có tồn tại không & đồng bộ tên thương hiệu
        $brand         = null;
        foreach (getCategoryOptionsForProduct() as $cat) {
            if ((int) $cat['id'] === $categoryId) {
                $brand = $cat['name'];
                break;
            }
        }
        if ($brand === null) {
            setFlash('danger', 'Danh mục được chọn không tồn tại.');
            header('Location: ' . viewUrl('/admin/products/edit/' . (int) $id));
            exit;
        }

        $data = [
            'product_name'    => $productName,
            'category_id'     => $categoryId,
            'brand'           => $brand,
            'description'     => $description,
            'screen'          => (string) ($old['screen'] ?? ''),
            'chip'            => (string) ($old['chip'] ?? ''),
            'list_price'      => $old['list_price'],
            'old_price'       => $old['old_price'],
            'promotion_label' => (string) ($old['promotion_label'] ?? ''),
            'status'          => $status,
            'is_featured'     => $isFeatured,
            'image_list'      => (string) ($old['image_list'] ?? '[]'),
        ];

        updateAdminProduct($id, $data);

        setFlash('success', 'Cập nhật thông tin sản phẩm thành công!');
        header('Location: ' . viewUrl('/admin/products'));
        exit;
    }

    /**
     * Hiển thị trang quản lý hình ảnh của sản phẩm
     */
    public function images($id)
    {
        $product = getAdminProductById($id);
        if (!$product) {
            setFlash('danger', 'Không tìm thấy sản phẩm.');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        $images      = $this->decodeImageList($product['image_list'] ?? '[]');
        $pageTitle   = 'Quản lý hình ảnh | ' . APP_NAME;
        $activeMenu  = 'products';
        $currentUser = viewGetUser();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/products/images.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Xử lý tải thêm ảnh cho sản phẩm
     */
    public function uploadImages($id)
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . viewUrl('/admin/products/' . (int) $id . '/images'));
            exit;
        }

        $old = getAdminProductById($id);
        if (!$old) {
            setFlash('danger', 'Không tìm thấy sản phẩm.');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        try {
            $added = $this->uploadProductImages();
            if (empty($added)) {
                setFlash('warning', 'Vui lòng chọn ít nhất 1 hình ảnh để tải lên.');
                header('Location: ' . viewUrl('/admin/products/' . (int) $id . '/images'));
                exit;
            }

            $oldImages          = $this->decodeImageList($old['image_list'] ?? '[]');
            $old['image_list']  = json_encode(array_values(array_merge($oldImages, $added)), JSON_UNESCAPED_SLASHES);
            updateAdminProduct($id, $old);

            setFlash('success', 'Đã tải ảnh lên thành công!');
        } catch (Throwable $e) {
            setFlash('danger', $e->getMessage());
        }

        header('Location: ' . viewUrl('/admin/products/' . (int) $id . '/images'));
        exit;
    }

    /**
     * Đặt 1 hình ảnh làm ảnh đại diện chính (đưa lên đầu mảng JSON)
     */
    public function setPrimaryImage($id)
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . viewUrl('/admin/products/' . (int) $id . '/images'));
            exit;
        }

        $old = getAdminProductById($id);
        if (!$old) {
            setFlash('danger', 'Không tìm thấy sản phẩm.');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        $target    = (string) ($_POST['image_path'] ?? '');
        $oldImages = $this->decodeImageList($old['image_list'] ?? '[]');

        if ($target !== '' && in_array($target, $oldImages, true)) {
            $rest              = array_values(array_diff($oldImages, [$target]));
            $old['image_list'] = json_encode(array_merge([$target], $rest), JSON_UNESCAPED_SLASHES);
            updateAdminProduct($id, $old);
            setFlash('success', 'Đã đặt ảnh đại diện chính thành công!');
        }

        header('Location: ' . viewUrl('/admin/products/' . (int) $id . '/images'));
        exit;
    }

    /**
     * Xóa 1 hình ảnh khỏi danh sách ảnh của sản phẩm
     */
    public function deleteImage($id)
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . viewUrl('/admin/products/' . (int) $id . '/images'));
            exit;
        }

        $old = getAdminProductById($id);
        if (!$old) {
            setFlash('danger', 'Không tìm thấy sản phẩm.');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        $target            = (string) ($_POST['image_path'] ?? '');
        $oldImages         = $this->decodeImageList($old['image_list'] ?? '[]');
        $remaining         = array_values(array_diff($oldImages, [$target]));
        $old['image_list'] = json_encode($remaining, JSON_UNESCAPED_SLASHES);
        updateAdminProduct($id, $old);

        setFlash('success', 'Đã xóa hình ảnh thành công!');
        header('Location: ' . viewUrl('/admin/products/' . (int) $id . '/images'));
        exit;
    }

    /**
     * Xóa sản phẩm và toàn bộ biến thể liên quan (chặn nếu đã có đơn hàng)
     */
    public function delete()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        $productId = (int) ($_POST['product_id'] ?? 0);
        if ($productId <= 0) {
            setFlash('danger', 'ID sản phẩm không hợp lệ.');
            header('Location: ' . viewUrl('/admin/products'));
            exit;
        }

        $result = deleteProductSafely($productId);
        if ($result === 'ok') {
            setFlash('success', 'Đã xóa sản phẩm thành công!');
        } elseif ($result === 'not_found') {
            setFlash('danger', 'Không tìm thấy sản phẩm.');
        } elseif ($result === 'has_orders') {
            setFlash('danger', 'Không thể xóa sản phẩm đã phát sinh đơn hàng. Vui lòng ẩn sản phẩm thay vì xóa.');
        } else {
            setFlash('danger', 'Xóa sản phẩm thất bại. Vui lòng thử lại.');
        }

        header('Location: ' . viewUrl('/admin/products'));
        exit;
    }
}
