<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Catalog Image Upload & Processing Technical Bounds
    |--------------------------------------------------------------------------
    |
    | Safe technical defaults while OQ-013 remains pending business confirmation.
    | All paths are stored relative to the configured Laravel Storage disk.
    |
    */
    'image_disk' => env('CATALOG_IMAGE_DISK', 'public'),
    'image_max_size_kb' => 5120, // 5 MB
    'image_max_width' => 4096,
    'image_max_height' => 4096,
    'image_max_files_per_upload' => 10,
    'image_webp_quality' => 82,
];
