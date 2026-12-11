<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Symfony\Polyfill\Tests\Intl\Grapheme;

use PHPUnit\Framework\TestCase;
use Symfony\Polyfill\Intl\Grapheme\Grapheme as p;

/**
 * @author Nicolas Grekas <p@tchwork.com>
 *
 * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::<!public>
 */
class GraphemeTest extends TestCase
{
    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_extract
     */
    public function testGraphemeExtractArrayError()
    {
        grapheme_extract('', 0);
        if (80000 > \PHP_VERSION_ID) {
            $this->assertFalse(@grapheme_extract([], 0));

            $this->expectWarning();
            $this->expectWarningMessage('expects parameter 1 to be string, array given');
        } else {
            $this->expectException(\TypeError::class);
        }
        grapheme_extract([], 0);
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_extract
     */
    public function testGraphemeExtract()
    {
        $this->assertFalse(grapheme_extract('', 0));
        $this->assertSame('', grapheme_extract('abc', 0));

        $this->assertSame('국어', grapheme_extract('한국어', 2, \GRAPHEME_EXTR_COUNT, 3, $next));
        $this->assertSame(9, $next);

        $next = 0;
        $this->assertSame('한', grapheme_extract('한국어', 1, \GRAPHEME_EXTR_COUNT, $next, $next));
        $this->assertSame('국', grapheme_extract('한국어', 1, \GRAPHEME_EXTR_COUNT, $next, $next));
        $this->assertSame('어', grapheme_extract('한국어', 1, \GRAPHEME_EXTR_COUNT, $next, $next));
        $this->assertFalse(grapheme_extract('한국어', 1, \GRAPHEME_EXTR_COUNT, $next, $next));

        $this->assertSame(str_repeat('-', 69000), grapheme_extract(str_repeat('-', 70000), 69000, \GRAPHEME_EXTR_COUNT));

        $this->assertSame('d', grapheme_extract('déjà', 2, \GRAPHEME_EXTR_MAXBYTES));
        $this->assertSame('dé', grapheme_extract('déjà', 2, \GRAPHEME_EXTR_MAXCHARS));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_extract
     */
    public function testGraphemeExtractWithInvalidType()
    {
        if (80000 <= \PHP_VERSION_ID) {
            $this->expectException(\ValueError::class);
            $this->expectExceptionMessage('grapheme_extract(): Argument #3 ($type) must be one of GRAPHEME_EXTR_COUNT, GRAPHEME_EXTR_MAXBYTES, or GRAPHEME_EXTR_MAXCHARS');
        }

        $this->assertFalse(grapheme_extract('abc', 1, -1));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_extract
     */
    public function testGraphemeExtractWithNegativeStart()
    {
        $this->assertSame('j', grapheme_extract('déjà', 2, \GRAPHEME_EXTR_MAXBYTES, -3, $next));
        $this->assertSame(4, $next);
        $this->assertSame('jà', grapheme_extract('déjà', 2, \GRAPHEME_EXTR_MAXCHARS, -3));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_extract
     */
    public function testGraphemeExtractFromInsideACharacter()
    {
        // The start moves forward to the next character
        $this->assertSame('j', grapheme_extract('déjà', 1, \GRAPHEME_EXTR_COUNT, 2));
        $this->assertSame('c', grapheme_extract("ab\xFFcd", 1, \GRAPHEME_EXTR_COUNT, 2));
        $this->assertFalse(grapheme_extract('déjà', 1, \GRAPHEME_EXTR_COUNT, -1, $next));
        $this->assertSame(5, $next);
        $this->assertFalse(grapheme_extract("\xFF", 1));

        // $next counts from there, like intl does since PHP 8.4.28 and 8.5.0
        $this->assertSame('j', p::grapheme_extract('déjà', 1, \GRAPHEME_EXTR_COUNT, 2, $next));
        $this->assertSame(4, $next);
        $this->assertSame('c', p::grapheme_extract("ab\xFFcd", 1, \GRAPHEME_EXTR_COUNT, 2, $next));
        $this->assertSame(4, $next);
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_extract
     */
    public function testGraphemeExtractLongClusters()
    {
        $long = 'e'.str_repeat("\u{0301}", 200);
        $s = 'a'.$long.'b'.$long;

        $this->assertSame($long, grapheme_extract($s, 1, \GRAPHEME_EXTR_COUNT, 1, $next));
        $this->assertSame(402, $next);
        $this->assertSame('a'.$long.'b', grapheme_extract($s, 3));
        $this->assertSame('a', grapheme_extract($s, 401, \GRAPHEME_EXTR_MAXBYTES));
        $this->assertSame('a'.$long, grapheme_extract($s, 402, \GRAPHEME_EXTR_MAXBYTES));
        $this->assertSame('a', grapheme_extract($s, 201, \GRAPHEME_EXTR_MAXCHARS));
        $this->assertSame('a'.$long.'b', grapheme_extract($s, 203, \GRAPHEME_EXTR_MAXCHARS));

        // A ZWJ ends on the 68th byte, where the first window of a single cluster ends
        $zwj = str_repeat("\u{1F468}\u{200D}", 2).str_repeat("\u{2764}\u{200D}", 9)."\u{1F468}";
        $this->assertSame($zwj, grapheme_extract($zwj.'a', 1));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_extract
     */
    public function testGraphemeExtractIteration()
    {
        $s = str_repeat("a\r\nd\u{00E9}j\u{00E0} \u{1F468}\u{200D}\u{1F469}\u{200D}\u{1F467}\u{1F1EB}\u{1F1F7}\u{D55C}e\u{0301}\u{0302}", 20);

        $clusters = [];
        $next = 0;
        while (false !== $cluster = grapheme_extract($s, 1, \GRAPHEME_EXTR_COUNT, $next, $next)) {
            $clusters[] = $cluster;
        }
        $this->assertSame(grapheme_str_split($s), $clusters);

        $chunks = [];
        $next = 0;
        while (false !== $chunk = grapheme_extract($s, 7, \GRAPHEME_EXTR_COUNT, $next, $next)) {
            $chunks[] = $chunk;
        }
        $this->assertSame(grapheme_str_split($s, 7), $chunks);

        foreach ([\GRAPHEME_EXTR_MAXBYTES => 32, \GRAPHEME_EXTR_MAXCHARS => 9] as $type => $size) {
            $chunks = [];
            $next = 0;
            while (false !== $chunk = grapheme_extract($s, $size, $type, $next, $next)) {
                $chunks[] = $chunk;
            }
            $this->assertSame($s, implode('', $chunks));
            $this->assertCount(\count($chunks), array_filter($chunks));
        }
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_extract
     */
    public function testGraphemeExtractIterationEndsOnLongZwjSequences()
    {
        // Long enough to exhaust the JIT stack with GRAPHEME_CLUSTER_RX
        $s = 'a'.str_repeat("\u{1F468}\u{200D}", 10000)."\u{1F468}";

        $next = 0;
        while (false !== $cluster = grapheme_extract($s, 1, \GRAPHEME_EXTR_COUNT, $next, $next)) {
            $this->assertNotSame('', $cluster);
        }
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_extract
     *
     * @requires function memory_reset_peak_usage
     */
    public function testGraphemeExtractDoesNotCopyTheRestOfTheString()
    {
        $s = str_repeat('é', 1 << 19);

        memory_reset_peak_usage();
        $usage = memory_get_usage();
        $cluster = grapheme_extract($s, 1, \GRAPHEME_EXTR_COUNT, 2);
        $usage = memory_get_peak_usage() - $usage;

        $this->assertSame('é', $cluster);
        $this->assertLessThan(1 << 16, $usage);
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strlen
     */
    public function testGraphemeStrlen()
    {
        $this->assertSame(3, grapheme_strlen('한국어'));
        $this->assertSame(3, grapheme_strlen(\Normalizer::normalize('한국어', \Normalizer::NFD)));

        $this->assertNull(grapheme_strlen("\xE9"));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_substr
     */
    public function testGraphemeSubstr()
    {
        $c = 'déjà';

        $this->assertSame('jà', grapheme_substr($c, -2, null));

        if (\PHP_VERSION_ID >= 80000) {
            $this->assertSame('jà', grapheme_substr($c, -2, 3));
            $this->assertSame('', grapheme_substr($c, -1, 0));
            $this->assertSame('', grapheme_substr($c, 1, -4));
        } else {
            // See http://bugs.php.net/62759 and 55562
            $this->assertSame('jà', grapheme_substr($c, -2, 3));
            $this->assertSame('', grapheme_substr($c, -1, 0));
            $this->assertFalse(grapheme_substr($c, 1, -4));
        }

        $this->assertSame('jà', grapheme_substr($c, 2));
        $this->assertSame('jà', grapheme_substr($c, -2));
        $this->assertSame('j', grapheme_substr($c, -2, -1));
        $this->assertSame('', grapheme_substr($c, -2, -2));

        $this->assertSame('☎', grapheme_substr('☢☎❄', 1, 1));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_substr
     *
     * @requires PHP < 8
     */
    public function testGraphemeSubstrReturnsFalsePrePHP8()
    {
        $c = 'déjà';
        $this->assertFalse(grapheme_substr($c, 5, 1));
        $this->assertFalse(grapheme_substr($c, -5, 1));
        $this->assertFalse(grapheme_substr($c, -42, 1));
        $this->assertFalse(grapheme_substr($c, 42, 5));
        $this->assertFalse(grapheme_substr('', 0, 2));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_substr
     *
     * @requires PHP 8
     */
    public function testGraphemeSubstrReturnsEmptyPostPHP8()
    {
        $c = 'déjà';
        $this->assertSame('', grapheme_substr($c, 5, 1));
        $this->assertSame('d', grapheme_substr($c, -5, 1));
        $this->assertSame('d', grapheme_substr($c, -42, 1));
        $this->assertSame('', grapheme_substr($c, 42, 5));
        $this->assertSame('', grapheme_substr('', 0, 2));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strpos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_stripos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strrpos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strripos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_position
     */
    public function testGraphemeStrpos()
    {
        if (80000 > \PHP_VERSION_ID) {
            $this->assertFalse(grapheme_strpos('abc', ''));
        } else {
            $this->assertSame(0, grapheme_strpos('abc', ''));
        }
        $this->assertFalse(grapheme_strpos('abc', 'd'));
        $this->assertFalse(grapheme_strpos('abc', 'a', 3));
        $this->assertFalse(grapheme_strpos('abc', 'a', -1));
        $this->assertSame(1, grapheme_strpos('한국어', '국'));
        $this->assertSame(3, grapheme_stripos('DÉJÀ', 'à'));
        if (80000 > \PHP_VERSION_ID) {
            $this->assertFalse(grapheme_strrpos('한국어', ''));
        } else {
            $this->assertSame(3, grapheme_strrpos('한국어', ''));
        }
        $this->assertSame(1, grapheme_strrpos('한국어', '국'));
        $this->assertSame(3, grapheme_strripos('DÉJÀ', 'à'));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strpos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_stripos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strrpos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strripos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_position
     */
    public function testGraphemeStrposWithNegativeOffset()
    {
        $this->assertSame(3, grapheme_strpos('abca', 'a', -1));
        $this->assertSame(3, grapheme_stripos('abca', 'A', -1));

        $this->assertSame(4, grapheme_strripos('DEJAA', 'a'));
        $this->assertSame(3, grapheme_strripos('DEJAA', 'a', -2));
        $this->assertFalse(grapheme_strripos('DEJAA', 'a', -3));

        $this->assertSame(4, grapheme_strrpos('DEJAA', 'A'));
        $this->assertSame(3, grapheme_strrpos('DEJAA', 'A', -2));
        $this->assertFalse(grapheme_strrpos('DEJAA', 'A', -3));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strpos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_stripos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strrpos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strripos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_position
     */
    public function testGraphemeStrposWithOutOfRangeOffset()
    {
        // the haystack has 3 graphemes, so offsets -3 to 3 are in range
        $this->assertFalse(grapheme_strpos('abc', 'b', 3));
        $this->assertSame(1, grapheme_strpos('abc', 'b', -3));
        $this->assertFalse(grapheme_strrpos('abc', 'b', 3));
        $this->assertFalse(grapheme_strrpos('abc', 'b', -3));

        // the empty haystack has no grapheme, so only offset 0 is in range
        $this->assertFalse(grapheme_strpos('', 'b', 0));
        $this->assertFalse(grapheme_strrpos('', 'b', 0));

        if (80000 <= \PHP_VERSION_ID) {
            // but it contains the empty needle, as with strpos()
            $this->assertSame(0, grapheme_strpos('', ''));
            $this->assertSame(0, grapheme_stripos('', ''));
            $this->assertSame(0, grapheme_strrpos('', ''));
            $this->assertSame(0, grapheme_strripos('', ''));
        }

        // the calls must be literal, a variable function would bypass the polyfilled functions
        $calls = [
            'grapheme_strpos' => static function ($s, $offset) { return grapheme_strpos($s, 'b', $offset); },
            'grapheme_stripos' => static function ($s, $offset) { return grapheme_stripos($s, 'b', $offset); },
            'grapheme_strrpos' => static function ($s, $offset) { return grapheme_strrpos($s, 'b', $offset); },
            'grapheme_strripos' => static function ($s, $offset) { return grapheme_strripos($s, 'b', $offset); },
        ];

        foreach ($calls as $function => $call) {
            foreach ([['abc', 4], ['abc', -4], ['', 1], ['', -1]] as [$s, $offset]) {
                $case = $function.'() with haystack "'.$s.'" and offset '.$offset;

                if (80000 > \PHP_VERSION_ID) {
                    $this->assertFalse(@$call($s, $offset), $case.' should return false');

                    continue;
                }

                try {
                    $call($s, $offset);
                    $this->fail($case.' should have thrown a ValueError');
                } catch (\ValueError $e) {
                    $this->assertSame($function.'(): Argument #3 ($offset) must be contained in argument #1 ($haystack)', $e->getMessage());
                }
            }
        }
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strpos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_stripos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strrpos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strripos
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_position
     */
    public function testGraphemeStrposDoesNotSplitGraphemes()
    {
        $this->assertFalse(grapheme_strpos(" q\u{0303}", 'q'));
        $this->assertSame(1, grapheme_strpos("q\u{0303}q", 'q'));
        $this->assertSame(2, grapheme_strpos("q\u{0303} q", 'q', 1));
        $this->assertSame(1, grapheme_strpos("q\u{0303}q", 'q', -2));
        $this->assertFalse(grapheme_strpos("q\u{0303}", "\u{0303}"));
        $this->assertFalse(grapheme_strpos("é\r\n", "\r"));
        $this->assertFalse(grapheme_strpos("\u{1F44D}\u{1F3FB}", "\u{1F44D}"));
        $this->assertFalse(grapheme_strpos("\u{1F1EB}\u{1F1F7}", "\u{1F1F7}"));
        $this->assertFalse(grapheme_stripos(" Q\u{0303}", 'q'));
        $this->assertSame(0, grapheme_strrpos("q q\u{0303}", 'q'));
        $this->assertFalse(grapheme_strrpos("q\u{0303}", 'q'));
        $this->assertSame(0, grapheme_strripos("q Q\u{0303}", 'q'));

        // the intl extension ignores some characters when it compares strings
        $this->assertSame(1, grapheme_strpos("می\u{200C}خواهم", 'ی'));
        $this->assertSame(1, grapheme_strpos("x\u{200C}y", "\u{200C}y"));
        $this->assertSame(0, grapheme_strpos("q\u{FE0F}", 'q'));
        $this->assertSame(1, grapheme_strpos("éa\u{0591}", 'a'));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strstr
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_stristr
     */
    public function testGraphemeStrstr()
    {
        $this->assertSame('국어', grapheme_strstr('한국어', '국'));
        $this->assertSame('ÉJÀ', grapheme_stristr('DÉJÀ', 'é'));
    }

    /**
     * @dataProvider graphemeStrSplitDataProvider
     */
    public function testGraphemeStrSplit(string $string, int $length, array $expectedValues)
    {
        $this->assertSame($expectedValues, grapheme_str_split($string, $length));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_str_split
     *
     * @dataProvider provideGraphemeStrSplitInvalidLength
     */
    public function testGraphemeStrSplitInvalidLength(int $length)
    {
        try {
            grapheme_str_split('abc', $length);
            $this->fail('A ValueError should have been thrown');
        } catch (\ValueError $e) {
            $this->assertSame('grapheme_str_split(): Argument #2 ($length) must be greater than 0 and less than or equal to 1073741823', $e->getMessage());
        }
    }

    public static function provideGraphemeStrSplitInvalidLength(): array
    {
        return [[-1], [0], [1073741824]];
    }

    public static function graphemeStrSplitDataProvider(): array
    {
        $cases = [
            ['', 1, []],
            ['PHP', 1, ['P', 'H', 'P']],
            ['你好', 1, ['你', '好']],
            ['අයේෂ්', 1, ['අ', 'යේ', 'ෂ්']],
            ['สวัสดี', 2, ['สวั', 'สดี']],
        ];

        if (70300 <= \PHP_VERSION_ID) {
            $cases[] = ['土下座🙇‍♀を', 1, ['土', '下', '座', '🙇‍♀', 'を']];
        }

        // Fixed in https://github.com/PCRE2Project/pcre2/issues/410
        if (\defined('PCRE_VERSION_MAJOR') && \PCRE_VERSION_MAJOR > 10 && \PCRE_VERSION_MINOR > 44) {
            $cases[] = ['👭🏻👰🏿‍♂️', 2, ['👭🏻', '👰🏿‍♂️']];
        }

        return $cases;
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_levenshtein
     *
     * @dataProvider provideGraphemeLevenshtein
     */
    public function testGraphemeLevenshtein(int $expected, string $s1, string $s2, int $insertionCost = 1, int $replacementCost = 1, int $deletionCost = 1)
    {
        $this->assertSame($expected, grapheme_levenshtein($s1, $s2, $insertionCost, $replacementCost, $deletionCost));
    }

    public static function provideGraphemeLevenshtein(): array
    {
        return [
            [0, '', ''],
            [0, 'abc', 'abc'],
            [1, 'abc', 'abd'],
            [3, 'kitten', 'sitting'],
            [3, 'abc', ''],
            [3, '', 'abc'],
            [3, 'foo', 'foobar'],

            // multibyte
            [0, '한국어', '한국어'],
            [1, '한국어', '한국'],
            [1, '한', '국'],

            // custom costs
            [2, 'a', 'b', 1, 2, 1],
            [3, 'a', '', 1, 1, 3],
            [5, '', 'a', 5, 1, 1],
            [10, 'a', 'abc', 5, 2, 3],
            [6, 'abc', 'a', 5, 2, 3],

            // emoji (single codepoint)
            [0, '😊', '😊'],
            [1, '😊', '😂'],

            // canonically equivalent graphemes
            [0, 'é', "e\u{0301}"],
            [0, "\u{212B}", "\u{00C5}"],
            [1, 'café', "cafe\u{0301}s"],
        ];
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_levenshtein
     */
    public function testGraphemeLevenshteinInvalidUtf8()
    {
        $this->assertFalse(grapheme_levenshtein("\xFF", 'a'));
        $this->assertFalse(grapheme_levenshtein('a', "\xFF"));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_levenshtein
     *
     * @requires extension intl
     */
    public function testGraphemeLevenshteinWithIntl()
    {
        $this->assertSame(0, grapheme_levenshtein("\u{908A}\u{E0100}", "\u{908A}"));
        $this->assertSame(0, grapheme_levenshtein('a', 'A', 1, 1, 1, 'en-u-ks-level2'));
        $this->assertFalse(grapheme_levenshtein('a', 'b', 1, 1, 1, 'defaaaaaaaaaaaaaaaaaaaaaaaaaaaa'));
        $this->assertSame(3, grapheme_levenshtein('', 'abc', 1, 1, 1, 'defaaaaaaaaaaaaaaaaaaaaaaaaaaaa'));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_levenshtein
     *
     * @dataProvider provideGraphemeLevenshteinInvalidCost
     */
    public function testGraphemeLevenshteinInvalidCost(array $costs, string $message)
    {
        $this->expectException(\ValueError::class);
        $this->expectExceptionMessage($message);

        grapheme_levenshtein('a', 'b', ...$costs);
    }

    public static function provideGraphemeLevenshteinInvalidCost(): array
    {
        return [
            [[-1], 'grapheme_levenshtein(): Argument #3 ($insertion_cost) must be greater than 0 and less than or equal to 1073741823'],
            [[0], 'grapheme_levenshtein(): Argument #3 ($insertion_cost) must be greater than 0 and less than or equal to 1073741823'],
            [[1073741824], 'grapheme_levenshtein(): Argument #3 ($insertion_cost) must be greater than 0 and less than or equal to 1073741823'],
            [[1, 0], 'grapheme_levenshtein(): Argument #4 ($replacement_cost) must be greater than 0 and less than or equal to 1073741823'],
            [[1, 1073741824], 'grapheme_levenshtein(): Argument #4 ($replacement_cost) must be greater than 0 and less than or equal to 1073741823'],
            [[1, 1, 0], 'grapheme_levenshtein(): Argument #5 ($deletion_cost) must be greater than 0 and less than or equal to 1073741823'],
            [[1, 1, 1073741824], 'grapheme_levenshtein(): Argument #5 ($deletion_cost) must be greater than 0 and less than or equal to 1073741823'],
        ];
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_levenshtein
     */
    public function testGraphemeLevenshteinInvalidCostAndInvalidUtf8()
    {
        $this->expectException(\ValueError::class);
        $this->expectExceptionMessage('grapheme_levenshtein(): Argument #3 ($insertion_cost) must be greater than 0 and less than or equal to 1073741823');

        grapheme_levenshtein("\xFF", 'a', 0);
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_levenshtein
     *
     * @group legacy
     */
    public function testGraphemeLevenshteinNullCost()
    {
        $this->expectException(\ValueError::class);
        $this->expectExceptionMessage('grapheme_levenshtein(): Argument #4 ($replacement_cost) must be greater than 0 and less than or equal to 1073741823');

        @grapheme_levenshtein('a', 'b', 1, null);
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strrev
     *
     * @dataProvider provideGraphemeStrrev
     */
    public function testGraphemeStrrev(string $expected, string $string)
    {
        $this->assertSame($expected, grapheme_strrev($string));
    }

    public static function provideGraphemeStrrev(): array
    {
        return [
            ['', ''],
            ['A', 'A'],
            ['EDCBA', 'ABCDE'],
            ['elppA eplpA', 'Aplpe Apple'],
            ['🍏elppA', 'Apple🍏'],
            ['🇳🇨 - 🇨🇳', '🇨🇳 - 🇳🇨'],
            ['日本語', '語本日'],
            ['🎉👍🏽🎊', '🎊👍🏽🎉'],
            ['C👍🏽A', 'A👍🏽C'],
            ["B\0A", "A\0B"],
        ];
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strrev
     *
     * @requires extension intl
     */
    public function testGraphemeStrrevWithIntl()
    {
        $this->assertSame("a\u{200D}x", grapheme_strrev("xa\u{200D}"));
        $this->assertSame("b\u{0600}a", grapheme_strrev("\u{0600}ab"));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strrev
     */
    public function testGraphemeStrrevInvalidUtf8()
    {
        $this->assertSame("\xFF", grapheme_strrev("\xFF"));
        $this->assertSame("b\xFFa", grapheme_strrev("a\xFFb"));
        $this->assertSame("x\xFF\u{0301}e\u{0301}", grapheme_strrev("e\u{0301}\xFF\u{0301}x"));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_str_split
     */
    public function testGraphemeStrSplitInvalidUtf8()
    {
        // Ill-formed bytes are kept, and cluster the way U+FFFD would.
        $this->assertSame(['a', 'b', "\xFF", 'c', 'd'], grapheme_str_split("ab\xFFcd"));
        $this->assertSame(['a', "\xE4\xB8", 'b'], grapheme_str_split("a\xE4\xB8b"));
        $this->assertSame(["\xC3\u{0301}"], grapheme_str_split("\xC3\u{0301}"));

        // One cluster per maximal subpart: the truncated 4-byte sequence is one
        // subpart, the encoded surrogate is three.
        $this->assertSame(["\xF0\x9F\x98"], grapheme_str_split("\xF0\x9F\x98"));
        $this->assertSame(["\xED", "\xA0", "\x80"], grapheme_str_split("\xED\xA0\x80"));

        $this->assertSame(['ab', "\xFFc", 'd'], grapheme_str_split("ab\xFFcd", 2));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_extract
     */
    public function testGraphemeExtractInvalidUtf8()
    {
        // Ill-formed bytes after the extracted clusters don't matter
        $this->assertSame('ab', grapheme_extract("ab\xFFcd", 2, \GRAPHEME_EXTR_COUNT, 0, $next));
        $this->assertSame(2, $next);
        $this->assertSame("e\u{0301}", grapheme_extract("e\u{0301}\xFF", 1));
        $this->assertSame('a', grapheme_extract('a'.str_repeat('b', 1000)."\xFF", 1));

        // Ill-formed bytes are kept, and cluster the way U+FFFD would, one character per maximal subpart
        $this->assertSame("ab\xFF", grapheme_extract("ab\xFFcd", 3, \GRAPHEME_EXTR_COUNT, 0, $next));
        $this->assertSame(3, $next);
        $this->assertSame("ab\xFFcd", grapheme_extract("ab\xFFcd", 9));
        $this->assertSame("ab\xFF", grapheme_extract("ab\xFFcd", 3, \GRAPHEME_EXTR_MAXBYTES));
        $this->assertSame("a\xE2\x82", grapheme_extract("a\xE2\x82b", 3, \GRAPHEME_EXTR_MAXBYTES));
        $this->assertSame("a\xE2\x82", grapheme_extract("a\xE2\x82b", 2, \GRAPHEME_EXTR_MAXCHARS));
        $this->assertSame("a\xC0", grapheme_extract("a\xC0\x80b", 2, \GRAPHEME_EXTR_MAXCHARS));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_substr
     */
    public function testGraphemeSubstrInvalidUtf8()
    {
        $this->assertFalse(grapheme_substr("ab\xFFcd", 0, 2));
        $this->assertFalse(grapheme_substr("\xFF", 0));
    }

    /**
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_strstr
     * @covers \Symfony\Polyfill\Intl\Grapheme\Grapheme::grapheme_stristr
     */
    public function testGraphemeStrstrInvalidUtf8()
    {
        $this->assertFalse(grapheme_strstr("ab\xFFcd", 'a'));
        $this->assertFalse(grapheme_stristr("ab\xFFcd", 'A'));
        $this->assertFalse(grapheme_strstr('abcd', "\xFF"));
        $this->assertFalse(grapheme_stristr('abcd', "\xFF"));
    }
}
