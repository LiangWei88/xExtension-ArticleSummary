<?php
/**
 * ArticleSummaryExtension - FreshRSS extension for AI article summarization
 * ArticleSummaryExtension - 用于AI文章总结的FreshRSS插件
 */
final class ArticleSummaryExtension extends Minz_Extension
{
  /**
   * Content Security Policy settings
   * 内容安全策略设置
   */
  protected array $csp_policies = [
    'default-src' => '*',
  ];

  /**
   * Initialize the extension
   * 初始化插件
   */
  #[\Override]
  public function init(): void
  {
    // Register hook to add summary button to each article
    // 注册钩子，为每篇文章添加总结按钮
    // 使用字符串方式以兼容旧版本 FreshRSS
    $this->registerHook('entry_before_display', [$this, 'addSummaryButton']);
    
    // Register controller for handling summarization requests
    // 注册控制器以处理总结请求
    $this->registerController('ArticleSummary');
    
    // Register translations
    // 注册翻译文件
    $this->registerTranslates(__DIR__ . '/i18n');
    
    // Only set default prompt if not already set (null)
    // 仅当提示词尚未设置时（null）才设置默认值
    if (is_null(FreshRSS_Context::$user_conf->oai_prompt)) {
      FreshRSS_Context::$user_conf->oai_prompt = _t('ArticleSummary.config.default_prompt');
      FreshRSS_Context::$user_conf->save();
    }

    // Initialize new settings once so they are persisted with sensible defaults.
    // 首次初始化新设置的默认值并持久化。
    if (is_null(FreshRSS_Context::$user_conf->attributeBool('oai_auto_summary')) &&
        is_null(FreshRSS_Context::$user_conf->attributeString('oai_summary_blacklist'))) {
      FreshRSS_Context::$user_conf->oai_auto_summary = false;
      FreshRSS_Context::$user_conf->oai_summary_blacklist = '';
      FreshRSS_Context::$user_conf->save();
    }
    
    // Append static resources
    // 附加静态资源
    Minz_View::appendStyle($this->getFileUrl('style.css', 'css'));
    Minz_View::appendScript($this->getFileUrl('axios.js', 'js'));
    Minz_View::appendScript($this->getFileUrl('marked.js', 'js'));
    Minz_View::appendScript($this->getFileUrl('script.js', 'js'));
  }

  /**
   * Add summary button to article content
   * 向文章内容添加总结按钮
   * 
   * @param FreshRSS_Entry $entry The article entry
   * @return FreshRSS_Entry Modified article entry with summary button
   */
  public function addSummaryButton(FreshRSS_Entry $entry): FreshRSS_Entry
  {
    // Check if current request is for RSS feed
    // 检查当前请求是否为RSS feed
    if (Minz_Request::param('a') === 'rss') {
      return $entry; // Return original entry without modifying it for RSS
    }
    
    // Generate URL for summarization request
    // 生成总结请求的URL
    $url_summary = Minz_Url::display(array(
      'c' => 'ArticleSummary',
      'a' => 'summarize',
      'params' => array(
        'id' => $entry->id()
      )
    ));

    // Get translated texts
    // 获取翻译文本
    $summarizeText = _t('ArticleSummary.button.summarize');
    $loadingText = _t('ArticleSummary.status.loading');
    $errorText = _t('ArticleSummary.status.error');
    $requestFailedText = _t('ArticleSummary.status.request_failed');

    // Whether this article is eligible for automatic summarization when opened.
    // The frontend only auto-triggers when this data attribute is "1".
    // 该文章是否可在被打开时自动总结；前端仅在 data-auto="1" 时自动触发。
    $auto = $this->isAutoSummaryEnabled($entry) ? '1' : '0';

    // Add summary button and container to article content with translated texts as data attributes
    // 向文章内容添加总结按钮和容器，并将翻译文本作为data属性
    $entry->_content(
      '<div class="oai-summary-wrap">'
      . '<button data-request="' . $url_summary . '" '
      . 'data-auto="' . $auto . '" '
      . 'data-entry="' . htmlspecialchars($entry->id(), ENT_QUOTES, 'UTF-8') . '" '
      . 'data-summarize-text="' . $summarizeText . '" '
      . 'data-loading-text="' . $loadingText . '" '
      . 'data-error-text="' . $errorText . '" '
      . 'data-request-failed-text="' . $requestFailedText . '" '
      . 'class="oai-summary-btn">' . $summarizeText . '</button>'
      . '<div class="oai-summary-content"></div>'
      . '</div>'
      . $entry->content()
    );
    
    return $entry;
  }

