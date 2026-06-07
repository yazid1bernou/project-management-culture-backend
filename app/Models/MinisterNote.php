<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MinisterNote extends Model
{
     protected $fillable = ['project_id', 'minister_id', 'note_text', 'note_type'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function minister()
    {
        return $this->belongsTo(User::class, 'minister_id');
    }
}
