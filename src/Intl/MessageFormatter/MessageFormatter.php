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
 * https://github.com/yiisoft/yii2/blob/2.0.15/framework/i18n/MessageFormatter.php
 */

namespace Symfony\Polyfill\Intl\MessageFormatter;

/**
 * A polyfill implementation of the MessageFormatter class provided by the intl extension.
 *
 * It only supports the following message formats:
 *  * plural formatting for english ('one' and 'other' selectors)
 *  * ordinal formatting for english ('one', 'two', 'few' and 'other' selectors)
 *  * select format
 *  * simple parameters
 *  * integer number parameters
 *
 * Messages that are working with the fallback implementation are not necessarily compatible with the
 * PHP intl MessageFormatter so do not rely on the fallback if you are able to install intl extension somehow.
 *
 * @author Alexander Makarov <sam@rmcreative.ru>
 * @author Carsten Brandt <mail@cebe.cc>
 * @author Nicolas Grekas <p@tchwork.com>
 *
 * @internal
 */
class MessageFormatter
{
    /**
     * Matches the argument names that ICU accepts: no Pattern_Syntax nor Pattern_White_Space characters, except around the name.
     *
     * Unicode guarantees that these two properties never change.
     */
    private const ARGUMENT_NAME_REGEXP = '/^['.self::WHITE_SPACE.']*+(?!0[0-9]++['.self::WHITE_SPACE.']*+$)[^'.self::WHITE_SPACE.self::SYNTAX.']++['.self::WHITE_SPACE.']*+$/Du';
    private const WHITE_SPACE = '\x{0009}-\x{000D}\x{0020}\x{0085}\x{200E}\x{200F}\x{2028}\x{2029}';
    private const SYNTAX = '\x{0021}-\x{002F}\x{003A}-\x{0040}\x{005B}-\x{005E}\x{0060}\x{007B}-\x{007E}\x{00A1}-\x{00A7}\x{00A9}\x{00AB}-\x{00AC}\x{00AE}\x{00B0}-\x{00B1}\x{00B6}\x{00BB}\x{00BF}\x{00D7}\x{00F7}\x{2010}-\x{2027}\x{2030}-\x{203E}\x{2041}-\x{2053}\x{2055}-\x{205E}\x{2190}-\x{245F}\x{2500}-\x{2775}\x{2794}-\x{2BFF}\x{2E00}-\x{2E7F}\x{3001}-\x{3003}\x{3008}-\x{3020}\x{3030}\x{FD3E}-\x{FD3F}\x{FE45}-\x{FE46}';

    private $locale;
    private $pattern;
    private $tokens;
    private $errorCode = 0;
    private $errorMessage = '';

    public function __construct(string $locale, string $pattern)
    {
        $this->locale = $locale;

        if (!$this->setPattern($pattern)) {
            throw new \IntlException('Message pattern is invalid.');
        }
    }

    public static function create(string $locale, string $pattern)
    {
        $formatter = new static($locale, '-');

        return $formatter->setPattern($pattern) ? $formatter : null;
    }

    public static function formatMessage(string $locale, string $pattern, array $values)
    {
        if (null === $formatter = self::create($locale, $pattern)) {
            return false;
        }

        return $formatter->format($values);
    }

    public function getLocale()
    {
        return $this->locale;
    }

    public function getPattern()
    {
        return $this->pattern;
    }

    public function getErrorCode()
    {
        return $this->errorCode;
    }

    public function getErrorMessage()
    {
        return $this->errorMessage;
    }

    public function setPattern(string $pattern)
    {
        try {
            $tokens = self::tokenizePattern($pattern);
            self::validateTokens($tokens);
            $this->tokens = $tokens;
            $this->pattern = $pattern;
        } catch (\DomainException $e) {
            return false;
        }

        return true;
    }

    public function format(array $values)
    {
        $this->errorCode = 0;
        $this->errorMessage = '';

        try {
            return self::parseTokens($this->tokens, $values, $this->locale);
        } catch (\DomainException $e) {
            $this->errorCode = -1;
            $this->errorMessage = $e->getMessage();

            return false;
        }
    }

    public function parse(string $string)
    {
        $this->errorCode = -1;
        $this->errorMessage = \sprintf('The PHP intl extension is required to use "MessageFormatter::%s()".', __FUNCTION__);

        return false;
    }

    public static function parseMessage(string $locale, string $pattern, string $message)
    {
        return false;
    }

    /**
     * @param string|null $number The number that replaces # in the messages of plural and selectordinal arguments
     */
    private static function parseTokens(array $tokens, array $values, $locale, ?string $number = null)
    {
        foreach ($tokens as $i => $token) {
            $tokens[$i] = \is_array($token) ? self::parseToken($token, $values, $locale) : self::unquote($token, $number);
        }

        return implode('', $tokens);
    }

