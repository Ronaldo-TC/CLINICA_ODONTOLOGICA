<?php

return [
    'qa' => [
        'user' => env('CLINICA_QA_USER', env('CLINICA_ODONTOLOGICA_QA_USER')),
        'ip' => env('CLINICA_QA_IP'),
        'login_limit' => (int) env('CLINICA_QA_LOGIN_LIMIT', 120),
    ],
    'seed_admin_password' => env('CLINICA_SEED_ADMIN_PASSWORD'),
    'respaldo' => [
        'binario' => env('CLINICA_MYSQLDUMP', 'mysqldump'),
        'password' => env('CLINICA_BACKUP_PASSWORD'),
        'hora' => env('CLINICA_BACKUP_HORA', '02:00'),
    ],
];
