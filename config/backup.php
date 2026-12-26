<?php

return [
    // Set these only after an administrator selects a private location outside this project.
    'directory' => env('BACKUP_PRIVATE_DIR'),
    'mysqldump_binary' => env('MYSQLDUMP_BINARY'),
    'mysql_binary' => env('MYSQL_BINARY'),
    'max_sql_bytes' => (int) env('BACKUP_MAX_SQL_BYTES', 2147483648),
];
