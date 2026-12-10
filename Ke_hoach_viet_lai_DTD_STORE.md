# KẾ HOẠCH VIẾT LẠI DỰ ÁN DTD STORE

## 1. Mục tiêu

Viết lại code của dự án DTD STORE theo phong cách đơn giản, dễ đọc và
phù hợp với người mới học PHP MVC, tham khảo cách tổ chức và cách viết
code trong dự án `DuAnMau`.

Mục tiêu là hoàn thiện các chức năng của website và giúp thành viên
trong nhóm có thể hiểu, chỉnh sửa, trình bày và bảo vệ đồ án.

**Yêu cầu quan trọng nhất: Giữ nguyên cấu trúc cây thư mục hiện tại của
DTD STORE.**

Không chuyển dự án sang một kiến trúc thư mục mới và không sao chép
nguyên cấu trúc thư mục của `DuAnMau`.

------------------------------------------------------------------------

## 2. Nguyên tắc bắt buộc

### 2.1. Giữ nguyên cấu trúc thư mục

-   Giữ nguyên cấu trúc thư mục hiện tại của DTD STORE.
-   Không tự ý đổi tên, di chuyển hoặc xóa các thư mục và file hiện có.
-   Giữ nguyên vị trí các thư mục như `controller`, `model`, `view`,
    `config`, `assets` và các thư mục con đang có trong dự án.
-   Giữ nguyên vị trí các file điều hướng, cấu hình, kết nối database và
    các file khởi chạy hiện tại.
-   Chỉ tạo file mới khi thực sự cần thiết. File mới phải được đặt đúng
    vị trí theo cấu trúc hiện tại.
-   Trước khi sửa, phải đọc cấu trúc thực tế của dự án. Không được tự
    giả định rằng dự án có một file hoặc thư mục nào đó nếu chưa kiểm
    tra.

### 2.2. Viết code theo phong cách người mới học

Tham khảo phong cách đơn giản trong `DuAnMau`, ưu tiên:

-   Điều hướng bằng `switch-case` nếu phù hợp với cách tổ chức hiện tại.
-   Controller có các hàm xử lý rõ ràng, dễ theo dõi.
-   Model sử dụng PDO và câu lệnh SQL dễ đọc.
-   View sử dụng PHP kết hợp HTML.
-   Dùng `include` hoặc `include_once` để nhúng các thành phần giao
    diện.
-   Sử dụng GET, POST và SESSION ở mức cơ bản.
-   Đặt tên biến, hàm và tham số nhất quán, dễ hiểu.
-   Viết chú thích tiếng Việt ở những đoạn xử lý quan trọng.
-   Ưu tiên code tường minh, không viết quá ngắn hoặc dùng kỹ thuật khó
    hiểu.

Hạn chế sử dụng các kỹ thuật nâng cao nếu không thật sự cần thiết, chẳng
hạn:

-   Middleware phức tạp.
-   BaseController hoặc hệ thống kế thừa nhiều tầng.
-   Dependency Injection phức tạp.
-   Interface, Trait hoặc Abstract Class không cần thiết.
-   Router dùng regex phức tạp.
-   Autoload hoặc Composer nếu dự án hiện tại không cần.
-   Các lớp trừu tượng và mẫu thiết kế làm code khó hiểu hơn.

Không được đơn giản hóa bằng cách làm mất chức năng hoặc làm sai nghiệp
vụ.

### 2.3. Những phần phải giữ lại

-   Giữ nguyên database hiện tại, tên bảng, tên cột và quan hệ dữ liệu,
    trừ khi phát hiện lỗi thực sự cần sửa.
-   Giữ nguyên giao diện hiện tại, CSS, JavaScript, hình ảnh, icon và
    các tài nguyên.
-   Giữ nguyên các đường dẫn URL đang được sử dụng nếu có thể.
-   Giữ nguyên các vai trò Customer, Admin và Employee.
-   Giữ lại những chức năng đang hoạt động tốt.
-   Không xóa dữ liệu hoặc chức năng chỉ vì muốn viết lại code đơn giản
    hơn.

