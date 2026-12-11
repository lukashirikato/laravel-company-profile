<?php

return [
    'mysqldump_path' => env('MYSQLDUMP_PATH', 'mysqldump'),

    'directory' => env('DB_BACKUP_PATH', storage_path('app/backups')),

    'keep_days' => (int) env('DB_BACKUP_KEEP_DAYS', 14),
];