    /**
     * Unescapes literal text like intl does in its default "double optional" apostrophe mode.
     */
    private static function unquote(string $text, ?string $number): string
    {
        if (null === $number && false === strpos($text, "'")) {
            return $text;
        }

        return preg_replace_callback(null === $number ? "/''|'(?=[{}])((?:[^']|'')*+)'?/" : "/''|'(?=[{}#])((?:[^']|'')*+)'?|#/", static function ($m) use ($number) {
            if ('#' === $m[0]) {
                return $number;
            }

            return "''" === $m[0] ? "'" : str_replace("''", "'", $m[1]);
        }, $text);
    }

    private static function validateTokens(array $tokens): void
    {
        foreach ($tokens as $token) {
            if (!\is_array($token)) {
                continue;
            }
            if (!preg_match(self::ARGUMENT_NAME_REGEXP, $token[0])) {
                throw new \DomainException('Message pattern is invalid.');
            }
            $type = isset($token[1]) ? trim($token[1]) : 'none';
            switch ($type) {
                case 'none':
                case 'number':
                case 'date':
                case 'time':
                case 'spellout':
                case 'ordinal':
                case 'duration':
                case 'choice':
                    break;
                case 'selectordinal':
                case 'plural':
                case 'select':
                    if (!isset($token[2])) {
                        throw new \DomainException('Message pattern is invalid.');
                    }
                    $sub = self::tokenizePattern($token[2], 'select' !== $type, true);
                    $c = \count($sub);
                    if ($c < 2) {
                        throw new \DomainException('Message pattern is invalid.');
                    }
                    $hasOther = false;
                    for ($i = 0; 1 + $i < $c; $i += 2) {
                        if (\is_array($sub[$i]) || !\is_array($sub[1 + $i])) {
                            throw new \DomainException('Message pattern is invalid.');
                        }
                        $selector = trim($sub[$i]);
                        if ('select' !== $type && 0 === $i && 0 === strncmp($selector, 'offset:', 7)) {
                            $offsetEnd = strpos(str_replace(["\n", "\r", "\t"], ' ', $selector), ' ', 7);
                            $selector = false !== $offsetEnd ? trim(substr($selector, 1 + $offsetEnd)) : '';
                        }
                        if ('other' === $selector) {
                            $hasOther = true;
                        }
                        self::validateTokens(self::tokenizePattern(implode(',', $sub[1 + $i]), 'select' !== $type));
                    }
                    if (!$hasOther) {
                        throw new \DomainException('Message pattern is invalid.');
                    }
                    break;
                default:
                    throw new \DomainException('Message pattern is invalid.');
            }
        }
    }

    /**
     * Splits a message into literal text and arguments, or the style of a plural or select argument into selectors and messages.
     *
     * @param bool $plural Whether the message, or the messages of the style, belong to a plural or selectordinal argument
     */
    private static function tokenizePattern(string $pattern, bool $plural = false, bool $style = false): array
    {
        if (false === strpos($pattern, '{')) {
            return [$pattern];
        }

        $tokens = [];
        $length = \strlen($pattern);
        $start = $i = 0;

        while ($length > $i += strcspn($pattern, $style ? '{}' : "'{}", $i)) {
            if ("'" === $pattern[$i]) {
                $i = self::skipQuote($pattern, $i, $plural);
            } elseif ('}' === $pattern[$i]) {
                if ($style) {
                    throw new \DomainException('Message pattern is invalid.');
                }
                // Like intl, an unmatched closing brace is literal text
                ++$i;
            } else {
                $end = $style ? self::skipMessage($pattern, 1 + $i, $plural) : self::skipArgument($pattern, $i);
                $tokens[] = substr($pattern, $start, $i - $start);
                $tokens[] = explode(',', substr($pattern, 1 + $i, $end - $i - 2), 3);
                $start = $i = $end;
            }
        }

        $tokens[] = substr($pattern, $start);

        return $tokens;
    }

    /**
     * Returns the position after the closing brace of the message that starts at $i.
     */
    private static function skipMessage(string $pattern, int $i, bool $plural): int
    {
        $length = \strlen($pattern);

        while ($length > $i += strcspn($pattern, "'{}", $i)) {
            if ("'" === $pattern[$i]) {
                $i = self::skipQuote($pattern, $i, $plural);
            } elseif ('{' === $pattern[$i]) {
                $i = self::skipArgument($pattern, $i);
            } else {
                return 1 + $i;
            }
        }

        throw new \DomainException('Message pattern is invalid.');
    }

