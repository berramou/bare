<?php

declare(strict_types=1);

return [
    // Loaded in this order by the layout, from public/assets: the last one wins.
    'stylesheets' => [
        // Simple.css 2.3.7, styles plain HTML. Remove the line to turn it off.
        '/css/vendor/simple.min.css',
        // Your own styles.
        '/css/style.css',
    ],
];
