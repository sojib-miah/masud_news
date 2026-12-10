<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\AdminNewsController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\FrontEnd\IdCardController;
use App\Http\Controllers\FrontEnd\TermesController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MotamotController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PathockController;
use App\Http\Controllers\ProductDetailsController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ReporterController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\StockMoneyController;
use App\Http\Controllers\UserController;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

// include route
require __DIR__ . '/admin.php';
require __DIR__ . '/user.php';

// all route here
Route::get('/', [UserController::class, 'home'])->name('home');

// terms & condition
Route::get('news/termes&conditions', [TermesController::class, 'newsTermes'])->name('news.termes');
Route::get('news/privacyPolicy', [TermesController::class, 'newsPrivacy'])->name('news.privacy');

Route::get('/register', [RegisterController::class, 'register'])->name('register');
Route::get('/register/pathock', [RegisterController::class, 'pathockRegister'])->name('pathock.register');
Route::get('/register/reporter', [RegisterController::class, 'reporterRegister'])->name('reporter.register');
Route::get('/register/motamot', [RegisterController::class, 'motamotRegister'])->name('motamot.register');

Route::post('/register/pathock', [RegisterController::class, 'storePathock'])->name('pathock.store');
Route::post('/register/reporter', [RegisterController::class, 'storeReporter'])->name('reporter.store');
Route::post('/register/motamot', [RegisterController::class, 'storeMotamot'])->name('motamot.store');

Route::get('/districts/{divisionId}', [RegisterController::class, 'getDistricts']);
Route::get('/upazilas/{districtId}', [RegisterController::class, 'getUpazilas']);
Route::get('/unions/{upazilaId}', [RegisterController::class, 'getUnions']);
Route::get('/city-corporations/{districtId}', [RegisterController::class, 'getCityCorporations']);
Route::get('/wards/{cityCorporationId}', [RegisterController::class, 'getWards']);
Route::get('/pourashava/{districtId}', [RegisterController::class, 'getPourashava']);
Route::get('/pourashava-wards/{pourashavaId}', [RegisterController::class, 'getPourashavaWards']);

// login
Route::post('/logout', [LoginController::class, 'logout'])->name('user.logout');
Route::get('/login', [LoginController::class, 'login'])->name('user.login');
Route::post('/login', [LoginController::class, 'authenticate'])->name('login.store');

