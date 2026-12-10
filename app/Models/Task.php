<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory;

    // user_id NON è qui: è controllato dal server (lo imposta il controller
    // dall'utente autenticato), non deve arrivare dal form. id e i timestamp
    // sono gestiti da Laravel. project_id sì, lo sceglie l'utente.
    protected $fillable = [
        'title',
        'notes',
        'done',
        'due_date',
        'project_id',
    ];

    protected function casts(): array
    {
        return [
            'done' => 'boolean',
            'due_date' => 'date',
        ];
    }

    // Il task appartiene a un progetto (lato "molti" della 1-N).
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    // Il task appartiene a un utente: il proprietario.
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Un task ha molti tag (relazione N-N).
    // La tabella ponte segue la convenzione di Laravel: i due nomi dei modelli
    // in ordine alfabetico -> 'tag_task'. Rispettando la convenzione non serve
    // indicarla: Eloquent la deduce da solo.
    public function tags()
    {
        return $this->belongsToMany(Tag::class);
    }

    // Scope di ricerca: filtra per testo nel titolo o nelle note.
    // Si usa così: Task::search($term)->get();
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->whereLike('title', "%{$term}%")
            ->orWhereLike('notes', "%{$term}%");
        });
    }
}
