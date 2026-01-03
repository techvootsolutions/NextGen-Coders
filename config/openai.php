<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OpenAI API Key and Organization
    |--------------------------------------------------------------------------
    |
    | Here you may specify your OpenAI API Key and organization. This will be
    | used to authenticate with the OpenAI API - you can find your API key
    | and organization on your OpenAI dashboard, at https://openai.com.
    */

    'api_key' => env('OPENAI_API_KEY', ''),
    'organization' => env('OPENAI_ORGANIZATION'),

    /*
    |--------------------------------------------------------------------------
    | OpenAI API Project
    |--------------------------------------------------------------------------
    |
    | Here you may specify your OpenAI API project. This is used optionally in
    | situations where you are using a legacy user API key and need association
    | with a project. This is not required for the newer API keys.
    */

    'project' => env('OPENAI_PROJECT'),

    /*
    |--------------------------------------------------------------------------
    | OpenAI API Base URI
    |--------------------------------------------------------------------------
    |
    | Here you may specify a custom base URI for the OpenAI API. This is useful
    | if you are using a proxy or a custom endpoint. By default, we will use
    | the official OpenAI API endpoint.
    */

    'base_uri' => env('OPENAI_BASE_URI'),

    /*
    |--------------------------------------------------------------------------
    | OpenAI API Request Timeout
    |--------------------------------------------------------------------------
    |
    | Here you may specify the timeout for OpenAI API requests in seconds.
    | The default timeout is 60 seconds.
    */

    'request_timeout' => env('OPENAI_REQUEST_TIMEOUT', 60),

];

