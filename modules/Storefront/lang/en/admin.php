<?php

return [
    'cookies' => [
        'title' => 'Cookies',
        'intro' => 'The shop itself only uses necessary cookies (login, cart), which need no consent. If you add an analytics or marketing code, customers will see a cookie bar and the code loads only after they consent.',
        'enabled' => 'Show the cookie bar',
        'enabled_help' => 'Turn on if your theme or another add-on uses optional cookies. The bar shows automatically when you add a code below.',
        'codes' => 'Custom code',
        'codes_help' => 'Runs only after consent to the given category.',
        'analytics_code' => 'Analytics code',
        'analytics_code_help' => 'E.g. Google Analytics or Matomo (the whole snippet including <script>). Loads only after consent to analytics cookies.',
        'marketing_code' => 'Marketing code',
        'marketing_code_help' => 'E.g. Meta Pixel or Google Ads. Loads only after consent to marketing cookies.',
    ],

    'settings_tiles' => [
        'cookies' => [
            'description' => 'Cookie consent banner and cookie categories.',
            'keywords' => 'cookies consent banner',
        ],
    ],
];
