<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->json('ai_strengths')->nullable()->after('ai_summary');
            $table->json('ai_concerns')->nullable()->after('ai_strengths');
            $table->boolean('needs_review')->default(false)->after('ai_concerns');
            $table->string('review_reason')->nullable()->after('needs_review');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn(['ai_strengths', 'ai_concerns', 'needs_review', 'review_reason']);
        });
    }
};
