# PetClinic Web – Hệ thống quản lý phòng khám thú cưng

PetClinic Web là ứng dụng web hỗ trợ quản lý hoạt động của phòng khám thú cưng. Hệ thống bao gồm các nghiệp vụ đặt lịch, tiếp nhận và quản lý hàng đợi, khám bệnh, lưu hồ sơ thú cưng, quản lý lưu trú, kho hàng, thanh toán và báo cáo thống kê.

## 1. Công nghệ sử dụng

| Thành phần | Công nghệ |
| --- | --- |
| Backend | PHP 8.2+, Laravel 12 |
| Frontend | Blade Template, Bootstrap 4, JavaScript Fetch API |
| Cơ sở dữ liệu | MySQL |
| Múi giờ | Asia/Ho_Chi_Minh |

## 2. Các chức năng chính

### 2.1. Quản lý tài khoản và phân quyền
- Đăng nhập và quản lý tài khoản theo vai trò.
- Phân quyền cho Quản trị viên, Bác sĩ, Nhân viên và Khách hàng.
- Quản lý thông tin người dùng theo quyền được cấp.

### 2.2. Quản lý chủ nuôi và hồ sơ thú cưng
- Lưu trữ thông tin chủ nuôi và thú cưng.
- Theo dõi thông tin cơ bản, hồ sơ khám và lịch sử sử dụng dịch vụ.
- Tra cứu lịch sử tiêm chủng và đơn thuốc của thú cưng.

### 2.3. Đặt lịch và tiếp nhận
- Khách hàng đăng ký lịch hẹn theo ngày và khung giờ.
- Hỗ trợ tiếp nhận cả lịch hẹn đã đặt và trường hợp đến trực tiếp.
- Ca tiếp nhận ở trạng thái **Chờ đóng phí**; sau khi nhân viên xác nhận thu phí khám trước (50.000đ), ca mới đủ điều kiện vào hàng đợi trong ngày hẹn.
- Hỗ trợ hủy lịch theo quy định của hệ thống.
- Ưu tiên sắp xếp lịch hẹn trong ngày theo giờ hẹn; nhân viên có thể đưa ca đang chờ khám xuống cuối hàng đợi.

### 2.4. Khám bệnh và kê đơn
- Bác sĩ xem thông tin chủ nuôi, hồ sơ và lịch sử khám của thú cưng.
- Ghi nhận kết quả khám và lập đơn thuốc.
- Hỗ trợ xem lại đơn thuốc cũ và lịch sử tiêm chủng.
- Tách danh mục vắc-xin khỏi danh mục thuốc khi kê đơn.
- Kiểm tra hạn sử dụng, không cho kê thuốc hết hạn hoặc còn dưới 15 ngày sử dụng.
- Hỗ trợ lưu và in phiếu khám.

### 2.5. Quản lý lưu trú và dịch vụ Spa
- Quản lý lồng/chuồng lưu trú và tình trạng sử dụng.
- Hỗ trợ tìm kiếm theo mã lồng, tên lồng hoặc mã/tên thú cưng đang lưu trú.
- Quản lý các loại lưu trú, bao gồm lưu trú thông thường, hậu phẫu và cách ly.
- Quản lý dịch vụ Spa và thông tin sử dụng dịch vụ.

### 2.6. Quản lý kho hàng
- Quản lý các nhóm hàng: thuốc, vắc-xin, thức ăn và đồ dùng.
- Theo dõi số lượng tồn kho, ngày sản xuất và hạn sử dụng đối với các mặt hàng có quản lý lô.
- Cảnh báo hàng sắp hết hạn và số lượng tồn kho thấp.
- Ngăn xuất hoặc bán sản phẩm đã hết hạn hoặc còn dưới 15 ngày sử dụng.

