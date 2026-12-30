<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('client');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('status')->default('planned')->index();
            $table->dateTime('starts_at')->nullable()->index();
            $table->decimal('fee', 10, 2)->default(0);
            $table->boolean('is_paid')->default(false);
            $table->string('room')->nullable();
            $table->string('colour')->nullable();
            $table->json('needs')->nullable();
            $table->text('note')->nullable();
            $table->unsignedInteger('place')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