    /**
     * Returns the position after the closing brace of the argument that starts at $i.
     */
    private static function skipArgument(string $pattern, int $i): int
    {
        preg_match('/\{[^,{}]*+(?:,\s*+(\w++)\s*+(,?))?/A', $pattern, $m, 0, $i);
        $i += \strlen($m[0]);
        $length = \strlen($pattern);

        if (isset($m[2][0]) && \in_array($m[1], ['plural', 'select', 'selectordinal'], true)) {
            while ($length > $i += strcspn($pattern, '{}', $i)) {
                if ('}' === $pattern[$i]) {
                    return 1 + $i;
                }
                $i = self::skipMessage($pattern, 1 + $i, 'select' !== $m[1]);
            }
        } else {
            // Like intl, any apostrophe quotes the style of other arguments, which can also contain balanced braces
            for ($depth = 0; $length > $i += strcspn($pattern, "'{}", $i); ++$i) {
                if ("'" === $pattern[$i]) {
                    if (false === $i = strpos($pattern, "'", 1 + $i)) {
                        break;
                    }
                } elseif ('{' === $pattern[$i]) {
                    ++$depth;
                } elseif (!$depth) {
                    return 1 + $i;
                } else {
                    --$depth;
                }
            }
        }

        throw new \DomainException('Message pattern is invalid.');
    }

    /**
     * Returns the position after the quoted literal text that starts at $i, or after the apostrophe when it starts none.
     */
    private static function skipQuote(string $pattern, int $i, bool $plural): int
    {
        $c = $pattern[1 + $i] ?? '';

        if ("'" === $c) {
            return 2 + $i;
        }

        if ('{' !== $c && '}' !== $c && ('#' !== $c || !$plural)) {
            return 1 + $i;
        }

        do {
            if (false === $i = strpos($pattern, "'", 2 + $i)) {
                return \strlen($pattern);
            }
        } while ("'" === ($pattern[1 + $i] ?? ''));

        return 1 + $i;
    }

    /**
     * Parses pattern based on ICU grammar.
     *
     * @see http://icu-project.org/apiref/icu4c/classMessageFormat.html#details
     */
    private static function parseToken(array $token, array $values, $locale)
    {
        if (!isset($values[$param = trim($token[0])])) {
            return '{'.$param.'}';
        }

        $arg = $values[$param];
        $type = isset($token[1]) ? trim($token[1]) : 'none';
        switch ($type) {
            case 'date': // XXX use DateFormatter?
            case 'time':
            case 'spellout':
            case 'ordinal':
            case 'duration':
            case 'choice':
                throw new \DomainException(\sprintf('The PHP intl extension is required to use the "%s" message format.', $type));
            case 'number':
                $format = isset($token[2]) ? trim($token[2]) : null;
                if (!is_numeric($arg) || (null !== $format && 'integer' !== $format)) {
                    throw new \DomainException('The PHP intl extension is required to use the "number" message format with non-integer values.');
                }

                if ('integer' !== ($token[2] ?? null)) {
                    return self::formatNumber((float) $arg, null !== $format ? 0 : 3);
                }

                // Like intl, which truncates the argument to a 64-bit integer when no space surrounds "integer"
                if (\is_float($arg) && !(-9.2233720368547758E18 <= $arg && $arg < 9.2233720368547758E18)) {
                    throw new \DomainException('Found PHP float with absolute value too large for 64 bit integer argument.');
                }

                // On 32-bit platforms, a float can hold a 64-bit integer that an int cannot
                $arg = \is_float($arg) && !(\PHP_INT_MIN <= $arg && $arg <= \PHP_INT_MAX) ? \sprintf('%.0f', $arg < 0 ? ceil($arg) : floor($arg)) : (string) (int) $arg;

                return preg_replace('/\B(?=(?:\d{3})+$)/', ',', $arg);

            case 'none':
                return $arg;

            case 'select':
                /* http://icu-project.org/apiref/icu4c/classicu_1_1SelectFormat.html
                selectStyle = (selector '{' message '}')+
                */
                if (!isset($token[2])) {
                    throw new \DomainException('Message pattern is invalid.');
                }
                $select = self::tokenizePattern($token[2], false, true);
                $c = \count($select);
                $message = false;
                for ($i = 0; 1 + $i < $c; ++$i) {
                    if (\is_array($select[$i]) || !\is_array($select[1 + $i])) {
                        throw new \DomainException('Message pattern is invalid.');
                    }
                    $selector = trim($select[$i++]);
                    if ($selector == $arg) {
                        $message = implode(',', $select[$i]);
                        break;
                    }
                    if (false === $message && 'other' === $selector) {
                        $message = implode(',', $select[$i]);
                    }
                }
                if (false !== $message) {
                    return self::parseTokens(self::tokenizePattern($message), $values, $locale);
                }
                break;

            case 'plural': // TODO make it locale-dependent based on symfony/translation rules
            case 'selectordinal':
                /* http://icu-project.org/apiref/icu4c/classicu_1_1PluralFormat.html
                pluralStyle = [offsetValue] (selector '{' message '}')+
                offsetValue = "offset:" number
                selector = explicitValue | keyword
                explicitValue = '=' number  // adjacent, no white space in between
                keyword = [^[[:Pattern_Syntax:][:Pattern_White_Space:]]]+
                message: see MessageFormat
                */
                if (!isset($token[2])) {
                    throw new \DomainException('Message pattern is invalid.');
                }
                $plural = self::tokenizePattern($token[2], true, true);
                $c = \count($plural);
                $message = $other = false;
                $offset = 0;
                $arg = (float) $arg; // like intl, which reads the argument as a double
                $number = self::formatNumber($arg);
                for ($i = 0; 1 + $i < $c; ++$i) {
                    if (\is_array($plural[$i]) || !\is_array($plural[1 + $i])) {
                        throw new \DomainException('Message pattern is invalid.');
                    }
                    $selector = trim($plural[$i++]);

                    if (1 === $i && 0 === strncmp($selector, 'offset:', 7)) {
                        $pos = strpos(str_replace(["\n", "\r", "\t"], ' ', $selector), ' ', 7);
                        $offset = (int) trim(substr($selector, 7, $pos - 7));
                        $selector = trim(substr($selector, 1 + $pos, \strlen($selector)));
                        $number = self::formatNumber($arg - $offset);
                    }
                    // Explicit values take precedence over keywords
                    if ('=' === $selector[0] && (float) substr($selector, 1, \strlen($selector)) == $arg) {
                        $message = $plural[$i];
                        break;
                    }
                    // Like intl, keywords are selected from the number as printed
                    if (false === $message && (
                        'plural' === $type && 'one' === $selector && '1' === ltrim($number, '-')
                        || 'selectordinal' === $type && self::getEnglishOrdinalCategory((float) str_replace(',', '', $number)) === $selector
                    )) {
                        $message = $plural[$i];
                    } elseif (false === $other && 'other' === $selector) {
                        $other = $plural[$i];
                    }
                }
                if (false !== $message || false !== $message = $other) {
                    return self::parseTokens(self::tokenizePattern(implode(',', $message), true), $values, $locale, $number);
                }
                break;
        }

        throw new \DomainException('Message pattern is invalid.');
    }

