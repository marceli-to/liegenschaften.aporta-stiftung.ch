<?php

return [

  /*
  |--------------------------------------------------------------------------
  | Company name
  |--------------------------------------------------------------------------
  |
  */

  'company' => env('APORTA_COMPANY_NAME', 'à Porta Stiftung'),

  /*
  |--------------------------------------------------------------------------
  | E-Mail settings
  |--------------------------------------------------------------------------
  |
  */

  'email' => [
    'from' => env('MAIL_FROM_ADDRESS', 'marcel@jamon.digital'),
    'reply_to' => env('APORTA_REPLY_TO'),
  ],

  /*
  |--------------------------------------------------------------------------
  | Domain
  |--------------------------------------------------------------------------
  |
  */

  'domain' => env('APORTA_DOMAIN', 'https://liegenschaften.aporta-stiftung.ch'),

  /*
  |--------------------------------------------------------------------------
  | Admin domain
  |--------------------------------------------------------------------------
  |
  | Host the admin routes are registered on. The same in every domain's .env,
  | so each domain's route cache knows it.
  |
  */

  'admin_domain' => env('ADMIN_DOMAIN', 'liegenschaften.aporta-stiftung.ch'),

  /*
  |--------------------------------------------------------------------------
  | Chunk size for cron jobs
  |--------------------------------------------------------------------------
  |
  */

  'cron_chunk_size' => 3,

  /*
  |--------------------------------------------------------------------------
  | Deadline in days for offers
  |--------------------------------------------------------------------------
  |
  */

  'deadline_offer' => '+5 days',

  /*
  |--------------------------------------------------------------------------
  | Intake API key
  |--------------------------------------------------------------------------
  |
  | SHA-256 hash of the bearer key the estate websites send with their
  | sign-ups (POST /api/v1/applications, admin domain). Only the admin .env
  | needs it. `php artisan intake:key` makes a new key and its hash.
  |
  */

  'intake_api_key_hash' => env('INTAKE_API_KEY_HASH'),
]
?>