<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $guarded = [];

    public function exam() { return $this->belongsTo(Exam::class); }
    public function answers() { return $this->hasMany(Answer::class); }

    public function rubricText(): string
    {
        return collect(range(0, 4))->map(fn ($i) => "Skor $i: " . $this->{"rubric_$i"})->implode("\n");
    }
}
