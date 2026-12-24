=== Flatsome Coupon Tickets ===
Version: 1.0.5
Requires: WordPress, WooCommerce

Plugin hiển thị mã giảm giá WooCommerce dạng vé trên Flatsome.

TÍNH NĂNG
- Coupon dạng vé có hai điểm khoét và đường xé dọc.
- Nút Copy mã và thông báo sao chép thành công.
- Biểu tượng chữ i mở popup gồm mã, ngày hết hạn và điều kiện.
- Tự làm tối, gạch chéo và khóa sao chép khi coupon hết hạn.
- Kiểm tra hết hạn phía trình duyệt để hạn chế ảnh hưởng của cache trang.
- Thêm ô "Điều kiện hiển thị" trong trang sửa coupon WooCommerce.

CÁCH SỬ DỤNG
1. Cài và kích hoạt WooCommerce.
2. Tải file ZIP của plugin lên Plugins > Add New Plugin > Upload Plugin.
3. Kích hoạt Flatsome Coupon Tickets.
4. Vào Marketing > Coupons, tạo hoặc sửa coupon.
5. Nhập Mô tả và Điều kiện hiển thị, sau đó lưu coupon.
6. Mở trang chủ bằng UX Builder, thêm phần tử Shortcode.
7. Dán shortcode:

[coupon_cards codes="GIAM200,GIAM100,FREESHIP"]

TÙY CHỈNH
[coupon_cards codes="GIAM200,GIAM100" title="MÃ GIẢM GIÁ DÀNH CHO BẠN" subtitle="ƯU ĐÃI ĐỘC QUYỀN" primary="#083d32" icon="#ed3f45" cutout="#f5ead8"]

- codes: danh sách mã cần hiển thị, cách nhau bằng dấu phẩy.
- title: tiêu đề lớn.
- subtitle: dòng chữ nhỏ phía trên tiêu đề.
- primary: màu tiêu đề, nút Copy và đầu popup.
- icon: màu biểu tượng coupon.
- cutout: màu phần khoét vé; đặt trùng màu nền của section Flatsome.

LƯU Ý
- Mã coupon và ngày hết hạn được lấy trực tiếp từ WooCommerce.
- Dòng mô tả trên thẻ lấy từ trường Mô tả của coupon.
- Popup ưu tiên trường Điều kiện hiển thị. Nếu để trống, plugin tự tạo điều kiện cơ bản từ mức chi tiêu tối thiểu/tối đa và các hạn chế của coupon.

THAY ĐỔI 1.0.1
- Đưa popup ra ngoài vùng nội dung khi mở để không bị các section Flatsome phía sau chồng lên.

THAY ĐỔI 1.0.2
- Tự chia lại số cột theo chiều rộng khu vực để coupon không bị ép nhỏ hoặc cắt nút Copy.
- Màn hình rộng hiển thị tối đa 3 coupon mỗi hàng; vùng hẹp tự chuyển thành 2 hoặc 1 coupon mỗi hàng.

THAY ĐỔI 1.0.3
- Desktop hiển thị tối đa 4 coupon mỗi hàng.
- Thu gọn biểu tượng, khoảng đệm và nút Copy trên màn hình lớn để nội dung không bị cắt.
- Tự chuyển thành 3, 2 hoặc 1 coupon mỗi hàng khi màn hình hẹp hơn.

THAY ĐỔI 1.0.4
- Sửa xung đột CSS khiến coupon bị co thành dải dọc trên Flatsome.
- Buộc từng coupon giãn đủ 100% chiều rộng của cột tương ứng.

THAY ĐỔI 1.0.5
- Đồng bộ vùng tên mã và vị trí nút Copy giữa các coupon.
- Cho dòng hạn sử dụng tự xuống dòng để không đẩy nút Copy ra sát hoặc vượt mép vé.
