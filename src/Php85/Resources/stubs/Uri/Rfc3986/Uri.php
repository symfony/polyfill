<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Uri\Rfc3986;

use Symfony\Polyfill\Php85 as p;

if (\PHP_VERSION_ID < 80500 && \PHP_VERSION_ID >= 80200) {
    final readonly class Uri extends p\Uri\Rfc3986\Uri
    {
    }
}
