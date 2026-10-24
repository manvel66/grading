<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    protected $guarded = [];
    protected $casts = ['is_published' => 'boolean'];

    public function questions() { return $this->hasMany(Question::class)->orderBy('position'); }
    public function submissions() { return $this->hasMany(Submission::class); }

    public function answers()
    {
        return Answer::whereHas('question', fn ($q) => $q->where('exam_id', $this->id));
    }

    public function ensureOwner(): void
    {
        abort_unless($this->teacher_id === auth()->id(), 403);
    }
}
