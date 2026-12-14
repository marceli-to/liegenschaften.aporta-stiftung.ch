<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * A new key for the estate websites' sign-ups: the key goes into the
 * website's .env, its hash into the admin .env (INTAKE_API_KEY_HASH)
 */

class IntakeKey extends Command
{
  protected $signature = 'intake:key';

  protected $description = 'Make a new intake API key and its SHA-256 hash';

  public function handle(): int
  {
    $key = Str::random(64);
    $this->line('Website .env:  INTAKE_API_KEY=' . $key);
    $this->line('Admin .env:    INTAKE_API_KEY_HASH=' . hash('sha256', $key));
    return self::SUCCESS;
  }
}