Nếu cần thay đổi database, URL, cấu trúc file hoặc cách gọi hàm, phải
nêu rõ lý do và cập nhật tất cả phần liên quan.

------------------------------------------------------------------------

## 3. Yêu cầu về chức năng

Hãy kiểm tra và hoàn thiện các chức năng thực tế đang có trong dự án.
Không tự ý tạo ra nghiệp vụ không phù hợp với database hoặc yêu cầu hiện
tại.

### 3.1. Khách hàng (Customer)

Kiểm tra và hoàn thiện các chức năng:

-   Xem trang chủ.
-   Xem danh sách sản phẩm.
-   Xem chi tiết sản phẩm.
-   Xem sản phẩm theo danh mục.
-   Tìm kiếm và lọc sản phẩm nếu dự án đã có chức năng này.
-   Đăng ký tài khoản.
-   Đăng nhập và đăng xuất.
-   Cập nhật thông tin tài khoản.
-   Thêm sản phẩm vào giỏ hàng.
-   Cập nhật số lượng và xóa sản phẩm khỏi giỏ hàng.
-   Đặt hàng.
-   Thanh toán theo phương thức dự án hỗ trợ.
-   Xem lịch sử đơn hàng.
-   Xem chi tiết đơn hàng và trạng thái đơn hàng.
-   Đánh giá sản phẩm nếu đã có nghiệp vụ này.

### 3.2. Quản trị viên (Admin)

Kiểm tra và hoàn thiện:

-   Đăng nhập và phân quyền Admin.
-   Trang tổng quan nếu dự án có.
-   Quản lý danh mục.
-   Quản lý sản phẩm.
-   Quản lý biến thể sản phẩm như RAM, dung lượng, màu sắc nếu database
    hỗ trợ.
-   Quản lý số lượng tồn kho.
-   Quản lý đơn hàng.
-   Quản lý tài khoản khách hàng và nhân viên.
-   Quản lý đánh giá nếu dự án có.
-   Các chức năng thống kê đang có trong dự án.

### 3.3. Nhân viên (Employee)

Kiểm tra và hoàn thiện:

-   Đăng nhập và phân quyền nhân viên.
-   Xem danh sách đơn hàng được phép quản lý.
-   Xem chi tiết đơn hàng.
-   Cập nhật trạng thái đơn hàng theo quyền hạn và nghiệp vụ hiện tại.
-   Các chức năng khác đã được thiết kế cho nhân viên trong dự án.

### 3.4. Quy tắc nghiệp vụ

-   Không cho phép đặt hàng với sản phẩm hoặc biến thể không tồn tại.
-   Kiểm tra số lượng đặt hàng với tồn kho.
-   Khi đặt hàng thành công, cập nhật tồn kho đúng cách.
-   Không để đơn hàng bị trừ tồn kho nhiều lần do thao tác lặp.
-   Tổng tiền đơn hàng phải được tính từ dữ liệu hợp lệ, không tin trực
    tiếp vào tổng tiền do trình duyệt gửi lên.
-   Trạng thái đơn hàng phải nhất quán giữa Model, Controller, View và
    database.
-   Không tự ý đổi tên trạng thái nếu chưa rà soát toàn bộ nơi sử dụng.
-   Các chức năng phải xử lý trường hợp dữ liệu rỗng, ID không tồn tại
    và thao tác thất bại.

------------------------------------------------------------------------

## 4. Yêu cầu kỹ thuật cơ bản

Không yêu cầu xây dựng hệ thống bảo mật nâng cao, nhưng không được bỏ
qua các biện pháp cơ bản cần thiết để chức năng hoạt động đúng:

-   Sử dụng PDO Prepared Statements khi truyền dữ liệu vào câu lệnh SQL.
-   Không ghép trực tiếp dữ liệu người dùng vào câu SQL.
-   Sử dụng `password_hash()` khi lưu mật khẩu và `password_verify()`
    khi kiểm tra mật khẩu.
