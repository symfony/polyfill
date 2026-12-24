<?php

/*
 * Copyright © 2008 by Yii Software LLC (http://www.yiisoft.com)
 * All rights reserved.
 *
 * Redistribution and use in source and binary forms, with or without
 * modification, are permitted provided that the following conditions
 * are met:
 *
 *  * Redistributions of source code must retain the above copyright
 *    notice, this list of conditions and the following disclaimer.
 *  * Redistributions in binary form must reproduce the above copyright
 *    notice, this list of conditions and the following disclaimer in
 *    the documentation and/or other materials provided with the
 *    distribution.
 *  * Neither the name of Yii Software LLC nor the names of its
 *    contributors may be used to endorse or promote products derived
 *    from this software without specific prior written permission.
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS
 * "AS IS" AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT
 * LIMITED TO, THE IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS
 * FOR A PARTICULAR PURPOSE ARE DISCLAIMED. IN NO EVENT SHALL THE
 * COPYRIGHT OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT,
 * INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING,
 * BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES;
 * LOSS OF USE, DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER
 * CAUSED AND ON ANY THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT
 * LIABILITY, OR TORT (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN
 * ANY WAY OUT OF THE USE OF THIS SOFTWARE, EVEN IF ADVISED OF THE
 * POSSIBILITY OF SUCH DAMAGE.
 *
 * Originally forked from
 * https://github.com/yiisoft/yii2/blob/2.0.15/tests/framework/i18n/FallbackMessageFormatterTest.php
 */

namespace Symfony\Polyfill\Tests\Intl\MessageFormatter;

use PHPUnit\Framework\TestCase;
use Symfony\Polyfill\Intl\MessageFormatter\MessageFormatter;

/**
 * @author Carsten Brandt <mail@cebe.cc>
 *
 * @group class-polyfill
 */
class MessageFormatterTest extends TestCase
{
    /**
     * @dataProvider patterns
     */
    public function testNamedArguments($pattern, $expected, array $args)
    {
        $formatter = new MessageFormatter('en_US', $pattern);
        $result = $formatter->format($args);
        $this->assertEquals($expected, $result, $formatter->getErrorMessage());

        $formatter = new \MessageFormatter('en_US', $pattern);
        $result = $formatter->format($args);
        $this->assertEquals($expected, $result, $formatter->getErrorMessage());
    }

