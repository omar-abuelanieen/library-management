<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\TwoFactorSettingsController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\CategoryController;
use App\Enums\Locale;
use App\Http\Controllers\TitleController;
use App\Http\Controllers\TitleTranslationController;
use App\Http\Controllers\TitleCoverController;
use App\Http\Controllers\TitleGalleryController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\CopyStatusController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\CopyPhotoController;
use App\Http\Controllers\BorrowingController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\InvoicePaymentController;
use App\Http\Controllers\PaymentRefundController;
use App\Http\Controllers\ReturnBorrowingController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ReportLostBorrowingController;
use App\Http\Controllers\CollectReservationController;
use App\Http\Controllers\FoundBorrowingController;
use App\Http\Controllers\LibrarySettingsController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\RefundLostFineController;
use App\Http\Controllers\BorrowingDamagePhotoController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('2fa/verify', [AuthController::class, 'verifyTwoFactor'])->middleware('throttle:two-factor-verify');
Route::post('2fa/resend', [AuthController::class, 'resendTwoFactor'])->middleware('throttle:two-factor-resend');
    Route::post('forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:password-forgot');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('settings/circulation', [LibrarySettingsController::class, 'update']);
    });
});
Route::middleware('auth:sanctum')->prefix('staff')->group(function () {
    Route::post('/', [StaffController::class, 'store']);
    Route::delete('{staff}', [StaffController::class, 'destroy']);
});


Route::middleware('auth:sanctum')->prefix('me')->group(function () {
    Route::put('locale', [LocaleController::class, 'update']);
    Route::delete('locale', [LocaleController::class, 'destroy']);
});
Route::get('2fa', [TwoFactorSettingsController::class, 'show']);
Route::post('2fa/confirmation', [TwoFactorSettingsController::class, 'requestConfirmation'])->middleware('throttle:two-factor-issue');
Route::post('2fa/confirmation/verify', [TwoFactorSettingsController::class, 'confirm'])->middleware('throttle:two-factor-verify');
Route::post('2fa/resend', [TwoFactorSettingsController::class, 'resend'])->middleware('throttle:two-factor-resend');
Route::post('2fa/enable', [TwoFactorSettingsController::class, 'enable']);
Route::post('2fa/disable', [TwoFactorSettingsController::class, 'disable']);
Route::put('2fa/channel', [TwoFactorSettingsController::class, 'changeChannel']);
Route::post('phone', [TwoFactorSettingsController::class, 'startPhone'])->middleware('throttle:two-factor-issue');
Route::post('phone/verify', [TwoFactorSettingsController::class, 'verifyPhone'])->middleware('throttle:two-factor-verify');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('categories/{category}', [CategoryController::class, 'show']);
    Route::post('categories', [CategoryController::class, 'store']);
    Route::patch('categories/{category}', [CategoryController::class, 'update']);
    Route::post('categories/{category}/move', [CategoryController::class, 'move']);
    Route::delete('categories/{category}', [CategoryController::class, 'destroy']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('authors', [AuthorController::class, 'index']);
        Route::post('authors', [AuthorController::class, 'store']);
        Route::put('authors/{author}', [AuthorController::class, 'update']);
        Route::delete('authors/{author}', [AuthorController::class, 'destroy']);
    });
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('titles', [TitleController::class, 'index']);
        Route::get('titles/{title}', [TitleController::class, 'show']);
        Route::post('titles', [TitleController::class, 'store']);
        Route::put('titles/{title}', [TitleController::class, 'update']);
        Route::delete('titles/{title}', [TitleController::class, 'destroy']);

Route::get('titles/{title}/translations', [TitleTranslationController::class, 'index']);
Route::put('titles/{title}/translations/{locale}', [TitleTranslationController::class, 'update'])
    ->whereIn('locale', Locale::codes());
