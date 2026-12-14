<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sign-ups (Anmeldungen) from an estate's website, e.g. kornhaus-roetelstrasse.ch.
 * Same shape as interessenten.aporta-stiftung.ch, with the estate's own rooms,
 * floors and exteriors as the housing wish. Employer and current housing are
 * columns of the applicant (one each per person).
 */
return new class extends Migration
{
  public function up(): void
  {
    Schema::create('applications', function (Blueprint $table) {
      $table->id();
      $table->uuid('uuid')->unique();
      $table->foreignId('estate_id')->constrained();

      $table->boolean('shares_apartment');
      $table->date('earliest_move_in');
      $table->decimal('max_gross_rent', 8, 2);
      $table->json('exteriors');

      $table->unsignedTinyInteger('total_persons');
      $table->unsignedTinyInteger('adults_count');
      $table->unsignedTinyInteger('children_count')->default(0);
      $table->boolean('all_children_live_constantly')->nullable();
      $table->boolean('has_pets');
      $table->string('pets_description', 200)->nullable();
      $table->boolean('has_car');
      $table->unsignedTinyInteger('car_count')->nullable();
      $table->boolean('needs_parking')->nullable();
      $table->text('remarks')->nullable();

      $table->string('submission_id', 48)->unique();
      $table->string('submitted_ip', 45);
      $table->string('submitted_user_agent', 512);
      $table->dateTime('submitted_at');

      $table->timestamps();
      $table->softDeletes();

      $table->index(['estate_id', 'submitted_at']);
    });

    Schema::create('applicants', function (Blueprint $table) {
      $table->id();
      $table->foreignId('application_id')->constrained()->cascadeOnDelete();
      $table->string('role', 20);
      $table->unsignedTinyInteger('position');

      $table->string('salutation', 10);
      $table->string('first_name', 100);
      $table->string('last_name', 100)->index();
      $table->string('street', 200)->nullable();
      $table->string('street_number', 20)->nullable();
      $table->string('postal_code', 10)->nullable();
      $table->string('city', 100)->nullable();
      $table->boolean('same_address_as_main')->nullable();
      $table->string('relationship_to_main', 30)->nullable();
      $table->date('birth_date');
      $table->string('marital_status', 30);
      $table->char('nationality', 2);
      $table->string('place_of_origin', 100)->nullable();
      $table->string('residence_permit', 5)->nullable();
      $table->date('swiss_residence_since')->nullable();
      $table->string('mobile_phone', 30);
      $table->string('landline_phone', 30)->nullable();
      $table->string('email', 255)->index();
      $table->string('occupation', 200);
      $table->string('employment_status', 30);
      $table->boolean('debt_enforcement_last_2y');

      $table->string('employer_name', 200)->nullable();
      $table->unsignedTinyInteger('employer_workload_percent')->nullable();
      $table->string('employer_income_bracket', 20)->nullable();

      $table->string('tenant_role', 20);
      $table->boolean('terminated_by_landlord');
      $table->text('termination_reason')->nullable();
      $table->string('landlord_name', 200);
      $table->string('landlord_contact_person', 200)->nullable();
      $table->string('landlord_phone', 30)->nullable();

      $table->timestamps();

      $table->unique(['application_id', 'position']);
    });

    Schema::create('application_children', function (Blueprint $table) {
      $table->id();
      $table->foreignId('application_id')->constrained()->cascadeOnDelete();
      $table->unsignedTinyInteger('position');
      $table->unsignedSmallInteger('birth_year');
      $table->timestamps();

      $table->unique(['application_id', 'position']);
    });

    Schema::create('application_room', function (Blueprint $table) {
      $table->foreignId('application_id')->constrained()->cascadeOnDelete();
      $table->foreignId('room_id')->constrained();
      $table->primary(['application_id', 'room_id']);
    });

    Schema::create('application_floor', function (Blueprint $table) {
      $table->foreignId('application_id')->constrained()->cascadeOnDelete();
      $table->foreignId('floor_id')->constrained();
      $table->primary(['application_id', 'floor_id']);
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('application_floor');
    Schema::dropIfExists('application_room');
    Schema::dropIfExists('application_children');
    Schema::dropIfExists('applicants');
    Schema::dropIfExists('applications');
  }
};
