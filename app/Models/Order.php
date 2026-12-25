<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'order_type',
        'book_id',
        'buyer_name',
        'buyer_email',
        'buyer_phone',
        'amount',
        'shipping_fee',
        'hardcopy_price',
        'payment_method',
        'payment_status',
        'fulfillment_status',
        'tracking_number',
        'shipped_at',
        'delivered_at',
        'collection_batch_id',
        'batch_notified_at',
        'transaction_id',
        'download_token',
        'download_count',
        'expires_at',
        'delivery_type',
        'delivery_region',
        'delivery_name',
        'delivery_phone',
        'delivery_email',
        'delivery_address_1',
        'delivery_address_2',
        'delivery_suburb',
        'delivery_city',
        'delivery_province',
        'delivery_postal_code',
        'delivery_country',
        'delivery_notes',
        'collection_location',
    ];

    protected $casts = [
        'amount'         => 'decimal:2',
        'shipping_fee'   => 'decimal:2',
        'hardcopy_price' => 'decimal:2',
        'download_count' => 'integer',
        'expires_at'     => 'datetime',
        'shipped_at'     => 'datetime',
        'delivered_at'   => 'datetime',
        'batch_notified_at' => 'datetime',
    ];

    protected $table = 'orders';

    /* ─── BOOT ─── */
    public static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            $order->order_number   = 'ORD-' . date('Y') . '-' . strtoupper(Str::random(8));
            $order->download_token = Str::random(64);
            $order->expires_at ??= now()->addHours(max(1, (int) config('downloads.lifetime_hours', 168)));
        });
    }

    /* ─── RELATIONSHIPS ─── */
    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function collectionBatch()
    {
        return $this->belongsTo(CollectionBatch::class, 'collection_batch_id');
    }

    /* ─── SCOPES ─── */
    public function scopePending($query)
    {
        return $query->where('payment_status', 'pending');
    }

    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    public function scopeFreeRequests($query)
    {
        return $query->where('order_type', 'free_request');
    }

    public function scopeAwaitingCollection($query)
    {
        return $query->where('fulfillment_status', 'awaiting_collection');
    }

    public function scopeValid($query)
    {
        return $query->where('payment_status', 'paid')
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', now());
    }

    public function scopeHardcopy($query)
    {
        return $query->where('delivery_type', 'hardcopy');
    }

    public function scopeAwaitingShipment($query)
    {
        return $query->where('fulfillment_status', 'awaiting_shipment');
    }

    /* ─── HELPERS ─── */
    public function isDownloadable()
    {
        return in_array($this->payment_status, ['paid', 'free'], true)
            && $this->expires_at !== null
            && $this->expires_at > now();
    }

    public function incrementDownloadCount()
    {
        $this->increment('download_count');
        $this->book()->increment('download_count');
    }

    public function isHardcopy(): bool
    {
        return $this->delivery_type === 'hardcopy';
    }

    /** Keep collection counts and selection in sync with the same database rule. */
    public function scopeEligibleForCollectionBatch($query)
    {
        return $query->where('delivery_type', 'hardcopy')
            ->whereIn('payment_status', ['free', 'paid'])
            ->where('fulfillment_status', 'awaiting_collection')
            ->whereNull('collection_batch_id')
            ->whereNull('batch_notified_at')
            ->where(function ($orders) {
                $orders->where('order_type', 'free_request')
                    ->orWhere(function ($mixed) {
                        $mixed->where('order_type', 'mixed')
                            ->where('payment_status', 'paid')
                            ->whereHas('items', fn ($items) => $items
                                ->where('edition', 'hardcopy')->where('is_free', true));
                    });
            });
    }

    public function hasFreeHardcopyItems(): bool
    {
        if ($this->relationLoaded('items')) {
            return $this->items->contains(fn ($item) => $item->edition === 'hardcopy' && (bool) $item->is_free);
        }
        return $this->items()->where('edition', 'hardcopy')->where('is_free', true)->exists();
    }

    public function isEligibleForCollectionBatch(): bool
    {
        return $this->delivery_type === 'hardcopy'
            && in_array($this->payment_status, ['free', 'paid'], true)
            && $this->fulfillment_status === 'awaiting_collection'
            && $this->collection_batch_id === null
            && $this->batch_notified_at === null
            && ($this->order_type === 'free_request'
                || ($this->order_type === 'mixed'
                    && $this->payment_status === 'paid'
                    && $this->hasFreeHardcopyItems()));
    }

    public function isDigital(): bool
    {
        return $this->delivery_type !== 'hardcopy';
    }

    public function isFreeRequest(): bool
    {
        return $this->order_type === 'free_request' || $this->payment_status === 'free';
    }

    public function isBatched(): bool
    {
        return !is_null($this->batch_notified_at) || !is_null($this->collection_batch_id);
    }

    public function hasHardcopyItems(): bool
    {
        if ($this->relationLoaded('items') && $this->items->isNotEmpty()) {
            return $this->items->contains(fn ($item) => $item->edition === 'hardcopy');
        }
        return $this->isHardcopy();
    }

    public function hasDigitalItems(): bool
    {
        if ($this->relationLoaded('items') && $this->items->isNotEmpty()) {
            return $this->items->contains(fn ($item) => $item->edition === 'digital');
        }
        return $this->isDigital();
    }

    /**
     * Whether this order still needs to be physically fulfilled.
     */
    public function needsShipping(): bool
    {
        return $this->isHardcopy()
            && $this->payment_status === 'paid'
            && in_array($this->fulfillment_status, ['awaiting_shipment', 'awaiting_address'], true);
    }

    /* ─── FORMATTED HELPERS ─── */

    /**
     * Multi-line shipping address — useful in emails, admin panel, CSVs.
     */
    public function getFormattedShippingAddressAttribute(): string
    {
        if (!$this->isHardcopy()) {
            return '—';
        }

        $parts = array_filter([
            $this->delivery_name,
            $this->delivery_address_1,
            $this->delivery_address_2,
            $this->delivery_suburb,
            $this->delivery_city,
            $this->delivery_province,
            $this->delivery_postal_code,
            $this->delivery_country,
        ]);
        if (empty($parts) && $this->collection_location) { return $this->collection_location; }

        return implode("\n", $parts);
    }

    /**
     * Single-line shipping address for tables / CSV cells.
     */
    public function getShippingAddressOneLineAttribute(): string
    {
        return $this->isHardcopy()
            ? str_replace("\n", ', ', $this->formatted_shipping_address)
            : '—';
    }

    public function getShippingRegionLabelAttribute(): string
    {
        if (!$this->delivery_region) {
            return '—';
        }

        $regions = config('shop.shipping', []);

        return $regions[$this->delivery_region]['label'] ?? strtoupper($this->delivery_region);
    }

    public function getHasShippingAddressAttribute(): bool
    {
        return $this->isHardcopy() && !empty($this->delivery_address_1) && !empty($this->delivery_city);
    }
}