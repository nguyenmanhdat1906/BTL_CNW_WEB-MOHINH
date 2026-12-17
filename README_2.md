# GUNPLA HUB — Mô tả chức năng dự án

Website bán và quản lý mô hình Gundam/Gunpla, xây dựng bằng PHP, MySQL/MariaDB, HTML, CSS và JavaScript. Dữ liệu sản phẩm, tài khoản, đơn hàng, danh mục và quyền được lưu trong cơ sở dữ liệu `web_mohinh`.

## 1. Chức năng dành cho khách hàng

- **Trang giới thiệu (`index.php`)**: trang chào mừng, có liên kết đến cửa hàng và đăng nhập.
- **Trang cửa hàng (`trangchu.php`)**:
  - Hiển thị tối đa 4 sản phẩm mới nhất dưới dạng banner tự chuyển slide; có nút/chấm điều hướng.
  - Hiển thị danh sách mô hình, lọc nhanh theo Grade và mở trang chi tiết.
  - Có khu vực khuyến mãi và dụng cụ lắp ráp hiển thị trên giao diện.
- **Danh mục đầy đủ (`sanpham.php`)**:
  - Tìm theo tên mô hình hoặc Series.
  - Lọc theo HG, RG, MG, PG.
  - Sắp xếp theo mới nhất, giá tăng/giảm hoặc tên A–Z.
  - Thêm sản phẩm vào giỏ hàng.
- **Chi tiết sản phẩm (`chitietsanpham.php`)**:
  - Hiển thị ảnh, tên, Grade, Series, giá và thông số lắp ráp theo Grade.
  - Phóng to ảnh, chọn số lượng và thêm vào giỏ.
- **Giỏ hàng**:
  - Lưu trong `localStorage` của trình duyệt nên còn giữ khi chuyển trang trên cùng trình duyệt.
  - Tăng/giảm số lượng, xóa món và tính tổng tiền.
  - Chỉ tài khoản có quyền `order.create` mới gửi được đơn; cần nhập tên người nhận, số điện thoại và địa chỉ.
- **Đăng ký/đăng nhập (`login.php`)**:
  - Đăng ký bằng tên tài khoản, email và mật khẩu xác nhận.
  - Đăng nhập bằng tên tài khoản hoặc email; mật khẩu được lưu dưới dạng băm.
  - Hỗ trợ hiện/ẩn mật khẩu. Admin được chuyển tới trang quản trị sau khi đăng nhập.
- **Lịch sử đơn hàng (`donhang.php`)**: hiển thị đơn, trạng thái, mặt hàng, địa chỉ nhận và tổng chi tiêu cho tài khoản có quyền `order.view`.
- **Đăng xuất (`logout.php`)**: xóa dữ liệu phiên đăng nhập và cookie phiên.
- **Menu theo quyền**: menu điều hướng luôn hiển thị; mục chưa được phép chuyển thành nhãn mờ không thể bấm. Nhóm Quản trị hiển thị các trang con và tự khóa nếu tài khoản không có quyền truy cập.

## 2. Chức năng quản trị

`admin.php` yêu cầu đăng nhập và ít nhất một quyền quản trị phù hợp. Các khu vực được hiển thị theo quyền:

- **Sản phẩm (`product.manage`)**: thêm, sửa, xóa sản phẩm; lưu tên, Grade, Series, giá và ảnh. Có thể giữ ảnh cũ khi chỉnh sửa.
- **Danh mục (`category.manage`)**: thêm/xóa danh mục Grade/menu.
- **Tài khoản (`user.manage`)**: tạo tài khoản, cập nhật tên/email, đổi mật khẩu, xóa tài khoản và đổi vai trò. Một số thao tác với tài khoản staff/admin chỉ dành cho Admin.
- **Đơn hàng (`order.manage`)**: xem danh sách đơn và cập nhật trạng thái:
  `Chờ xác nhận`, `Đang xử lý`, `Đang giao hàng`, `Đã giao hàng`, `Đã hủy`.
  Đơn đã hủy được tự động xóa sau 48 giờ khi ứng dụng nhận request.
- **Phân quyền (`permission_manage.php`)**: Admin có thể cấp quyền theo vai trò hoặc cấu hình quyền riêng cho từng tài khoản. Quyền riêng thay thế bộ quyền theo vai trò; quyền `permission.manage` của Admin luôn được giữ.
- Trang quản trị và lịch sử đơn hàng kiểm tra quyền truy cập ở máy chủ, truy cập trực tiếp khi thiếu quyền trả HTTP 403. Từng thao tác quản trị và API đặt hàng cũng kiểm tra quyền riêng; nút đặt hàng bị vô hiệu hóa nếu tài khoản chưa có `order.create`.
- Các biểu mẫu lưu dữ liệu và phân quyền có kiểm tra CSRF; cập nhật phân quyền dùng transaction.

### Các quyền trong hệ thống

| Mã quyền | Ý nghĩa |
| --- | --- |
| `order.view` | Xem lịch sử đơn hàng |
| `order.create` | Tạo đơn hàng |
| `product.manage` | Thêm, sửa, xóa sản phẩm |
| `category.manage` | Quản lý danh mục |
| `order.manage` | Xem và cập nhật trạng thái đơn hàng |
| `user.manage` | Quản lý tài khoản và vai trò |
| `permission.manage` | Quản lý phân quyền |

