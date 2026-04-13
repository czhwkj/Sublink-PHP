<?php
/**
 * Application Configuration
 */

return [
    // Application settings
    'app_name' => 'Sublink PHP',
    'version' => '1.0.0',
    'debug' => getenv('APP_DEBUG') === 'true' ?: false,

    // Timezone
    'timezone' => 'Asia/Shanghai',

    // Storage settings
    'storage' => [
        'driver' => getenv('STORAGE_DRIVER') ?: 'redis', // redis, file, memory
        'redis' => [
            'scheme' => 'tcp',
            'host' => getenv('REDIS_HOST') ?: '127.0.0.1',
            'port' => getenv('REDIS_PORT') ?: 6379,
            'password' => getenv('REDIS_PASSWORD') ?: null,
            'database' => getenv('REDIS_DATABASE') ?: 0,
        ],
        'file' => [
            'path' => __DIR__ . '/../../storage',
        ],
    ],

    // Short link settings
    'short_link' => [
        'default_ttl' => 2592000, // 30 days in seconds
        'code_length' => 7,
        'max_retry' => 10, // Max retry times for code conflict
    ],

    // Template settings
    'template' => [
        'max_size' => 1048576, // 1MB
        'allowed_types' => ['clash', 'singbox', 'surge', 'xray'],
    ],

    // Parser settings
    'parser' => [
        'timeout' => 10, // HTTP timeout in seconds
        'max_nodes' => 1000, // Max nodes per subscription
        'user_agent' => 'Sublink-PHP/1.0',
    ],

    // Rule settings
    'rules' => [
        'default_set' => 'minimal',
        'custom_rules_max' => 100, // Max custom rules
    ],

    // API rate limiting
    'rate_limit' => [
        'enabled' => true,
        'requests_per_minute' => 100,
    ],
];
