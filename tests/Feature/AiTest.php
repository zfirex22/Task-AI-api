<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Qualsiasi richiesta HTTP non prevista da Http::fake fa fallire il test:
        // nessun test puo' chiamare Groq per sbaglio.
        Http::preventStrayRequests();
    }

    // Una risposta finta nello stesso formato di Groq (quello di OpenAI).
    private function rispostaGroq(string $testo): array
    {
        return ['choices' => [['message' => ['role' => 'assistant', 'content' => $testo]]]];
    }

    public function test_la_chat_risponde_senza_chiamare_groq(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response($this->rispostaGroq('Hai due task in scadenza.')),
        ]);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/ai/chat', [
            'messages' => [['role' => 'user', 'content' => 'Cosa devo fare oggi?']],
        ])
            ->assertOk()
            ->assertJsonPath('reply', 'Hai due task in scadenza.');

        // Che cosa e' stato inviato a Groq: il messaggio dell'utente c'e'.
        Http::assertSent(fn (Request $request) => $request['messages'][1]['content'] === 'Cosa devo fare oggi?');
    }

    public function test_il_testo_diventa_task(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response($this->rispostaGroq(
                '[{"title": "Comprare il latte", "due_date": null}]'
            )),
        ]);
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/ai/parse-tasks', ['text' => 'devo comprare il latte'])
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Comprare il latte');

        $this->assertDatabaseHas('tasks', [
            'title' => 'Comprare il latte',
            'user_id' => $user->id,
        ]);
    }

    public function test_il_limite_di_groq_da_429(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response(['error' => 'rate limit'], 429),
        ]);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/ai/chat', [
            'messages' => [['role' => 'user', 'content' => 'Ciao']],
        ])
            ->assertStatus(429)
            ->assertJsonPath('message', 'Troppe richieste al servizio AI, riprova tra poco.');
    }
}
