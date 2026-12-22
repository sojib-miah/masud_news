<?php

use App\Http\Controllers\Admin\AdController;
use App\Http\Controllers\Admin\BalanceTransferAdminController;
use App\Http\Controllers\Admin\CourseAdminController;
use App\Http\Controllers\Admin\FamilyController;
use App\Http\Controllers\Admin\ImpersonateController;
use App\Http\Controllers\Admin\LookupController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PublishedNewsController;
use App\Http\Controllers\Admin\ReporterActivityController;
use App\Http\Controllers\Admin\ReporterIdCardController;
use App\Http\Controllers\Admin\TrainingAdminController;
use App\Http\Controllers\Admin\TrainingCommissionController;
use App\Http\Controllers\Admin\UserChangePassword;
use App\Http\Controllers\AdminNewsController;
use App\Http\Controllers\BalanceTransferController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\FrontEnd\ReporterCartController;
use App\Http\Controllers\FrontEnd\FooterController;
use App\Http\Controllers\FrontEnd\HeaderController;
use App\Http\Controllers\FrontEnd\ReporterOrderController;
use App\Http\Controllers\FrontEnd\TermesController;
use App\Http\Controllers\FrontEnd\VideoController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PathockController;
use App\Http\Controllers\TrainingController;
use Illuminate\Support\Facades\Route;

// frontend route 
Route::get('/videos', [VideoController::class, 'index'])->name('videos.index');
Route::get('/news/{slug}/photocard', [NewsController::class, 'photocard'])->name('news.photocard');
Route::get('/all/pathocks', [PathockController::class, 'allPathocks'])->name('pathock.all');
Route::get('/reporter/{id}/news', [NewsController::class, 'reporterNews'])->name('reporter.news');

Route::middleware(['auth'])->group(function () {
    Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
    Route::get('/courses/{slug}', [CourseController::class, 'show'])->name('courses.show');
    Route::get('/courses/{courseSlug}/watch/{video}', [CourseController::class, 'watch'])->name('courses.watch');
    Route::get('/course-videos/{video}/stream', [CourseController::class, 'stream'])->name('courses.stream');
    Route::post('/courses/{course}/purchase', [CourseController::class, 'purchase'])->name('courses.purchase');

    // User Training
    Route::get('/training', [TrainingController::class, 'index'])->name('training.index');
    Route::post('/training/apply', [TrainingController::class, 'apply'])->name('training.apply');
    Route::get('/training/classroom', [TrainingController::class, 'classroom'])->name('training.classroom');

    // imparsonate route 
    Route::post('/impersonate/leave', [ImpersonateController::class, 'leave'])->name('impersonate.leave');
});

// pathock routes 
Route::middleware(['auth', 'role:pathock'])->group(function () {
    // balance transfer route 
    Route::get('/pathock/transfer', [BalanceTransferController::class, 'index'])->name('pathock.transfer');
    Route::get('/pathock/find', [BalanceTransferController::class, 'find'])->name('pathock.find');
    Route::post('/pathock/transfer', [BalanceTransferController::class, 'transfer'])->name('pathock.transfer.submit');
});

// reporter routes 
Route::middleware(['auth', 'role:reporter', 'reporter.approved'])->group(function () {
    // Cart
    Route::post('/reporter/cart/add', [ReporterCartController::class, 'add'])->name('reporter.cart.add');
    Route::get('/reporter/cart/count', [ReporterCartController::class, 'count'])->name('reporter.cart.count');
    Route::get('/reporter/cart', [ReporterCartController::class, 'index'])->name('reporter.cart.index');
    Route::patch('/reporter/cart/{cart}', [ReporterCartController::class, 'update'])->name('reporter.cart.update');
    Route::delete('/reporter/cart/{cart}', [ReporterCartController::class, 'remove'])->name('reporter.cart.remove');

    // Checkout
    Route::get('/reporter/checkout', [ReporterOrderController::class, 'create'])->name('reporter.checkout');
    Route::post('/reporter/checkout', [ReporterOrderController::class, 'store'])->name('reporter.checkout.store');
    Route::get('/reporter/orders', [ReporterOrderController::class, 'history'])->name('reporter.orders.index');
    Route::get('/reporter/orders/{reporterOrder}', [ReporterOrderController::class, 'show'])->name('reporter.orders.show');
    Route::get('/reporter/orders/{reporterOrder}/invoice', [ReporterOrderController::class, 'invoice'])->name('reporter.orders.invoice');
    Route::get('/reporter/orders/{reporterOrder}/invoice/download', [ReporterOrderController::class, 'invoiceDownload'])->name('reporter.orders.invoice.download');

    // Package details
    Route::get('/packages/{slug}', [\App\Http\Controllers\FrontEnd\PackageController::class, 'show'])->name('package.details');

    // editor upload image 
    Route::post('/editor/upload-image', [NewsController::class, 'uploadEditorImage'])->name('editor.uploadImage');
});

