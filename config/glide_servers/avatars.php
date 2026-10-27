<?php

return [

    // Source filesystem
    // can be the name of a disk in the filesystem
    // or the name of a driver supported by the filesystem
    'source' => 'local',

    // Source filesystem path prefix
    'source_path_prefix' => '/users/avatars',

    // Cache filesystem
    // can be the name of a disk in the filesystem
    // or the name of a driver supported by the filesystem
    'cache' => 'local',

    // Cache filesystem path prefix
    'cache_path_prefix' => '/users/avatars/.cache',

    // Group cached images into subfolders per source image
    'group_cache_in_folders' => true,

    // Append the file extension to cached image paths
    'cache_with_file_extensions' => false,

    // Temporary directory used when reading EXIF data (null: system temp dir)
    'temp_dir' => null,

    // Image driver (gd or imagick)
    'driver' => env('GLIDE_IMAGE_DRIVER', 'gd'),

    // Image size limit
    'max_image_size' => 2000 * 2000,

    // Secure your Glide image server with HTTP signatures
    'signatures' => true,

    // Sign Key - A 128 character (or larger) signing key is recommended
    'sign_key' => env('GLIDE_SIGN_KEY'),

    // Base URL of the avatars
    'base_url' => '/utilisateurs/avatars',

    // Preset image manipulations
    // see https://glide.thephpleague.com/2.0/config/defaults-and-presets/
    'presets' => [

        'xxs' => [
            'w' => 23,
            'h' => 23,
            'fit' => 'crop',
        ],

        'xs' => [
            'w' => 35,
            'h' => 35,
            'fit' => 'crop',
        ],

        'sm' => [
            'w' => 90,
            'h' => 90,
            'fit' => 'crop',
        ],

        'md' => [
            'w' => 180,
            'h' => 180,
            'fit' => 'crop',
        ],

        'lg' => [
            'w' => 360,
            'h' => 360,
            'fit' => 'crop',
        ],
    ],
];
