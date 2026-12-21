<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paper_attempts', function (Blueprint $table) {
            $table->decimal('score', 8, 2)->default(0)->change();
            $table->decimal('max_score', 8, 2)->default(0)->change();
        });

        Schema::table('student_answers', function (Blueprint $table) {
            $table->decimal('marks_obtained', 8, 2)->default(0)->change();
            if (! Schema::hasColumn('student_answers', 'feedback')) {
                $table->text('feedback')->nullable()->after('confidence');
            }
            if (! Schema::hasColumn('student_answers', 'graded_by')) {
                $table->unsignedBigInteger('graded_by')->nullable()->after('feedback');
            }
            if (! Schema::hasColumn('student_answers', 'graded_at')) {
                $table->timestamp('graded_at')->nullable()->after('graded_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('student_answers', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['feedback', 'graded_by', 'graded_at'],
                fn ($c) => Schema::hasColumn('student_answers', $c)
            ));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
            $table->integer('marks_obtained')->default(0)->change();
        });

        Schema::table('paper_attempts', function (Blueprint $table) {
            $table->integer('score')->default(0)->change();
            $table->integer('max_score')->default(0)->change();
        });
    }
};
