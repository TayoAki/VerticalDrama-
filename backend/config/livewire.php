<?php

declare(strict_types=1);

/*
| Only the settings Headcanon changes; Livewire's defaults fill in the rest.
| A top-level key here replaces Livewire's whole array for that key.
*/
return [

    /*
    | Staff upload Cut files (a 45–90 second 1080×1920 video is often 50–200 MB)
    | through the admin CMS, so temporary uploads may be up to 512 MB and take
    | up to 30 minutes. With more than one web replica, point the disk at
    | object storage (LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK) so every replica sees
    | the upload. PHP's upload_max_filesize and post_max_size must allow it too.
    */
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        'rules' => ['required', 'file', 'max:524288'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 30,
        'cleanup' => true,
    ],

];
