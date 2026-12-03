<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * Prepended to every test run by divergence/run.php, it loads the polyfill so
 * that the test suite of the extension can run against it.
 */

$autoload = getenv('DEEPCLONE_POLYFILL_AUTOLOAD') ?: dirname(__DIR__, 3).'/vendor/autoload.php';

if (!is_file($autoload)) {
    fwrite(STDERR, sprintf("The autoloader of the polyfill was not found at %s.\n", $autoload));
    exit(1);
}

require $autoload;

if (!function_exists('deepclone_to_array')) {
    fwrite(STDERR, "The polyfill did not define deepclone_to_array().\n");
    exit(1);
}
