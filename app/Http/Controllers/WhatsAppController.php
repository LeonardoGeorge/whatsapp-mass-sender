<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\WhatsAppSession;
use GuzzleHttp\Client;

class WhatsAppController extends Controller
{
    public function auth()
    {
        $session = WhatsAppSession::where('user_id', auth()->id())->first();
        return view('whatsapp.auth', compact('session'));
    }

    public function startSession(Request $request)
    {
        // Aqui você integraria com a API do WhatsApp (como Twilio, 360Dialog ou API própria)
        // Este é um exemplo genérico

        $client = new Client();
        $response = $client->post('https://api.whatsapp.com/session/start', [
            'json' => ['user_id' => auth()->id()]
        ]);

        $data = json_decode($response->getBody(), true);

        $session = WhatsAppSession::updateOrCreate(
            ['user_id' => auth()->id()],
            [
                'session_name' => 'wa_session_' . auth()->id(),
                'qr_code' => $data['qr_code'],
                'authenticated' => false
            ]
        );

        return response()->json($session);
    }

    public function checkSession()
    {
        $session = WhatsAppSession::where('user_id', auth()->id())->first();

        if ($session) {
            // Verificar status com a API do WhatsApp
            // Este é um exemplo genérico
            $client = new Client();
            $response = $client->get('https://api.whatsapp.com/session/status/' . $session->session_name);
            $status = json_decode($response->getBody(), true);

            if ($status['authenticated']) {
                $session->update(['authenticated' => true]);
                return response()->json(['authenticated' => true]);
            }
        }

        return response()->json(['authenticated' => false]);
    }

    public function sendMessage(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required',
            'message' => 'required'
        ]);

        $session = WhatsAppSession::where('user_id', auth()->id())->first();

        if (!$session || !$session->authenticated) {
            return response()->json(['error' => 'Sessão não autenticada'], 401);
        }

        // Enviar mensagem via API do WhatsApp
        $client = new Client();
        $response = $client->post('https://api.whatsapp.com/message/send', [
            'json' => [
                'session' => $session->session_name,
                'to' => $validated['phone'],
                'text' => $validated['message']
            ]
        ]);

        return response()->json(['success' => true]);
    }
}
