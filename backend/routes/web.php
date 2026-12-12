<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{HomeController,LanguageController,MenuController,CartController,OrderController,PaymentController,AssistantController,ComplaintController,ProfileController};
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Admin\{AdminAuthController,AdminDashboardController,AdminOrderController,AdminProductController,AdminCategoryController,AdminBannerController,AdminPaymentController,AdminComplaintController,AdminAccountController};
Route::get('/',[HomeController::class,'index'])->name('home');
Route::get('/language/{locale}',[LanguageController::class,'switch'])->whereIn('locale',['en','ar'])->name('language.switch');
Route::get('/menu/item/{product}',[MenuController::class,'show'])->whereNumber('product')->name('menu.item');
Route::get('/menu/{category?}',[MenuController::class,'index'])->name('menu');
// Old URLs (from before the site was turned back into a restaurant) keep working: permanent redirect to the new address.
Route::get('/product/{product}',fn(string $product)=>redirect()->route('menu.item',['product'=>$product],301))->whereNumber('product');
Route::get('/shop/{category?}',fn(?string $category=null)=>redirect()->to(route('menu',array_filter([$category]),false).(request()->getQueryString()?'?'.request()->getQueryString():''),301));
Route::post('/country',[\App\Http\Controllers\CountryController::class,'switch'])->name('country.switch');
Route::get('/cart',[CartController::class,'index'])->name('cart');
Route::post('/cart/items',[CartController::class,'add'])->name('cart.add');
Route::patch('/cart/items/{product}',[CartController::class,'update'])->name('cart.update');
Route::delete('/cart/items/{product}',[CartController::class,'remove'])->name('cart.remove');
Route::view('/about','about')->name('about');
Route::view('/contact','contact')->name('contact');
Route::post('/contact',[ComplaintController::class,'contactStore'])->middleware(['throttle:5,10','human'])->name('contact.store');
Route::view('/privacy','legal.privacy')->name('privacy');
Route::view('/terms','legal.terms')->name('terms');
Route::get('/robots.txt',[App\Http\Controllers\SeoController::class,'robots'])->name('robots');
Route::get('/sitemap.xml',[App\Http\Controllers\SeoController::class,'sitemap'])->name('sitemap');
Route::post('/assistant/message',[AssistantController::class,'reply'])->middleware('throttle:assistant')->name('assistant.reply');
Route::middleware('guest')->group(function(){Route::get('/login',[AuthController::class,'loginForm'])->name('login');Route::post('/login',[AuthController::class,'login'])->middleware('throttle:login')->name('login.store');Route::get('/register',[AuthController::class,'registerForm'])->name('register');Route::post('/register',[AuthController::class,'register'])->middleware('throttle:register')->middleware('human')->block(20, 10)->name('register.store');
    Route::get('/register/verify', [AuthController::class, 'verifyForm'])->name('register.verify');
    Route::post('/register/verify', [AuthController::class, 'verify'])->middleware('throttle:8,1')->block(20, 10)->name('register.verify.store');
});
Route::prefix('account/review')->middleware('throttle:12,1')->group(function () {
    Route::get('/{token}', [\App\Http\Controllers\Auth\LoginReviewController::class, 'show'])->where('token', '[A-Za-z0-9]{64}')->name('security.review');
    Route::post('/{token}', [\App\Http\Controllers\Auth\LoginReviewController::class, 'decide'])->where('token', '[A-Za-z0-9]{64}')->name('security.review.decide');
    Route::post('/{token}/password', [\App\Http\Controllers\Auth\LoginReviewController::class, 'reset'])->where('token', '[A-Za-z0-9]{64}')->name('security.review.reset');
});
Route::post('/logout',[AuthController::class,'logout'])->middleware('auth')->name('logout');
Route::middleware(['auth','auth.session'])->group(function(){
 Route::get('/checkout',[OrderController::class,'checkout'])->name('checkout');Route::post('/orders',[OrderController::class,'store'])->middleware('throttle:10,1')->name('orders.store');Route::get('/orders/{order}',[OrderController::class,'show'])->name('orders.show');
 Route::post('/orders/{order}/pay',[PaymentController::class,'start'])->middleware('throttle:20,1')->name('orders.pay');
 Route::get('/profile',[ProfileController::class,'show'])->name('profile.show');Route::patch('/profile',[ProfileController::class,'update'])->name('profile.update');Route::delete('/profile',[ProfileController::class,'destroy'])->name('profile.destroy');Route::get('/profile/orders',[ProfileController::class,'orders'])->name('profile.orders');
 Route::get('/profile/verification-email', [\App\Http\Controllers\Auth\AccountEmailController::class, 'edit'])->name('profile.email.edit');
 Route::post('/profile/verification-email', [\App\Http\Controllers\Auth\AccountEmailController::class, 'issue'])->middleware('throttle:4,10')->block(20,10)->name('profile.email.issue');
 Route::post('/profile/verification-email/confirm', [\App\Http\Controllers\Auth\AccountEmailController::class, 'confirm'])->middleware('throttle:8,1')->block(20,10)->name('profile.email.confirm');
 Route::get('/complaints',[ComplaintController::class,'index'])->name('complaints.index');Route::post('/complaints',[ComplaintController::class,'store'])->middleware(['throttle:5,10','human'])->name('complaints.store');
});

