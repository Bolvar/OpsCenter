<?php

return [

    'ai' => [
        'provider' => env('AI_PROVIDER', 'stub'),
        'api_key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL', 'gpt-4o-mini'),
        'base_url' => env('AI_BASE_URL', 'https://api.openai.com/v1'),
        'timeout' => (int) env('AI_TIMEOUT', 120),
    ],

    'git' => [
        'workspace_path' => storage_path('app/git-workspaces'),
        'protected_branches' => ['main', 'master', 'develop', 'staging', 'production'],
    ],

    'patch' => [
        'blocked_paths' => [
            '.env',
            '.env.*',
            'docker-compose.yml',
            'docker-compose.*.yml',
            'Dockerfile',
            'Dockerfile.*',
            'storage/*',
            'vendor/*',
            'node_modules/*',
            '.git/*',
            '*.pem',
            '*.key',
            '*.p12',
            '*secret*',
            '*credential*',
        ],
        'suspicious_shell_patterns' => [
            '/\brm\s+-rf\b/i',
            '/\bcurl\s+.*\|\s*(bash|sh)\b/i',
            '/\bwget\s+.*\|\s*(bash|sh)\b/i',
            '/\beval\s*\(/i',
            '/\bexec\s*\(/i',
            '/>\s*\/etc\//i',
            '/\bchmod\s+[0-7]*777\b/i',
        ],
        'max_deletion_lines' => 200,
    ],

    'default_allowed_incident_types' => [
        'system',
        'database',
        'integration',
        'automation',
    ],

    'default_blocked_autofix_types' => [
        'security',
        'business',
        'network',
    ],

];
