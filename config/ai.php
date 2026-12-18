<?php
return [
    'base_url' => 'https://openrouter.ai/api/v1',
    'model' => 'openrouter/free',
    'fallbacks' => [
        'scaledown/toolcall:free',
        'google/gemma-4-26b-a4b-it:free',
        'z-ai/glm-5.3:free',
        'nvidia/nemotron-3.5-super-vl:free',
    ],
    'timeout' => 60,
    'connect_timeout' => 10,
    'max_steps' => 4,
    'max_message_length' => 500,
    'max_history' => 8,
    'max_results' => 10,
    'pending_ttl' => 600,
    'rate_limit' => 30,
    'rate_window' => 60,
    'temperature' => 0.2,
    'app_title' => 'IMS AI Assistant',
    'referer' => 'http://localhost/ims',
];
