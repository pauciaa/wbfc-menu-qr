<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Menu extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'coffee_origin_id',
        'name',
        'slug',
        'sub_group',
        'badge',
        'price',
        'price_hot',
        'price_iced',
        'serving_options',
        'flavor_options',
        'portion_label',
        'description',
        'composition',
        'story',
        'tasting_notes',
        'serving_recommendation',
        'image_path',
        'is_available',
        'is_recommended',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'price_hot' => 'integer',
            'price_iced' => 'integer',
            'serving_options' => 'array',
            'flavor_options' => 'array',
            'is_available' => 'boolean',
            'is_recommended' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Resolve route binding by slug or numeric ID for flexibility.
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        if ($field) {
            return $this->where($field, $value)->first();
        }

        return $this->where('slug', $value)
            ->when(is_numeric($value), fn (Builder $query) => $query->orWhere('id', (int) $value))
            ->first();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function coffeeOrigin(): BelongsTo
    {
        return $this->belongsTo(CoffeeOrigin::class);
    }

    public function getImageUrlAttribute(): string
    {
        if ($this->image_path) {
            if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
                return $this->image_path;
            }

            if (Storage::disk('public')->exists($this->image_path)) {
                return asset('storage/' . ltrim($this->image_path, '/'));
            }
        }

        if (Storage::disk('public')->exists('menus/default-menu.jpg')) {
            return asset('storage/menus/default-menu.jpg');
        }

        return asset('images/logo.jpg');
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp' . number_format((int) $this->price, 0, ',', '.');
    }

    public function getFormattedPriceRangeAttribute(): string
    {
        $prices = array_values(array_unique(array_filter([
            $this->price_hot,
            $this->price_iced,
            $this->price,
        ], fn ($p) => $p !== null && $p > 0)));

        if (count($prices) <= 1) {
            return $this->formatted_price;
        }

        sort($prices);
        $min = $prices[0];
        $max = $prices[count($prices) - 1];

        if ($min === $max) {
            return 'Rp' . number_format($min, 0, ',', '.');
        }

        return 'Rp' . number_format($min, 0, ',', '.') . ' – Rp' . number_format($max, 0, ',', '.');
    }

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        $keyword = trim((string) $keyword);

        if ($keyword === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($keyword): void {
            $like = '%' . $keyword . '%';
            $q->where('menus.name', 'like', $like)
                ->orWhere('menus.description', 'like', $like)
                ->orWhere('menus.composition', 'like', $like)
                ->orWhere('menus.story', 'like', $like)
                ->orWhere('menus.tasting_notes', 'like', $like)
                ->orWhere('menus.serving_recommendation', 'like', $like)
                ->orWhere('menus.sub_group', 'like', $like)
                ->orWhere('menus.badge', 'like', $like)
                ->orWhereHas('category', fn (Builder $cat) => $cat->where('categories.name', 'like', $like))
                ->orWhereHas('coffeeOrigin', function (Builder $origin) use ($like): void {
                    $origin->where('coffee_origins.name', 'like', $like)
                        ->orWhere('coffee_origins.region', 'like', $like)
                        ->orWhere('coffee_origins.tasting_notes', 'like', $like)
                        ->orWhere('coffee_origins.process', 'like', $like);
                });
        });
    }
}