Route::delete('titles/{title}/translations/{locale}', [TitleTranslationController::class, 'destroy'])
    ->whereIn('locale', Locale::codes());
});
});
Route::middleware('auth:sanctum')->group(function () {
    Route::post('titles/{title}/cover', [TitleCoverController::class, 'store']);
    Route::delete('titles/{title}/cover', [TitleCoverController::class, 'destroy']);
});
Route::middleware('auth:sanctum')->group(function () {
   Route::post('titles/{title}/gallery', [TitleGalleryController::class, 'store']);
Route::put('titles/{title}/gallery/order', [TitleGalleryController::class, 'reorder']);
Route::delete('titles/{title}/gallery/{media}', [TitleGalleryController::class, 'destroy'])
    ->whereNumber('media');
});
Route::middleware('auth:sanctum')->group(function () {
    Route::get('suppliers', [SupplierController::class, 'index']);
    Route::post('suppliers', [SupplierController::class, 'store']);
    Route::put('suppliers/{supplier}', [SupplierController::class, 'update']);
    Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy']);
});
Route::middleware('auth:sanctum')->group(function (){
    Route::get('purchase-orders', [PurchaseOrderController::class, 'index']);
    Route::get('purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show']);
    Route::post('purchase-orders', [PurchaseOrderController::class, 'store']);
    Route::put('purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'update']);
    Route::post('purchase-orders/{purchaseOrder}/place', [PurchaseOrderController::class, 'place']);
    Route::post('purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel']);
    Route::post('purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive']);
});
Route::middleware('auth:sanctum')->group(function () {
    Route::get('copy-statuses', [CopyStatusController::class, 'index']);
    Route::post('copies/{copy}/lost', [CopyStatusController::class, 'lost']);
    Route::post('copies/{copy}/withdrawn', [CopyStatusController::class, 'withdraw']);
Route::post('copies/{copy}/for-sale', [CopyStatusController::class, 'forSale']);
Route::get('copies/{copy}/ledger', [LedgerController::class, 'copy']);
Route::get('titles/{title}/ledger', [LedgerController::class, 'title'])->whereNumber('title');
Route::get('locations', [LocationController::class, 'index']);
Route::post('locations', [LocationController::class, 'store']);
    Route::post('ledger-entries/{ledgerEntry}/reverse', [CopyStatusController::class, 'reverse']);
Route::post('copies/{copy}/move', [CopyStatusController::class, 'move']);
Route::post('copies/{copy}/photos', [CopyPhotoController::class, 'store']);
Route::delete('copies/{copy}/photos/{photo}', [CopyPhotoController::class, 'destroy'])->whereNumber('photo');
});


Route::middleware('auth:sanctum')->group(function () {
    Route::get('my/borrowings', [BorrowingController::class, 'index']);
    Route::post('borrowings/{borrowing}/return', ReturnBorrowingController::class);
    Route::post('borrowings/{borrowing}/report-lost', ReportLostBorrowingController::class);
    Route::post('borrowings/{borrowing}/found', FoundBorrowingController::class);
    Route::post('borrowings/{borrowing}/refund-lost-fine',RefundLostFineController::class);
    Route::get('borrowings/{borrowing}/damage-photos/{photo}',BorrowingDamagePhotoController::class)
    ->whereNumber('photo');    
});
Route::middleware('auth:sanctum')->group(function(){
   Route::get('my/reservations', [ReservationController::class, 'index']);
Route::get('reservations', [ReservationController::class, 'index']);
Route::post('titles/{title}/reservations', [ReservationController::class, 'store']);
Route::post('reservations/{reservation}/cancel', [ReservationController::class, 'cancel']);
Route::post('reservations/{reservation}/checkout', CollectReservationController::class);
});
Route::post('webhooks/paymob', \App\Http\Controllers\PaymobWebhookController::class);
Route::middleware('auth:sanctum')->group(function () {
    Route::get('invoices/{invoice}/payments', [InvoicePaymentController::class, 'index']);
    Route::post('invoices/{invoice}/payments', [InvoicePaymentController::class, 'store']);
    Route::post('payments/{payment}/retry',    [InvoicePaymentController::class, 'retry']);
Route::post('payments/{payment}/refunds', [PaymentRefundController::class, 'store']);
});

Route::middleware('auth:sanctum')->group(function () {

Route::post('borrowings', CheckoutController::class);

});
