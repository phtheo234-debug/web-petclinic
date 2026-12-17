<?php

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\QueueController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'public.home');
Route::view('/login', 'auth.login');
Route::view('/forgot-password', 'auth.forgot');
Route::view('/register', 'customer.register');
Route::view('/login-khach', 'customer.login');
Route::view('/quen-mat-khau-khach', 'customer.forgot');
Route::view('/account', 'customer.account');

Route::middleware('web.token')->group(function () {
    Route::view('/change-password', 'auth.change-password');
    Route::view('/dashboard', 'dashboard');
    Route::view('/profile', 'profile');

    Route::view('/pets', 'pets.index');
    Route::view('/medical', 'medical.index')->middleware('web.role:QUAN_TRI,BAC_SI');
    Route::view('/cages', 'cages.index');
    Route::view('/inventory', 'inventory.index');

    Route::middleware('web.role:QUAN_TRI')->group(function () {
        Route::view('/admin/users', 'admin.users');
        Route::view('/admin/statistics', 'admin.statistics');
    });

    // Module 7: thanh toán (chỉ Nhân viên và Quản trị viên)
    Route::middleware('web.role:QUAN_TRI,NHAN_VIEN')->group(function () {
        Route::view('/payment', 'payment.index');
        Route::view('/invoices', 'invoices.index');
        Route::get('/payment/eligible-pets', [PaymentController::class, 'eligiblePets']);
        Route::get('/payment/pets/{petId}/preview', [PaymentController::class, 'preview']);
        Route::post('/payment/visits/checkout', [PaymentController::class, 'visitCheckout']);
        Route::post('/payment/pos/checkout', [PaymentController::class, 'posCheckout']);
        Route::get('/payment/prepay-candidates', [PaymentController::class, 'prepayCandidates']);
        Route::post('/payment/prepay', [PaymentController::class, 'prepay']);
        Route::get('/payment/invoices', [PaymentController::class, 'invoices']);
        Route::get('/payment/invoices/{id}', [PaymentController::class, 'invoice']);
    });

    // Hàng đợi khám (FR-PET-05)
    Route::get('/medical/queue', [QueueController::class, 'index']);
    Route::post('/medical/queue', [QueueController::class, 'them'])->middleware('web.role:QUAN_TRI,NHAN_VIEN');
    Route::put('/medical/queue/{id}/note', [QueueController::class, 'capNhatGhiChu'])->middleware('web.role:QUAN_TRI,NHAN_VIEN');
    Route::post('/medical/queue/{id}/start', [QueueController::class, 'batDau'])->middleware('web.role:QUAN_TRI,BAC_SI');
    Route::post('/medical/queue/{id}/move-to-end', [QueueController::class, 'dayCuoi'])->middleware('web.role:QUAN_TRI,NHAN_VIEN');
    Route::post('/medical/queue/register', [QueueController::class, 'dangKy'])->middleware('web.role:QUAN_TRI,NHAN_VIEN');
    Route::delete('/medical/queue/{id}', [QueueController::class, 'huyDangKy'])->middleware('web.role:QUAN_TRI,NHAN_VIEN');
    Route::post('/medical/queue/{id}/enter', [QueueController::class, 'vaoHangDoi'])->middleware('web.role:QUAN_TRI,NHAN_VIEN');
});