-   Kiểm tra SESSION khi người dùng truy cập chức năng cần đăng nhập.
-   Kiểm tra vai trò cơ bản đối với khu vực Admin và Employee.
-   Kiểm tra dữ liệu đầu vào ở những chức năng quan trọng.
-   Hiển thị thông báo thành công hoặc thất bại dễ hiểu.
-   Không để lỗi PHP hoặc lỗi SQL xuất hiện trực tiếp trên giao diện
    người dùng trong quá trình sử dụng bình thường.

Ưu tiên cách viết đơn giản, dễ giải thích; không tự xây dựng một hệ
thống bảo mật phức tạp nếu dự án không cần.

------------------------------------------------------------------------

## 5. Quy trình thực hiện

**Không được sửa toàn bộ dự án cùng một lúc.** Hãy thực hiện theo từng
giai đoạn, kiểm tra kết quả rồi mới chuyển sang giai đoạn tiếp theo.

### Giai đoạn 1: Phân tích dự án

1.  Đọc toàn bộ cấu trúc thư mục hiện tại của DTD STORE.
2.  Đọc các file quan trọng: file khởi chạy, file điều hướng, cấu hình,
    kết nối database, Controller, Model và View.
3.  Đọc file SQL để hiểu bảng, cột, khóa chính, khóa ngoại và dữ liệu.
4.  Đối chiếu với `DuAnMau` để xác định phong cách code đơn giản có thể
    áp dụng.
5.  Liệt kê chức năng đã hoạt động, chức năng lỗi và chức năng chưa hoàn
    thiện.
6.  Đề xuất cách viết lại từng phần nhưng phải giữ nguyên cấu trúc thư
    mục DTD STORE.
7.  Liệt kê các file dự kiến cần sửa và lý do sửa.

**Ở giai đoạn này chỉ phân tích và lập kế hoạch. Chưa sửa code. Chờ
người dùng xác nhận trước khi thực hiện.**

### Giai đoạn 2: Kết nối database và Model

-   Rà soát cách kết nối PDO hiện tại.
-   Đơn giản hóa cách gọi truy vấn database nếu cần.
-   Viết lại Model theo phong cách dễ đọc.
-   Mỗi hàm Model nên thực hiện một nhiệm vụ rõ ràng.
-   Dùng Prepared Statements.
-   Giữ nguyên tên bảng và cột của database.
-   Kiểm tra từng hàm truy vấn, thêm, sửa, xóa và lấy dữ liệu.

### Giai đoạn 3: Client

-   Rà soát file điều hướng phía khách hàng.
-   Đơn giản hóa điều hướng bằng `switch-case` nếu phù hợp.
-   Viết lại Controller và Model liên quan.
-   Hoàn thiện các chức năng khách hàng.
-   Giữ nguyên các View, CSS, JavaScript và hình ảnh nếu không cần chỉnh
    sửa.
-   Kiểm tra từng luồng từ giao diện đến Controller, Model và database.

### Giai đoạn 4: Admin

-   Giữ nguyên thư mục Admin hiện tại.
-   Đơn giản hóa cách điều hướng và xử lý Controller.
-   Hoàn thiện các chức năng quản lý hiện có.
-   Kiểm tra thao tác thêm, sửa, xóa và cập nhật dữ liệu.
-   Kiểm tra phân quyền Admin cơ bản.

### Giai đoạn 5: Employee

-   Giữ nguyên thư mục Employee hiện tại.
-   Đơn giản hóa Controller và Model liên quan.
-   Hoàn thiện các chức năng nhân viên được phép sử dụng.
-   Kiểm tra quyền truy cập và cập nhật trạng thái đơn hàng.

### Giai đoạn 6: Kết nối toàn bộ dự án