### 2.7. Thanh toán và bán hàng POS
- Thu phí khám trước khi đưa ca vào hàng đợi.
- Tổng hợp khoản phí dịch vụ, thuốc và lưu trú trong quá trình sử dụng dịch vụ.
- Hỗ trợ thanh toán sau khám và bán lẻ tại quầy POS.
- Khoản phí khám trước được khấu trừ khi thanh toán cuối buổi.

### 2.8. Báo cáo và thống kê
- Thống kê doanh thu theo khoảng thời gian.
- Thống kê lượt khám.
- Theo dõi và cảnh báo sản phẩm sắp hết hạn dưới 3 tháng.

## 3. Yêu cầu môi trường

Trước khi cài đặt, cần chuẩn bị:
- PHP phiên bản 8.2 trở lên.
- Composer.
- MySQL.
- Git.
- XAMPP hoặc môi trường chạy PHP/MySQL tương đương.

## 4. Hướng dẫn cài đặt

### Bước 1. Tải mã nguồn

Clone repository và chuyển vào thư mục dự án:

```bash
git clone https://github.com/phtheo234-debug/web-petclinic.git
cd web-petclinic
```

### Bước 2. Cài đặt thư viện

```bash
composer install
```

### Bước 3. Tạo và cấu hình file môi trường

Sao chép file cấu hình mẫu:

```bash
cp .env.example .env
```

Trên Windows CMD có thể dùng:

```cmd
copy .env.example .env
```

Tạo khóa ứng dụng:

```bash
php artisan key:generate
```

Mở file `.env`, cấu hình kết nối MySQL phù hợp với máy đang chạy. Ví dụ các biến cần kiểm tra:

```env
APP_NAME=PetClinic
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ten_co_so_du_lieu
DB_USERNAME=root
DB_PASSWORD=
```

Tạo cơ sở dữ liệu MySQL tương ứng với giá trị `DB_DATABASE` trước khi chạy migration.

### Bước 4. Khởi tạo cơ sở dữ liệu

```bash
php artisan migrate --seed
```

### Bước 5. Chạy ứng dụng

```bash
php artisan serve
```

Mở trình duyệt tại:

```
http://127.0.0.1:8000
```

Trang đăng nhập nhân sự:

```
http://127.0.0.1:8000/login
```

## 5. Tài khoản thử nghiệm

Các tài khoản dưới đây được cấu hình trong dữ liệu mẫu của dự án:

| Vai trò | Tên đăng nhập | Mật khẩu | Chức năng chính |
| --- | --- | --- | --- |
| Quản trị viên | `admin` | `Admin@26` | Quản lý hệ thống, kho, nhân sự và thống kê |
| Bác sĩ | `bacsithao` | `Thao@26` | Khám bệnh, xem hồ sơ, kê đơn và in phiếu khám |
| Bác sĩ | `bacsitinh` | `Tinh2912@` | Khám bệnh, xem hồ sơ, kê đơn và in phiếu khám |
| Nhân viên / Lễ tân | `nhanvientrang` | `Trang@26` | Tiếp nhận hàng đợi, thu phí và bán lẻ POS |

> Lưu ý: Đây là tài khoản phục vụ chạy thử. Không sử dụng các mật khẩu mẫu này trong môi trường triển khai thực tế.

## 6. Cập nhật mã nguồn

Lấy phiên bản mới nhất từ nhánh `main`:

```bash
git pull origin main
```

Nếu có thay đổi cấu trúc cơ sở dữ liệu, chạy:

```bash
php artisan migrate
```

Xóa cache cấu hình và ứng dụng khi cần:

```bash
php artisan optimize:clear
```

> **Lưu ý:** `php artisan migrate:fresh --seed` sẽ xóa toàn bộ bảng dữ liệu hiện có rồi tạo lại dữ liệu mẫu. Chỉ sử dụng khi chấp nhận làm mới toàn bộ cơ sở dữ liệu, không chạy trên dữ liệu đang cần giữ lại.

## 7. Repository

Mã nguồn dự án: https://github.com/phtheo234-debug/web-petclinic
