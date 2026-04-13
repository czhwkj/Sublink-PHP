<?php
/**
 * Rule Templates Configuration
 *
 * Predefined rule sets for different use cases
 */

return [
    // Minimal rule set - Basic rules
    'minimal' => [
        [
            'name' => 'Location:CN',
            'site_rules' => ['geosite:cn'],
            'ip_rules' => ['geoip:cn'],
            'outbound' => 'DIRECT',
            'priority' => 100,
        ],
        [
            'name' => 'Private',
            'site_rules' => ['geosite:private'],
            'ip_rules' => ['geoip:private'],
            'outbound' => 'DIRECT',
            'priority' => 90,
        ],
        [
            'name' => 'Non-China',
            'site_rules' => ['geosite:!cn'],
            'ip_rules' => ['geoip:!cn'],
            'outbound' => 'PROXY',
            'priority' => 80,
        ],
    ],

    // Balanced rule set - Common rules
    'balanced' => [
        [
            'name' => 'Ad Block',
            'site_rules' => ['category-ads-all'],
            'ip_rules' => [],
            'outbound' => 'REJECT',
            'priority' => 200,
        ],
        [
            'name' => 'Private',
            'site_rules' => ['geosite:private'],
            'ip_rules' => ['geoip:private'],
            'outbound' => 'DIRECT',
            'priority' => 190,
        ],
        [
            'name' => 'Location:CN',
            'site_rules' => ['geosite:cn'],
            'ip_rules' => ['geoip:cn'],
            'outbound' => 'DIRECT',
            'priority' => 180,
        ],
        [
            'name' => 'AI Services',
            'site_rules' => ['openai', 'anthropic', 'perplexity'],
            'ip_rules' => [],
            'outbound' => 'PROXY',
            'priority' => 170,
        ],
        [
            'name' => 'Streaming',
            'site_rules' => ['netflix', 'youtube', 'disney', 'spotify', 'twitch'],
            'ip_rules' => [],
            'outbound' => 'PROXY',
            'priority' => 160,
        ],
        [
            'name' => 'Google',
            'site_rules' => ['google'],
            'ip_rules' => ['geoip:google'],
            'outbound' => 'PROXY',
            'priority' => 150,
        ],
        [
            'name' => 'Telegram',
            'site_rules' => ['telegram'],
            'ip_rules' => [],
            'outbound' => 'PROXY',
            'priority' => 140,
        ],
        [
            'name' => 'Github',
            'site_rules' => ['github', 'githubusercontent'],
            'ip_rules' => [],
            'outbound' => 'PROXY',
            'priority' => 130,
        ],
        [
            'name' => 'Non-China',
            'site_rules' => ['geosite:!cn'],
            'ip_rules' => ['geoip:!cn'],
            'outbound' => 'PROXY',
            'priority' => 100,
        ],
    ],

    // Comprehensive rule set - All rules
    'comprehensive' => [
        [
            'name' => 'Ad Block',
            'site_rules' => ['category-ads-all'],
            'ip_rules' => [],
            'outbound' => 'REJECT',
            'priority' => 300,
        ],
        [
            'name' => 'Private',
            'site_rules' => ['geosite:private'],
            'ip_rules' => ['geoip:private'],
            'outbound' => 'DIRECT',
            'priority' => 290,
        ],
        [
            'name' => 'Location:CN',
            'site_rules' => ['geosite:cn'],
            'ip_rules' => ['geoip:cn'],
            'outbound' => 'DIRECT',
            'priority' => 280,
        ],
        [
            'name' => 'AI Services',
            'site_rules' => ['openai', 'anthropic', 'perplexity', 'claude', 'chatgpt'],
            'ip_rules' => [],
            'outbound' => 'PROXY',
            'priority' => 270,
        ],
        [
            'name' => 'Streaming',
            'site_rules' => [
                'netflix', 'youtube', 'disney', 'spotify', 'twitch',
                'hulu', 'hbo', 'primevideo', 'appletv'
            ],
            'ip_rules' => [],
            'outbound' => 'PROXY',
            'priority' => 260,
        ],
        [
            'name' => 'Google',
            'site_rules' => ['google', 'gmail', 'googleapis'],
            'ip_rules' => ['geoip:google'],
            'outbound' => 'PROXY',
            'priority' => 250,
        ],
        [
            'name' => 'Telegram',
            'site_rules' => ['telegram'],
            'ip_rules' => [],
            'outbound' => 'PROXY',
            'priority' => 240,
        ],
        [
            'name' => 'Twitter/X',
            'site_rules' => ['twitter', 'x.com'],
            'ip_rules' => [],
            'outbound' => 'PROXY',
            'priority' => 230,
        ],
        [
            'name' => 'Facebook',
            'site_rules' => ['facebook', 'instagram', 'whatsapp', 'messenger'],
            'ip_rules' => [],
            'outbound' => 'PROXY',
            'priority' => 220,
        ],
        [
            'name' => 'Github',
            'site_rules' => ['github', 'githubusercontent', 'githubassets'],
            'ip_rules' => [],
            'outbound' => 'PROXY',
            'priority' => 210,
        ],
        [
            'name' => 'Microsoft',
            'site_rules' => ['microsoft', 'office365', 'onedrive', 'outlook'],
            'ip_rules' => [],
            'outbound' => 'PROXY',
            'priority' => 200,
        ],
        [
            'name' => 'Apple',
            'site_rules' => ['apple', 'icloud', 'itunes'],
            'ip_rules' => [],
            'outbound' => 'PROXY',
            'priority' => 190,
        ],
        [
            'name' => 'Speedtest',
            'site_rules' => ['speedtest'],
            'ip_rules' => [],
            'outbound' => 'DIRECT',
            'priority' => 180,
        ],
        [
            'name' => 'Non-China',
            'site_rules' => ['geosite:!cn'],
            'ip_rules' => ['geoip:!cn'],
            'outbound' => 'PROXY',
            'priority' => 100,
        ],
    ],
];
