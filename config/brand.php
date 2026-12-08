<?php

/*
| The business providing the knowledge base. Shown on the sign-in screens,
| in the admin sidebar and as "Provided by" in the client portal.
| Logos are bundled in public/images/brand; override with full URLs if needed.
*/

return [
    'name' => env('BRAND_NAME', 'AIC Technologies'),

    // Full-colour logo for light backgrounds (transparent PNG).
    'logo' => env('BRAND_LOGO_URL', '/images/brand/aic-technologies-logo.png'),

    // White logo for dark mode. Leave empty to show the colour logo in white instead.
    'logo_dark' => env('BRAND_LOGO_DARK_URL', '/images/brand/aic-technologies-logo-white.png'),

    // Square mark, used where the full logo won't fit (collapsed admin sidebar).
    'mark' => env('BRAND_MARK_URL', '/images/brand/aic-technologies-mark.png'),

    'url' => env('BRAND_URL', 'https://aictechnologies.com.au'),
];
