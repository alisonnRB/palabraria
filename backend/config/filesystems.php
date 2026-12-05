<?php

return [
    'disks' => [
        'uploads' => [
            'driver' => 'local',
            'root' => env('UPLOAD_DIR', '/var/uploads'),
            'visibility' => 'public',
            'throw' => true,
        ],
    ],
];
