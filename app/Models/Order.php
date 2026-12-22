<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'seller_id',
        'customer_name',
        'email',
        'phone',
        'delivery_method',
        'delivery_address',
        'delivery_latitude',
        'delivery_longitude',
        'notes',
        'items',
        'subtotal',
        'discount',
        'delivery_fee',
        'total',
        'commission_total',
        'status',
        'payment_provider',
        'chip_purchase_id',
        'checkout_url',
        'payment_proof_path',
        'inventory_reserved_at',
        'paid_at',
        'notification_read_at',
    ];

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'delivery_latitude' => 'decimal:7',
            'delivery_longitude' => 'decimal:7',
            'total' => 'decimal:2',
            'commission_total' => 'decimal:2',
            'inventory_reserved_at' => 'datetime',
            'paid_at' => 'datetime',
            'notification_read_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }
}