// Forgot password
Route::get('/forgot-password', [LoginController::class, 'forgotPassword'])->name('password.request');
Route::post('/forgot-password', [LoginController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [LoginController::class, 'resetPassword'])->name('password.reset');
Route::post('/reset-password', [LoginController::class, 'updatePassword'])->name('password.update');

// news
Route::get('/news/details/{slug}', [UserController::class, 'newsDetails'])->name('news.details');
Route::get('/news/archive', [UserController::class, 'newsArchive'])->name('news.archive');
Route::get('/news/{category}/{subcategory?}', [UserController::class, 'allNews'])->name('all.news');

// family route
Route::get('/our/family', [FamilyController::class, 'ourFamily'])->name('our.family');
Route::get('/our/family/{family}', [FamilyController::class, 'familyDetail'])->name('our.family.detail');
Route::get('/our/reporters/{user}', [FamilyController::class, 'show'])->name('our.reporter.detail');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard/pathock', [UserController::class, 'pathockDashboard'])->name('dashboard.pathock');
    Route::get('/dashboard/motamot', [UserController::class, 'motamotDashboard'])->name('dashboard.motamot');
    Route::get('/pathock/profile', [UserController::class, 'pathockProfile'])->name('pathock.profile');
    Route::post('/pathock/profile/update', [UserController::class, 'pathockProfileUpdate'])->name('pathock.profile.update');
    Route::get('/pathock/payment', [UserController::class, 'pathockPayment'])->name('pathock.payment');
    Route::get('/pathock/refferals', [PathockController::class, 'pathockRefferals'])->name('pathock.refferals');
    Route::get('pathock/orders', [PathockController::class, 'pathockOrders'])->name('pathock.orders');

    Route::get('/pathock/order/invoice/{id}', [PathockController::class, 'invoice'])->name('order.invoice');
    Route::get('/pathock/order/invoice/{id}/pdf', [PathockController::class, 'invoicePdf'])->name('order.invoice.pdf');

    Route::resource('stock-money', StockMoneyController::class);

    // motamot dashboard
    Route::get('/motamot/profile', [UserController::class, 'motamotProfile'])->name('motamot.profile');
    Route::post('/motamot/profile/update', [UserController::class, 'motamotProfileUpdate'])->name('motamot.profile.update');

    Route::get('/motamot', [MotamotController::class, 'index'])->name('motamot.index');
    Route::post('/motamot/store', [MotamotController::class, 'store'])->name('motamot.store');
    Route::put('/motamot/update/{id}', [MotamotController::class, 'update'])->name('motamot.update');
    Route::delete('/motamot/delete/{id}', [MotamotController::class, 'destroy'])->name('motamot.destroy');

    // reporter all route
    Route::get('/dashboard/reporter', [UserController::class, 'reporterDashboard'])->name('dashboard.reporter');
    Route::get('/reporter/{id}/edit', [UserController::class, 'editReporter'])->name('reporter.edit');
    Route::post('/reporter/{id}/update', [UserController::class, 'updateReporter'])->name('reporter.update');

    Route::middleware(['reporter.approved'])->group(function () {
        Route::get('/all/News', [NewsController::class, 'allNews'])->name('news.all');
        Route::get('/featured/News', [NewsController::class, 'featuredNews'])->name('featured.news');
        Route::get('/breaking/News', [NewsController::class, 'breakingNews'])->name('breaking.news');
        Route::get('/pending/News', [NewsController::class, 'pendingNews'])->name('pending.news');
        Route::get('/schedule/News', [NewsController::class, 'scheduleNews'])->name('schedule.news');
        Route::get('/draft/News', [NewsController::class, 'draftNews'])->name('draft.news');
        Route::get('/reporter/idcard', [IdCardController::class, 'idCard'])->name('id.card');
        Route::post('/reporter/verify-pin', [IdCardController::class, 'verifyPin'])->name('reporter.verifyPin');
        Route::get('/reporter/applicationform', [UserController::class, 'applicationForm'])->name('reporter.application');
        Route::get('/draftnews', [ReporterController::class, 'news'])->name('news');
        Route::resource('reporter/news', NewsController::class);
    });

    // catogory subcategory
    Route::get('/admin/categories', [ReporterController::class, 'index'])->name('categories.index');
    Route::post('/admin/categories', [ReporterController::class, 'store'])->name('categories.store');
    Route::put('/admin/categories/{category}', [ReporterController::class, 'update'])->name('categories.update');
    Route::delete('/admin/categories/{category}', [ReporterController::class, 'destroy'])->name('categories.destroy');

    Route::post('/admin/subcategories', [ReporterController::class, 'substore'])->name('subcategories.store');
    Route::put('/admin/subcategories/{subcategory}', [ReporterController::class, 'subupdate'])->name('subcategories.update');
    Route::delete('/admin/subcategories/{subcategory}', [ReporterController::class, 'subdestroy'])->name('subcategories.destroy');

    Route::prefix('admin')->group(function () {
        Route::get('/news', [AdminNewsController::class, 'index'])->name('admin.news');
        Route::get('/news/create', [AdminNewsController::class, 'create'])->name('admin.news.create');
        Route::post('/news/store', [AdminNewsController::class, 'store'])->name('admin.news.store');

        Route::get('/news/edit/{news}', [AdminNewsController::class, 'edit'])->name('admin.news.edit');
        Route::put('/news/update/{news}', [AdminNewsController::class, 'update'])->name('admin.news.update');

        Route::delete('/news/delete/{id}', [AdminNewsController::class, 'delete'])->name('admin.news.delete');
        Route::get('news/{news}/show', [AdminNewsController::class, 'show'])->name('admin.news.show');
        Route::patch('news/{news}/status', [AdminNewsController::class, 'updateStatus'])->name('admin.news.updateStatus');

        // pathock and reporetr
        Route::get('/pathock', [AdminController::class, 'pathock'])->name('admin.pathock');
        Route::get('/reporter', [AdminController::class, 'reporter'])->name('admin.reporter');
        Route::delete('/pathock/{id}', [AdminController::class, 'pathockDestroy'])->name('pathock.destroy');
        Route::post('/pathock/{id}/restore', [AdminController::class, 'restore'])->name('pathock.restore');
        Route::delete('/pathock/{id}/force', [AdminController::class, 'forceDelete'])->name('pathock.forceDelete');
        Route::put('/reporter/status/{id}', [ReporterController::class, 'updateStatus'])->name('reporters.updateStatus');
        Route::put('/reporter/idcard/{id}', [ReporterController::class, 'updateIdCardStatus'])->name('reporters.updateIdCardStatus');
        Route::get('/trash', [AdminController::class, 'trashList'])->name('trash.index');

        // motamot routes
        Route::get('motamot/list', [MotamotController::class, 'motamotList'])->name('motamot.list');
        Route::get('motamot/user/{id}', [MotamotController::class, 'motamotUser'])->name('motamot.user');

        // Shop routes
        Route::resource('shops', ShopController::class);

        // products
        Route::resource('products', ProductController::class);

        // order routes
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');

        Route::put('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');

        Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

        // referral routes
        Route::get('/referral-tree', [ReferralController::class, 'index'])->name('referral.tree');

        // stock money routes
        Route::get('/stock-money', [StockMoneyController::class, 'stockMoney'])->name('admin.stock.money');
        Route::post('/stock-money/update-status/{id}', [StockMoneyController::class, 'updateStatus'])->name('stock-money.updateStatus');
    });
});

