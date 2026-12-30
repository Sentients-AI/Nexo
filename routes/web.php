<?php

use App\Http\Localization\LocalizedRoutes;
use App\Modules\Catalogue\Http\Controllers\ProductImageController;
use App\Modules\Catalogue\Http\Controllers\StorefrontCategoryController;
use App\Modules\Catalogue\Http\Controllers\StorefrontProductController;
use App\Modules\Catalogue\Http\Controllers\StorefrontStoresController;
use App\Modules\Catalogue\Http\Controllers\StorefrontVendorController;
use App\Modules\Catalogue\Http\Controllers\Vendor\ProductController;
use App\Modules\Engagement\Http\Controllers\FollowedStoreController;
use App\Modules\Engagement\Http\Controllers\WishlistController;
use App\Modules\Identity\Http\AccountController;
use App\Modules\Identity\Http\AddressBookController;
use App\Modules\Identity\Http\ProfileController;
use App\Modules\Identity\Http\SessionController;
use App\Modules\Inventory\Http\StockController;
use App\Modules\Ordering\Http\CartController;
use App\Modules\Ordering\Http\DemoController;
use App\Modules\Ordering\Http\VendorOrdersController;
use App\Modules\Shipping\Http\ShippingController;
use Illuminate\Support\Facades\Route;

Route::get('/product-images/{publicId}/{photo}', ProductImageController::class)
    ->where('publicId', '[0-7][0-9A-HJKMNP-TV-Z]{25}')
    ->where('photo', '[a-f0-9]{40}\.webp')->name('product.photo');

// Storefront: registered for every locale (/, /ms, /ar) and named
// "{locale}.storefront.*".
LocalizedRoutes::group(function () {
    Route::get('/cart', [CartController::class, 'show'])->name('cart');
    Route::get('/checkout', [CartController::class, 'show'])->name('checkout');
    Route::post('/checkout', [DemoController::class, 'place'])->middleware('throttle:30,1')->name('checkout.place');
    Route::get('/orders', [DemoController::class, 'orders'])->name('orders');
    Route::post('/orders/returns', [DemoController::class, 'requestReturn'])->middleware('throttle:30,1')->name('orders.returns');
    Route::post('/orders/cancel-store', [DemoController::class, 'cancelStore'])->middleware('throttle:30,1')->name('orders.cancel-store');
    Route::post('/orders/delivery', [DemoController::class, 'delivery'])->middleware('throttle:30,1')->name('orders.delivery');
    Route::post('/orders/{order}/payment', [DemoController::class, 'pay'])->whereUuid('order')->middleware('throttle:30,1')->name('orders.pay');
    Route::post('/cart', [CartController::class, 'change'])->name('cart.add');
    Route::match(['PATCH', 'DELETE'], '/cart/{line}', [CartController::class, 'change'])->whereNumber('line')->name('cart.change');
    Route::get('/register', [AccountController::class, 'registrationForm'])->name('register');
    Route::post('/register', [AccountController::class, 'register'])->name('register.store');
    Route::get('/verify-email', [AccountController::class, 'notice'])->name('verify');
    Route::post('/verify-email', [AccountController::class, 'resend'])->name('verify.resend');
    Route::get('/verify-email/link', [AccountController::class, 'verify'])->name('verify.link');
    Route::get('/forgot-password', [AccountController::class, 'forgot'])->name('forgot');
    Route::post('/forgot-password', [AccountController::class, 'sendReset'])->name('forgot.send');
    Route::get('/reset-password', [AccountController::class, 'recovery'])->name('reset');
    Route::post('/reset-password', [AccountController::class, 'reset'])->name('reset.store');
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->name('login.store');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/addresses', [AddressBookController::class, 'index'])->name('addresses.index');
    Route::post('/addresses', [AddressBookController::class, 'store'])->name('addresses.store');
    Route::patch('/addresses/{address}', [AddressBookController::class, 'update'])->whereNumber('address')->name('addresses.update');
    Route::delete('/addresses/{address}', [AddressBookController::class, 'destroy'])->whereNumber('address')->name('addresses.destroy');
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('storefront.wishlist.index');
    Route::post('/wishlist/{publicId}', [WishlistController::class, 'store'])
        ->where('publicId', '[0-7][0-9A-HJKMNP-TV-Z]{25}')
        ->name('storefront.wishlist.store');
    Route::delete('/wishlist/{publicId}', [WishlistController::class, 'destroy'])
        ->where('publicId', '[0-7][0-9A-HJKMNP-TV-Z]{25}')
        ->name('storefront.wishlist.destroy');
    Route::get('/categories', [StorefrontCategoryController::class, 'index'])->name('storefront.categories');
    Route::get('/categories/{slug}', [StorefrontCategoryController::class, 'show'])->name('storefront.category');
    Route::get('/following', [FollowedStoreController::class, 'index'])->name('storefront.following.index');
    Route::post('/following/stores/{slug}', [FollowedStoreController::class, 'store'])->name('storefront.following.store');
    Route::delete('/following/stores', [FollowedStoreController::class, 'destroy'])->name('storefront.following.destroy');
    Route::get('/stores', StorefrontStoresController::class)->name('storefront.stores');
    Route::get('/stores/{slug}', StorefrontVendorController::class)->name('storefront.store');
    Route::get('/products/{publicId}', StorefrontProductController::class)
        ->where('publicId', '[0-7][0-9A-HJKMNP-TV-Z]{25}')
        ->name('storefront.product');
    Route::middleware('vendor.context')->prefix('vendor')->name('vendor.')->group(function (): void {
        Route::get('/stock', [StockController::class, 'show'])->name('stock.show');
        Route::post('/stock/threshold', [StockController::class, 'threshold'])->middleware('throttle:30,1')->name('stock.threshold');
        Route::post('/stock', [StockController::class, 'adjust'])->middleware('throttle:30,1')->name('stock.adjust');
        Route::get('/shipping', [ShippingController::class, 'show'])->name('shipping.show');
        Route::post('/shipping', [ShippingController::class, 'update'])->middleware('throttle:30,1')->name('shipping.update');
        Route::get('/', VendorOrdersController::class)->name('dashboard');
        Route::post('/orders/returns', [VendorOrdersController::class, 'handleReturn'])->middleware('throttle:30,1')->name('orders.returns');
        Route::post('/orders', [VendorOrdersController::class, 'transition'])->middleware('throttle:30,1')->name('orders.transition');
        Route::get('/orders', VendorOrdersController::class)->name('orders.index');
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/{vendorProduct}', [ProductController::class, 'show'])
            ->where('vendorProduct', '[0-7][0-9A-HJKMNP-TV-Z]{25}')
            ->name('products.show');
        Route::prefix('/products/{vendorProduct}/images')->where(['vendorProduct' => '[0-7][0-9A-HJKMNP-TV-Z]{25}'])->group(function (): void {
            Route::post('/', [ProductController::class, 'upload'])->middleware('throttle:12,1')->name('products.upload');
            Route::get('/{photo}', [ProductController::class, 'preview'])->where('photo', '[a-f0-9]{40}\.webp')->name('products.preview');
            Route::delete('/{photo}', [ProductController::class, 'remove'])->where('photo', '[a-f0-9]{40}\.webp')->name('products.remove');
        });
    });

    Route::get('/', [StorefrontCategoryController::class, 'home'])->name('storefront.home');
});
