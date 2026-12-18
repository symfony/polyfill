<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Symfony\Polyfill\Php85\Uri\Rfc3986;

use Uri\InvalidUriException;
use Uri\Rfc3986\Uri as NativeUri;
use Uri\UriComparisonMode;

/**
 * Read-only polyfill: parsing, validation, getters and recomposition are
 * supported; modifying, resolving, comparing and serializing URIs are not.
 *
 * @see https://wiki.php.net/rfc/url_parsing_api
 *
 * @internal
 */
readonly class Uri
{
    private const ALPHA = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
    private const DIGIT = '0123456789';
    private const HEXDIG = '0123456789ABCDEFabcdef';
    private const UNRESERVED = self::ALPHA.self::DIGIT.'-._~';
    private const SUB_DELIMS = '!$&\'()*+,;=';

    /**
     * @var array{scheme: ?string, userinfo: ?string, host: ?string, authorityHost: ?string, port: ?string, path: string, query: ?string, fragment: ?string}
     */
    private array $raw;

    /**
     * @var array{scheme: ?string, userinfo: ?string, host: ?string, authorityHost: ?string, port: ?string, path: string, query: ?string, fragment: ?string}
     */
    private array $normalized;

    public function __construct(string $uri, ?NativeUri $baseUrl = null)
    {
        if (isset($this->raw)) {
            throw new \Error('Cannot modify readonly object of class '.NativeUri::class);
        }

        if (null !== $baseUrl) {
            throw self::unsupported('Resolving a URI against a base URL');
        }

        if (null === $raw = self::parseUri($uri)) {
            throw new InvalidUriException('The specified URI is malformed');
        }

        if (null !== $raw['port'] && '' !== $raw['port']) {
            $port = ltrim($raw['port'], '0');
            $max = (string) \PHP_INT_MAX;

            if (\strlen($port) > \strlen($max) || (\strlen($port) === \strlen($max) && 0 < strcmp($port, $max))) {
                throw new InvalidUriException('The port is out of range');
            }
        }

        $this->raw = $raw;
        $this->normalized = self::normalize($raw);
    }

    public static function parse(string $uri, ?NativeUri $baseUrl = null): ?static
    {
        try {
            return new static($uri, $baseUrl);
        } catch (InvalidUriException $e) {
            return null;
        }
    }

    public function getScheme(): ?string
    {
        return $this->normalized['scheme'];
    }

    public function getRawScheme(): ?string
    {
        return $this->raw['scheme'];
    }

    public function withScheme(?string $scheme): static
    {
        throw self::unsupported(NativeUri::class.'::'.__FUNCTION__.'()');
    }

    public function getUserInfo(): ?string
    {
        return $this->normalized['userinfo'];
    }

    public function getRawUserInfo(): ?string
    {
        return $this->raw['userinfo'];
    }

    public function withUserInfo(#[\SensitiveParameter] ?string $userinfo): static
    {
        throw self::unsupported(NativeUri::class.'::'.__FUNCTION__.'()');
    }

    public function getUsername(): ?string
    {
        return self::getUsernameFromUserInfo($this->normalized['userinfo']);
    }

    public function getRawUsername(): ?string
    {
        return self::getUsernameFromUserInfo($this->raw['userinfo']);
    }

    public function getPassword(): ?string
    {
        return self::getPasswordFromUserInfo($this->normalized['userinfo']);
    }

    public function getRawPassword(): ?string
    {
        return self::getPasswordFromUserInfo($this->raw['userinfo']);
    }

    public function getHost(): ?string
    {
        return $this->normalized['host'];
    }

    public function getRawHost(): ?string
    {
        return $this->raw['host'];
    }

    public function withHost(?string $host): static
    {
        throw self::unsupported(NativeUri::class.'::'.__FUNCTION__.'()');
    }

    public function getPort(): ?int
    {
        $port = $this->raw['port'];

        return null === $port || '' === $port ? null : (int) $port;
    }

    public function withPort(?int $port): static
    {
        throw self::unsupported(NativeUri::class.'::'.__FUNCTION__.'()');
    }

    public function getPath(): string
    {
        return $this->normalized['path'];
    }

    public function getRawPath(): string
    {
        return $this->raw['path'];
    }

    public function withPath(string $path): static
    {
        throw self::unsupported(NativeUri::class.'::'.__FUNCTION__.'()');
    }

    public function getQuery(): ?string
    {
        return $this->normalized['query'];
    }

    public function getRawQuery(): ?string
    {
        return $this->raw['query'];
    }

    public function withQuery(?string $query): static
    {
        throw self::unsupported(NativeUri::class.'::'.__FUNCTION__.'()');
    }

    public function getFragment(): ?string
    {
        return $this->normalized['fragment'];
    }

    public function getRawFragment(): ?string
    {
        return $this->raw['fragment'];
    }

    public function withFragment(?string $fragment): static
    {
        throw self::unsupported(NativeUri::class.'::'.__FUNCTION__.'()');
    }

    public function equals(NativeUri $uri, UriComparisonMode $comparisonMode = UriComparisonMode::ExcludeFragment): bool
    {
        throw self::unsupported(NativeUri::class.'::'.__FUNCTION__.'()');
    }

    public function toString(): string
    {
        return self::recompose($this->normalized);
    }

    public function toRawString(): string
    {
        return self::recompose($this->raw);
    }

    public function resolve(string $uri): static
    {
        throw self::unsupported(NativeUri::class.'::'.__FUNCTION__.'()');
    }

    public function __serialize(): array
    {
        throw self::unsupported('Serializing a URI');
    }

    public function __unserialize(array $data): void
    {
        throw self::unsupported('Unserializing a URI');
    }

    public function __debugInfo(): array
    {
        if (!isset($this->raw)) {
            // Throwing from __debugInfo() is a fatal error, e.g. in var_dump()
            return [];
        }

        return [
            'scheme' => $this->raw['scheme'],
            'username' => $this->getRawUsername(),
            'password' => $this->getRawPassword(),
            'host' => $this->raw['host'],
            'port' => $this->getPort(),
            'path' => $this->raw['path'],
            'query' => $this->raw['query'],
            'fragment' => $this->raw['fragment'],
        ];
    }

    private static function unsupported(string $feature): \LogicException
    {
        return new \LogicException(\sprintf('%s is not supported by the polyfill of "%s", use PHP 8.5+ instead.', $feature, NativeUri::class));
    }

    private static function getUsernameFromUserInfo(?string $userInfo): ?string
    {
        if (null === $userInfo) {
            return null;
        }

        return false === ($i = strpos($userInfo, ':')) ? $userInfo : substr($userInfo, 0, $i);
    }

    private static function getPasswordFromUserInfo(?string $userInfo): ?string
    {
        if (null === $userInfo) {
            return null;
        }

        return false === ($i = strpos($userInfo, ':')) ? '' : substr($userInfo, $i + 1);
    }

    /**
     * Splits and validates a URI-reference as defined by RFC 3986, section 4.1.
     *
     * Validation deliberately doesn't rely on PCRE: its limits would turn long valid URIs into invalid ones.
     */
    private static function parseUri(string $uri): ?array
    {
        $pchar = self::UNRESERVED.self::SUB_DELIMS.':@';
        $scheme = $userInfo = $host = $authorityHost = $port = $query = $fragment = null;

        if (false !== $i = strpos($uri, '#')) {
            $fragment = substr($uri, $i + 1);
            $uri = substr($uri, 0, $i);
        }

        if (false !== $i = strpos($uri, '?')) {
            $query = substr($uri, $i + 1);
            $uri = substr($uri, 0, $i);
        }

        if (1 === strspn($uri, self::ALPHA, 0, 1) && ':' === ($uri[$i = strspn($uri, self::ALPHA.self::DIGIT.'+-.')] ?? '')) {
            $scheme = substr($uri, 0, $i);
            $uri = substr($uri, $i + 1);
        }

        if (str_starts_with($uri, '//')) {
            $i = strcspn($uri, '/', 2);
            $path = substr($uri, 2 + $i);
            $host = substr($uri, 2, $i);

            if (false !== $i = strrpos($host, '@')) {
                $userInfo = substr($host, 0, $i);
                $host = substr($host, $i + 1);

                if (!self::isValid($userInfo, self::UNRESERVED.self::SUB_DELIMS.':')) {
                    return null;
                }
            }

            if ('[' === ($host[0] ?? '')) {
                if (false === $i = strpos($host, ']')) {
                    return null;
                }

                if (\strlen($host) > ++$i) {
                    if (':' !== $host[$i]) {
                        return null;
                    }

                    $port = substr($host, $i + 1);
                    $host = substr($host, 0, $i);
                }

                $literal = substr($host, 1, -1);

                if (self::isIpvFuture($literal)) {
                    $authorityHost = $host;
                } elseif (null !== $ip = self::expandIpv6($literal)) {
                    // The recomposed authority uses the expanded form, the host getters don't
                    $authorityHost = '['.$ip.']';
                } else {
                    return null;
                }
            } else {
                if (false !== $i = strpos($host, ':')) {
                    $port = substr($host, $i + 1);
                    $host = substr($host, 0, $i);
                }

                if (!self::isValid($host, self::UNRESERVED.self::SUB_DELIMS)) {
                    return null;
                }

                $authorityHost = $host;
            }

            if (null !== $port && \strlen($port) !== strspn($port, self::DIGIT)) {
                return null;
            }
        } else {
            $path = $uri;

            // The first segment of a relative-path reference cannot contain a colon
            if (null === $scheme && strcspn($path, ':') < strcspn($path, '/')) {
                return null;
            }
        }

        if (!self::isValid($path, $pchar.'/')
            || (null !== $query && !self::isValid($query, $pchar.'/?'))
            || (null !== $fragment && !self::isValid($fragment, $pchar.'/?'))
        ) {
            return null;
        }

        return [
            'scheme' => $scheme,
            'userinfo' => $userInfo,
            'host' => $host,
            'authorityHost' => $authorityHost,
            'port' => $port,
            'path' => $path,
            'query' => $query,
            'fragment' => $fragment,
        ];
    }

    /**
     * Tells whether a component is made only of the given characters and of percent-encoded octets.
     */
    private static function isValid(string $component, string $allowedChars): bool
    {
        $length = \strlen($component);
        $i = 0;

        while ($length > $i += strspn($component, $allowedChars, $i)) {
            if ('%' !== $component[$i] || 2 !== strspn($component, self::HEXDIG, $i + 1, 2)) {
                return false;
            }

            $i += 3;
        }

        return true;
    }

    private static function isIpvFuture(string $literal): bool
    {
        if (1 !== strspn($literal, 'vV', 0, 1) || !($i = strspn($literal, self::HEXDIG, 1)) || '.' !== ($literal[++$i] ?? '')) {
            return false;
        }

        return \strlen($literal) > ++$i && \strlen($literal) === $i + strspn($literal, self::UNRESERVED.self::SUB_DELIMS.':', $i);
    }

    /**
     * Validates an IPv6address as defined by RFC 3986, section 3.2.2,
     * and returns its eight groups, zero-padded.
     */
    private static function expandIpv6(string $ip): ?string
    {
        $parts = explode('::', $ip, 3);

        if (2 < \count($parts)) {
            return null;
        }

        $groups = [[], []];

        foreach ($parts as $i => $part) {
            if ('' === $part) {
                continue;
            }

            $pieces = explode(':', $part, 9);

            // Only the last 32 bits can use the dotted-quad notation
            if ($i === \count($parts) - 1 && str_contains($piece = $pieces[\count($pieces) - 1], '.')) {
                $octets = explode('.', $piece, 5);

                if (4 !== \count($octets)) {
                    return null;
                }

                foreach ($octets as $octet) {
                    // dec-octet: no leading zeros, 255 at most
                    if (!($length = \strlen($octet)) || 3 < $length || $length !== strspn($octet, self::DIGIT) || (1 < $length && '0' === $octet[0]) || 255 < (int) $octet) {
                        return null;
                    }
                }

                array_splice($pieces, -1, 1, [\sprintf('%02x%02x', $octets[0], $octets[1]), \sprintf('%02x%02x', $octets[2], $octets[3])]);
            }

            foreach ($pieces as $piece) {
                if (!($length = \strlen($piece)) || 4 < $length || $length !== strspn($piece, self::HEXDIG)) {
                    return null;
                }

                $groups[$i][] = str_pad(strtolower($piece), 4, '0', \STR_PAD_LEFT);
            }
        }

        $count = \count($groups[0]) + \count($groups[1]);

        if (1 === \count($parts)) {
            return 8 === $count ? implode(':', $groups[0]) : null;
        }

        if (7 < $count) {
            return null;
        }

        return implode(':', array_merge($groups[0], array_fill(0, 8 - $count, '0000'), $groups[1]));
    }

    /**
     * Applies the syntax-based normalizations of RFC 3986, section 6.2.2, the same way uriparser does.
     */
    private static function normalize(array $uri): array
    {
        if (null !== $uri['scheme']) {
            $uri['scheme'] = strtolower($uri['scheme']);
        }

        if (null !== $host = $uri['host']) {
            if (0 === stripos($host, '[v')) {
                $uri['host'] = $uri['authorityHost'] = strtolower($host);
            } else {
                $uri['host'] = self::normalizePercentEncoding($host, true);

                if ('[' !== ($host[0] ?? '')) {
                    $uri['authorityHost'] = $uri['host'];
                }
            }
        }

        if (null !== $uri['port'] && '' !== $uri['port']) {
            $uri['port'] = substr($uri['port'], min(strspn($uri['port'], '0'), \strlen($uri['port']) - 1));
        }

        foreach (['userinfo', 'path', 'query', 'fragment'] as $component) {
            if (null !== $uri[$component]) {
                $uri[$component] = self::normalizePercentEncoding($uri[$component], false);
            }
        }

        if (str_contains($uri['path'], '.')) {
            $uri['path'] = self::removeDotSegments($uri['path'], null !== $uri['scheme'], null !== $uri['host']);
        }

        return $uri;
    }

    /**
     * Decodes percent-encoded unreserved characters and uppercases the other percent-encoded octets,
     * optionally lowercasing everything else.
     */
    private static function normalizePercentEncoding(string $component, bool $lowercase): string
    {
        if (false === $i = strpos($component, '%')) {
            return $lowercase ? strtolower($component) : $component;
        }

        $result = '';
        $offset = 0;

        do {
            $chunk = substr($component, $offset, $i - $offset);
            $hex = substr($component, $i + 1, 2);
            $char = \chr(hexdec($hex));

            if (1 !== strspn($char, self::UNRESERVED)) {
                $char = '%'.strtoupper($hex);
            } elseif ($lowercase) {
                $char = strtolower($char);
            }

            $result .= ($lowercase ? strtolower($chunk) : $chunk).$char;
            $offset = $i + 3;
        } while (false !== $i = strpos($component, '%', $offset));

        $chunk = substr($component, $offset);

        return $result.($lowercase ? strtolower($chunk) : $chunk);
    }

    /**
     * Removes the dot-segments of a path like uriparser does: leading ".." segments
     * are kept in relative references, and a leading "." segment is kept when removing
     * it would turn the start of the path into an authority or a scheme.
     */
    private static function removeDotSegments(string $path, bool $hasScheme, bool $hasHost): string
    {
        $isAbsolute = !$hasHost && '/' === ($path[0] ?? '');
        $isRelative = !$hasScheme && !$isAbsolute;

        if ($hasHost || $isAbsolute) {
            $path = substr($path, 1);
        }

        $segments = '' === $path && !$hasHost ? [] : explode('/', $path);
        $last = \count($segments) - 1;
        $result = [];

        foreach ($segments as $i => $segment) {
            if ('.' === $segment) {
                if (!$result && $i < $last && (('' === $segments[$i + 1] && !$hasHost) || ($isRelative && str_contains($segments[$i + 1], ':')))) {
                    $result[] = $segment;
                } elseif ($i === $last && ($result || $hasHost)) {
                    $result[] = '';
                }
            } elseif ('..' === $segment) {
                if ($isRelative && (!$result || '..' === $result[\count($result) - 1])) {
                    $result[] = $segment;
                } elseif ($result) {
                    array_pop($result);

                    if ($i === $last) {
                        $result[] = '';
                    }
                } elseif ($i === $last && !$isAbsolute) {
                    $result[] = '';
                }
            } else {
                $result[] = $segment;
            }
        }

        if ([''] === $result && !$isAbsolute && !$hasHost) {
            $result = [];
        }

        if (!$result) {
            return $isAbsolute ? '/' : '';
        }

        return ($isAbsolute || $hasHost ? '/' : '').implode('/', $result);
    }

    private static function recompose(array $uri): string
    {
        $string = '';

        if (null !== $uri['scheme']) {
            $string = $uri['scheme'].':';
        }

        if (null !== $uri['host']) {
            $string .= '//';

            if (null !== $uri['userinfo']) {
                $string .= $uri['userinfo'].'@';
            }

            $string .= $uri['authorityHost'];

            if (null !== $uri['port']) {
                $string .= ':'.$uri['port'];
            }
        }

        $string .= $uri['path'];

        if (null !== $uri['query']) {
            $string .= '?'.$uri['query'];
        }

        if (null !== $uri['fragment']) {
            $string .= '#'.$uri['fragment'];
        }

        return $string;
    }
}
