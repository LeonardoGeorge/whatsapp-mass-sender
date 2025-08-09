<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TwilioController extends Controller
{
    public function listKeys()
    {
        $response = Http::withBasicAuth(
            config('services.twilio.sid'),
            config('services.twilio.token')
        )->get(config('services.twilio.api_base_url') . '/' . config('services.twilio.sid') . '/Keys.json');

        if ($response->successful()) {
            return $response->json();
        }

        return response()->json([
            'error' => 'Failed to fetch keys',
            'details' => $response->body()
        ], $response->status());
    }
}
