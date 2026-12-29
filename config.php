<?php

return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'ranlanka_admin',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'uploads' => [
        'deals' => 'uploads/deals',
        'ticker' => 'uploads/ticker',
    ],
    'security' => [
        // Only trust forwarding headers when REMOTE_ADDR matches one of these proxies.
        // Add your load balancer/reverse-proxy IPs or CIDR ranges here.
        'trusted_proxies' => [],
    ],
];
