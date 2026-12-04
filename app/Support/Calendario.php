<?php

namespace App\Support;

use App\Exceptions\AiException;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Carbon;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// Le date da scrivere nelle istruzioni per il modello.
// Il modello non sa che giorno è, e sbaglia facilmente i calcoli sulle date
// (che giorno della settimana è il 4 dicembre? quando cade venerdì?).
// Per questo gli diamo le date già calcolate da PHP, invece di fargliele calcolare.
class Calendario
{
    // Restituisce, per esempio:
    //   Oggi è martedì 1 dicembre 2026 (2026-12-01).
    //   Date dei prossimi giorni:
    //   - mercoledì 2026-12-02
    //   - giovedì 2026-12-03
    //   ...
    public static function perPrompt(int $giorni = 7): string
    {
        $oggi = now()->locale('it');

        $righe = ['Oggi è ' . $oggi->isoFormat('dddd D MMMM YYYY') . ' (' . $oggi->toDateString() . ').'];
        //testando le righe successive sembrano inutili e compromettono le date precedenti
        // $righe[] = 'Date dei prossimi giorni:';
        // for ($i = 1; $i <= $giorni; $i++) {
        //     $giorno = $oggi->copy()->addDays($i);
        //     $righe[] = '- ' . $giorno->isoFormat('dddd') . ' ' . $giorno->toDateString();
        // }
        return implode("\n", $righe);
    }



    // Versione con ricerca web: chiede a Groq (Responses API, strumento integrato
    // browser_search, solo modelli openai/gpt-oss) la data e l'ora correnti di Roma.
    // Se la ricerca non riesce, usa l'orologio del server e lo scrive nel log.
    // public static function perPrompt(int $giorni = 7, string $fuso = 'Europe/Rome'): string
    // {
    //     $zona = new DateTimeZone($fuso);
    //     $oggi = null;

    //     try {
    //         $risposta = Http::withOptions(['verify' => base_path('cacert.pem')])
    //             ->withToken(config('services.groq.key'))
    //             ->timeout(60)
    //             ->post('https://api.groq.com/openai/v1/responses', [
    //                 'model' => config('services.groq.model'),
    //                 'input' => "Cerca sul web la data e l'ora correnti nel fuso orario {$fuso} (Roma). "
    //                     . 'Usa una fonte che mostri l\'ora locale corrente di Roma. '
    //                     . 'Scrivi nella prima riga solo il valore ISO 8601, con secondi e offset UTC, '
    //                     . 'per esempio 2026-12-03T10:31:00+01:00. '
    //                     . "Se non puoi verificare l'ora, rispondi NON_DISPONIBILE.",
    //                 // Su Groq lo strumento si chiama browser_search (su OpenAI è web_search).
    //                 'tools' => [['type' => 'browser_search']],
    //                 // Su Groq tool_choice accetta "required" (obbliga a usare uno strumento).
    //                 'tool_choice' => 'required',
    //             ]);

    //         if ($risposta->failed()) {
    //             Log::warning('Calendario: errore da Groq', [
    //                 'status' => $risposta->status(),
    //                 'body' => mb_substr($risposta->body(), 0, 500),
    //             ]);
    //         } else {
    //             $output = collect($risposta->json('output', []));

    //             // Per capire cosa restituisce Groq: i tipi degli elementi di output.
    //             Log::debug('Calendario: tipi di output', $output->pluck('type')->all());

    //             // Il testo finale sta in un elemento "message", nel contenuto "output_text".
    //             $messaggio = $output->firstWhere('type', 'message');
    //             $parte = collect($messaggio['content'] ?? [])->firstWhere('type', 'output_text');
    //             $testo = trim($parte['text'] ?? '');

    //             // Cerca il valore ISO 8601 in qualsiasi punto del testo.
    //             if (preg_match('/\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}/', $testo, $valore)) {
    //                 $formato = 'Y-m-d\TH:i:sP';
    //                 $dataOra = DateTimeImmutable::createFromFormat('!' . $formato, $valore[0]);

    //                 if ($dataOra !== false && $dataOra->format($formato) === $valore[0]) {
    //                     $oggi = Carbon::instance($dataOra)->setTimezone($zona)->locale('it');
    //                 }
    //             }

    //             if ($oggi === null) {
    //                 Log::warning('Calendario: data non trovata nella risposta', ['testo' => mb_substr($testo, 0, 300)]);
    //             }
    //         }
    //     } catch (ConnectionException|TransferException $e) {
    //         Log::warning('Calendario: Groq non raggiungibile', ['errore' => $e->getMessage()]);
    //     }

    //     // Ripiego: l'orologio del server.
    //     $oggi ??= Carbon::now($zona)->locale('it');

    //     $righe = ['Oggi è ' . $oggi->isoFormat('dddd D MMMM YYYY') . ' (' . $oggi->toDateString() . ').'];

    //     return implode("\n", $righe);
    // }
}