-   Kiểm tra liên kết giữa Client, Admin và Employee.
-   Kiểm tra đăng nhập, đăng xuất và SESSION.
-   Kiểm tra đường dẫn include.
-   Kiểm tra đường dẫn CSS, JavaScript, hình ảnh và upload.
-   Kiểm tra URL và các liên kết điều hướng.
-   Kiểm tra dữ liệu giữa giỏ hàng, đơn hàng, chi tiết đơn hàng và tồn
    kho.

### Giai đoạn 7: Kiểm thử và bàn giao

-   Kiểm tra cú pháp toàn bộ file PHP.
-   Kiểm tra các chức năng chính theo từng vai trò.
-   Kiểm tra các trường hợp nhập thiếu hoặc dữ liệu không hợp lệ.
-   Kiểm tra các thao tác database.
-   Sửa lỗi phát hiện được.
-   Báo cáo những chức năng đã hoàn thành và những phần còn hạn chế.

------------------------------------------------------------------------

## 6. Quy tắc khi chỉnh sửa file

1.  Trước khi sửa một file, phải đọc nội dung hiện tại của file đó.
2.  Không viết lại một file khi chưa hiểu file đó đang được những phần
    nào gọi đến.
3.  Không xóa hàm hoặc biến khi chưa kiểm tra nơi sử dụng.
4.  Không đổi tên hàm tùy tiện. Nếu đổi tên, phải cập nhật toàn bộ nơi
    gọi hàm.
5.  Không tạo file trùng chức năng chỉ để né việc sửa file hiện tại.
6.  Không thay đổi giao diện nếu nhiệm vụ chỉ là viết lại logic xử lý.
7.  Không thay đổi database khi chưa có lý do rõ ràng.
8.  Mỗi lần sửa phải nêu:
    -   File đã sửa.
    -   Nội dung đã thay đổi.
    -   Lý do thay đổi.
    -   Chức năng bị ảnh hưởng.
    -   Cách kiểm tra.
9.  Nếu phát hiện một phần code chưa hiểu rõ hoặc thiếu thông tin, hãy
    hỏi người dùng thay vì tự đoán.
10. Sau mỗi giai đoạn, phải tổng kết kết quả và chờ xác nhận trước khi
    chuyển sang giai đoạn tiếp theo.

------------------------------------------------------------------------

## 7. Tiêu chí đánh giá code sau khi viết lại

Code đạt yêu cầu khi:

-   Giữ nguyên cấu trúc thư mục DTD STORE.
-   Không làm mất chức năng đang hoạt động.
-   Các chức năng chính của Customer, Admin và Employee hoạt động đúng.
-   Code dễ đọc, dễ hiểu với người mới học PHP.
-   Controller, Model và View có nhiệm vụ rõ ràng.
-   Cách điều hướng dễ theo dõi.
-   Các truy vấn database hoạt động đúng.
-   Không có lỗi đường dẫn include hoặc đường dẫn tài nguyên.
-   Không có lỗi PHP nghiêm trọng.
-   Có thể giải thích được luồng xử lý từ URL đến Controller, Model,
    database và View.

**Không đánh đổi chức năng để lấy code ngắn hơn. Không đánh đổi cấu trúc
thư mục hiện tại để lấy kiến trúc mới.**

------------------------------------------------------------------------

## 8. Yêu cầu đầu tiên dành cho AI

Hãy bắt đầu bằng **Giai đoạn 1: Phân tích dự án**.

Đọc DTD STORE và `DuAnMau`, sau đó trả về:

1.  Cấu trúc cây thư mục hiện tại của DTD STORE.
2.  Tổng quan cách hoạt động của dự án.
3.  Những điểm code đang quá phức tạp so với người mới học.
4.  Những chức năng đã hoàn thiện.
5.  Những chức năng còn thiếu hoặc đang lỗi.
6.  Đề xuất cách đơn giản hóa code nhưng giữ nguyên cấu trúc thư mục.
7.  Danh sách file cần sửa theo thứ tự ưu tiên.
8.  Những rủi ro có thể xảy ra khi viết lại.

**Chưa được sửa, xóa, di chuyển hoặc tạo file trong dự án cho đến khi
người dùng xác nhận kế hoạch.**
