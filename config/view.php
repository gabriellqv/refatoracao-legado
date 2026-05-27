<?php

return [
    'paths' => storage_path('framework/views'),
    'compiled' => env('VIEW_COMPILED_PATH', realpath(storage_path('framework/views'))),
];
