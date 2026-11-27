<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'summary'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Records an admin decision, e.g. ActivityLog::record($admin, 'listing.approve', $listing, 'Approved "Foo Dorm"'). */
    public static function record(?User $actor, string $action, ?Model $subject, string $summary): void
    {
        static::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'summary' => mb_substr($summary, 0, 255),
        ]);
    }
}
