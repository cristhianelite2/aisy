<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prospects', function (Blueprint $table) {
            $table->id();
            $table->string('place_ref', 191)->nullable()->unique();
            $table->string('domain', 191)->unique();
            $table->string('name');
            $table->string('giro', 60)->index();
            $table->string('municipality', 120)->index();
            $table->string('address')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('website', 500);
            $table->decimal('rating', 2, 1)->nullable();
            $table->unsignedInteger('reviews_count')->nullable();
            $table->string('report_token', 40)->unique();

            $table->string('analysis_status', 12)->default('pending');
            $table->unsignedTinyInteger('score')->nullable();
            $table->string('maturity', 12)->nullable();
            $table->string('opportunity', 20)->nullable();
            $table->json('analysis')->nullable();
            $table->json('contacts')->nullable();
            $table->timestamp('analyzed_at')->nullable();

            $table->string('stage', 12)->default('nuevo')->index();
            $table->timestamp('contacted_at')->nullable();
            $table->timestamp('last_contact_at')->nullable()->index();
            $table->unsignedTinyInteger('follow_ups')->default(0);
            $table->timestamp('replied_at')->nullable();
            $table->timestamp('call_at')->nullable();
            $table->timestamp('client_at')->nullable();
            $table->timestamp('opted_out_at')->nullable();
            $table->timestamp('report_opened_at')->nullable();
            $table->unsignedInteger('report_views')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prospects');
    }
};
