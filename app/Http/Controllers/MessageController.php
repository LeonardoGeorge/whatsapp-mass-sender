<?php

namespace App\Http\Controllers;

use Twilio\Rest\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MessageController extends Controller
{
    const MAX_MESSAGES_PER_REQUEST = 100;

    public function send(Request $request)
    {
        try {
            $validated = $request->validate([
                'numbers' => 'required|string',
                'message' => 'required|string|max:1000',
            ]);

            $numbers = $this->parseNumbers($validated['numbers']);

            if (count($numbers) > self::MAX_MESSAGES_PER_REQUEST) {
                return response()->json([
                    'success' => false,
                    'message' => 'Limite excedido. Máximo de ' . self::MAX_MESSAGES_PER_REQUEST . ' números por envio.'
                ], 422);
            }

            $twilio = new Client(
                config('services.twilio.sid'),
                config('services.twilio.token')
            );

            $results = $this->processMessages($twilio, $numbers, $validated['message']);

            return response()->json([
                'success' => true,
                'results' => $results,
                'stats' => [
                    'total' => count($numbers),
                    'success' => count(array_filter($results, fn($r) => $r['status'] === 'success')),
                    'failed' => count(array_filter($results, fn($r) => $r['status'] === 'failed'))
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Erro no envio: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Erro interno do servidor'
            ], 500);
        }
    }

    protected function parseNumbers(string $numbersString): array
    {
        return array_filter(array_map('trim', explode(',', $numbersString)));
    }

    protected function processMessages(Client $twilio, array $numbers, string $message): array
    {
        return array_map(function ($number) use ($twilio, $message) {
            return $this->sendSingleMessage($twilio, $number, $message);
        }, $numbers);
    }

    protected function sendSingleMessage(Client $twilio, string $number, string $message): array
    {
        $cleanedNumber = preg_replace('/[^0-9]/', '', $number);

        if (!$this->isValidNumber($cleanedNumber)) {
            return [
                'number' => $number,
                'status' => 'failed',
                'error' => 'Número inválido. Formato esperado: Código do país + DDD + Número'
            ];
        }

        try {
            $response = $twilio->messages->create(
                "whatsapp:+{$cleanedNumber}", // Número do destinatário (do input)
                [
                    "from" => "whatsapp:" . config('services.twilio.whatsapp_from'), // Seu número Twilio
                    "body" => $message // Mensagem do input
                ]
            );

            return [
                'number' => $cleanedNumber,
                'status' => 'success',
                'sid' => $response->sid
            ];
        } catch (\Exception $e) {
            return [
                'number' => $cleanedNumber,
                'status' => 'failed',
                'error' => $this->parseTwilioError($e->getMessage())
            ];
        }
    }

    protected function isValidNumber(string $number): bool
    {
        return strlen($number) >= 10 && preg_match('/^[1-9]\d{6,14}$/', $number);
    }

    protected function parseTwilioError(string $error): string
    {
        $errors = [
            '21910' => 'Par "De" e "Para" inválido. Ambos devem ser números WhatsApp',
            '21608' => 'Número não autorizado para envio via WhatsApp',
            '21408' => 'Acesso negado ao recurso WhatsApp'
        ];

        foreach ($errors as $code => $message) {
            if (strpos($error, $code) !== false) {
                return $message;
            }
        }

        return $error;
    }
}
