<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Symfony\Polyfill\Tests\Php85;

use PHPUnit\Framework\TestCase;
use Symfony\Polyfill\Php85\Uri\Rfc3986\Uri as UriPolyfill;
use Uri\InvalidUriException;
use Uri\Rfc3986\Uri;
use Uri\UriComparisonMode;
use Uri\UriException;

/**
 * @requires PHP >= 8.2
 */
class UriTest extends TestCase
{
    /**
     * The polyfill and the class of the runtime: the native one as of PHP 8.5, the polyfill before.
     */
    public static function provideClasses(): iterable
    {
        yield 'polyfill' => [UriPolyfill::class];
        yield 'runtime' => [Uri::class];
    }

    /**
     * @dataProvider provideUris
     */
    public function testUri(string $class, string $uri, $expected, ?string $expectedString = null, ?array $expectedRaw = null, ?array $expectedNormalized = null)
    {
        if (null === $expectedRaw) {
            $this->assertNull($class::parse($uri));

            try {
                new $class($uri);
                $this->fail('An InvalidUriException should have been thrown.');
            } catch (InvalidUriException $e) {
                $this->assertSame(InvalidUriException::class, \get_class($e));
                $this->assertSame($expected, $e->getMessage());
                $this->assertSame(0, $e->getCode());
            }

            return;
        }

        $expectedNormalized = $expectedNormalized ?? $expectedRaw;

        foreach ([new $class($uri), $class::parse($uri)] as $u) {
            $this->assertInstanceOf($class, $u);
            $this->assertSame($expected, $u->toRawString());
            $this->assertSame($expectedString, $u->toString());
            $this->assertSame($expectedRaw, [
                $u->getRawScheme(),
                $u->getRawUserInfo(),
                $u->getRawUsername(),
                $u->getRawPassword(),
                $u->getRawHost(),
                $u->getPort(),
                $u->getRawPath(),
                $u->getRawQuery(),
                $u->getRawFragment(),
            ]);
            $this->assertSame($expectedNormalized, [
                $u->getScheme(),
                $u->getUserInfo(),
                $u->getUsername(),
                $u->getPassword(),
                $u->getHost(),
                $u->getPort(),
                $u->getPath(),
                $u->getQuery(),
                $u->getFragment(),
            ]);
            $this->assertSame(array_combine(
                ['scheme', 'username', 'password', 'host', 'port', 'path', 'query', 'fragment'],
                [$expectedRaw[0], $expectedRaw[2], $expectedRaw[3], $expectedRaw[4], $expectedRaw[5], $expectedRaw[6], $expectedRaw[7], $expectedRaw[8]]
            ), $u->__debugInfo());
        }
    }

    public static function provideUris(): iterable
    {
        foreach (self::provideClasses() as $name => [$class]) {
            foreach (require __DIR__.'/fixtures/rfc3986-uris.php' as $i => $row) {
                yield $name.' #'.$i => array_merge([$class], $row);
            }
        }
    }

    /**
     * @dataProvider provideLongUris
     */
    public function testLongUris(string $class, string $uri, ?string $expectedString)
    {
        // Parsing must not depend on the limits of PCRE
        $ini = [
            'pcre.jit' => ini_set('pcre.jit', '0'),
            'pcre.backtrack_limit' => ini_set('pcre.backtrack_limit', '1000'),
            'pcre.recursion_limit' => ini_set('pcre.recursion_limit', '1000'),
        ];

        try {
            $u = $class::parse($uri);
        } finally {
            foreach ($ini as $name => $value) {
                ini_set($name, $value);
            }
        }

        if (null === $expectedString) {
            $this->assertNull($u);

            return;
        }

        $this->assertInstanceOf($class, $u);
        $this->assertTrue($uri === $u->toRawString());
        $this->assertTrue($expectedString === $u->toString());
    }

