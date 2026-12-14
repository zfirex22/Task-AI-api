<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Models\Task;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_that_true_is_true(): void
    {
        $this->assertTrue(true);
    }

    public function test_user_id_non_si_puo_assegnare_dai_dati_del_form(): void
    {
        $task = new Task(['title' => 'Comprare il latte', 'user_id' => 99]);

        $this->assertSame('Comprare il latte', $task->title);
        $this->assertNull($task->user_id);
    }

    public function test_done_diventa_sempre_un_booleano(): void
    {
        $this->assertTrue((new Task(['done' => '1']))->done);
        $this->assertFalse((new Task(['done' => '0']))->done);
    }
}
