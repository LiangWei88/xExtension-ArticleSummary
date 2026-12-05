<?php
/**
 * Unit tests for ArticleSummaryExtension::isAutoSummaryEnabled()
 * 自动总结启用判定的单元测试。
 */

namespace Tests;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../phpstan-bootstrap.php';
require_once __DIR__ . '/../extension.php';

/**
 * Test class for the auto-summary gate.
 * 自动总结开关判定的测试类。
 */
class ArticleSummaryAutoSummaryTest extends TestCase
{
    protected function tearDown(): void
    {
        // Reset the mocked user configuration between tests.
        \FreshRSS_Context::$user_conf = null;
    }

    /**
     * Build a fake entry whose feed reports the given name (or null feed).
     * 构造一个其来源返回指定名称（或空来源）的假文章。
     */
    private function makeEntry(?string $feedName): \FreshRSS_Entry
    {
        $feed = $feedName === null ? null : new class($feedName) extends \FreshRSS_Feed {
            private string $n;
            public function __construct(string $n) { $this->n = $n; }
            public function name(bool $raw = false): string { return $this->n; }
        };

        return new class($feed) extends \FreshRSS_Entry {
            private ?\FreshRSS_Feed $f;
            public function __construct(?\FreshRSS_Feed $f) { $this->f = $f; }
            public function feed(): ?\FreshRSS_Feed { return $this->f; }
        };
    }

    private function setUserConf(bool $auto, string $blacklist = ''): void
    {
        \FreshRSS_Context::$user_conf = new class($auto, $blacklist) {
            private array $data;
            public function __construct(bool $auto, string $blacklist)
            {
                $this->data = [
                    'oai_auto_summary' => $auto,
                    'oai_summary_blacklist' => $blacklist,
                ];
            }
            public function attributeBool(string $k): ?bool
            {
                $v = $this->data[$k] ?? null;
                return is_bool($v) ? $v : null;
            }
            public function attributeString(string $k): ?string
            {
                $v = $this->data[$k] ?? null;
                return is_string($v) ? $v : null;
            }
        };
    }

    /** Auto disabled => never auto-summarize. */
    public function testDisabledReturnsFalse(): void
    {
        $this->setUserConf(false);
        $ext = new \ArticleSummaryExtension();
        $this->assertFalse($ext->isAutoSummaryEnabled($this->makeEntry('TechCrunch')));
    }

    /** Auto enabled and feed not blacklisted => true. */
    public function testEnabledNotBlacklistedReturnsTrue(): void
    {
        $this->setUserConf(true, "Foo\nBar");
        $ext = new \ArticleSummaryExtension();
        $this->assertTrue($ext->isAutoSummaryEnabled($this->makeEntry('TechCrunch')));
    }

    /** Auto enabled but feed is blacklisted => false. */
    public function testEnabledBlacklistedReturnsFalse(): void
    {
        $this->setUserConf(true, "Foo\nTechCrunch");
        $ext = new \ArticleSummaryExtension();
        $this->assertFalse($ext->isAutoSummaryEnabled($this->makeEntry('TechCrunch')));
    }

    /** Blacklist match is case-insensitive and trimmed. */
    public function testBlacklistIsCaseAndWhitespaceInsensitive(): void
    {
        $this->setUserConf(true, "  techcrunch  ");
        $ext = new \ArticleSummaryExtension();
        $this->assertFalse($ext->isAutoSummaryEnabled($this->makeEntry('TechCrunch')));
    }

    /** No feed object => cannot decide eligibility => false. */
    public function testMissingFeedReturnsFalse(): void
    {
        $this->setUserConf(true);
        $ext = new \ArticleSummaryExtension();
        $this->assertFalse($ext->isAutoSummaryEnabled($this->makeEntry(null)));
    }

    /** Null user configuration => false (never fatal). */
    public function testNullUserConfReturnsFalse(): void
    {
        \FreshRSS_Context::$user_conf = null;
        $ext = new \ArticleSummaryExtension();
        $this->assertFalse($ext->isAutoSummaryEnabled($this->makeEntry('TechCrunch')));
    }

    /**
     * Regression: Minz_Configuration implements __get/__set but NOT __isset,
     * so empty()/$conf->x is always true and isset() always false.
     * The gate must use attributeBool(), which works correctly.
     * 回归测试：Minz_Configuration 只实现 __get/__set（无 __isset），
     * 导致 empty() 恒为 true。必须用 attributeBool() 判断。
     */
    public function testDoesNotRelyOnEmptyForMagicProperties(): void
    {
        $conf = new class {
            private array $data = [
                'oai_auto_summary' => true,
                'oai_summary_blacklist' => '',
            ];
            // Only magic accessors, like Minz_Configuration: no __isset.
            public function __get(string $k) { return $this->data[$k] ?? null; }
            public function attributeBool(string $k): ?bool
            {
                $v = $this->data[$k] ?? null;
                return is_bool($v) ? $v : null;
            }
            public function attributeString(string $k): ?string
            {
                $v = $this->data[$k] ?? null;
                return is_string($v) ? $v : null;
            }
        };

        // Sanity check that this object reproduces the trap.
        $this->assertTrue(empty($conf->oai_auto_summary), 'precondition: empty() is broken for magic props');
        $this->assertFalse(isset($conf->oai_auto_summary), 'precondition: isset() is broken for magic props');

        \FreshRSS_Context::$user_conf = $conf;
        $ext = new \ArticleSummaryExtension();
        $this->assertTrue(
            $ext->isAutoSummaryEnabled($this->makeEntry('TechCrunch')),
            'auto-summary must still be enabled despite empty() returning true'
        );
    }
}
