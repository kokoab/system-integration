<?php

// Settings specific to the Student Information System.
return [
    'administrator' => [
        'id_number' => env('ADMIN_ID_NUMBER', 'ADMIN-0001'),
        'name' => env('ADMIN_NAME', 'Administrator'),
        // No default on purpose: the seeder stops if this is empty.
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Shared password for the invented demo students and teachers, listed in the README.
    'demo_password' => 'demo-password',

    'grades' => [
        'lowest' => 1.00,
        'highest' => 5.00,
    ],

    'join_code' => [
        'length' => 6,
        // 32 symbols without 0, O, 1 and I, which are easy to misread.
        'alphabet' => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789',
    ],

    // Rows per page on every paged list.
    'per_page' => 20,
];
