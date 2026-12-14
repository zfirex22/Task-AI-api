<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_applicazione_si_avvia(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_senza_token_si_riceve_401(): void
    {
        $this->getJson('/tasks')->assertUnauthorized(); // 401
    }

    public function test_l_elenco_mostra_solo_i_task_dell_utente(): void
    {
        $user = User::factory()->create();
        Task::factory()->count(3)->for($user)->create();
        Task::factory()->count(2)->create(); // di altri utenti

        Sanctum::actingAs($user);

        $this->getJson('/tasks')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_il_titolo_e_obbligatorio(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/tasks', [])
            ->assertUnprocessable() // 422
            ->assertJsonValidationErrors(['title']);
    }

    public function test_un_utente_crea_un_task(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/tasks', [
            'title' => 'Comprare il latte',
            'project_id' => $project->id,
        ])
            ->assertCreated() // 201
            ->assertJsonPath('data.title', 'Comprare il latte');

        $this->assertDatabaseHas('tasks', [
            'title' => 'Comprare il latte',
            'user_id' => $user->id,
        ]);
    }

    public function test_non_si_elimina_il_task_altrui(): void
    {
        $task = Task::factory()->create(); // di un altro utente
        Sanctum::actingAs(User::factory()->create());

        $this->deleteJson("/tasks/{$task->id}")
            ->assertForbidden(); // 403

        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }

    public function test_la_ricerca_non_distingue_maiuscole_e_minuscole(): void
    {
        $user = User::factory()->create();
        Task::factory()->for($user)->create(['title' => 'Comprare il Latte']);
        Task::factory()->for($user)->create(['title' => 'Chiamare il medico', 'notes' => null]);
        Sanctum::actingAs($user);

        $this->getJson('/tasks?q=latte')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Comprare il Latte');
    }

    public function test_il_login_restituisce_un_token(): void
    {
        $user = User::factory()->create([
            'password' => 'segreta123', // il cast hashed la cifra
        ]);

        $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'segreta123',
        ])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'email']]);
    }
}
