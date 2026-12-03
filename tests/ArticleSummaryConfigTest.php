<?php
/**
 * Unit tests for ArticleSummaryExtension::handleConfigureAction()
 * 配置保存（自动总结开关 / 黑名单）的单元测试。
 */

namespace Tests;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../phpstan-bootstrap.php';
require_once __DIR__ . '/../extension.php';

/**
 * Test class for configuration saving.
 * 配置保存的测试类。
 */
class ArticleSummaryConfigTest extends TestCase
{
    protected function setUp(): void
    {
        \Minz_Request::$isPost = true;
        \Minz_Request::$params = [];
        \Minz_Request::$paramBoolean = [];
        \FreshRSS_Context::$user_conf = new class {
            public array $data = [];
            public function __set(string $k, $v): void { $this->data[$k] = $v; }
            public function __get(string $k) { return $this->data[$k] ?? null; }
            public bool $saved = false;
            public function save(): bool { $this->saved = true; return true; }
        };
    }

    protected function tearDown(): void
    {
        \Minz_Request::$isPost = false;
        \Minz_Request::$params = [];
        \Minz_Request::$paramBoolean = [];
        \FreshRSS_Context::$user_conf = null;
    }

    private function invokeConfigure(): void
    {
        (new \ArticleSummaryExtension())->handleConfigureAction();
    }

    /** Checked auto-summary + blacklist text are persisted. */
    public function testSavesAutoAndBlacklist(): void
    {
        \Minz_Request::$params = [
            'oai_url' => 'http://x', 'oai_key' => 'k', 'oai_model' => 'm',
            'oai_provider' => 'openai', 'oai_prompt' => 'p',
            'oai_summary_blacklist' => "  Foo\nBar  ",
        ];
        \Minz_Request::$paramBoolean = ['oai_auto_summary' => true];

        $this->invokeConfigure();

        $conf = \FreshRSS_Context::$user_conf;
        $this->assertTrue($conf->data['oai_auto_summary']);
        $this->assertSame("Foo\nBar", $conf->data['oai_summary_blacklist']);
        $this->assertTrue($conf->saved);
    }

    /** Unchecked => false even if a stray value were posted. */
    public function testUncheckedStoresFalse(): void
    {
        \Minz_Request::$params = ['oai_prompt' => 'p', 'oai_summary_blacklist' => ''];
        \Minz_Request::$paramBoolean = ['oai_auto_summary' => false];

        $this->invokeConfigure();

        $this->assertFalse(\FreshRSS_Context::$user_conf->data['oai_auto_summary']);
        $this->assertSame('', \FreshRSS_Context::$user_conf->data['oai_summary_blacklist']);
    }
}
