<?php

declare(strict_types=1);

if (getenv('VERCEL')) {
    $storagePath = '/tmp/storage';

    foreach ([
        $storagePath,
        $storagePath.'/app',
        $storagePath.'/framework/cache/data',
        $storagePath.'/framework/sessions',
        $storagePath.'/framework/views',
        $storagePath.'/logs',
    ] as $directory) {
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
    }
}

require __DIR__.'/../public/index.php';
