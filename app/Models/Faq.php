<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParty;
use App\Models\Concerns\Sortable;
use Database\Factories\FaqFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['question', 'answer', 'is_active', 'sort'])]
class Faq extends Model
{
    /** @use HasFactory<FaqFactory> */
    use BelongsToParty, HasFactory, Sortable;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
