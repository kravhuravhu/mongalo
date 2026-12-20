<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class OrderItem extends Model
{
    protected $table = 'order_items';

    protected $fillable = [
        'order_id',
        'book_id',
        'title',
        'edition',
        'quantity',
        'unit_price',
        'is_free',
        'download_token',
        'download_count',
    ];

    protected $casts = [
        'quantity'       => 'integer',
        'unit_price'     => 'decimal:2',
        'is_free'        => 'boolean',
        'download_count' => 'integer',
    ];

    public static function boot()
    {
        parent::boot();
        static::creating(function ($item) {
            if ($item->edition === 'digital' && empty($item->download_token)) {
                $item->download_token = Str::random(64);
            }
        });
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function isHardcopy(): bool
    {
        return $this->edition === 'hardcopy';
    }

    public function isDigital(): bool
    {
        return $this->edition === 'digital';
    }
}
