<?php

declare(strict_types=1);

/**
 * Seed data for the in-memory repository.
 *
 * Infrastructure detail: this is the "storage" shape, not the domain shape.
 * Passwords are bcrypt hashes of `admin` and `demo`.
 *
 * @return array<string, array{id: string, username: string, password_hash: string, auth_key: string, access_token: string}>
 */
return [
    '100' => [
        'id' => '100',
        'username' => 'admin',
        // password: admin
        'password_hash' => '$2y$13$gYAywKSkhfZDq9FLNdm7buKnvlRxDexf5xipSMAxQPDUxpaptmZJu',
        'auth_key' => 'test100key',
        'access_token' => '100-token',
    ],
    '101' => [
        'id' => '101',
        'username' => 'demo',
        // password: demo
        'password_hash' => '$2y$13$alRLq1PGVMlGYwS/Y3iy3ewQns1Z8ol8Iq6Zb5k7ZwEhblA1aL29y',
        'auth_key' => 'test101key',
        'access_token' => '101-token',
    ],
];