Vai trò mặc định gồm `admin`, `staff`, `user`. Khi khởi tạo phân quyền lần đầu, `staff` có các quyền quản lý sản phẩm, danh mục và đơn hàng; `user` có quyền xem lịch sử và tạo đơn. Admin mặc định có toàn quyền.

## 3. Cấu trúc thư mục

| Đường dẫn | Chức năng |
| --- | --- |
| `index.php` | Trang giới thiệu/điểm vào |
| `trangchu.php` | Trang cửa hàng, banner, lọc nhanh và giỏ hàng |
| `sanpham.php` | Danh mục sản phẩm có tìm kiếm, lọc và sắp xếp |
| `chitietsanpham.php` | Chi tiết mô hình và thêm số lượng vào giỏ |
| `login.php`, `logout.php` | Đăng ký, đăng nhập và đăng xuất |
| `donhang.php` | Lịch sử đơn hàng của tài khoản |
| `admin.php` | Quản lý sản phẩm, danh mục, tài khoản và đơn hàng |
| `permission_manage.php` | Giao diện quản lý quyền theo vai trò/tài khoản |
| `actions/luu_donhang.php` | API nhận JSON và lưu đơn cùng các mặt hàng |
| `actions/permission_save.php` | Kiểm tra và lưu thay đổi quyền |
| `includes/database.php` | Kết nối MySQL/PDO, khởi tạo bảng/dữ liệu và hàm CSRF |
| `includes/permission.php` | Nạp quyền hiện tại và chặn truy cập không đủ quyền |
| `includes/menu_access.php` | Kiểm tra quyền mở trang, quyền thao tác và phản hồi 403 |
| `components/` | Header, footer/giỏ hàng, nội dung và hai sidebar dùng chung |
| `js/` | JavaScript tách riêng theo trang và phần giỏ hàng dùng chung |
| `css/` | Kiểu giao diện riêng cho từng trang và stylesheet chung |
| `database/web_mohinh.sql` | Bản dump SQL có dữ liệu mẫu |
| `images/` | Ảnh nền và ảnh mô hình |
| `docs/quy_tac_git_nhom_BTL_CNW.txt` | Quy trình làm việc Git/GitHub của nhóm |

## 4. Cơ sở dữ liệu

Ứng dụng sử dụng các bảng:

- `products`: tên, Grade, Series, giá và đường dẫn ảnh.
- `categories`: mã/tên danh mục và `parent_id`.
- `users`: tên đăng nhập, email, mật khẩu đã băm và vai trò.
- `orders`: thông tin người nhận, địa chỉ, tổng tiền, trạng thái, thời điểm tạo/hủy.
- `order_items`: sản phẩm, số lượng và giá tại thời điểm đặt hàng; liên kết với đơn.
- `roles`, `permissions`, `role_permissions`, `user_permissions`: cấu hình RBAC theo vai trò và quyền tùy chỉnh theo tài khoản.

Khi tải trang PHP có dùng kết nối, `includes/database.php` tự tạo database, bảng và dữ liệu mẫu còn thiếu. `database/web_mohinh.sql` cũng có thể được import bằng phpMyAdmin để nạp bộ dữ liệu mẫu.

## 5. Chạy trên máy local (XAMPP)

1. Đặt thư mục dự án trong `htdocs`.
2. Khởi động Apache và MySQL trong XAMPP.
3. Nếu môi trường MySQL khác mặc định, cập nhật thông tin kết nối trong `includes/database.php` (hiện dùng `localhost`, user `root`, mật khẩu trống).
4. Mở `http://localhost/<ten-thu-muc>/` trên trình duyệt. Database `web_mohinh` và các bảng sẽ được khởi tạo khi ứng dụng kết nối lần đầu; có thể import `database/web_mohinh.sql` trước để dùng dữ liệu mẫu.
5. Nếu database được khởi tạo mới, mã nguồn tạo tài khoản Admin mặc định `admin` / `admin123`. Đổi mật khẩu này trước khi triển khai hoặc dùng trên môi trường có người khác truy cập.

## 6. Giới hạn hiện tại cần biết

- Giỏ hàng chỉ nằm trong `localStorage`, không đồng bộ giữa thiết bị/tài khoản.
- Bảng đơn hàng không lưu `user_id`; lịch sử lọc theo `customer_name` trùng với username. Nếu nhập tên người nhận khác username thì đơn có thể không xuất hiện trong lịch sử tài khoản đó.
- Trang chi tiết hiện ghi tình trạng mô hình là “Sẵn hàng”; chưa có quản lý tồn kho/số lượng thực tế.
- Khuyến mãi, danh sách Series ở sidebar và một số dụng cụ lắp ráp là nội dung giao diện cố định, chưa có hệ thống mã giảm giá hay bảng sản phẩm dụng cụ riêng.
- File SQL dump có thể không bao gồm các bảng RBAC được tạo tự động; để ứng dụng chạy đầy đủ, truy cập qua PHP sau khi import để `includes/database.php` khởi tạo phần còn thiếu.
