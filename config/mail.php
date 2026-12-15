<?php

// Only what differs from Laravel's defaults
return [

    // Kill switch: MAIL_DISABLED=true sends every mail (offers, replies,
    // confirmations, password resets) to the log instead of the server
    'default' => env('MAIL_DISABLED', false) ? 'log' : env('MAIL_MAILER', 'log'),

];
