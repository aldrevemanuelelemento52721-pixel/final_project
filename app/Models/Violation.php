<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An administratively managed local violation archive record. */
class Violation extends Model
{
    public const STATUSES = ['open', 'resolved', 'dismissed'];

    protected $fillable = [
        'reference', 'barangay', 'category', 'description', 'occurred_at', 'status', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'date',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