    public static function patterns()
    {
        $subject = 'Answer to the Ultimate Question of Life, the Universe, and Everything';

        return [
            [
                '{сабж} is {n}', // pattern
                $subject.' is 42', // expected
                [ // params
                    'n' => 42,
                    'сабж' => $subject,
                ],
            ],

            [
                '{сабж} is {n, number}', // pattern
                $subject.' is 42', // expected
                [ // params
                    'n' => 42,
                    'сабж' => $subject,
                ],
            ],

            [
                '{сабж} is {n, number, integer}', // pattern
                $subject.' is 42', // expected
                [ // params
                    'n' => 42,
                    'сабж' => $subject,
                ],
            ],

            [
                'Here is a big number: {f, number}', // pattern
                'Here is a big number: 200,000,000', // expected
                [ // params
                    'f' => 2e+8,
                ],
            ],

            [
                'Here is a big number: {f, number, integer}', // pattern
                'Here is a big number: 200,000,000', // expected
                [ // params
                    'f' => 2e+8,
                ],
            ],

            [
                '{a, number, integer} {b, number, integer} {c, number, integer} {d, number, integer}', // pattern
                '2 4 -0 1,234,568', // expected
                [ // params
                    'a' => 2.5,
                    'b' => 3.5,
                    'c' => -0.5,
                    'd' => 1234567.5,
                ],
            ],

            [
                '{a,number,integer} {b,number,integer} {c,number,integer} {d, number,integer}', // pattern
                // a 32-bit platform turns 9007199254740993 into a float, which rounds it
                8 <= \PHP_INT_SIZE ? '1 3 0 9,007,199,254,740,993' : '1 3 0 9,007,199,254,740,992', // expected
                [ // params
                    'a' => 1.5,
                    'b' => 3.5,
                    'c' => -0.5,
                    'd' => 9007199254740993,
                ],
            ],

            [
                'Here is a big number: {d, number}', // pattern
                'Here is a big number: 200,000,000.101', // expected
                [ // params
                    'd' => 200000000.101,
                ],
            ],

            [
                'Here is a big number: {d, number, integer}', // pattern
                'Here is a big number: 200,000,000', // expected
                [ // params
                    'd' => 200000000.101,
                ],
            ],

            [
                '{a, selectordinal, one{#st} two{#nd} few{#rd} other{#th}} {b, selectordinal, one{#st} two{#nd} few{#rd} other{#th}} {c, selectordinal, one{#st} two{#nd} few{#rd} other{#th}} {d, selectordinal, one{#st} two{#nd} few{#rd} other{#th}} {e, selectordinal, one{#st} two{#nd} few{#rd} other{#th}} {f, selectordinal, one{#st} two{#nd} few{#rd} other{#th}}', // pattern
                '1st 22nd 103rd 11th 112th 4th', // expected
                [ // params
                    'a' => 1,
                    'b' => 22,
                    'c' => 103,
                    'd' => 11,
                    'e' => 112,
                    'f' => 4,
                ],
            ],

            [
                '{a, selectordinal, =3{third} few{#rd} other{#th}} {b, selectordinal, offset:1 one{#st} two{#nd} few{#rd} other{#th}}', // pattern
                'third 2nd', // expected
                [ // params
                    'a' => 3,
                    'b' => 3,
                ],
            ],

            [
                '{a, selectordinal, offset:1 other{#th} one{#st} two{#nd} few{#rd}}', // pattern
                '2nd', // expected
                [ // params
                    'a' => 3,
                ],
            ],

            [
                '{a, plural, =1{exactly one} one{# item} other{# items}} {b, plural, =2{a pair} other{# items}}', // pattern
                'exactly one a pair', // expected
                [ // params
                    'a' => 1,
                    'b' => '2',
                ],
            ],

            [
                '{a, plural, one{# item} other{# items}} {b, plural, one{# item} other{# items}} {c, plural, offset:1 one{# item} other{# items}} {d, selectordinal, one{#st} two{#nd} few{#rd} other{#th}} {e, selectordinal, one{#st} two{#nd} few{#rd} other{#th}}', // pattern
                '-1 item -2 items -1 item -2nd -11th', // expected
                [ // params
                    'a' => -1,
                    'b' => -2,
                    'c' => 0,
                    'd' => -2,
                    'e' => -11,
                ],
            ],

            [
                '{a, plural, =0{none} =2{a pair} one{# item} other{# items}} {b, plural, =0{none} other{# items}} {c, selectordinal, one{#st} two{#nd} few{#rd} other{#th}}', // pattern
                '1 item none 2nd', // expected
                [ // params
                    'a' => true,
                    'b' => 'abc',
                    'c' => '2abc',
                ],
            ],

            [
                '{a, plural, one{# item} other{# items}} {b, selectordinal, one{#st} two{#nd} few{#rd} other{#th}} {c, plural, offset:1 other{# others}} {d, plural, one{# item} other{# items}} {e, selectordinal, one{#st} two{#nd} few{#rd} other{#th}}', // pattern
                '1,000 items 1,001st 1,234.568 others 1 item 21st', // expected
                [ // params
                    'a' => 1000,
                    'b' => 1001,
                    'c' => 1235.5678,
                    'd' => 0.9999,
                    'e' => 21.0004,
                ],
            ],

            [
                '{a, plural, other{# boxes of {b, plural, one{# item} other{# items}}}} {c, selectordinal, other{#th with {d, select, x{# x} other{none}}}}', // pattern
                '2 boxes of 3 items 4th with # x', // expected
                [ // params
                    'a' => 2,
                    'b' => 3,
                    'c' => 4,
                    'd' => 'x',
                ],
            ],

            [
                '{a, number} {b, number} {c, number} {d, number}', // pattern
                '1,234.5 -1,234.5 1.235 1,234.5', // expected
                [ // params
                    'a' => 1234.5,
                    'b' => -1234.5,
                    'c' => 1.23456,
                    'd' => '1234.500',
                ],
            ],

            [
                '{a, number} {b, number} {c, number} {d, number}', // pattern
                '1 1.002 -0 0', // expected
                [ // params
                    'a' => 1.0005,
                    'b' => 1.0015,
                    'c' => -0.0001,
                    'd' => 0.0005,
                ],
            ],

            [
                '{a, number} {b, number} {c, number} {d, number} {e, number}', // pattern
                '100,000,000,000,000,000,000,000 123,456,789,012,345.67 12,345,678,901,234,567,000 -∞ NaN', // expected
                [ // params
                    'a' => 1e23,
                    'b' => 123456789012345.67,
                    'c' => '12345678901234567890',
                    'd' => -\INF,
                    'e' => \NAN,
                ],
            ],

            [<<<'_MSG_'
{eye_color_of_host, select,
  brown {{num_guests, plural, offset:1
      =0 {{host} has brown eyes and does not give a party.}
      =1 {{host} has brown eyes and invites {guest} to their party.}
      =2 {{host} has brown eyes and invites {guest} and one other person to their party.}
     other {{host} has brown eyes and invites {guest} and # other people to their party.}}}
  green {{num_guests, plural, offset:1
      =0 {{host} has green eyes and does not give a party.}
      =1 {{host} has green eyes and invites {guest} to their party.}
      =2 {{host} has green eyes and invites {guest} and one other person to their party.}
     other {{host} has green eyes and invites {guest} and # other people to their party.}}}
  other {{num_guests, plural, offset:1
      =0 {{host} has pretty eyes and does not give a party.}
      =1 {{host} has pretty eyes and invites {guest} to their party.}
      =2 {{host} has pretty eyes and invites {guest} and one other person to their party.}
      other {{host} has pretty eyes and invites {guest} and # other people to their party.}}}}
_MSG_
                ,
                'Alex has brown eyes and invites Riley and 3 other people to their party.',
                [
                    'eye_color_of_host' => 'brown',
                    'num_guests' => 4,
                    'host' => 'Alex',
                    'guest' => 'Riley',
                ],
            ],

            [
                '{name} has {eye_color} eyes like {eye_color, select, brown{wood} green{grass} other{a bird}}!',
                'Alex has brown eyes like wood!',
                [
                    'name' => 'Alex',
                    'eye_color' => 'brown',
                ],
            ],

            // verify pattern in select does not get replaced
            [
                '{name} has {eye_color} eyes like {eye_color, select, brown{wood} green{grass} other{a bird}}!',
                'Alex has blue eyes like a bird!',
                [
                    'name' => 'Alex',
                    'eye_color' => 'blue',
                    // following should not be replaced
                    'wood' => 'nothing',
                    'grass' => 'nothing',
                    'a bird' => 'nothing',
                ],
            ],

            // verify pattern in select message gets replaced
            [
                '{name} has {eye_color} eyes like {eye_color, select, brown{{wood}} green{grass} other{a bird}}!',
                'Alex has brown eyes like bears!',
                [
                    'name' => 'Alex',
                    'eye_color' => 'brown',
                    'wood' => 'bears',
                    'grass' => 'plants',
                    'a bird' => 'the sea',
                ],
            ],

            // formatting a message that contains params but they are not provided.
            [
                'Incorrect password (length must be from { min, number } to { max, number } symbols).',
                'Incorrect password (length must be from {min} to {max} symbols).',
                ['attribute' => 'password'],
            ],

            // some parser specific verifications
            [
                'Alex has {eye_color} eyes like {eye_color, select, brown{{wood}} other{a bird}} and loves {number}!',
                'Alex has brown eyes like bears and loves 42!',
                [
                    'number' => 42,
                    'eye_color' => 'brown',
                    'wood' => 'bears',
                    'grass' => 'plants',
                ],
            ],

            // apostrophes, in the "double optional" mode of intl
            [
                "It''s {name}'s turn, not '{name}''s.",
                "It's Alex's turn, not {name}'s.",
                ['name' => 'Alex'],
            ],
            [
                "{n, plural, one{'#' # item} other{'#' # items}} {s, select, other{'{'#'}'}}",
                '# 2 items {#}',
                ['n' => 2, 's' => 'x'],
            ],
            [
                "l'été, a'}b {name}",
                "l'été, a}b {name}",
                ['name' => 'Alex'],
            ],
            [
                "{name}} '}'",
                'Alex} }',
                ['name' => 'Alex'],
            ],
            [
                "It''s '{name}' { name }",
                "It's {name} {name}",
                [],
            ],

            // selectors used twice, where intl picks the first matching one
            [
                '{a, select, x{first} x{second} other{none}} {b, select, other{first} x{x} other{second}} {c, select, other{first} other{second}}',
                'first first first',
                ['a' => 'x', 'b' => 'y', 'c' => 'other'],
            ],
            [
                '{a, plural, one{first} one{second} other{# items}} {b, plural, other{# items} one{first} one{second}} {c, plural, other{first #} one{one} other{second #}}',
                'first first first 2',
                ['a' => 1, 'b' => 1, 'c' => 2],
            ],
            [
                '{a, selectordinal, two{#nd} two{# second} other{#th}} {b, selectordinal, other{#th} few{#rd} few{# third}} {c, selectordinal, one{#st} other{#th} other{# other}}',
                '2nd 3rd 4th',
                ['a' => 2, 'b' => 3, 'c' => 4],
            ],
            [
                '{a, plural, offset:1 =1{exactly one} one{# first} one{# second} other{# others}} {b, plural, =2{first pair} =2{second pair} other{# items}}',
                '1 first first pair',
                ['a' => 2, 'b' => 2],
            ],
        ];
    }

    public function testInsufficientArguments()
    {
        $pattern = '{сабж} is {n}';

        $formatter = new MessageFormatter('en_US', $pattern);
        $result = $formatter->format(['n' => 42]);
        $this->assertEquals('{сабж} is 42', $result);

        $formatter = new \MessageFormatter('en_US', $pattern);
        $result = $formatter->format(['n' => 42]);
        $this->assertEquals('{сабж} is 42', $result);
    }

    public function testNoParams()
    {
        $pattern = '{сабж} is {n}';

        $formatter = new MessageFormatter('en_US', $pattern);
        $result = $formatter->format([]);
        $this->assertEquals($pattern, $result, $formatter->getErrorMessage());

        $formatter = new \MessageFormatter('en_US', $pattern);
        $result = $formatter->format([]);
        $this->assertEquals($pattern, $result, $formatter->getErrorMessage());
    }

    public function testGridViewMessage()
    {
        $pattern = 'Showing <b>{begin, number}-{end, number}</b> of <b>{totalCount, number}</b> {totalCount, plural, one{item} other{items}}.';

        $formatter = new MessageFormatter('en_US', $pattern);
        $result = $formatter->format(['begin' => 1, 'end' => 5, 'totalCount' => 10]);
        $this->assertEquals('Showing <b>1-5</b> of <b>10</b> items.', $result);

        $formatter = new \MessageFormatter('en_US', $pattern);
        $result = $formatter->format(['begin' => 1, 'end' => 5, 'totalCount' => 10]);
        $this->assertEquals('Showing <b>1-5</b> of <b>10</b> items.', $result);
    }

    public function testIntegerStyleWithFloatOutOfInt64Range()
    {
        $formatter = new MessageFormatter('en_US', '{n,number,integer}');
        $this->assertFalse($formatter->format(['n' => 1e20]));

        $formatter = new \MessageFormatter('en_US', '{n,number,integer}');
        $this->assertFalse($formatter->format(['n' => 1e20]));
    }

    public function testUnsupportedPercentException()
    {
        $pattern = 'Number {n, number, percent}';
        $formatter = new MessageFormatter('en-US', $pattern);
        $this->assertFalse($formatter->format(['n' => 42]));
    }

    public function testUnsupportedCurrencyException()
    {
        $pattern = 'Number {n, number, currency}';
        $formatter = new MessageFormatter('en-US', $pattern);
        $this->assertFalse($formatter->format(['n' => 42]));
    }

    /**
     * @dataProvider invalidPatterns
     */
    public function testInvalidPatternThrowsAtConstruction($pattern)
    {
        $this->expectException(\IntlException::class);
        new MessageFormatter('en_US', $pattern);
    }

    /**
     * @dataProvider invalidPatterns
     */
    public function testInvalidPatternMakesCreateReturnNull($pattern)
    {
        $this->assertNull(MessageFormatter::create('en_US', $pattern));
    }

    public static function invalidPatterns()
    {
        return [
            'unknown type' => ['{n, foo}'],
            'select without styles' => ['{n, select}'],
            'plural without styles' => ['{n, plural}'],
            'selectordinal without styles' => ['{n, selectordinal}'],
            'select without other' => ['{n, select, brown {a}}'],
            'plural without other' => ['{n, plural, =0 {a}}'],
            'selectordinal without other' => ['{n, selectordinal, one {a}}'],
            'unclosed outer brace' => ['{n, plural, other {a}'],
            'unknown nested type' => ['{n, plural, other {{x, foo}}}'],
            'nested select without other' => ['{n, plural, other {{x, select, brown {a}}}}'],
            'unclosed nested braces' => ['#{{{{{}}}}{'],
            'unclosed quoted brace' => ["{n, select, other {'#'}}"],
            'empty argument name' => ['{}'],
            'blank argument name' => ['{ , number}'],
            'argument name with a dot' => ['{user.name}'],
            'argument name with a dash' => ['{first-name}'],
            'argument name with a space' => ['{first name}'],
            'argument name with a hash' => ['{n#}'],
            'argument name with an apostrophe' => ["{n'}"],
            'argument name with a brace' => ['{n{0}}'],
            'argument name with a non-ASCII symbol' => ['{a→b}'],
            'argument number with a leading zero' => ['{01}'],
            'negative argument number' => ['{-1}'],
            'nested argument name with a dot' => ['{n, plural, other {{user.name}}}'],
        ];
    }

    /**
     * @dataProvider validArgumentNames
     */
    public function testValidArgumentNames($pattern, $name)
    {
        $this->assertSame('foo', MessageFormatter::formatMessage('en_US', $pattern, [$name => 'foo']));
    }

    public static function validArgumentNames()
    {
        return [
            'zero' => ['{0}', 0],
            'number' => ['{10}', 10],
            'digits then letters' => ['{0a}', '0a'],
            'underscore' => ['{_first_name}', '_first_name'],
            'non-ASCII letters' => ['{prénom}', 'prénom'],
            'surrounded by spaces' => ["{ \tname\n }", 'name'],
        ];
    }

    public function testParseMessageWithInvalidPattern()
    {
        $this->assertFalse(MessageFormatter::parseMessage('en_US', '{invalid', 'message'));
    }
}
