<?php
return array(
    'config' => array(
        'ai_provider' => 'Choose AI Provider',
        'base_url' => 'Base URL (http(s)://oai.com/) without \'v1\'',
        'api_key' => 'API Key',
        'model_name' => 'Model Name',
        'prompt' => 'Prompt (add before content)',
        'default_prompt' => 'Please summarize the following article in English. Keep it concise but informative, highlighting the key points and main ideas.',
        'save' => 'Save',
        'openai' => 'OpenAI',
        'ollama' => 'Ollama',
        'gemini' => 'Gemini',
        'auto_summary' => 'Automatically summarize when an article is opened',
        'auto_summary_help' => 'When enabled, the summary starts automatically as soon as you open an article in the normal view.',
        'blacklist' => 'Auto-summary blacklist (feed names, one per line)',
        'blacklist_placeholder' => "e.g.\nTechCrunch\nExample Feed",
        'blacklist_help' => 'Feeds whose name exactly matches a line here will not be auto-summarized. The manual summarize button still works for them. Match is case-insensitive.'
    ),
    'button' => array(
        'summarize' => 'Summarize'
    ),
    'status' => array(
        'loading' => 'Loading...',
        'error' => 'Error',
        'request_failed' => 'Request Failed'
    )
);
