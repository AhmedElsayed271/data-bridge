<?php

use App\Http\Controllers\Controller;
use App\Http\Controllers\Dashboard\AuthenticationController;
use App\Http\Controllers\Dashboard\CategoryController;
use App\Http\Controllers\Dashboard\HomeController;
use App\Http\Controllers\Dashboard\MerchantController as AdminMerchantController;
use App\Http\Controllers\Dashboard\ProductController as AdminProductController;
use App\Http\Controllers\Dashboard\ProfileController;
use App\Http\Controllers\Dashboard\RoleController;
use App\Http\Controllers\Dashboard\SettingController;
use App\Http\Controllers\Dashboard\UserController;
use App\Http\Controllers\Merchant\AuthController as MerchantAuthController;
use App\Http\Controllers\NotificationController as SharedNotificationController;
use App\Http\Controllers\Merchant\HomeController as MerchantHomeController;
use App\Http\Controllers\Merchant\ProductController as MerchantProductController;
use App\Models\Setting;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
// date_default_timezone_set(Setting::first()->time_zone);
Route::group(
    [
        'prefix' => LaravelLocalization::setLocale(),
        'middleware' => [ 'localeSessionRedirect', 'localizationRedirect', 'localeViewPath' ]
    ], function(){

        Route::group(['prefix' => 'dashboard', 'as'=>'dashboard.'], function(){
            Route::get('/login', [AuthenticationController::class, 'loginView'])->name('adminlogin')->middleware('guest:user');
            Route::post('/login', [AuthenticationController::class, 'login'])->middleware('guest:user');

            Route::post('/summernote_upload_image', [Controller::class, 'summernote_upload_image'])->name('summernote_upload_image');
        
            Route::group(['middleware' => 'auth:user'], function () {
                Route::get('/', [HomeController::class, 'index'])->name('home');
                Route::get('/logout', [AuthenticationController::class, 'logout'])->name('logout');
        
                Route::group(['prefix' => 'users', 'as'=>'users.'],function(){
                    Route::get('/', [UserController::class, 'index'])->name('index');
                    Route::get('/create', [UserController::class, 'create'])->name('create');
                    Route::post('/create', [UserController::class, 'store'])->name('store');
                    Route::get('{id}/edit', [UserController::class, 'edit'])->name('edit');
                    Route::post('{id}/edit', [UserController::class, 'update'])->name('update');
                    Route::get('{id}/destroy', [UserController::class, 'destroy'])->name('destroy');
                    Route::get('{id}/activity-logs', [UserController::class, 'activity_logs'])->name('activityLogs');
                    Route::get('/export', [UserController::class, 'export'])->name('export');

                });
            
                Route::group(['prefix' => 'roles', 'as'=>'roles.'],function(){
                    Route::get('/', [RoleController::class, 'index'])->name('index');
                    Route::get('/create', [RoleController::class, 'create'])->name('create');
                    Route::post('/create', [RoleController::class, 'store'])->name('store');
                    Route::get('{id}/edit', [RoleController::class, 'edit'])->name('edit');
                    Route::post('{id}/edit', [RoleController::class, 'update'])->name('update');
                    Route::get('{id}/destroy', [RoleController::class, 'destroy'])->name('destroy');
                });

                Route::group(['prefix' => 'categories', 'as'=>'categories.'],function(){
                    Route::get('/', [CategoryController::class, 'index'])->name('index');
                    Route::get('/create', [CategoryController::class, 'create'])->name('create');
                    Route::post('/create', [CategoryController::class, 'store'])->name('store');
                    Route::get('{id}/edit', [CategoryController::class, 'edit'])->name('edit');
                    Route::post('{id}/edit', [CategoryController::class, 'update'])->name('update');
                    Route::get('{id}/destroy', [CategoryController::class, 'destroy'])->name('destroy');
                });

                Route::group(['prefix' => 'merchants', 'as'=>'merchants.'],function(){
                    Route::get('/', [AdminMerchantController::class, 'index'])->name('index');
                    Route::get('/create', [AdminMerchantController::class, 'create'])->name('create');
                    Route::post('/create', [AdminMerchantController::class, 'store'])->name('store');
                    Route::get('{id}/edit', [AdminMerchantController::class, 'edit'])->name('edit');
                    Route::post('{id}/edit', [AdminMerchantController::class, 'update'])->name('update');
                    Route::get('{id}/destroy', [AdminMerchantController::class, 'destroy'])->name('destroy');
                });

                Route::group(['prefix' => 'products', 'as'=>'products.'],function(){
                    Route::get('/import', [AdminProductController::class, 'importForm'])->name('import.form');
                    Route::post('/import', [AdminProductController::class, 'import'])->name('import');
                    Route::get('/export', [AdminProductController::class, 'export'])->name('export');
                    Route::get('/', [AdminProductController::class, 'index'])->name('index');
                    Route::get('/create', [AdminProductController::class, 'create'])->name('create');
                    Route::post('/create', [AdminProductController::class, 'store'])->name('store');
                    Route::get('{id}/preview', [AdminProductController::class, 'show'])->name('preview');
                    Route::get('{id}/edit', [AdminProductController::class, 'edit'])->name('edit');
                    Route::post('{id}/edit', [AdminProductController::class, 'update'])->name('update');
                    Route::get('{id}/destroy', [AdminProductController::class, 'destroy'])->name('destroy');
                    Route::get('{id}/images/{imageId}/destroy', [AdminProductController::class, 'deleteImage'])->name('images.destroy');
                });

                Route::group(['prefix' => 'settings', 'as'=>'settings.'],function(){
                    Route::get('/edit', [SettingController::class, 'edit'])->name('edit');
                    Route::post('/edit', [SettingController::class, 'update'])->name('update');
                });

                Route::group(['prefix' => 'profile', 'as'=>'profile.'],function(){
                    Route::get('/', [ProfileController::class, 'edit'])->name('edit');
                    Route::post('/', [ProfileController::class, 'update'])->name('update');
                });

                Route::post('/update_image', [ProfileController::class, 'update_image'])->name('upload.image');

                Route::get('notifications/{id}/read', [SharedNotificationController::class, 'markRead'])->name('notifications.read');
            });
        });

        // Merchant panel — separate guard ('merchant') from the admin 'user' guard.
        Route::group(['prefix' => 'merchant', 'as'=>'merchant.'], function(){
            // Unified login: merchants sign in on the shared dashboard login page.
            Route::get('/login', function () {
                return redirect(route('dashboard.adminlogin'));
            })->name('login');
            Route::get('/logout', [MerchantAuthController::class, 'logout'])->name('logout');

            Route::group(['middleware' => 'auth:merchant'], function () {
                Route::get('/', [MerchantHomeController::class, 'index'])->name('home');
                Route::get('notifications/{id}/read', [SharedNotificationController::class, 'markRead'])->name('notifications.read');

                Route::group(['prefix' => 'products', 'as'=>'products.'],function(){
                    Route::get('/import', [MerchantProductController::class, 'importForm'])->name('import.form');
                    Route::post('/import', [MerchantProductController::class, 'import'])->name('import');
                    Route::get('/', [MerchantProductController::class, 'index'])->name('index');
                    Route::get('/create', [MerchantProductController::class, 'create'])->name('create');
                    Route::post('/create', [MerchantProductController::class, 'store'])->name('store');
                    Route::get('{id}/preview', [MerchantProductController::class, 'show'])->name('preview');
                    Route::get('{id}/edit', [MerchantProductController::class, 'edit'])->name('edit');
                    Route::post('{id}/edit', [MerchantProductController::class, 'update'])->name('update');
                    Route::get('{id}/destroy', [MerchantProductController::class, 'destroy'])->name('destroy');
                    Route::get('{id}/images/{imageId}/destroy', [MerchantProductController::class, 'deleteImage'])->name('images.destroy');
                });
            });
        });

        Route::get('/test-pop-up', [HomeController::class, 'testPopUp'])->name('testPopUp');
        Route::get('/delete-popup', [HomeController::class, 'DeletePopup'])->name('DeletePopup');

});