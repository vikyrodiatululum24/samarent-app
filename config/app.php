<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'Asia/Jakarta',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Reimbursement Token
    |--------------------------------------------------------------------------
    |
    | This token is used to access the public reimbursement form without
    | authentication. Change this to a secure random string in production.
    |
    */

    'reimbursement_token' => env('REIMBURSEMENT_TOKEN', 'reimbursement2026'),

    /*
    |--------------------------------------------------------------------------
    | BASTK Token
    |--------------------------------------------------------------------------
    |
    | Token untuk mengakses form BASTK publik (tanpa login) di /public/bastk.
    | Mengikuti pola yang sama dengan reimbursement token.
    |
    */

    'bastk_token' => env('BASTK_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | Public Form Security
    |--------------------------------------------------------------------------
    |
    | Konfigurasi keamanan untuk form publik (BASTK & reimbursement) yang
    | diakses tanpa login. Form publik wajib memakai token acak yang kuat;
    | token default kosong akan ditolak oleh middleware.
    |
    */

    'public_form' => [
        // Minimal panjang token yang dianggap aman.
        // Turunkan hanya kalau token memang dibuat acak & hanya untuk form internal.
        'min_token_length' => (int) env('PUBLIC_FORM_MIN_TOKEN_LENGTH', 24),

        // Header yang dipakai untuk menyimpan token di session/flash
        'token_session_key' => 'public_form_token',

        // Masa berlaku token (menit). 0 = tidak kedaluwarsa.
        'token_ttl' => (int) env('PUBLIC_FORM_TOKEN_TTL', 0),

        // Rate limit (request per menit) per endpoint publik
        'rate_limits' => [
            'search'  => (int) env('PUBLIC_FORM_SEARCH_RATE', 30),
            'store'   => (int) env('PUBLIC_FORM_STORE_RATE', 5),
            'create'  => (int) env('PUBLIC_FORM_CREATE_RATE', 30),
        ],

        // Batas minimal durasi form diisi sebelum boleh disubmit (detik).
        // Mencegah bot yang langsung POST tanpa membaca form.
        'min_fill_seconds' => (int) env('PUBLIC_FORM_MIN_FILL_SECONDS', 3),

        // Nama field honeypot (bot isi diam-diam, manusia tidak)
        'honeypot_field' => 'website_url',
    ],


];
