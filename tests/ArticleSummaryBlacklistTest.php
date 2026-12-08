<?php
/**
 * Unit tests for the auto-summary blacklist matching logic.
 * 自动总结黑名单匹配逻辑的单元测试。
 */

namespace Tests;

use PHPUnit\Framework\TestCase;

// 加载 bootstrap 文件中的模拟类
require_once __DIR__ . '/../phpstan-bootstrap.php';

// 加载主要的类文件
require_once __DIR__ . '/../extension.php';

/**
 * Test class for ArticleSummaryExtension::feedNameInBlacklist()
 */
class ArticleSummaryBlacklistTest extends TestCase
{
    /**
     * An empty / non-string blacklist never matches.
     * 空或非字符串黑名单永不命中。
     */
    public function testEmptyBlacklistNeverMatches(): void
    {
        $this->assertFalse(\ArticleSummaryExtension::feedNameInBlacklist('TechCrunch', ''));
        $this->assertFalse(\ArticleSummaryExtension::feedNameInBlacklist('TechCrunch', null));
        $this->assertFalse(\ArticleSummaryExtension::feedNameInBlacklist('TechCrunch', 123));
    }

    /**
     * Exact feed name on a single line matches.
     * 单行精确匹配源名称。
     */
    public function testExactNameMatches(): void
    {
        $this->assertTrue(\ArticleSummaryExtension::feedNameInBlacklist('TechCrunch', 'TechCrunch'));
    }

    /**
     * Matching is case-insensitive.
     * 匹配不区分大小写。
     */
    public function testCaseInsensitiveMatch(): void
    {
        $this->assertTrue(\ArticleSummaryExtension::feedNameInBlacklist('TechCrunch', 'techcrunch'));
        $this->assertTrue(\ArticleSummaryExtension::feedNameInBlacklist('TECHCRUNCH', 'TechCrunch'));
    }

    /**
     * Surrounding whitespace on either side is trimmed before comparison.
     * 两侧空白在比较前被去除。
     */
    public function testTrimsWhitespace(): void
    {
        $this->assertTrue(\ArticleSummaryExtension::feedNameInBlacklist('TechCrunch', '  TechCrunch  '));
        $this->assertTrue(\ArticleSummaryExtension::feedNameInBlacklist('  TechCrunch ', 'TechCrunch'));
    }

    /**
     * Only exact equality counts; partial names / substrings do NOT match.
     * 仅完全相等才算命中；部分名称/子串不命中。
     */
    public function testPartialNameDoesNotMatch(): void
    {
        $this->assertFalse(\ArticleSummaryExtension::feedNameInBlacklist('TechCrunch', 'Tech'));
        $this->assertFalse(\ArticleSummaryExtension::feedNameInBlacklist('TechCrunch', 'Crunch'));
        $this->assertFalse(\ArticleSummaryExtension::feedNameInBlacklist('TechCrunch', 'TechCrunch Daily'));
    }

    /**
     * A feed matches when any line of a multi-line blacklist matches.
     * 多行黑名单中任意一行命中即算命中，支持 \n 与 \r\n。
     */
    public function testMultiLineMatchesAnyLine(): void
    {
        $blacklist = "Foo Feed\nTechCrunch\nBar Feed";
        $this->assertTrue(\ArticleSummaryExtension::feedNameInBlacklist('TechCrunch', $blacklist));

        $crlf = "Foo Feed\r\nTechCrunch\r\nBar Feed";
        $this->assertTrue(\ArticleSummaryExtension::feedNameInBlacklist('TechCrunch', $crlf));
    }

    /**
     * Blank lines and empty feed names never produce a match.
     * 空行或空名称不会产生命中。
     */
    public function testBlankLinesAndEmptyName(): void
    {
        $this->assertFalse(\ArticleSummaryExtension::feedNameInBlacklist('', "Foo\n\nBar"));
        $this->assertFalse(\ArticleSummaryExtension::feedNameInBlacklist('TechCrunch', "\n\n   \n"));
    }

    /**
     * Multibyte (Chinese) feed names match case/whitespace-insensitively.
     * 中文（多字节）名称可正常匹配。
     */
    public function testMultibyteNameMatches(): void
    {
        $this->assertTrue(\ArticleSummaryExtension::feedNameInBlacklist('少数派', "TechCrunch\n  少数派 "));
        $this->assertFalse(\ArticleSummaryExtension::feedNameInBlacklist('少数派', '少 数 派'));
    }
}
