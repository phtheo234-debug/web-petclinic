<?php

use App\Http\Controllers\Api\PublicBookingController;
use App\Http\Controllers\Api\SpaController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\MedicalController;
use App\Http\Controllers\Api\SurgeryController;
use App\Http\Controllers\Api\AdminInventoryController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\BoardingController;
use App\Http\Controllers\Api\CageController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\OwnerController;
use App\Http\Controllers\Api\PetController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1,dn_nhansu');
    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:3,1,quen_mk');
    Route::post('auth/reset-password', [AuthController::class, 'resetPassword']);

    // Module 9: tài khoản khách hàng
    Route::prefix('public/customer')->group(function () {
        Route::post('register', [CustomerAuthController::class, 'register'])->middleware('throttle:3,1,kh_dang_ky');
        Route::post('verify', [CustomerAuthController::class, 'verify'])->middleware('throttle:10,1,kh_xac_thuc');
        Route::post('login', [CustomerAuthController::class, 'login'])->middleware('throttle:5,1,kh_dang_nhap');
        Route::post('forgot-password', [CustomerAuthController::class, 'forgotPassword'])->middleware('throttle:3,1,kh_quen_mk');
        Route::post('reset-password', [CustomerAuthController::class, 'resetPassword'])->middleware('throttle:5,1,kh_dat_lai_mk');
    });

    Route::middleware(['auth:sanctum', 'khach'])->prefix('customer')->group(function () {
        Route::post('logout', [CustomerAuthController::class, 'logout']);
        Route::get('me', [CustomerAuthController::class, 'me']);
        Route::put('profile', [CustomerAuthController::class, 'updateProfile']);
        Route::put('change-password', [CustomerAuthController::class, 'changePassword']);
        Route::get('pets', [CustomerController::class, 'pets']);
        Route::get('bookings', [CustomerController::class, 'bookings']);
        Route::post('bookings', [CustomerController::class, 'storeBooking']);
        Route::post('bookings/{id}/cancel', [CustomerController::class, 'cancel']);
        Route::get('points', [CustomerController::class, 'points']);
    });

    // Module 6: cổng công khai, có giới hạn tần suất
    Route::prefix('public')->middleware('throttle:30,1,cong_khai')->group(function () {
        Route::get('owners', [PublicBookingController::class, 'owners']);
        Route::get('spa-services', [PublicBookingController::class, 'spa']);
        Route::get('bookings/slots', [PublicBookingController::class, 'slots']);
        Route::get('bookings/lookup', [PublicBookingController::class, 'lookup']);
        Route::post('bookings', [PublicBookingController::class, 'store'])->middleware('throttle:6,1,dat_lich');
        Route::post('bookings/cancel', [PublicBookingController::class, 'cancel'])->middleware('throttle:10,1,huy_lich');
    });

    Route::middleware(['auth:sanctum', 'nhan.su'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('users/me', [UserController::class, 'me']);
        Route::put('users/change-password', [UserController::class, 'changePassword']);

        Route::middleware('doi.mat.khau')->group(function () {
            Route::put('users/profile', [UserController::class, 'updateProfile']);
            Route::get('analytics/dashboard', [AnalyticsController::class, 'dashboard']);
            Route::get('analytics/revenue', [AnalyticsController::class, 'revenue'])->middleware('role:QUAN_TRI');

            // Chỉ Quản trị viên: nhân sự, lồng, kho hàng, dịch vụ Spa
            Route::middleware('role:QUAN_TRI')->prefix('admin')->group(function () {
                // Module 5: danh mục phẫu thuật
                Route::get('surgeries', [SurgeryController::class, 'adminIndex']);
                Route::post('surgeries', [SurgeryController::class, 'store']);
                Route::put('surgeries/{id}', [SurgeryController::class, 'update']);

                // Module 1
                Route::get('users', [AdminUserController::class, 'index']);
                Route::post('users', [AdminUserController::class, 'store']);
                Route::put('users/{id}', [AdminUserController::class, 'update']);
                Route::delete('users/{id}', [AdminUserController::class, 'destroy']);
                Route::post('users/{id}/reset-password', [AdminUserController::class, 'resetPassword']);

                // Module 3
                Route::post('cages', [CageController::class, 'store']);
                Route::put('cages/{id}', [CageController::class, 'update']);
                Route::delete('cages/{id}', [CageController::class, 'destroy']);
                Route::put('cages/{id}/status', [CageController::class, 'doiTrangThai']);

                // Module 4
                Route::post('inventory', [AdminInventoryController::class, 'store']);
                Route::put('inventory/{id}', [AdminInventoryController::class, 'update']);
                Route::delete('inventory/{id}', [AdminInventoryController::class, 'destroy']);
                Route::post('spa-services', [AdminInventoryController::class, 'storeSpa']);
                Route::put('spa-services/{id}', [AdminInventoryController::class, 'updateSpa']);
                Route::delete('spa-services/{id}', [AdminInventoryController::class, 'destroySpa']);
            });

            // Module 2: chủ nuôi và thú cưng
            Route::get('owners', [OwnerController::class, 'index']);
            Route::post('owners', [OwnerController::class, 'store'])->middleware('role:QUAN_TRI,NHAN_VIEN');
            Route::get('pets', [PetController::class, 'index']);
            Route::get('pets/{id}', [PetController::class, 'show']);
            Route::post('pets', [PetController::class, 'store'])->middleware('role:QUAN_TRI,NHAN_VIEN');
            Route::put('pets/{id}', [PetController::class, 'update'])->middleware('role:QUAN_TRI,NHAN_VIEN,BAC_SI');

            // Module 3: lồng lưu trú
            Route::get('cages', [CageController::class, 'index']);
            Route::middleware('role:QUAN_TRI,NHAN_VIEN')->prefix('boarding')->group(function () {
                Route::get('requests', [BoardingController::class, 'index']);
                Route::post('requests/{id}/confirm', [BoardingController::class, 'confirm']);
            });

            // Module 4: kho hàng và Spa
            Route::get('inventory', [InventoryController::class, 'index']);
            Route::get('spa-services', [InventoryController::class, 'spaIndex']);

            // Module 5: khám bệnh, đơn thuốc, tiêm phòng, phẫu thuật
            Route::get('surgeries', [SurgeryController::class, 'danhSach']);
            // Chỉ Bác sĩ/Quản trị được xem dữ liệu chuyên môn và truy cập chức năng khám.
            Route::middleware('role:QUAN_TRI,BAC_SI')->group(function () {
                Route::get('vaccination-types', [MedicalController::class, 'loaiVacXin']);
                Route::get('vaccinations/schedule', [MedicalController::class, 'lichNhac']);
                Route::get('medical/records/{id}', [MedicalController::class, 'show']);
                Route::post('medical/records', [MedicalController::class, 'store']);
                Route::post('medical/prescriptions', [MedicalController::class, 'keDon']);
            });
            Route::middleware('role:QUAN_TRI,NHAN_VIEN')->group(function () {
                Route::post('inventory/export', [InventoryController::class, 'export']);
                Route::get('analytics/inventory-alerts', [InventoryController::class, 'canhBao']);
                Route::get('analytics/expiry-alerts', [InventoryController::class, 'hetHan']);
            });

            // Module 6: Spa cho thú nội trú
            Route::post('spa/usages', [SpaController::class, 'store'])->middleware('role:QUAN_TRI,NHAN_VIEN');

            // Module 7: thanh toán tổng hợp và xuất viện
            Route::post('payment/checkout', [PaymentController::class, 'checkout'])->middleware('role:QUAN_TRI,NHAN_VIEN');
        });
    });
});