// count view 
Route::post('/count-news-view', [UserController::class, 'countView'])->name('news.count.view');
Route::post('/news/count-reporter-income', [UserController::class, 'countReporterIncome'])->name('news.countReporterIncome');

Route::post('/subscribe', [TermesController::class, 'subscribe'])->name('subscribe');

// store comment
Route::post('/news/{news}/comments', [UserController::class, 'storeComment']);

// product details
Route::resource('cart', CartController::class);
Route::get('/productdetails/{product}', [ProductDetailsController::class, 'show'])->name('product.show');

// order
Route::get('/order/create', [OrderController::class, 'create'])->name('order.create');
Route::post('/order/store', [OrderController::class, 'store'])->name('order.store');

// extra link
Route::get('/saradesh/{division?}', [UserController::class, 'home'])->name('saradesh');

Route::get('/prayer-times', function () {
    $date = Carbon::now('Asia/Dhaka')->format('d-m-Y');
    $cacheKey = 'prayer_times_dhaka_' . $date;
    $lastSuccessKey = 'prayer_times_dhaka_last_success';
    $cachedData = Cache::get($cacheKey);
    if ($cachedData) {
        return response()->json($cachedData);
    }
    $fallbackData = Cache::get($lastSuccessKey);
    try {
        $response = Http::connectTimeout(5)->timeout(10)->retry(2, 500)
            ->get(
                "https://api.aladhan.com/v1/timingsByCity/{$date}",
                [
                    'city' => 'Dhaka',
                    'country' => 'Bangladesh',
                    'method' => 3,
                ]
            );
        $response->throw();
        $data = $response->json();
        if (!is_array($data) || !isset($data['data']['timings'])) {
            throw new \Exception('Invalid prayer times API response.');
        }
        Cache::put($cacheKey, $data, now()->addHours(12));
        Cache::put($lastSuccessKey, $data, now()->addDays(3));
        return response()->json($data);
    } catch (\Throwable $e) {
        logger()->error('Prayer Times API Error', [
            'message' => $e->getMessage(),
        ]);
        if ($fallbackData) {
            return response()->json($fallbackData);
        }
        return response()->json([
            'status' => 'error',
            'message' => 'Prayer times are temporarily unavailable.',
        ], 503);
    }
});

Route::get('/storage-link', function () {
    Artisan::call('storage:link');
    return redirect()->back()->with('status', 'Storage link created successfully!');
});
