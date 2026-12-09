<?php

namespace App\Models;

use App\Traits\QueryCacheable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Book extends Model
{
    use QueryCacheable;

    protected $fillable = [
        'title',
        'slug',
        'subtitle',
        'description',
        'price',
        'is_free',
        'is_featured',
        'offers_hardcopy',
        'hardcopy_price',
        'cover_color',
        'cover_image',
        'book_file',
        'file_type',
        'file_size',
        'category',
        'download_count',
        'sort_order',
    ];

    protected $casts = [
        'is_free'          => 'boolean',
        'is_featured'      => 'boolean',
        'offers_hardcopy'  => 'boolean',
        'hardcopy_price'   => 'decimal:2',
        'price'            => 'decimal:2',
        'download_count'   => 'integer',
    ];

    protected $table = 'books';

    /* ─── BOOT ─── */
    public static function boot()
    {
        parent::boot();
        static::creating(function ($book) {
            if (empty($book->slug)) {
                $book->slug = static::generateUniqueSlug($book->title);
            }
        });

        // ─── CLEAR CACHE ON SAVE/DELETE ───
        static::saved(function ($book) {
            $book->clearModelCache('book');
        });

        static::deleted(function ($book) {
            $book->clearModelCache('book');
        });
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'book';
        $slug = $base;
        $suffix = 2;

        while (
            static::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $suffix++;
        }

        return $slug;
    }

    /* ─── RELATIONSHIPS ─── */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    /* ─── ACCESSORS ─── */
    public function getCoverUrlAttribute()
    {
        if ($this->cover_image) {
            return asset('storage/books/covers/' . $this->cover_image);
        }
        return null;
    }

    public function getBookFileUrlAttribute()
    {
        if ($this->book_file) {
            return asset('storage/books/files/' . $this->book_file);
        }
        return null;
    }

    public function getFormattedPriceAttribute()
    {
        if ($this->is_free) {
            return 'Free';
        }
        return $this->price > 0 ? money($this->price) : 'Free';
    }

    public function getRawPriceAttribute()
    {
        return (float) $this->attributes['price'];
    }

    public function getIsPurchasableAttribute()
    {
        if ($this->is_free) {
            return false;
        }

        return ($this->raw_price > 0 && $this->is_downloadable)
            || ($this->has_hardcopy_option && $this->hardcopy_price_raw > 0);
    }

    public function getIsDownloadableAttribute()
    {
        return !empty($this->book_file);
    }

    /* ─── SCOPES WITH CACHE ─── */
    public static function getCachedFeatured()
    {
        $instance = new static();
        $key = $instance->versionedQueryKey('book', ['featured' => true]);

        $id = $instance->cachedQuery($key, function () {
            return self::where('is_featured', true)->value('id');
        });

        return $id ? self::find($id) : null;
    }

    public static function getCachedPaidBooks()
    {
        $instance = new static();
        $key = $instance->versionedQueryKey('book', ['paid' => true]);

        $ids = $instance->cachedQuery($key, function () {
            return self::where('is_free', false)
                ->orderBy('sort_order')
                ->pluck('id')
                ->all();
        });

        if (empty($ids)) {
            return self::where('is_free', false)->orderBy('sort_order')->get();
        }

        return self::whereIn('id', $ids)->orderBy('sort_order')->get();
    }

    public static function getCachedFreeBooks()
    {
        $instance = new static();
        $key = $instance->versionedQueryKey('book', ['free' => true]);

        $ids = $instance->cachedQuery($key, function () {
            return self::where('is_free', true)
                ->orderBy('sort_order')
                ->pluck('id')
                ->all();
        });

        if (empty($ids)) {
            return self::where('is_free', true)->orderBy('sort_order')->get();
        }

        return self::whereIn('id', $ids)->orderBy('sort_order')->get();
    }

    /* ─── CATEGORY LABEL ─── */
    public function getCategoryLabelAttribute()
    {
        if (empty($this->category)) {
            return 'Resource';
        }

        return match ($this->category) {
            'booklet'     => 'Booklet',
            'pamphlet'    => 'Pamphlet',
            'bible'       => 'Bible',
            'study_guide' => 'Study Guide',
            'other'       => 'Other',
            default       => Str::title(str_replace(['_', '-'], ' ', $this->category)),
        };
    }

    public static function standardCategories(): array
    {
        return [
            'booklet'     => 'Booklet',
            'pamphlet'    => 'Pamphlet',
            'bible'       => 'Bible',
            'study_guide' => 'Study Guide',
            'other'       => 'Other',
        ];
    }

    /* ─── HARD COPY ACCESSORS ─── */
    /**
     * Does this book actually offer a hard-copy option right now?
     */
    public function getHasHardcopyOptionAttribute(): bool
    {
        // ─── RESPECT THE GLOBAL SWITCH ───
        if (!settings('books.hardcopy_global_on', true)) {
            return false;
        }

        if ($this->is_free) {
            return (bool) $this->offers_hardcopy || !$this->is_downloadable;
        }

        return (bool) $this->offers_hardcopy;
    }

    /**
     * Raw hard-copy price — the total the admin entered.
     * Includes printing + manufacturing. Shipping is separate.
     */
    public function getHardcopyPriceRawAttribute(): float
    {
        return (float) ($this->attributes['hardcopy_price'] ?? 0);
    }

    /**
     * Returns the hard-copy price formatted according to the currency setting.
     */
    public function getFormattedHardcopyPriceAttribute(): string
    {
        if ($this->is_free) {
            return 'Free';
        }
        if ($this->hardcopy_price_raw <= 0) {
            return '—';
        }
        return money($this->hardcopy_price_raw);
    }

    /**
     * Checks if the hard-copy price is valid.
     */
    public function getHardcopyPriceIsValidAttribute(): bool
    {
        if (!$this->has_hardcopy_option) {
            return true;
        }
        return $this->hardcopy_price_raw > 0;
    }
}