  /**
   * Check whether the given entry should be auto-summarized when opened.
   * Requires the "auto summarize on open" setting to be enabled and the
   * entry's feed name not to be present in the blacklist.
   * 判断给定文章是否应在被打开时自动总结：需开启“打开文章自动总结”且其来源不在黑名单中。
   */
  public function isAutoSummaryEnabled(FreshRSS_Entry $entry): bool
  {
    $userConf = FreshRSS_Context::$user_conf;
    if ($userConf === null) {
      return false;
    }

    // NOTE: Do NOT use empty() / isset() on Minz_Configuration properties.
    // Minz_Configuration only implements __get/__set (no __isset), so empty()
    // always returns true for these magic properties.
    // 注意：不要对 Minz_Configuration 的属性使用 empty()/isset()。
    // 它只实现了 __get/__set（没有 __isset），因此 empty() 对这些魔术属性恒为 true。
    if ($userConf->attributeBool('oai_auto_summary') !== true) {
      return false;
    }

    $feed = $entry->feed();
    if ($feed === null) {
      return false;
    }

    $blacklist = $userConf->attributeString('oai_summary_blacklist') ?? '';
    return !self::feedNameInBlacklist($feed->name(true), $blacklist);
  }

  /**
   * Return true if the feed name matches any line of the blacklist.
   * Matching is per line, trimmed, case-insensitive and requires an exact
   * equality with the feed name.
   * 判断来源名称是否命中黑名单：逐行、去首尾空格、大小写不敏感、需与源名称完全相等。
   *
   * @param string $feedName Raw feed name
   * @param mixed  $blacklist Newline separated blacklist (may be null/string)
   */
  public static function feedNameInBlacklist(string $feedName, mixed $blacklist): bool
  {
    if (!is_string($blacklist) || $blacklist === '') {
      return false;
    }

    $needle = self::normalizeBlacklistLine($feedName);
    if ($needle === '') {
      return false;
    }

    foreach (preg_split('/\r\n|\r|\n/', $blacklist) ?: [] as $line) {
      if (self::normalizeBlacklistLine($line) === $needle) {
        return true;
      }
    }
    return false;
  }

  /**
   * Normalize a single blacklist line / feed name for comparison.
   * Trims surrounding whitespace and lowercases (multibyte aware when available).
   * 归一化用于比较的单行文本：去首尾空白并转小写（可用时按多字节处理）。
   */
  private static function normalizeBlacklistLine(string $value): string
  {
    $value = trim($value);
    if ($value === '') {
      return '';
    }
    if (function_exists('mb_strtolower')) {
      return mb_strtolower($value, 'UTF-8');
    }
    return strtolower($value);
  }

  /**
   * Handle configuration action
   * 处理配置动作
   */
  public function handleConfigureAction(): void {
    if (Minz_Request::isPost()) {
      // Get form inputs
      // 获取表单输入
      $oai_url = Minz_Request::param('oai_url', '');
      $oai_key = Minz_Request::param('oai_key', '');
      $oai_model = Minz_Request::param('oai_model', '');
      $oai_prompt = Minz_Request::param('oai_prompt', '');
      $oai_provider = Minz_Request::param('oai_provider', '');
      $oai_auto_summary = Minz_Request::paramBoolean('oai_auto_summary');
      $oai_summary_blacklist = Minz_Request::param('oai_summary_blacklist', '');
      
      // If prompt is empty string, set to null so default can be applied
      // 如果提示词为空字符串，则设置为null以便应用默认值
      if (trim($oai_prompt) === '') {
        $oai_prompt = null;
      }
      
      // Set the configuration values
      // 设置配置值
      FreshRSS_Context::$user_conf->oai_url = $oai_url;
      FreshRSS_Context::$user_conf->oai_key = $oai_key;
      FreshRSS_Context::$user_conf->oai_model = $oai_model;
      FreshRSS_Context::$user_conf->oai_prompt = $oai_prompt;
      FreshRSS_Context::$user_conf->oai_provider = $oai_provider;
      FreshRSS_Context::$user_conf->oai_auto_summary = $oai_auto_summary;
      FreshRSS_Context::$user_conf->oai_summary_blacklist = trim($oai_summary_blacklist);
      
      // Save the configuration
      // 保存配置
      FreshRSS_Context::$user_conf->save();
    }
  }
}
