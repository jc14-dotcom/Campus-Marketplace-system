<?php

use App\Http\Controllers\ChatAttachmentController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SavedItemController;
use App\Http\Controllers\SellerController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('marketplace.index')
        : redirect()->route('login');
});

Route::get('/dashboard', function () {
    return redirect()->route('marketplace.index');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/marketplace', [MarketplaceController::class, 'index'])->name('marketplace.index');
    Route::get('/sellers', [SellerController::class, 'index'])->name('sellers.index');
    Route::get('/sellers/{seller}', [SellerController::class, 'show'])->name('sellers.show');
    Route::post('/sellers/{seller}/follow', [FollowController::class, 'store'])->name('sellers.follow')->middleware('throttle:30,1');
    Route::delete('/sellers/{seller}/follow', [FollowController::class, 'destroy'])->name('sellers.unfollow');
    Route::get('/saved-items', [SavedItemController::class, 'index'])->name('saved-items.index');
    Route::post('/saved-items/{product}', [SavedItemController::class, 'store'])->name('saved-items.store');
    Route::delete('/saved-items/{product}', [SavedItemController::class, 'destroy'])->name('saved-items.destroy');
    Route::get('/my-listings', [ProductController::class, 'mine'])->name('products.mine');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::patch('/products/{product}/mark-sold', [ProductController::class, 'markAsSold'])->name('products.mark-sold');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::get('/product/{product}', [ProductController::class, 'show'])->name('product.show');
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/blocked-users', [ChatController::class, 'blockedUsers'])->name('blocked-users.index');
    Route::get('/blocked-users/list', [ChatController::class, 'blockedUsersList'])->name('blocked-users.list');
    Route::delete('/blocked-users/{blockedUser}', [ChatController::class, 'unblockUser'])->name('blocked-users.destroy');
    Route::post('/chat/conversations', [ChatController::class, 'storeConversation'])->name('chat.conversations.store')->middleware('throttle:10,1');
    Route::post('/chat/conversations/{conversation}/block', [ChatController::class, 'blockConversationUser'])->name('chat.conversations.block');
    Route::post('/chat/conversations/{conversation}/read', [ChatController::class, 'markConversationRead'])->name('chat.conversations.read');
    Route::get('/chat/conversations/{conversation}/summary', [ChatController::class, 'conversationSummary'])->name('chat.conversations.summary');
    Route::get('/chat/conversations/{conversation}/messages', [ChatController::class, 'conversationMessages'])->name('chat.conversations.messages');
    Route::post('/chat/conversations/{conversation}/rate-seller', [ReviewController::class, 'store'])->name('chat.conversations.rate-seller');
    Route::delete('/chat/conversations/{conversation}', [ChatController::class, 'destroyConversation'])->name('chat.conversations.destroy');

    Route::post('/chat/messages', [ChatController::class, 'send'])->name('chat.send')->middleware('throttle:60,1');
    Route::post('/chat/messages/{message}/react', [ChatController::class, 'reactMessage'])->name('chat.messages.react');
    Route::post('/chat/messages/{message}/forward', [ChatController::class, 'forwardMessage'])->name('chat.messages.forward');
    Route::post('/chat/messages/{message}/report', [ChatController::class, 'reportMessage'])->name('chat.messages.report');
    Route::delete('/chat/messages/{message}', [ChatController::class, 'destroyMessage'])->name('chat.messages.destroy');

    Route::get('/chat/attachments/{attachment}', [ChatAttachmentController::class, 'download'])->name('chat.attachments.download');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notificationId}', [NotificationController::class, 'markRead'])->name('notifications.mark-read');
    Route::delete('/notifications', [NotificationController::class, 'destroyRead'])->name('notifications.destroy-read');
    Route::delete('/notifications/{notificationId}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
});

require __DIR__.'/auth.php';
