<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Answer extends Model
{
    protected $guarded = [];
    protected $casts = ['ai_raw' => 'array', 'graded_at' => 'datetime'];

    public function submission() { return $this->belongsTo(Submission::class); }
    public function question() { return $this->belongsTo(Question::class); }
}
