<?php

namespace App\Services;

use App\Exceptions\AiException;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// Tutte le chiamate al modello linguistico passano da questa classe:
// indirizzo, chiave e modello sono scritti in un posto solo.
// Il fornitore è Groq, che usa lo stesso formato delle API di OpenAI.
class AiClient
{
    private const URL = 'https://api.groq.com/openai/v1/chat/completions';

    // Invia i messaggi al modello e restituisce il testo della risposta.
    // $messages è un elenco di messaggi, ognuno con:
    //   'role'    => 'system' (istruzioni), 'user' (utente) o 'assistant' (modello)
    //   'content' => il testo
    // $temperature: se è null non viene inviata e il fornitore usa il suo
    // valore predefinito per quel modello.
    public function chat(array $messages, ?float $temperature = null): string
    {
        $body = [
            'model' => config('services.groq.model'),
            'messages' => $messages,
        ];
        if ($temperature !== null) {
            $body['temperature'] = $temperature;
        }

        // Il testo generato sta in choices[0].message.content.
        return (string) $this->send($body)->json('choices.0.message.content', '');
    }

    // Come chat(), ma con degli strumenti (function calling) che il modello
    // può chiedere di usare. Restituisce l'intero messaggio del modello:
    // può contenere un testo (content) oppure delle richieste di chiamata
    // a strumenti (tool_calls). Usato da AgentController (capitolo 8 della dispensa).
    public function chatConStrumenti(array $messages, array $tools): array
    {
        return $this->send([
            'model' => config('services.groq.model'),
            'messages' => $messages,
            'tools' => $tools,
        ])->json('choices.0.message', []);
    }

    // Esegue la richiesta HTTP e gestisce gli errori. È protected perché
    // serve solo ai metodi di questa classe (e di eventuali sottoclassi).
    protected function send(array $body): Response
    {
        try {
            $response = Http::withOptions([
                // Certificati per l'HTTPS inclusi nel progetto: su Windows il PHP
                // spesso non li ha, e la chiamata fallisce con "cURL error 60".
                'verify' => base_path('cacert.pem'),
            ])
                ->withToken(config('services.groq.key')) // header Authorization: Bearer <chiave>
                ->timeout(30) // secondi; è anche il valore predefinito di Laravel
                ->post(self::URL, $body);
        } catch (ConnectionException|TransferException $e) {
            // Nessuna risposta dal fornitore: rete assente, timeout, certificati...
            Log::warning('AI: richiesta non riuscita', ['errore' => $e->getMessage()]);
            throw new AiException('Servizio AI non raggiungibile, riprova più tardi.', 503);
        }

        if ($response->status() === 429) {
            throw new AiException('Troppe richieste al servizio AI, riprova tra poco.', 429);
        }
        

        if ($response->failed()) {
            // Il dettaglio dell'errore (chiave sbagliata, modello inesistente...)
            // va nel log del server: storage/logs/laravel.log.
            // All'utente arriva solo un messaggio generico.
            Log::warning('AI: errore dal fornitore', [
                'status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 500),
            ]);
            throw new AiException('Servizio AI non disponibile, riprova più tardi.', 502);
        }

        // "length" significa che la risposta è stata interrotta perché ha
        // raggiunto il numero massimo di token in uscita.
        if ($response->json('choices.0.finish_reason') === 'length') {
            Log::warning('AI: risposta troncata per limite di token');
        }

        // Token usati da questa richiesta (in ingresso, in uscita, totale).
        Log::debug('AI: token usati', $response->json('usage', []));

        // Limiti rimasti, dagli header che Groq manda con ogni risposta.
        Log::debug('AI: limiti Groq', [
            'token rimasti al minuto' => $response->header('x-ratelimit-remaining-tokens'),
            'richieste rimaste oggi' => $response->header('x-ratelimit-remaining-requests'),
            'azzeramento token tra' => $response->header('x-ratelimit-reset-tokens'),
        ]);

        return $response;
    }

    // Come chat(), ma si aspetta una risposta in JSON e la decodifica.
    // Restituisce null se il modello non ha risposto con un JSON valido.
    public function chatJson(array $messages): mixed
    {
        $testo = trim($this->chat($messages));

        // Caso normale: la risposta è solo JSON.
        $dati = json_decode($testo, true);
        if ($dati !== null) {
            return $dati;
        }

        // A volte il modello aggiunge testo o i backtick ```json prima e dopo:
        // provo a tenere solo la parte tra la prima { o [ e l'ultima } o ].
        $inizio = strcspn($testo, '{[');
        $fine = max(strrpos($testo, '}'), strrpos($testo, ']'));
        if ($inizio >= strlen($testo) || $fine === false || $fine < $inizio) {
            return null;
        }

        return json_decode(substr($testo, $inizio, $fine - $inizio + 1), true);
    }
}
