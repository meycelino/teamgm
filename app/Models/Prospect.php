<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Prospect extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = [
        'workspace_id',
        'business_unit_id',
        'company_id',
        'contact_id',
        'lead_source_id',
        'pic_id',
        'name',
        'segment',
        'industry',
        'city',
        'website',
        'social_links',
        'contact_name',
        'contact_position',
        'contact_phone',
        'contact_email',
        'potential_problem',
        'relevant_service',
        'why_potential',
        'source_name',
        'approach_status',
        'last_approach_at',
        'result',
        'next_action',
        'next_follow_up_at',
        'notes',
        'tags',
    ];

    protected $casts = [
        'social_links' => 'array',
        'last_approach_at' => 'datetime',
        'next_follow_up_at' => 'datetime',
        'tags' => 'array',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function leadSource(): BelongsTo
    {
        return $this->belongsTo(LeadSource::class);
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class);
    }
}
