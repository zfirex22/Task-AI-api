<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Tag;
use Illuminate\Database\Seeder;

// Dati che servono anche in produzione: i progetti e i tag delle tendine.
// Niente factory (Faker in produzione non c'e') e niente utenti di prova.
// firstOrCreate crea la riga solo se non esiste: eseguirlo due volte
// non crea doppioni.
class DatiDiBaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Lavoro', 'Casa', 'Studio', 'Personale'] as $name) {
            Project::firstOrCreate(['name' => $name]);
        }

        foreach (['urgente', 'facile', 'riunione', 'bug', 'idea', 'spesa'] as $name) {
            Tag::firstOrCreate(['name' => $name]);
        }
    }
}
