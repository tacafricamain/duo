<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An invented clinic, with one of every kind of relationship that a form can save. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('field')->nullable();
            $table->boolean('is_working')->default(true);
            $table->timestamps();
        });

        Schema::create('clients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->nullable()->constrained();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('kind')->default('person');
            $table->string('company')->nullable();
            $table->date('born_on')->nullable();
            $table->dateTime('visits_at')->nullable();
            $table->time('call_at')->nullable();
            $table->decimal('balance', 10, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('wants_mail')->nullable();
            $table->text('notes')->nullable();
            $table->json('settings')->nullable();
            $table->json('languages')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('street')->nullable();
            $table->string('city');
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('sort')->default(0);
        });

        Schema::create('client_program', function (Blueprint $table): void {
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->string('added_by')->nullable();
            $table->unsignedInteger('place')->default(0);
            $table->primary(['client_id', 'program_id']);
        });

        Schema::create('tags', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });

        Schema::create('taggables', function (Blueprint $table): void {
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->morphs('taggable');
        });

        Schema::create('warnings', function (Blueprint $table): void {
            $table->id();
            $table->morphs('about');
            $table->string('text');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['warnings', 'taggables', 'tags', 'client_program', 'programs', 'addresses', 'clients', 'doctors'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
