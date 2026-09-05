<?php
return ['token_minutes' => (int) env('TOKEN_TTL_MINUTES', 120), 'captcha' => env('CAPTCHA_ENABLED', true), 'registration' => env('REGISTRATION_ENABLED', false), 'allow_private_services' => env('ALLOW_PRIVATE_SERVICES', false)];
