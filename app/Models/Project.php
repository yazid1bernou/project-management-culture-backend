<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $fillable = [
        'project_number',
        'coordinator_name',
        'project_name',
        'supporting_institution',
        'project_launch_date',
        'project_receipt_date',
        'project_output',
        'project_file',
        'created_by',
        'responsible_user_id',
        'status',
        'resubmitted_at',
        'clerk_response',
    ];

    protected function casts(): array
    {
        return [
            'resubmitted_at' => 'datetime',
            'project_launch_date' => 'date:Y-m-d',
            'project_receipt_date' => 'date:Y-m-d',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function responsibleUser()
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function phases()
    {
        return $this->hasMany(ProjectPhase::class)->orderBy('sort_order');
    }

    public function ministerNotes()
    {
        return $this->hasMany(MinisterNote::class);
    }
}
