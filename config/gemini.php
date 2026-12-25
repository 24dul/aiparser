<?php

return [
    'api_key'           => env('GROQ_API_KEY', ''),
    'model'             => env('GROQ_MODEL', 'qwen/qwen3.8-27b'),
    'fallback_models'   => array_values(array_filter(array_map('trim', explode(',', env(
        'GROQ_FALLBACK_MODELS',
        'openai/gpt-oss-20b,openai/gpt-oss-120b'
    ))))),
    'max_tokens'        => (int) env('GROQ_MAX_TOKENS', 8192),
    'wa_webhook_secret' => env('WA_WEBHOOK_SECRET', 'rwwd_secret_token_2026'),
];
