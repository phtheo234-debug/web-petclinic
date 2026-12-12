# Hệ thống Quản lý Phòng khám Thú y (PetClinic Web)

Ứng dụng web quản lý vận hành phòng khám thú y: đặt lịch trực tuyến, tiếp nhận hàng đợi, khám bệnh – kê đơn, theo dõi tiêm chủng, lưu trú chuồng trại, quản lý kho thuốc và thanh toán viện phí / bán lẻ POS.

## 1. Công nghệ sử dụng

- **Backend:** PHP 8.2+, Laravel 12
- **Frontend:** Blade Template, Bootstrap 4, JavaScript (Fetch API)
- **Cơ sở dữ liệu:** MySQL

## 2. Chức năng chính

- **Đặt lịch & Tiếp nhận:** Đặt lịch theo khung giờ 30 phút (hủy trước 17:00 ngày hôm trước); tiếp nhận hàng đợi khám hoặc hủy ca chờ.
- **Khám bệnh & Hồ sơ thú cưng:** Xem hồ sơ thú cưng, lịch sử tiêm chủng và đơn thuốc cũ; tự gợi ý cách dùng và chặn kê thuốc hết hạn.
- **Lưu trú & Spa:** Quản lý lồng nuôi, cách ly và dịch vụ Spa.
- **Quản lý Kho hàng:** Theo dõi tồn kho thức ăn, đồ dùng, thuốc và vắc-xin (dạng thuốc, NSX, HSD, công dụng, cách dùng).
- **Thanh toán & POS:** Thu phí khám trước khi tiếp nhận (tự động trừ lúc thanh toán cuối buổi), thanh toán sau khám, bán lẻ POS và tích điểm (10.000đ = 1 điểm).
- **Báo cáo thống kê:** Thống kê doanh thu và lượt khám theo khoảng ngày.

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
php artisan db:seed --class=ThongTinThuocSeeder
```

### Bước 3: Khởi chạy server

```bash
php artisan serve
```

Truy cập: `http://127.0.0.1:8000`

## 4. Tài khoản thử nghiệm mặc định

| Vai trò                | Tên đăng nhập | Phân quyền chính                                              |
| :--------------------- | :------------ | :------------------------------------------------------------ |
| **Quản trị viên**      | `admin`       | Toàn quyền hệ thống, quản lý kho, nhân sự, thống kê           |
| **Bác sĩ thú y**       | `bacsi01`     | Khám bệnh, xem hồ sơ thú cưng, kê đơn, chỉ định lưu trú       |
| **Nhân viên / Lễ tân** | `nhanvien01`  | Tiếp nhận hàng đợi, hủy ca chờ, thu phí trước/sau, bán lẻ POS |

## 5. Lưu ý cho thành viên nhóm khi git pull

```bash
php artisan migrate
php artisan db:seed --class=ThongTinThuocSeeder
php artisan optimize:clear
```
