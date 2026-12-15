# Hệ thống Quản lý Phòng khám Thú y (PetClinic Web)

Ứng dụng web quản lý vận hành phòng khám thú y: đặt lịch trực tuyến, thu phí khám trước & tiếp nhận hàng đợi, khám bệnh – kê đơn – in phiếu khám, theo dõi tiêm chủng, lưu trú chuồng trại, quản lý kho hàng theo hạn sử dụng và thanh toán viện phí / bán lẻ POS.

## 1. Công nghệ sử dụng

- **Backend:** PHP 8.2+, Laravel 12
- **Frontend:** Blade Template, Bootstrap 4, JavaScript (Fetch API)
- **Cơ sở dữ liệu:** MySQL (múi giờ `Asia/Ho_Chi_Minh`)

## 2. Chức năng chính

- **Đặt lịch & Tiếp nhận:** Đặt lịch theo khung giờ 30 phút (hủy trước 17:00 ngày hôm trước). Ca đặt lịch và ca tiếp nhận trực tiếp đều ở trạng thái **Chờ đóng phí**; sau khi thu phí khám trước (50.000đ) mới được bấm **Vào hàng đợi** (đúng ngày hẹn) để bác sĩ tiếp nhận, ưu tiên lịch hẹn trong ngày theo giờ hẹn.
- **Khám bệnh & Hồ sơ thú cưng:** Xem hồ sơ thú cưng, lịch sử tiêm chủng và đơn thuốc cũ; tự gợi ý cách dùng, tách riêng danh mục vắc-xin khỏi ô chọn thuốc, chặn kê thuốc hết hạn hoặc còn dưới **15 ngày** sử dụng, và hỗ trợ **Lưu và in phiếu khám**.
- **Lưu trú & Spa:** Quản lý lồng nuôi, cách ly, dịch vụ Spa; hỗ trợ tìm nhanh lồng theo mã lồng, tên lồng hoặc mã/tên thú cưng đang lưu trú.
- **Quản lý Kho hàng:** Theo dõi tồn kho thức ăn, đồ dùng, thuốc và vắc-xin (NSX, HSD cho cả thuốc, vắc-xin và thức ăn); chặn xuất/bán sản phẩm hết hạn hoặc còn dưới **15 ngày** sử dụng.
- **Thanh toán & POS:** Thu phí khám trước (tự động trừ khi thanh toán cuối buổi), thanh toán sau khám và bán lẻ POS.
- **Báo cáo thống kê:** Thống kê doanh thu, lượt khám theo khoảng ngày và bảng cảnh báo sản phẩm sắp hết hạn dưới **3 tháng**.

## 3. Hướng dẫn cài đặt & chạy dự án

### Bước 1: Cài đặt thư viện

```bash
composer install
```

### Bước 2: Cấu hình môi trường & Database

```bash
cp .env.example .env
php artisan key:generate
```

Cập nhật thông tin MySQL trong file `.env`, sau đó chạy:

```bash
php artisan migrate --seed
```

### Bước 3: Khởi chạy server

```bash
php artisan serve
```

Truy cập: `http://127.0.0.1:8000` (cổng Nhân sự: `http://127.0.0.1:8000/login`).

## 4. Tài khoản thử nghiệm mặc định

| Vai trò | Tên đăng nhập | Mật khẩu | Phân quyền chính |
| :--- | :--- | :--- | :--- |
| **Quản trị viên** | `admin` | `Admin@26` | Toàn quyền hệ thống, quản lý kho, nhân sự, thống kê |
| **Bác sĩ thú y** | `bacsithao` | `Thao@26` | Khám bệnh, xem hồ sơ thú cưng, kê đơn, in phiếu khám |
| **Bác sĩ thú y** | `bacsitinh` | `Tinh2912@` | Khám bệnh, xem hồ sơ thú cưng, kê đơn, in phiếu khám |
| **Nhân viên / Lễ tân** | `nhanvientrang` | `Trang@26` | Tiếp nhận hàng đợi, hủy ca chờ, thu phí trước/sau, bán lẻ POS |

## 5. Lưu ý cho thành viên nhóm khi git pull

```bash
git pull origin main
php artisan migrate:fresh --seed
php artisan optimize:clear
```
