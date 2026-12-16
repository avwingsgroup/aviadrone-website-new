<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Supported locales
    |--------------------------------------------------------------------------
    |
    | Every public URL is prefixed with one of these keys (/en, /es, ...).
    | To add a language: add an entry here, add lang/{key}/*.php files and
    | add the matching translations to the content seeder files.
    |
    */

    'locales' => [
        'en' => ['name' => 'English', 'native' => 'English', 'hreflang' => 'en', 'og' => 'en_GB', 'flag' => 'GB'],
        'es' => ['name' => 'Spanish', 'native' => 'Español', 'hreflang' => 'es', 'og' => 'es_ES', 'flag' => 'ES'],
        'de' => ['name' => 'German', 'native' => 'Deutsch', 'hreflang' => 'de', 'og' => 'de_DE', 'flag' => 'DE'],
        'fr' => ['name' => 'French', 'native' => 'Français', 'hreflang' => 'fr', 'og' => 'fr_FR', 'flag' => 'FR'],
        'pt' => ['name' => 'Portuguese', 'native' => 'Português', 'hreflang' => 'pt', 'og' => 'pt_PT', 'flag' => 'PT'],
    ],

    'default_locale' => 'en',

    /*
    | Appended to page titles ("Page title | Aviadrones"). Kept short so titles
    | fit the ~60 characters search engines display. Titles that already
    | contain "Aviadrones" are left as they are.
    */
    'title_suffix' => env('SITE_TITLE_SUFFIX', 'Aviadrones'),

    /*
    |--------------------------------------------------------------------------
    | Company facts (from the official company profile)
    |--------------------------------------------------------------------------
    |
    | These are fallbacks only. Editable values live in the "settings" and
    | "offices" tables and are managed from the admin area.
    |
    */

    'company' => [
        'name' => 'Aviadrones & Energy',
        'legal_name' => 'Aviadrones and Energy Ltd',
        'website' => 'https://aviadrones.com',
    ],

    'inquiry_email' => env('SITE_INQUIRY_EMAIL', 'info@aviadrones.com'),

    'google_analytics_id' => env('GOOGLE_ANALYTICS_ID'),

    'google_site_verification' => env('GOOGLE_SITE_VERIFICATION'),

    /*
    |--------------------------------------------------------------------------
    | Contact form protection
    |--------------------------------------------------------------------------
    */

    'inquiry' => [
        'max_attempts' => 5,          // submissions per window, per IP
        'decay_seconds' => 600,       // window length
        'min_fill_seconds' => 3,      // submissions faster than this are treated as bots
    ],

    /*
    |--------------------------------------------------------------------------
    | Review flags
    |--------------------------------------------------------------------------
    |
    | Content marked "needs review" (proposed mission, vision, values, the
    | unconfirmed Cameroon number, ...) shows a small badge to signed-in
    | admins, and to everyone when this flag is true (useful on staging).
    |
    */

    'show_review_flags' => env('SITE_SHOW_REVIEW_FLAGS', false),

    /*
    |--------------------------------------------------------------------------
    | Contact map tiles
    |--------------------------------------------------------------------------
    |
    | The office map loads the primary tile layer first. If none of its tiles
    | arrive within a few seconds (some networks block tile.openstreetmap.org)
    | it switches to the fallback layer. Check each provider's usage policy
    | before launch; see "Map tiles" in the README.
    |
    */

    'map' => [
        'primary' => [
            'url' => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
            'attribution' => env('MAP_TILE_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'),
        ],
        'fallback' => [
            'url' => env('MAP_TILE_FALLBACK_URL', 'https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png'),
            'attribution' => env('MAP_TILE_FALLBACK_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.fr/">OpenStreetMap France</a> &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Seeding
    |--------------------------------------------------------------------------
    |
    | Read through config (not env()) so "db:seed" also works on a server
    | where the configuration is cached by "artisan optimize".
    |
    | admin: the first administrator account. Without a password a random one
    | is generated and printed once.
    | overwrite_content: true resets all website content to the seed files
    | (overwrites admin edits). Keep false in production.
    |
    */

    'seed' => [
        'admin_email' => env('ADMIN_EMAIL', 'admin@aviadrones.com'),
        'admin_password' => env('ADMIN_PASSWORD'),
        'overwrite_content' => (bool) env('SEED_OVERWRITE_CONTENT', false),
    ],

];
