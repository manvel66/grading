<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('student')->after('email'); // 'teacher' | 'student'
        });

        Schema::create('exams', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $t->string('title');
            $t->text('description')->nullable();
            $t->boolean('is_published')->default(false);
            $t->string('grading_batch_id')->nullable();
            $t->timestamps();
        });

        Schema::create('questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('position')->default(1);
            $t->text('body');
            $t->text('reference_answer')->nullable();
            foreach (range(0, 4) as $i) {
                $t->text("rubric_$i"); // deskripsi skor 0..4
            }
            $t->timestamps();
        });

        Schema::create('submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->timestamp('submitted_at')->nullable();
            $t->timestamps();
            $t->unique(['exam_id', 'student_id']);
        });

        Schema::create('answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->longText('answer_text')->nullable();
            $t->string('status')->default('pending'); // pending|queued|processing|graded|failed
            $t->unsignedTinyInteger('ai_score')->nullable();
            $t->text('ai_reason')->nullable();
            $t->json('ai_raw')->nullable();
            $t->text('error')->nullable();
            $t->timestamp('graded_at')->nullable();
            $t->timestamps();
            $t->unique(['submission_id', 'question_id']);
            $t->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answers');
        Schema::dropIfExists('submissions');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('exams');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));
    }
};
