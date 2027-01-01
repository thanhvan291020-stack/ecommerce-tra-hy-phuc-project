# Kho Hỷ Phúc – Quản lý nguyên liệu và công thức pha chế

**Hy Phuc Inventory 2.4.5** · WordPress và WooCommerce · Bản thử nghiệm trên localhost

Nhóm 8 phát triển phân hệ này cho [website Trà Hỷ Phúc](../README.md) để trả lời hai câu hỏi khi nhận đơn. Với lượng nguyên liệu còn hạn, cửa hàng có thể pha thêm bao nhiêu ly? Khi khách hủy đơn, phần nguyên liệu nào có thể trả lại kho?

Đây là phần mở rộng để nhóm thử nghiệm riêng ngoài phạm vi COD ban đầu. [Thư mục plugin](hyphuc-inventory/) chứa mã nguồn. Việc lưu thư mục tại đây chưa kích hoạt plugin trên website.

## Từ nguyên liệu đến số ly có thể bán

Ví dụ minh họa cho một ly trà sữa cỡ S, giả sử không có nguyên liệu nào khác giới hạn số ly.

| Nguyên liệu | Lượng dùng được | Định lượng mỗi ly | Số ly đủ nguyên liệu |
|---|---:|---:|---:|
| Trà | 120 g | 10 g | 12 |
| Sữa | 900 ml | 100 ml | 9 |

Cửa hàng pha được **9 ly** vì sữa sẽ hết trước. Nếu nhập thêm 300 ml sữa còn hạn, số ly tăng lên 12. Khi nhiều món dùng chung trà hoặc sữa, số ly của từng món có thể thay đổi sau mỗi lần xuất kho.

Plugin tính lượng dùng được theo từng lô, bỏ qua lô đã hủy, chưa đến ngày nhận hoặc quá hạn và trừ phần đang giữ chỗ còn hiệu lực. Vì vậy, số tồn vật lý có thể cao hơn số dùng được.

## Chức năng theo màn hình

| Mục trong Kho Hỷ Phúc | Công việc |
|---|---|
| Bảng điều khiển | Xem tình hình kho, cảnh báo và đề xuất nhập dựa trên lịch sử xuất. |
| Kho và lô hàng | Thêm nguyên liệu, chọn đơn vị, nhập theo bao bì, theo dõi mã lô và hạn sử dụng. |
| Công thức pha chế | Liên kết món với nguyên liệu và định lượng. Với công thức lấy cỡ S làm gốc, cỡ M dùng hệ số 1,25 và L dùng 1,5. |
| Báo cáo & lịch sử | Đối chiếu nhập, xuất, hoàn và điều chỉnh. Tệp CSV lịch sử chỉ chứa trang đang xem. |

### Đơn hàng thay đổi tồn kho như thế nào?

| Thao tác | Kết quả cần kiểm tra với món có công thức |
|---|---|
| Chuyển đơn sang Đang xử lý | Khi đủ nguyên liệu, plugin xuất theo định lượng, ưu tiên lô hết hạn sớm. |
| Hủy khi đã xuất nhưng chưa pha | Nguyên liệu được hoàn về lô đã xuất nếu giao dịch còn mở. |
| Chọn Kho Hỷ Phúc – Bắt đầu pha chế hoặc hoàn thành đơn | Hệ thống ghi nhận nguyên liệu đã dùng. Hủy sau đó không tự hoàn kho. |

Trạng thái xuất kho không xác nhận khách đã thanh toán COD. Nếu giao dịch kho gặp lỗi, đọc ghi chú đơn, kiểm tra lô và định lượng trước khi chọn **Kho Hỷ Phúc – Thử lại giao dịch kho**.

<a id="cai-dat"></a>

## Cài đặt trên XAMPP

Chuẩn bị website WordPress đang chạy, WooCommerce đã kích hoạt và tài khoản có quyền `manage_woocommerce`. Chức năng nhập Excel cần PHP ZIP và DOM.

