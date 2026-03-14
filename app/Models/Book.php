<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    protected $fillable = [
        'user_id',
        'ol_key',
        'title',
        'author',
        'cover_id',
        'status',
        'current_page',
        'total_pages',
        'rating',
        'notes',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getProgressPercentAttribute()
    {
        if ($this->total_pages == 0) {
            return 0;
        }
        return min(100, round(($this->current_page / $this->total_pages) * 100));
    }
}
