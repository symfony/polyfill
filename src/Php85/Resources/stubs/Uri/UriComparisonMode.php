<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Uri;

if (\PHP_VERSION_ID < 80500 && \PHP_VERSION_ID >= 80100) {
    enum UriComparisonMode
    {
        case IncludeFragment;
        case ExcludeFragment;
    }
}
