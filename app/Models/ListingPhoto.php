<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ListingPhoto extends Model
{
    protected $fillable = ['path', 'url', 'credit', 'sort'];

    protected function casts(): array
    {
        return ['sort' => 'integer'];
    }

    /** Public image address: an external link, or an uploaded file on the public disk. */
    public function publicUrl(): ?string
    {
        return $this->url ?: ($this->path ? Storage::disk('public')->url($this->path) : null);
    }

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }
}
