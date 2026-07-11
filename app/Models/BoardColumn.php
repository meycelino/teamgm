<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class BoardColumn extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = ['board_id', 'name', 'color', 'order', 'wip_limit', 'is_active', 'is_completed', 'auto_complete'];

    protected $casts = [
        'order' => 'integer',
        'wip_limit' => 'integer',
        'is_active' => 'boolean',
        'is_completed' => 'boolean',
        'auto_complete' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('order');
    }
}
