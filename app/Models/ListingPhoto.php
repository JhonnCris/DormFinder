<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListingPhoto extends Model
{
    protected $fillable = ['path', 'sort'];

    protected function casts(): array
    {
        return ['sort' => 'integer'];
    }

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }
}
