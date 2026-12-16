<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_code',
        'customer_type',
        'customer_name',
        'customer_phone',
        'customer_email',
        'table_number',
        'subtotal',
        'discount',
        'surcharge',
        'tax_rate',
        'tax',
        'total',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'discount' => 'integer',
            'surcharge' => 'integer',
            'tax_rate' => 'float',
            'tax' => 'integer',
            'total' => 'integer',
        ];
    }

    public function getFormattedTaxRateAttribute(): string
    {
        return StoreSetting::formatRate((float) ($this->tax_rate ?? 0));
    }

    public function getRouteKeyName(): string
    {
        return 'order_code';
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getFormattedTotalAttribute(): string
    {
        return 'Rp' . number_format((int) $this->total, 0, ',', '.');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'paid' => 'Sudah Dibayar',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => 'Menunggu Bayar di Kasir',
        };
    }
}
