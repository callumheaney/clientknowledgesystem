<?php

/*
| The business providing the knowledge base. Shown on the sign-in screens,
| in the admin sidebar and as "Provided by" in the client portal.
*/

return [
    'name' => env('BRAND_NAME', 'AIC Technologies'),

    // A transparent logo designed for light backgrounds. In dark mode it's shown in white.
    'logo' => env('BRAND_LOGO_URL', 'https://aictechnologies.com.au/wp-content/uploads/2017/07/AIC-Technologies-Primary-Logo.png'),

    'url' => env('BRAND_URL', 'https://aictechnologies.com.au'),
];