// ---------------------------------------------------------------------------
// Admin panel (Arabic / RTL). Own login page; every other route needs a staff
// account plus a specific permission (see config/rich.php).
// ---------------------------------------------------------------------------
Route::prefix('admin')->name('admin.')->middleware(['admin.ip', 'admin.locale'])->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:admin-login')->block(20, 10)->name('login.store');
    Route::get('/verify', [AdminAuthController::class, 'verifyForm'])->name('verify');
    Route::post('/verify', [AdminAuthController::class, 'verify'])->middleware('throttle:8,1')->block(20, 10)->name('verify.store');


    Route::middleware(['auth', 'auth.session', 'admin'])->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [AdminDashboardController::class, 'index'])->middleware('permission:orders.view')->name('dashboard');

        Route::get('/verification-email', [\App\Http\Controllers\Auth\AccountEmailController::class, 'edit'])->name('email.edit');
        Route::post('/verification-email', [\App\Http\Controllers\Auth\AccountEmailController::class, 'issue'])->middleware('throttle:4,10')->block(20,10)->name('email.issue');
        Route::post('/verification-email/confirm', [\App\Http\Controllers\Auth\AccountEmailController::class, 'confirm'])->middleware('throttle:8,1')->block(20,10)->name('email.confirm');

        // Password (any staff member can change their own)
        Route::get('/password', [AdminAccountController::class, 'edit'])->name('password.edit');
        Route::put('/password', [AdminAccountController::class, 'update'])->middleware('throttle:6,1')->name('password.update');

        // Orders
        Route::middleware('permission:orders.view')->group(function () {
            Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->whereNumber('order')->name('orders.show');
        });
        Route::patch('/orders/{order}/status', [AdminOrderController::class, 'update'])->middleware('permission:orders.update')->name('orders.status');
        Route::get('/orders/{order}/receipt', [AdminOrderController::class, 'receipt'])->middleware('permission:receipts.view')->name('orders.receipt');

        // Products
        Route::middleware('permission:products.manage')->prefix('products')->name('products.')->group(function () {
            Route::get('/', [AdminProductController::class, 'index'])->name('index');
            Route::get('/create', [AdminProductController::class, 'create'])->name('create');
            Route::post('/', [AdminProductController::class, 'store'])->name('store');
            Route::get('/{product}/edit', [AdminProductController::class, 'edit'])->name('edit');
            Route::put('/{product}', [AdminProductController::class, 'update'])->name('update');
            Route::patch('/{product}/flags', [AdminProductController::class, 'flags'])->name('flags');
            Route::delete('/{product}', [AdminProductController::class, 'destroy'])->name('destroy');
        });

        // Categories
        Route::middleware('permission:categories.manage')->prefix('categories')->name('categories.')->group(function () {
            Route::get('/', [AdminCategoryController::class, 'index'])->name('index');
            Route::post('/', [AdminCategoryController::class, 'store'])->name('store');
            Route::put('/{category}', [AdminCategoryController::class, 'update'])->name('update');
            Route::delete('/{category}', [AdminCategoryController::class, 'destroy'])->name('destroy');
        });

        // Banners
        Route::middleware('permission:banners.manage')->prefix('banners')->name('banners.')->group(function () {
            Route::get('/', [AdminBannerController::class, 'index'])->name('index');
            Route::get('/create', [AdminBannerController::class, 'create'])->name('create');
            Route::post('/', [AdminBannerController::class, 'store'])->name('store');
            Route::get('/{banner}/edit', [AdminBannerController::class, 'edit'])->name('edit');
            Route::put('/{banner}', [AdminBannerController::class, 'update'])->name('update');
            Route::patch('/{banner}/toggle', [AdminBannerController::class, 'toggle'])->name('toggle');
            Route::delete('/{banner}', [AdminBannerController::class, 'destroy'])->name('destroy');
        });

        // Payment settings (admin only)
        Route::get('/payments', [AdminPaymentController::class, 'edit'])->middleware('permission:payments.settings')->name('payments.edit');
        Route::put('/payments', [AdminPaymentController::class, 'update'])->middleware('permission:payments.settings')->name('payments.update');

        // Complaints
        Route::middleware('permission:complaints.manage')->prefix('complaints')->name('complaints.')->group(function () {
            Route::get('/', [AdminComplaintController::class, 'index'])->name('index');
            Route::get('/{complaint}', [AdminComplaintController::class, 'show'])->name('show');
            Route::put('/{complaint}', [AdminComplaintController::class, 'update'])->name('update');
        });

        Route::get('/activity', [AdminDashboardController::class, 'activity'])->middleware('permission:activity.view')->name('activity');
    });
});
