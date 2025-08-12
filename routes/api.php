<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;
use App\Events\TestWebSocketEvent;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// User API routes
Route::middleware(['auth', 'web'])->group(function () {
    // Backward compatibility - /customers returns the same data as /users
    Route::get('/customers', [PaymentController::class, 'getAvailableUsers']);
    Route::get('/users', [PaymentController::class, 'getAvailableUsers']);

    // Payment API routes
    Route::prefix('payments')->group(function () {
        // Backward compatibility - redirect old customer-info to user-info
        Route::get('/customer-info', [PaymentController::class, 'getUserInfo']);
        
        Route::get('/user-info', [PaymentController::class, 'getUserInfo']);
        Route::get('/available-users', [PaymentController::class, 'getAvailableUsers']);
        Route::get('/{paymentId}/status', [PaymentController::class, 'getPaymentStatus']);
    });

    // Admin-only payment processing
    Route::prefix('admin')->group(function () {
        Route::post('/payments/process', [PaymentController::class, 'processPayment']);
        Route::get('/users/balances', [PaymentController::class, 'getAllUsersBalances']);
        Route::get('/users/{userId}/payments', [PaymentController::class, 'getUserPaymentHistory']);
    });



    // Test WebSocket endpoint
    Route::post('/test-websocket', function (Request $request) {
        $userId = $request->input('user_id');
        $message = $request->input('message');
        
        // Dispatch test event to user's channel
        event(new TestWebSocketEvent($message, now()->toISOString()));
        
        return response()->json(['message' => 'Test event dispatched']);
    });

    // Test API accessibility
    Route::get('/test', function () {
        return response()->json(['message' => 'API is accessible', 'timestamp' => now()->toISOString()]);
    });

    // Test notification queue
    Route::post('/test-notification-queue', function (Request $request) {
        $senderId = $request->input('sender_id', 1);
        $recipientId = $request->input('recipient_id', 2);
        $status = $request->input('status', 'successful');
        
        // Dispatch test notification job
        \App\Jobs\ProcessPaymentNotification::dispatch(
            rand(1000, 9999), // Random payment ID for testing
            $senderId,
            $recipientId,
            $status
        )->onQueue('notifications');
        
        return response()->json([
            'message' => 'Test notification job dispatched to queue',
            'sender_id' => $senderId,
            'recipient_id' => $recipientId,
            'status' => $status,
            'queue' => 'notifications',
            'timestamp' => now()->toISOString(),
        ]);
    });
});
