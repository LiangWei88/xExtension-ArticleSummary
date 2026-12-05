<?php
return array(
    'config' => array(
        'ai_provider' => '选择AI提供商',
        'base_url' => '基础URL (http(s)://oai.com/) 不需要\'v1\'',
        'api_key' => 'API密钥',
        'model_name' => '模型名称',
        'prompt' => '提示词 (添加到内容前)',
        'default_prompt' => '请用中文总结以下文章。保持简洁但信息丰富，突出关键点和主要思想。',
        'save' => '保存',
        'openai' => 'OpenAI',
        'ollama' => 'Ollama',
        'gemini' => 'Gemini',
        'auto_summary' => '打开文章时自动总结',
        'auto_summary_help' => '开启后，在普通视图中打开文章时会自动开始总结。',
        'blacklist' => '自动总结黑名单（源名称，每行一条）',
        'blacklist_placeholder' => "例如：\n标题党日报\n某来源名称",
        'blacklist_help' => '名称与某一行完全相同的来源不会被自动总结（手动“总结”按钮仍可使用）。匹配不区分大小写。'
    ),
    'button' => array(
        'summarize' => '总结'
    ),
    'status' => array(
        'loading' => '加载中...',
        'error' => '错误',
        'request_failed' => '请求失败'
    )
);