    /**
     * @see https://www.unicode.org/cldr/charts/latest/supplemental/language_plural_rules.html#en
     */
    private static function getEnglishOrdinalCategory($number): string
    {
        $n10 = fmod(abs($number), 10);
        $n100 = fmod(abs($number), 100);

        if (1.0 === $n10 && 11.0 !== $n100) {
            return 'one';
        }
        if (2.0 === $n10 && 12.0 !== $n100) {
            return 'two';
        }
        if (3.0 === $n10 && 13.0 !== $n100) {
            return 'few';
        }

        return 'other';
    }

    /**
     * Formats a float like ICU does in English: from its shortest decimal
     * form, rounded half-even to at most $maxFractionDigits fraction digits.
     */
    private static function formatNumber(float $number, int $maxFractionDigits = 3): string
    {
        if (is_nan($number)) {
            return 'NaN';
        }

        $sign = '-' === ((string) $number)[0] ? '-' : '';

        if (is_infinite($number)) {
            return $sign.'∞';
        }

        $i = 0;
        do {
            $digits = \sprintf('%.'.$i.'e', abs($number));
        } while (abs($number) !== (float) $digits && 17 > ++$i);

        [$digits, $exp] = explode('e', $digits);
        $digits = str_replace('.', '', $digits);
        $exp = (int) $exp;

        if (0 > $exp) {
            $digits = str_repeat('0', -$exp).$digits;
            $exp = 0;
        }

        // Keep the integer digits and the fraction digits, then round on the rest
        $length = $exp + 1 + $maxFractionDigits;
        $digits = str_pad($digits, $length + 1, '0');
        $rest = substr($digits, $length);
        $digits = substr($digits, 0, $length);

        if ('5' < $rest[0] || ('5' === $rest[0] && ('' !== rtrim(substr($rest, 1), '0') || $digits[-1] % 2))) {
            for ($i = $length - 1; 0 <= $i && '9' === $digits[$i]; --$i) {
                $digits[$i] = '0';
            }
            $digits = 0 > $i ? '1'.$digits : substr_replace($digits, (string) ($digits[$i] + 1), $i, 1);
        }

        $int = ltrim(substr($digits, 0, \strlen($digits) - $maxFractionDigits), '0') ?: '0';
        $fraction = rtrim(substr($digits, \strlen($digits) - $maxFractionDigits), '0');

        return $sign.preg_replace('/\B(?=(?:\d{3})+$)/', ',', $int).('' === $fraction ? '' : '.'.$fraction);
    }
}