1. Bật **Apache** và **MySQL**. Nếu nâng cấp, sao lưu thư mục plugin cũ và xuất cơ sở dữ liệu trước khi thay mã.
2. Chép riêng thư mục [hyphuc-inventory](hyphuc-inventory/) vào `wp-content/plugins/` của website. Kiểm tra đường dẫn kết thúc bằng `wp-content/plugins/hyphuc-inventory/hyphuc-inventory.php`.
3. Mở [WordPress Admin](http://localhost/trahyphuc.com/wp-admin/), vào **Plugin → Plugin đã cài đặt** và kích hoạt **Hy Phuc Inventory**.
4. Mở [Kho Hỷ Phúc](http://localhost/trahyphuc.com/wp-admin/admin.php?page=hyphuc-inventory). Khi cài mới, plugin tạo các bảng cần thiết. Số liệu đã nhập ở máy khác cần được chuyển riêng.
5. Trên bản thử nghiệm, tắt dịch vụ gửi thư, thanh toán và giao hàng thật. Nhập hai lô theo ví dụ trên, tạo công thức cho sản phẩm thử rồi đối chiếu số ly trước và sau một đơn hàng.

Các liên kết trên dùng thư mục `trahyphuc.com` và cổng HTTP 80. Nếu Apache dùng cổng 8080, mở [trang quản lý kho cổng 8080](http://localhost:8080/trahyphuc.com/wp-admin/admin.php?page=hyphuc-inventory). Thay tên thư mục trong URL nếu máy dùng tên khác.

## Chuyển dữ liệu giữa các máy

Bản sao GitHub chỉ cung cấp mã nguồn của phân hệ. Để giữ dữ liệu kho, dùng bản sao riêng được phép chia sẻ và đối chiếu mã sản phẩm WooCommerce giữa hai máy. Khi đã phục hồi toàn bộ cơ sở dữ liệu có đủ sáu bảng dưới đây, không nhập lại từng bảng.

| Bảng sau tiền tố WordPress | Dữ liệu |
|---|---|
| `hpi_ingredients` | Danh mục nguyên liệu và đơn vị |
| `hpi_stock_batches` | Số lượng, ngày nhận và hạn sử dụng từng lô |
| `hpi_recipes` | Công thức của món |
| `hpi_recipe_items` | Nguyên liệu và định lượng trong công thức |
| `hpi_stock_reservations` | Phần nguyên liệu giữ chỗ |
| `hpi_stock_logs` | Lịch sử giao dịch kho |

Ví dụ, với tiền tố `elf_`, bảng nguyên liệu là `elf_hpi_ingredients`. Kiểm tra tên bảng trong [phpMyAdmin](http://localhost/phpmyadmin/) và đối chiếu với `$table_prefix` trong `wp-config.php`. Hai máy dùng cơ sở dữ liệu riêng sẽ không tự đồng bộ.

## Xử lý nhanh

- **Lỗi 404 khi vào Admin** — Kiểm tra cổng Apache và vị trí tệp `wp-login.php`. Thử [đăng nhập trực tiếp](http://localhost/trahyphuc.com/wp-login.php) rồi kiểm tra `home` và `siteurl` trong bảng options.
- **Không thấy menu kho** — Kiểm tra WooCommerce, trạng thái kích hoạt plugin và quyền của tài khoản.
- **Kho trống sau khi chuyển máy** — Kiểm tra tên cơ sở dữ liệu, tiền tố và số dòng của sáu bảng trước khi nhập thêm.
- **Số ly thấp hơn dự kiến** — Kiểm tra đơn vị, lô hết hạn, phần giữ chỗ và từng dòng định lượng. Nhập cùng đơn vị cho tồn kho và công thức.

## Đọc mã nguồn

- [Khởi tạo plugin](hyphuc-inventory/hyphuc-inventory.php) và [cấu trúc cơ sở dữ liệu](hyphuc-inventory/includes/database.php)
- [Tính lượng dùng được](hyphuc-inventory/includes/capacity.php) và [xử lý đơn WooCommerce](hyphuc-inventory/includes/orders.php)
- [Giao diện quản trị](hyphuc-inventory/assets/panel.html) và [xử lý giao diện](hyphuc-inventory/assets/panel.js)
- [Hướng dẫn thử nghiệm và khôi phục phiên bản](hyphuc-inventory/HUONG-DAN.txt)
