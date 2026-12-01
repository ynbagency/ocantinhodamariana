<?php
return ['meta' => [
    'enabled' => (bool) env('META_ENABLED', false),
    // Graph API versions are retired roughly two years after release: keep this current.
    'graph_version' => env('META_GRAPH_VERSION') ?: 'v25.0',
    'page_id' => env('META_PAGE_ID'),
    'instagram_business_id' => env('META_INSTAGRAM_BUSINESS_ID'),
    // Long-lived Page access token (pages_manage_posts, instagram_content_publish). Server secret: .env only.
    'access_token' => env('META_ACCESS_TOKEN'),
    'timeout' => (int) env('META_TIMEOUT', 30),
]];
