<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// Domande sulle dispense del corso. La ricerca nei documenti e la risposta
// le fa il workflow n8n (dispensa RAG): Laravel controlla l'utente, valida la
// domanda e la inoltra al webhook di n8n, come fa AiClient con Groq.
class RagController extends Controller
{
    // POST /ai/dispense
    public function ask(Request $request)
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:500'],
        ]);

        try {
            $response = Http::withHeaders([
                // Segreto condiviso con il nodo Webhook di n8n (Header Auth):
                // solo chi lo conosce può chiamare il workflow.
                //X-Webhook-Secret poichè viene passato tramite http è case insensitive
                'X-Webhook-Secret' => config('services.n8n.secret'),
            ])
                ->timeout(60) // embedding locale + ricerca + risposta: può servire più tempo
                ->post(config('services.n8n.rag_url'), [
                    'question' => $data['question'],
                ]);
        } catch (ConnectionException|TransferException $e) {
            Log::warning('RAG: n8n non raggiungibile', ['errore' => $e->getMessage()]);

            return response()->json(['message' => 'Il servizio delle dispense non è attivo.'], 503);
        }

        if ($response->failed()) {
            Log::warning('RAG: errore da n8n', [
                'status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 500),
            ]);

            return response()->json(['message' => 'Il servizio delle dispense non è disponibile.'], 502);
        }

        $risposta = $response->json('answer');
        if (! is_string($risposta) || trim($risposta) === '') {
            return response()->json(['message' => 'Risposta non valida dal servizio delle dispense.'], 502);
        }

        return response()->json(['answer' => $risposta]);
    }
}
