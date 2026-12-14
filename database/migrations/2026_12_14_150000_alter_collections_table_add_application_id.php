<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The sign-up an offer was sent to, if it was picked from the sign-ups
 * (hand-typed recipients have none)
 */
return new class extends Migration
{
  public function up(): void
  {
    Schema::table('collections', function (Blueprint $table) {
      $table->foreignId('application_id')->nullable()->after('estate_id')->constrained()->nullOnDelete();
    });
  }

  public function down(): void
  {
    Schema::table('collections', function (Blueprint $table) {
      $table->dropConstrainedForeignId('application_id');
    });
  }
};