// backend admin routes 
Route::middleware(['auth', 'permission:dashboard.show'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/headers', [HeaderController::class, 'index'])->name('headers.index');
    Route::post('/headers', [HeaderController::class, 'store'])->name('headers.store');
    Route::put('/headers/{header}', [HeaderController::class, 'update'])->name('headers.update');
    Route::delete('/headers/{header}', [HeaderController::class, 'destroy'])->name('headers.destroy');

    Route::get('/footers', [FooterController::class, 'index'])->name('footers.index');
    Route::post('/footers', [FooterController::class, 'store'])->name('footers.store');
    Route::put('/footers/{footer}', [FooterController::class, 'update'])->name('footers.update');
    Route::delete('/footers/{footer}', [FooterController::class, 'destroy'])->name('footers.destroy');

    Route::get('/termes&condition', [TermesController::class, 'termesCondition'])->name('termes.condition');
    Route::post('/termes&conditions', [TermesController::class, 'storeOrUpdate'])->name('terms.storeOrUpdate');

    Route::resource('families', FamilyController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/users/changepassword', [UserChangePassword::class, 'index'])->name('users.changePassword.index');
    Route::get('/users/list/changepassword', [UserChangePassword::class, 'list'])->name('users.changePassword.list');
    Route::post('/{user}/change-password', [UserChangePassword::class, 'changePassword'])->name('users.changePassword');

    // looksup routes 
    Route::get('/lookups', [LookupController::class, 'index'])->name('lookups.index');
    Route::get('/lookups/{table}/list', [LookupController::class, 'list'])->name('lookups.list');
    Route::get('/lookups/{table}/options', [LookupController::class, 'options'])->name('lookups.options');
    Route::post('/lookups/{table}', [LookupController::class, 'store'])->name('lookups.store');
    Route::put('/lookups/{table}/{id}', [LookupController::class, 'update'])->name('lookups.update');
    Route::delete('/lookups/{table}/{id}', [LookupController::class, 'destroy'])->name('lookups.destroy');

    // inactive route 
    Route::get('/reporters/inactive', [ReporterActivityController::class, 'index'])->name('reporters.inactive.index');
    Route::get('/reporters/inactive/list', [ReporterActivityController::class, 'list'])->name('reporters.inactive.list');
    Route::get('/reporters/inactive/{user}', [ReporterActivityController::class, 'details'])->name('reporters.inactive.details');

    // Impersonation route 
    Route::get('/impersonate', [ImpersonateController::class, 'index'])->name('impersonate.index');
    Route::post('/impersonate', [ImpersonateController::class, 'login'])->name('impersonate.login');

    // reporter id card
    Route::get('/idcard', [ReporterIdCardController::class, 'index'])->name('idcard.index');
    Route::post('/idcard/verify-pin', [ReporterIdCardController::class, 'verifyPin'])->name('idcard.verifyPin');

    // ad routs 
    Route::get('/ads', [AdController::class, 'index'])->name('ads.index');
    Route::get('/ads/list', [AdController::class, 'list'])->name('ads.list');
    Route::post('/ads', [AdController::class, 'store'])->name('ads.store');
    Route::put('/ads/{ad}', [AdController::class, 'update'])->name('ads.update');
    Route::delete('/ads/{ad}', [AdController::class, 'destroy'])->name('ads.destroy');
    Route::patch('/ads/{ad}/toggle', [AdController::class, 'toggle'])->name('ads.toggle');

    // package routes
    Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
    Route::get('/packages/list', [PackageController::class, 'list'])->name('packages.list');
    Route::post('/packages', [PackageController::class, 'store'])->name('packages.store');
    Route::put('/packages/{package}', [PackageController::class, 'update'])->name('packages.update');
    Route::delete('/packages/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');
    Route::patch('/packages/{package}/toggle', [PackageController::class, 'toggle'])->name('packages.toggle');

    // reporter order routs 
    Route::get('/reporter-orders', [\App\Http\Controllers\Admin\ReporterOrderController::class, 'index'])->name('reporter-orders.index');
    Route::get('/reporter-orders/{reporterOrder}', [\App\Http\Controllers\Admin\ReporterOrderController::class, 'show'])->name('reporter-orders.show');
    Route::patch('/reporter-orders/{reporterOrder}/status', [\App\Http\Controllers\Admin\ReporterOrderController::class, 'updateStatus'])->name('reporter-orders.updateStatus');
    Route::get('/reporter-orders/{reporterOrder}/invoice', [\App\Http\Controllers\Admin\ReporterOrderController::class, 'invoice'])->name('reporter-orders.invoice');
    Route::get('/reporter-orders/{reporterOrder}/invoice/download', [\App\Http\Controllers\Admin\ReporterOrderController::class, 'invoiceDownload'])->name('reporter-orders.invoice.download');

    // pathock order invoice routs 
    Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
    Route::get('/orders/{order}/invoice/download', [OrderController::class, 'invoiceDownload'])->name('orders.invoice.download');

    // admin show role news routs 
    Route::get('/role-news', [AdminNewsController::class, 'showRoleNews'])->name('roleNews.index');

    // published by news routes
    Route::get('/published-news', [PublishedNewsController::class, 'index'])->name('publishedNews.index');

    Route::get('/courses', [CourseAdminController::class, 'index'])->name('courses.index');
    Route::post('/courses', [CourseAdminController::class, 'store'])->name('courses.store');
    Route::post('/courses/{course}', [CourseAdminController::class, 'update'])->name('courses.update');
    Route::delete('/courses/{course}', [CourseAdminController::class, 'destroy'])->name('courses.destroy');

    Route::get('/courses/{course}/videos', [CourseAdminController::class, 'videos'])->name('courses.videos');
    Route::post('/courses/{course}/videos', [CourseAdminController::class, 'storeVideo'])->name('courses.videos.store');
    Route::put('/courses/videos/{video}', [CourseAdminController::class, 'updateVideo'])->name('courses.videos.update');
    Route::delete('/courses/videos/{video}', [CourseAdminController::class, 'destroyVideo'])->name('courses.videos.destroy');

    Route::get('/courses/purchases', [CourseAdminController::class, 'purchases'])->name('courses.purchases');
    Route::post('/courses/purchases/{purchase}/approve', [CourseAdminController::class, 'approve'])->name('courses.purchases.approve');
    Route::post('/courses/purchases/{purchase}/reject', [CourseAdminController::class, 'reject'])->name('courses.purchases.reject');

    // admin balance transfer 
    Route::get('/balance-transfers', [BalanceTransferAdminController::class, 'index'])->name('balance-transfers.index');

    // Training Commissions
    Route::get('/training-commissions', [TrainingCommissionController::class, 'index'])->name('training-commissions.index');
    Route::get('/training-commissions/user/{user}', [TrainingCommissionController::class, 'userCommissions'])->name('training-commissions.user');
    Route::patch('/training-commissions/{commission}', [TrainingCommissionController::class, 'update'])->name('training-commissions.update');
    Route::delete('/training-commissions/{commission}', [TrainingCommissionController::class, 'destroy'])->name('training-commissions.destroy');
});

// Admin Training
// Replace "admin" with the admin middleware alias used in your project.
Route::middleware(['auth', 'permission:dashboard.show'])->prefix('admin/training')->name('admin.training.')->group(function () {
    Route::get('/', [TrainingAdminController::class, 'index'])->name('index');
    Route::post('/{trainingAccess}/approve', [TrainingAdminController::class, 'approve'])->name('approve');
    Route::post('/{trainingAccess}/reject', [TrainingAdminController::class, 'reject'])->name('reject');
    Route::get('/settings', [TrainingAdminController::class, 'settings'])->name('settings');
    Route::put('/settings', [TrainingAdminController::class, 'updateSettings'])->name('settings.update');
    Route::get('/{trainingAccess}/screenshot', [TrainingAdminController::class, 'screenshot'])->name('screenshot');
});
