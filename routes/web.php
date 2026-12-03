<?php

use App\Http\Controllers\Admin\ArrearsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FeeController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PredictionController;
use App\Http\Controllers\Admin\PropertyController as AdminPropertyController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Payment\MidtransWebhookController;
use App\Http\Controllers\User\DashboardController as UserDashboardController;
use App\Http\Controllers\User\InvoiceController as UserInvoiceController;
use App\Http\Controllers\User\PaymentController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\PropertyController as UserPropertyController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/payment/midtrans/notification', [MidtransWebhookController::class, 'handle'])
    ->name('payment.midtrans.notification');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/change-password', [ChangePasswordController::class, 'show'])->name('password.change');
    Route::post('/change-password', [ChangePasswordController::class, 'update'])->name('password.change.store');
});

Route::middleware(['auth', 'role:admin', 'password.forced'])->group(function () {
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    Route::resource('/admin/users', AdminUserController::class)
        ->names('admin.users')
        ->except('destroy');
    Route::patch('/admin/users/{user}/status', [AdminUserController::class, 'toggleStatus'])
        ->name('admin.users.status');

    Route::resource('/admin/properties', AdminPropertyController::class)
        ->names('admin.properties')
        ->except('destroy');
    Route::patch('/admin/properties/{property}/status', [AdminPropertyController::class, 'toggleStatus'])
        ->name('admin.properties.status');

    Route::get('/admin/fees', [FeeController::class, 'index'])->name('admin.fees.index');
    Route::get('/admin/fees/{type}', [FeeController::class, 'show'])->name('admin.fees.show');
    Route::get('/admin/fees/components/create', [FeeController::class, 'createComponent'])->name('admin.fees.components.create');
    Route::post('/admin/fees/components', [FeeController::class, 'storeComponent'])->name('admin.fees.components.store');
    Route::post('/admin/fees/rates', [FeeController::class, 'storeRate'])->name('admin.fees.rates.store');
    Route::patch('/admin/fees/rates/{feeRate}', [FeeController::class, 'deactivateRate'])->name('admin.fees.rates.deactivate');

    Route::get('/admin/payments', [AdminPaymentController::class, 'index'])->name('admin.payments.index');
    Route::get('/admin/payments/{paymentTransaction}', [AdminPaymentController::class, 'show'])->name('admin.payments.show');

    Route::get('/admin/invoices', [InvoiceController::class, 'index'])->name('admin.invoices.index');
    Route::get('/admin/invoices/generate', [InvoiceController::class, 'create'])->name('admin.invoices.create');
    Route::post('/admin/invoices/generate', [InvoiceController::class, 'generate'])->name('admin.invoices.generate.post');
    Route::post('/admin/invoices/generate/empty', [InvoiceController::class, 'generateEmpty'])->name('admin.invoices.generate.empty.post');
    Route::get('/admin/invoices/{invoice}', [InvoiceController::class, 'show'])->name('admin.invoices.show');

    Route::get('/admin/arrears', [ArrearsController::class, 'index'])->name('admin.arrears.index');
    Route::get('/admin/arrears/{property}', [ArrearsController::class, 'show'])->name('admin.arrears.show');

    Route::get('/admin/prediction', [PredictionController::class, 'index'])->name('admin.prediction.index');
    Route::get('/admin/prediction/{property}', [PredictionController::class, 'show'])->name('admin.prediction.show');

    Route::resource('/admin/finance', FinanceController::class)
        ->names('admin.finance')
        ->parameters(['finance' => 'transaction'])
        ->except('destroy');

    Route::get('/admin/reports', [ReportController::class, 'index'])->name('admin.reports.index');
    Route::get('/admin/reports/export', [ReportController::class, 'export'])->name('admin.reports.export');
});

Route::middleware(['auth', 'role:user', 'password.forced'])->group(function () {
    Route::get('/user/dashboard', [UserDashboardController::class, 'index'])->name('user.dashboard');

    Route::get('/user/property', [UserPropertyController::class, 'index'])->name('user.property.index');
    Route::get('/user/property/{property}', [UserPropertyController::class, 'show'])->name('user.property.show');

    Route::get('/user/invoices', [UserInvoiceController::class, 'index'])->name('user.invoices.index');
    Route::post('/user/invoices/pay-bulk', [PaymentController::class, 'createBulk'])->name('user.invoices.pay.bulk');
    Route::get('/user/invoices/{invoice}', [UserInvoiceController::class, 'show'])->name('user.invoices.show');
    Route::post('/user/invoices/{invoice}/pay', [PaymentController::class, 'create'])->name('user.invoices.pay');

    Route::get('/user/payments', [PaymentController::class, 'history'])->name('user.payments.index');
    Route::get('/user/payments/{paymentTransaction}', [PaymentController::class, 'show'])->name('user.payments.show');

    Route::get('/user/profile', [ProfileController::class, 'show'])->name('user.profile');
    Route::patch('/user/profile', [ProfileController::class, 'updateAccount'])->name('user.profile.account');
    Route::patch('/user/profile/phone', [ProfileController::class, 'updatePhone'])->name('user.profile.phone');
    Route::patch('/user/profile/password', [ProfileController::class, 'updatePassword'])->name('user.profile.password');
});
