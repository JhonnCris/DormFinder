<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $fillable = [
        'listing_id', 'user_id', 'name', 'phone', 'email', 'message',
        'visit_date', 'move_in_date', 'status',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'move_in_date' => 'date',
        ];
    }

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
