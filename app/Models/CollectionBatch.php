<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CollectionBatch extends Model
{
    protected $table = 'collection_batches';

    protected $fillable = [
        'batch_code',
        'location',
        'collection_date',
        'collection_time',
        'instructions',
        'recipients_count',
        'sent_at',
        'sent_by_admin_id',
    ];

    protected $casts = [
        'collection_date' => 'date',
        'sent_at'         => 'datetime',
        'recipients_count'=> 'integer',
    ];

    public static function boot()
    {
        parent::boot();
        static::creating(function ($batch) {
            if (empty($batch->batch_code)) {
                $batch->batch_code = 'BATCH-' . date('Y') . '-' . strtoupper(Str::random(6));
            }
        });
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'collection_batch_id');
    }
}
