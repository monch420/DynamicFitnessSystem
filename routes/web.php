<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\KioskController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/inquiries', [InquiryController::class, 'store'])->middleware('throttle:10,1')->name('inquiries.store');

Route::get('/kiosk', [KioskController::class, 'show'])->name('kiosk.show');
Route::post('/kiosk/unlock', [KioskController::class, 'unlock'])->middleware('throttle:5,1')->name('kiosk.unlock');

Route::middleware(['kiosk.access', 'throttle:30,1'])->prefix('kiosk')->name('kiosk.')->group(function () {
    Route::post('/check-ins/member', [KioskController::class, 'checkInMember'])->name('member-check-in');
    Route::post('/check-ins/visitor', [KioskController::class, 'checkInVisitor'])->name('visitor-check-in');
    Route::post('/lock', [KioskController::class, 'lock'])->name('lock');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/kiosk', fn () => redirect()->route('kiosk.show'))->name('kiosk');
    Route::get('/inquiries/export', [AdminController::class, 'exportInquiries'])->name('inquiries.export');

    Route::patch('/inquiries/{inquiry}', [AdminController::class, 'updateInquiry'])->name('inquiries.update');
    Route::post('/inquiries/{inquiry}/convert', [AdminController::class, 'convertInquiry'])->name('inquiries.convert');
    Route::delete('/inquiries/{inquiry}', [AdminController::class, 'deleteInquiry'])->name('inquiries.destroy');
    Route::post('/members', [AdminController::class, 'storeMember'])->name('members.store');
    Route::post('/members/{member}/renew', [AdminController::class, 'renewMember'])->name('members.renew');
    Route::post('/check-ins', [AdminController::class, 'checkIn'])->name('check-ins.store');

    Route::post('/plans', [AdminController::class, 'storePlan'])->name('plans.store');
    Route::put('/plans/{plan}', [AdminController::class, 'updatePlan'])->name('plans.update');
    Route::patch('/plans/{plan}/popular', [AdminController::class, 'togglePopular'])->name('plans.popular');
    Route::delete('/plans/{plan}', [AdminController::class, 'deletePlan'])->name('plans.destroy');

    Route::put('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');

    Route::post('/reviews', [AdminController::class, 'storeReview'])->name('reviews.store');
    Route::put('/reviews/{review}', [AdminController::class, 'updateReview'])->name('reviews.update');
    Route::delete('/reviews/{review}', [AdminController::class, 'deleteReview'])->name('reviews.destroy');
});
