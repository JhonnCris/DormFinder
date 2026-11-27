<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    public const REASONS = [
        'wrong_price' => 'Wrong price',
        'not_available' => 'Not available',
        'wrong_location' => 'Wrong location',
        'scam' => 'Possible scam',
        'claim' => 'Owner wants to claim this place',
        'other' => 'Other problem',
    ];

    protected $fillable = ['listing_id', 'user_id', 'reason', 'message', 'status'];

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
