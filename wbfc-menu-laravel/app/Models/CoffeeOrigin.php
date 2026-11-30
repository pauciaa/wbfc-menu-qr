<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CoffeeOrigin extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'region',
        'tasting_notes',
        'altitude',
        'process',
        'story',
    ];

    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class);
    }

    /**
     * Split tasting notes string into trimmed tags (e.g. "Brown Sugar & Dark Chocolate").
     *
     * @return list<string>
     */
    public function getTastingNotesListAttribute(): array
    {
        $parts = preg_split('/\s*(?:,|&|\/)\s*/', (string) $this->tasting_notes) ?: [];

        return array_values(array_filter(array_map('trim', $parts)));
    }
}
