<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MessageController;

Route::get('/', function () {
    return view('index');
});

Route::post('/send-messages', [MessageController::class, 'send']);

Route::get('/test-twilio', function () {
    try {
        $twilio = new \Twilio\Rest\Client(
            env('TWILIO_ACCOUNT_SID'),
            env('TWILIO_AUTH_TOKEN')
        );

        $message = $twilio->messages->create(
            "+18777804236", // Número de destino
            [
                "from" => "+5519990031768", // Seu número Twilio
                "body" => "Hello from Twilio!"
            ]
        );

        return response()->json([
            'success' => true,
            'message_sid' => $message->sid,
            'status' => $message->status
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage()
        ], 500);
    }
});