    public static function provideLongUris(): iterable
    {
        $n = 20000;
        $uris = [];

        $uris['percent-encoded path'] = ['http://h/'.str_repeat('%41', $n), 'http://h/'.str_repeat('A', $n)];
        $uris['path segments'] = ['http://h'.str_repeat('/a', $n), 'http://h'.str_repeat('/a', $n)];
        $uris['empty path segments'] = ['http://h'.str_repeat('/', $n), 'http://h'.str_repeat('/', $n)];
        $uris['dot segments'] = ['http://h'.str_repeat('/a/..', $n).'/b', 'http://h/b'];
        $uris['relative dot segments'] = [str_repeat('../', $n).'a', str_repeat('../', $n).'a'];
        $uris['host'] = ['http://'.str_repeat('A%41%2f', $n), 'http://'.str_repeat('aa%2F', $n)];
        $uris['userinfo'] = ['http://'.str_repeat('u%7e:', $n).'@h', 'http://'.str_repeat('u~:', $n).'@h'];
        $uris['query'] = ['http://h/?'.str_repeat('a=%c3%a9&', $n), 'http://h/?'.str_repeat('a=%C3%A9&', $n)];
        $uris['fragment'] = ['#'.str_repeat('%2f/?', $n), '#'.str_repeat('%2F/?', $n)];
        $uris['scheme'] = [str_repeat('A', $n).':b', str_repeat('a', $n).':b'];
        $uris['IPvFuture'] = ['http://[V1.'.str_repeat('A:', $n).']', 'http://[v1.'.str_repeat('a:', $n).']'];
        $uris['invalid path'] = ['http://h/'.str_repeat('%41', $n).'%4', null];
        $uris['invalid path with a line feed'] = ['http://h'.str_repeat('/a', $n)."\n", null];
        $uris['invalid host'] = ['http://'.str_repeat('a%41', $n).'%', null];
        $uris['invalid query'] = ['http://h/?'.str_repeat('a', $n).' ', null];
        $uris['invalid fragment'] = ['http://h/#'.str_repeat('a', $n).'#', null];
        $uris['invalid userinfo'] = ['http://'.str_repeat('u', $n).'@@h', null];
        $uris['invalid port'] = ['http://h:'.str_repeat('1', $n).'x', null];
        $uris['invalid IPv6'] = ['http://['.str_repeat('1:', $n).']', null];
        $uris['colon in the first segment'] = [str_repeat('a', $n).'/b:c', str_repeat('a', $n).'/b:c'];
        $uris['colon in the first segment, invalid'] = [str_repeat('a', $n).'_:c', null];

        foreach (self::provideClasses() as $name => [$class]) {
            foreach ($uris as $description => $row) {
                yield $name.', '.$description => array_merge([$class], $row);
            }
        }
    }

    /**
     * @dataProvider provideClasses
     */
    public function testPortWithLeadingZeros(string $class)
    {
        if (Uri::class === $class && \PHP_VERSION_ID >= 80500 && \PHP_VERSION_ID < 80513) {
            $this->markTestSkipped('Ports with many leading zeros are rejected before PHP 8.5.13.');
        }

        $uri = new $class('http://example.com:0000000000000000000000000000443');

        $this->assertSame(443, $uri->getPort());
        $this->assertSame('http://example.com:0000000000000000000000000000443', $uri->toRawString());
        $this->assertSame('http://example.com:443', $uri->toString());
    }

    /**
     * @dataProvider provideClasses
     */
    public function testPortOutOfRange(string $class)
    {
        $this->assertSame(\PHP_INT_MAX, (new $class('http://example.com:'.\PHP_INT_MAX))->getPort());
        $this->assertNull($class::parse('http://example.com:1'.\PHP_INT_MAX));

        $this->expectException(InvalidUriException::class);
        $this->expectExceptionMessage('The port is out of range');

        new $class('http://example.com:1'.\PHP_INT_MAX);
    }

    public function testClasses()
    {
        $r = new \ReflectionClass(Uri::class);

        $this->assertTrue($r->isFinal());
        $this->assertTrue($r->isReadOnly());
        $this->assertSame(\Exception::class, get_parent_class(UriException::class));
        $this->assertSame(UriException::class, get_parent_class(InvalidUriException::class));
        $this->assertSame(['IncludeFragment', 'ExcludeFragment'], array_column(UriComparisonMode::cases(), 'name'));
    }

