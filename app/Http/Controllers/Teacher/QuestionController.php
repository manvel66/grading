<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Question;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    private function rules(): array
    {
        return ['body' => 'required|string', 'reference_answer' => 'nullable|string']
            + collect(range(0, 4))->mapWithKeys(fn ($i) => ["rubric_$i" => 'required|string|max:1000'])->all();
    }

    public function store(Request $r, Exam $exam)
    {
        $exam->ensureOwner();
        $d = $r->validate($this->rules());
        $exam->questions()->create($d + ['position' => ($exam->questions()->max('position') ?? 0) + 1]);
        return back()->with('ok', 'Soal ditambahkan.');
    }

    public function update(Request $r, Question $question)
    {
        $question->exam->ensureOwner();
        $question->update($r->validate($this->rules()));
        return back()->with('ok', 'Soal diperbarui.');
    }

    public function destroy(Question $question)
    {
        $question->exam->ensureOwner();
        $question->delete();
        return back()->with('ok', 'Soal dihapus.');
    }
}
