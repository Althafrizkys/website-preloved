<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\BoostController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NegotiationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductReportController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserSafetyController;
use App\Http\Controllers\WishlistDealController;
use App\Http\Controllers\SitemapController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::view('/tentang', 'about')->name('about');
Route::redirect('/tentang-kami', '/tentang', 301);
Route::view('/faq', 'faq')->name('faq');
Route::get('/bantuan', [HelpController::class, 'index'])->name('help.index');
Route::get('/bantuan/{topic}', [HelpController::class, 'show'])->name('help.show');

Route::get('/toko/{user}', [\App\Http\Controllers\ProfileController::class, 'show'])
    ->whereNumber('user')
    ->name('store.show');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Halaman untuk yang belum login. Yang sudah login dialihkan keluar dari sini.
// Batas per IP untuk semua form tamu (login, daftar, OTP, lupa password): 20 kiriman per menit.
// Batas per akun yang lebih ketat ada di masing-masing controller.
Route::middleware(['guest', 'throttle:20,1'])->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
    Route::get('/auth/google/lengkapi', [GoogleAuthController::class, 'create'])->name('google.complete');
    Route::post('/auth/google/lengkapi', [GoogleAuthController::class, 'store']);

    Route::get('/admin/login', [AdminLoginController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [AdminLoginController::class, 'store']);

    Route::get('/otp', [OtpController::class, 'show'])->name('otp.show');
    Route::post('/otp', [OtpController::class, 'verify'])->name('otp.verify');
    Route::post('/otp/resend', [OtpController::class, 'resend'])->name('otp.resend');

    Route::get('/lupa-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'store'])->name('password.email');
    Route::get('/lupa-password/otp', [PasswordResetController::class, 'otp'])->name('password.otp');
    Route::post('/lupa-password/otp', [PasswordResetController::class, 'verify'])->name('password.otp.verify');
    Route::post('/lupa-password/otp/resend', [PasswordResetController::class, 'resend'])->name('password.otp.resend');
    Route::get('/password-baru', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/password-baru', [PasswordResetController::class, 'update'])->name('password.update');
});

// Halaman khusus admin. Route dashboard admin ditaruh di dalam grup ini.
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // CRUD Titik COD & Kampus
    Route::post('/meeting-points', [AdminDashboardController::class, 'storeMeetingPoint'])->name('meeting-points.store');
    Route::put('/meeting-points/{meetingPoint}', [AdminDashboardController::class, 'updateMeetingPoint'])
        ->whereNumber('meetingPoint')
        ->name('meeting-points.update');
    Route::delete('/meeting-points/{meetingPoint}', [AdminDashboardController::class, 'destroyMeetingPoint'])
        ->whereNumber('meetingPoint')
        ->name('meeting-points.destroy');
    Route::patch('/laporan-pengguna/{user}/selesai', [UserSafetyController::class, 'resolve'])
        ->whereNumber('user')
        ->name('user-reports.resolve');
    Route::patch('/laporan/{product}/selesai', [ProductReportController::class, 'resolve'])
        ->whereNumber('product')
        ->name('reports.resolve');
    Route::delete('/products/{product}', [AdminDashboardController::class, 'destroyProduct'])
    ->name('products.destroy');

    // Manajemen Akun & Role User
    Route::patch('/users/{user}/toggle-status', [AdminDashboardController::class, 'toggleUserStatus'])
        ->whereNumber('user')
        ->name('users.toggle-status');
    Route::patch('/users/{user}/role', [AdminDashboardController::class, 'updateUserRole'])
        ->whereNumber('user')
        ->name('users.role');
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

Route::get('/barang/{product}', [ProductController::class, 'show'])
    ->whereNumber('product')
    ->name('products.show');

Route::middleware('auth')->group(function () {
    Route::get('/jual', [ProductController::class, 'create'])->name('products.create');
    Route::post('/jual', [ProductController::class, 'store'])->name('products.store');
    Route::get('/barang/{product}/edit', [ProductController::class, 'edit'])
        ->whereNumber('product')
        ->name('products.edit');
    Route::put('/barang/{product}', [ProductController::class, 'update'])
        ->whereNumber('product')
        ->name('products.update');
    Route::patch('/barang/{product}/status', [ProductController::class, 'markSold'])
        ->whereNumber('product')
        ->name('products.status');
    Route::delete('/barang/{product}', [ProductController::class, 'destroy'])
        ->whereNumber('product')
        ->name('products.destroy');
    Route::post('/pengguna/{user}/blokir', [UserSafetyController::class, 'block'])->whereNumber('user')->name('users.block');
    Route::delete('/pengguna/{user}/blokir', [UserSafetyController::class, 'unblock'])->whereNumber('user')->name('users.unblock');
    Route::post('/pengguna/{user}/laporkan', [UserSafetyController::class, 'report'])
        ->whereNumber('user')
        ->middleware('throttle:10,1')
        ->name('users.report');
    Route::post('/barang/{product}/laporkan', [ProductReportController::class, 'store'])
        ->whereNumber('product')
        ->middleware('throttle:10,1')
        ->name('products.report');
    Route::post('/barang/{product}/favorit', [FavoriteController::class, 'toggle'])
        ->whereNumber('product')
        ->name('products.favorite');
    Route::get('/barang/{product}/boost', [BoostController::class, 'show'])
        ->whereNumber('product')
        ->name('products.boost');
    Route::post('/barang/{product}/boost', [BoostController::class, 'store'])
        ->whereNumber('product')
        ->name('products.boost.store');
    Route::get('/barang/{product}/nego', [NegotiationController::class, 'show'])
        ->whereNumber('product')
        ->name('negotiations.show');
    Route::post('/barang/{product}/nego', [NegotiationController::class, 'store'])
        ->whereNumber('product')
        ->middleware('throttle:kirim-tawaran')
        ->name('negotiations.store');
    Route::post('/nego/{negotiation}/terima', [NegotiationController::class, 'accept'])
        ->whereNumber('negotiation')
        ->name('negotiations.accept');
    Route::post('/nego/{negotiation}/tolak', [NegotiationController::class, 'reject'])
        ->whereNumber('negotiation')
        ->name('negotiations.reject');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifikasi/{notification}/baca', [NotificationController::class, 'markAsRead'])
        ->whereNumber('notification')
        ->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.readAll');

    // Chat
    Route::post('/chat/mulai/{product}', [ChatController::class, 'start'])
        ->whereNumber('product')
        ->middleware('throttle:kirim-pesan')
        ->name('chat.start');
    Route::post('/chat/wishlist/{wishlist}/mulai', [ChatController::class, 'startWishlist'])
        ->whereNumber('wishlist')
        ->middleware('throttle:kirim-pesan')
        ->name('chat.wishlist.start');
    Route::post('/toko/{user}/chat', [ChatController::class, 'startDirect'])
        ->whereNumber('user')
        ->middleware('throttle:kirim-pesan')
        ->name('chat.direct.start');
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/belum-dibaca', [ChatController::class, 'unreadCount'])->name('chat.unread');
    Route::get('/chat/{conversation}', [ChatController::class, 'show'])
        ->whereNumber('conversation')
        ->name('chat.show');
    Route::post('/chat/{conversation}/wishlist-offers', [WishlistDealController::class, 'store'])
        ->whereNumber('conversation')
        ->middleware('throttle:kirim-tawaran')
        ->name('wishlist-deals.store');
    Route::post('/wishlist-offers/{negotiation}/terima', [WishlistDealController::class, 'accept'])
        ->whereNumber('negotiation')
        ->name('wishlist-deals.accept');
    Route::post('/wishlist-offers/{negotiation}/tolak', [WishlistDealController::class, 'reject'])
        ->whereNumber('negotiation')
        ->name('wishlist-deals.reject');
    Route::get('/chat/{conversation}/pesan', [ChatController::class, 'messages'])
        ->whereNumber('conversation')
        ->name('chat.messages');
    Route::post('/chat/{conversation}/pesan', [ChatController::class, 'store'])
        ->whereNumber('conversation')
        ->middleware('throttle:kirim-pesan')
        ->name('chat.store');

    // Transaksi & COD
    Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/keranjang', [CartController::class, 'store'])->name('cart.store');
    Route::delete('/keranjang', [CartController::class, 'destroySelected'])->name('cart.destroy-selected');
    Route::get('/keranjang/checkout', [CartController::class, 'checkout'])->name('cart.checkout');
    Route::post('/keranjang/checkout', [CartController::class, 'placeOrder'])->middleware('throttle:buat-pesanan')->name('cart.place-order');
    Route::patch('/keranjang/{cartItem}', [CartController::class, 'update'])
        ->whereNumber('cartItem')
        ->name('cart.update');
    Route::delete('/keranjang/{cartItem}', [CartController::class, 'destroy'])
        ->whereNumber('cartItem')
        ->name('cart.destroy');

    Route::get('/transaksi', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transaksi/export', [TransactionController::class, 'export'])->name('transactions.export');
    Route::get('/transaksi/buat/{product}', [TransactionController::class, 'create'])
        ->whereNumber('product')
        ->name('transactions.create');
    Route::get('/transaksi/buat-wishlist/{negotiation}', [TransactionController::class, 'createWishlist'])
        ->whereNumber('negotiation')
        ->name('transactions.create-wishlist');
    Route::post('/transaksi', [TransactionController::class, 'store'])->middleware('throttle:buat-pesanan')->name('transactions.store');
    Route::get('/transaksi/{transaction}', [TransactionController::class, 'show'])
        ->whereNumber('transaction')
        ->name('transactions.show');
    Route::get('/transaksi/{transaction}/chat', [TransactionController::class, 'chat'])
        ->whereNumber('transaction')
        ->name('transactions.chat');
    Route::post('/transaksi/{transaction}/rating', [TransactionController::class, 'storeRating'])
        ->whereNumber('transaction')
        ->name('transactions.rating');
    Route::post('/transaksi/{transaction}/konfirmasi', [TransactionController::class, 'confirm'])
        ->whereNumber('transaction')
        ->name('transactions.confirm');
    Route::post('/transaksi/{transaction}/ubah-jadwal', [TransactionController::class, 'reschedule'])
        ->whereNumber('transaction')
        ->name('transactions.reschedule');
    Route::post('/transaksi/{transaction}/selesai', [TransactionController::class, 'complete'])
        ->whereNumber('transaction')
        ->name('transactions.complete');
    Route::post('/transaksi/{transaction}/batal', [TransactionController::class, 'cancel'])
        ->whereNumber('transaction')
        ->name('transactions.cancel');

    // ===== Profil toko & wishlist (Akmal) =====
    Route::get('/wishlist', [\App\Http\Controllers\WishlistController::class, 'index'])->name('wishlist.index');


Route::middleware('auth')->group(function () {
    Route::get('/profil-saya', [\App\Http\Controllers\ProfileController::class, 'me'])->name('profile.me');
    Route::get('/profil-saya/edit', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil-saya', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');

    Route::get('/wishlist/buat', [\App\Http\Controllers\WishlistController::class, 'create'])->name('wishlist.create');
    Route::post('/wishlist', [\App\Http\Controllers\WishlistController::class, 'store'])->name('wishlist.store');
    Route::get('/wishlist/{wishlist}/edit', [\App\Http\Controllers\WishlistController::class, 'edit'])
        ->whereNumber('wishlist')
        ->name('wishlist.edit');
    Route::put('/wishlist/{wishlist}', [\App\Http\Controllers\WishlistController::class, 'update'])
        ->whereNumber('wishlist')
        ->name('wishlist.update');
    Route::delete('/wishlist/{wishlist}', [\App\Http\Controllers\WishlistController::class, 'destroy'])
        ->whereNumber('wishlist')
        ->name('wishlist.destroy');
});
});