    /**
     * @dataProvider provideClasses
     */
    public function testDebugInfo(string $class)
    {
        $this->assertSame([
            'scheme' => 'HTTPS',
            'username' => 'us%65r',
            'password' => 'p%41ss',
            'host' => 'EXAMPLE.com',
            'port' => 443,
            'path' => '/a/../b',
            'query' => 'q=%7e',
            'fragment' => 'f',
        ], (new $class('HTTPS://us%65r:p%41ss@EXAMPLE.com:0443/a/../b?q=%7e#f'))->__debugInfo());

        $this->assertSame([
            'scheme' => null,
            'username' => null,
            'password' => null,
            'host' => null,
            'port' => null,
            'path' => '',
            'query' => null,
            'fragment' => null,
        ], (new $class(''))->__debugInfo());
    }

    /**
     * @dataProvider provideClasses
     */
    public function testClone(string $class)
    {
        $uri = new $class('HTTP://example.com/a/./b');
        $clone = clone $uri;

        $this->assertNotSame($uri, $clone);
        $this->assertSame('HTTP://example.com/a/./b', $clone->toRawString());
        $this->assertSame('http://example.com/a/b', $clone->toString());
    }

    /**
     * @dataProvider provideClasses
     */
    public function testConstructorCannotBeCalledTwice(string $class)
    {
        $uri = new $class('http://example.com/');

        try {
            $uri->__construct('http://example.org/');
            $this->fail('An Error should have been thrown.');
        } catch (\Error $e) {
            $this->assertSame('Cannot modify readonly object of class Uri\Rfc3986\Uri', $e->getMessage());
        }

        $this->assertSame('http://example.com/', $uri->toString());
    }

    public function testInstanceCreatedWithoutConstructor()
    {
        // The native class cannot be instantiated without its constructor; the polyfill can, but must never end in a fatal error
        $uri = (new \ReflectionClass(UriPolyfill::class))->newInstanceWithoutConstructor();

        $this->assertSame([], $uri->__debugInfo());

        ob_start();
        var_dump($uri);
        ob_end_clean();

        foreach (['getScheme', 'getRawScheme', 'getHost', 'getRawHost', 'getPort', 'getPath', 'getRawPath', 'toString', 'toRawString'] as $method) {
            try {
                $uri->$method();
                $this->fail(\sprintf('%s() should throw on an instance created without its constructor.', $method));
            } catch (\Error $e) {
                $this->assertStringContainsString('must not be accessed before initialization', $e->getMessage());
            }
        }
    }

    /**
     * @dataProvider provideUnsupportedOperations
     */
    public function testUnsupportedOperations(\Closure $operation)
    {
        $uri = new UriPolyfill('http://example.com/');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('is not supported by the polyfill');

        $operation($uri);
    }

    public static function provideUnsupportedOperations(): iterable
    {
        // The parameters that take a URI are typed with the class of the runtime
        $other = static function () { return new Uri('http://example.com/'); };

        yield 'base URL' => [static function () use ($other) { new UriPolyfill('/foo', $other()); }];
        yield 'base URL with parse()' => [static function () use ($other) { UriPolyfill::parse('/foo', $other()); }];
        yield 'withScheme()' => [static function (UriPolyfill $uri) { $uri->withScheme('https'); }];
        yield 'withUserInfo()' => [static function (UriPolyfill $uri) { $uri->withUserInfo('user:pass'); }];
        yield 'withHost()' => [static function (UriPolyfill $uri) { $uri->withHost('example.org'); }];
        yield 'withPort()' => [static function (UriPolyfill $uri) { $uri->withPort(8080); }];
        yield 'withPath()' => [static function (UriPolyfill $uri) { $uri->withPath('/foo'); }];
        yield 'withQuery()' => [static function (UriPolyfill $uri) { $uri->withQuery('foo=bar'); }];
        yield 'withFragment()' => [static function (UriPolyfill $uri) { $uri->withFragment('foo'); }];
        yield 'equals()' => [static function (UriPolyfill $uri) use ($other) { $uri->equals($other()); }];
        yield 'resolve()' => [static function (UriPolyfill $uri) { $uri->resolve('/foo'); }];
        yield 'serialize()' => [static function (UriPolyfill $uri) { serialize($uri); }];
        yield 'unserialize()' => [static function () { unserialize(\sprintf('O:%d:"%s":2:{i:0;a:1:{s:3:"uri";s:19:"http://example.com/";}i:1;a:0:{}}', \strlen(UriPolyfill::class), UriPolyfill::class)); }];
    }
}
