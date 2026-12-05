<?php

use App\Http\Controllers\Admin\AdController;
use App\Http\Controllers\Admin\FamilyController;
use App\Http\Controllers\Admin\ImpersonateController;
use App\Http\Controllers\Admin\LookupController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\ReporterActivityController;
use App\Http\Controllers\Admin\ReporterIdCardController;
use App\Http\Controllers\Admin\UserChangePassword;
use App\Http\Controllers\FrontEnd\CartController;
use App\Http\Controllers\FrontEnd\FooterController;
use App\Http\Controllers\FrontEnd\HeaderController;
use App\Http\Controllers\FrontEnd\TermesController;
use App\Http\Controllers\FrontEnd\VideoController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PathockController;
use Illuminate\Support\Facades\Route;

// frontend route 
Route::get('/videos', [VideoController::class, 'index'])->name('videos.index');
Route::get('/news/{slug}/photocard', [NewsController::class, 'photocard'])->name('news.photocard');
Route::get('/all/pathocks', [PathockController::class, 'allPathocks'])->name('pathock.all');

Route::middleware(['auth'])->group(function () {
    // Add package to cart
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    // View package details
    Route::get('/packages/{slug}', [\App\Http\Controllers\FrontEnd\PackageController::class, 'show'])->name('package.details');
});

// backend admin route 
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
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
    Route::post('/impersonate/leave', [ImpersonateController::class, 'leave'])->name('impersonate.leave');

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
});
