<?php
return array(
    'config' => array(
        'ai_provider' => '選擇AI提供商',
        'base_url' => '基礎URL (http(s)://oai.com/) 不需要\'v1\'',
        'api_key' => 'API密鑰',
        'model_name' => '模型名稱',
        'prompt' => '提示詞 (添加到內容前)',
        'default_prompt' => '請用中文繁體總結以下文章。保持簡潔但資訊豐富，突出關鍵點和主要思想。',
        'save' => '儲存',
        'openai' => 'OpenAI',
        'ollama' => 'Ollama',
        'gemini' => 'Gemini',
        'auto_summary' => '打開文章時自動總結',
        'auto_summary_help' => '開啟後，在普通視圖中打開文章時會自動開始總結。',
        'blacklist' => '自動總結黑名單（來源名稱，每行一條）',
        'blacklist_placeholder' => "例如：\n標題黨日報\n某來源名稱",
        'blacklist_help' => '名稱與某一行完全相同的來源不會被自動總結（手動「總結」按鈕仍可使用）。匹配不區分大小寫。'
    ),
    'button' => array(
        'summarize' => '總結'
    ),
    'status' => array(
        'loading' => '載入中...',
        'error' => '錯誤',
        'request_failed' => '請求失敗'
    )
);
