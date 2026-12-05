<?php

/*
 * This file is part of the Symfony package.
 *
 * Runs the test suite of the deepclone extension against the polyfill, and
 * compares the failures with the divergences that are known and documented.
 *
 * The suite lives in the extension repository, it is fetched from there.
 *
 * Usage:
 *   php divergence/run.php [options]
 *
 *   --ref=REF          the branch, the tag or the commit of the extension to test
 *                      (default: $DEEPCLONE_EXTENSION_REF, then the release below)
 *   --tests=DIR        the test suite to run, instead of the one of the extension
 *   --autoload=FILE    the autoloader of the polyfill (default: vendor/autoload.php)
 *   --known=FILE       the known divergences (default: divergence/known-divergences.json)
 *   --run-tests=FILE   the run-tests.php of php-src (default: $RUN_TESTS_PHPT, then a download)
 *   --jobs=N           the number of tests to run in parallel (default: 4)
 *   --collect          print the list of failing tests as JSON and exit
 *   --show-diff        print the diff of the failing tests
 *   --keep             keep the temporary files
 *
 * The exit code is 0 when the polyfill fails exactly the known divergences.
 */

$options = getopt('', ['ref:', 'tests:', 'known:', 'run-tests:', 'autoload:', 'jobs:', 'collect', 'show-diff', 'keep']);

$knownFile = $options['known'] ?? __DIR__.'/known-divergences.json';
// The latest release of the extension, so that a change in its main branch cannot turn an unrelated pull request red.
// Bump it with each release of the extension, and update the known divergences with it.
$ref = $options['ref'] ?? (getenv('DEEPCLONE_EXTENSION_REF') ?: 'v0.8.14');
$runTests = $options['run-tests'] ?? (getenv('RUN_TESTS_PHPT') ?: null);
$autoload = $options['autoload'] ?? (getenv('DEEPCLONE_POLYFILL_AUTOLOAD') ?: dirname(__DIR__, 3).'/vendor/autoload.php');
$jobs = (int) ($options['jobs'] ?? 4);
$showDiff = isset($options['show-diff']);
$keep = isset($options['keep']);

if (extension_loaded('deepclone')) {
    fwrite(STDERR, "The deepclone extension is loaded, the polyfill would not be used. Disable it.\n");
    exit(1);
}

if (!is_file($autoload)) {
    fwrite(STDERR, sprintf("The autoloader of the polyfill was not found at %s.\n", $autoload));
    exit(1);
}

$known = is_file($knownFile) ? json_decode(file_get_contents($knownFile), true) : [];

if (!is_array($known)) {
    fwrite(STDERR, sprintf("%s does not hold valid JSON.\n", $knownFile));
    exit(1);
}

$version = PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;

$expected = expectedDivergences($known, $version);

$tmpDir = sys_get_temp_dir().'/polyfill-divergence-'.getmypid().'-'.bin2hex(random_bytes(4));

if (!mkdir($tmpDir, 0o777, true) && !is_dir($tmpDir)) {
    fwrite(STDERR, sprintf("Could not create %s.\n", $tmpDir));
    exit(1);
}

if (!$keep) {
    register_shutdown_function(static function () use ($tmpDir): void {
        removeDirectory($tmpDir);
    });
}

$extensionDir = $tmpDir.'/php-ext-deepclone';

if (isset($options['tests'])) {
    $sourceTests = $options['tests'];
} else {
    if (!fetchExtension($ref, $extensionDir)) {
        fwrite(STDERR, sprintf("Could not fetch the tests of the extension at %s.\n", $ref));
        exit(1);
    }

    $sourceTests = $extensionDir.'/tests';
}

$testsDir = $tmpDir.'/tests';

if (!prepareSuite($sourceTests, $testsDir)) {
    fwrite(STDERR, sprintf("Could not copy the test suite to %s.\n", $testsDir));
    exit(1);
}

$runTests = $runTests ?? downloadRunTests($tmpDir, $version);

if (!is_file($runTests)) {
    fwrite(STDERR, "run-tests.php was not found, pass it with --run-tests=FILE.\n");
    exit(1);
}

$env = array_filter(getenv(), 'is_string');
$env['DEEPCLONE_POLYFILL_AUTOLOAD'] = $autoload;
$env['TEST_PHP_EXECUTABLE'] = PHP_BINARY;

[$status, $output] = run([PHP_BINARY, $runTests, '-q', '-j'.$jobs, '-d', 'auto_prepend_file='.(__DIR__.'/bootstrap.php')], $env, $testsDir, $showDiff);

if ($showDiff) {
    echo $output;
}

// The harness exits with a failure status when tests fail, so the status is only meaningful without a summary: a fatal
// error, an empty or a missing suite must not pass as a run without failures
if (!hasCompleteSummary($output)) {
    fwrite(STDERR, sprintf("The harness did not complete a run of the test suite (exit status %d).\n", $status));
    exit(1);
}

[$failed, $skipped] = parseSummary($output);

$failed = array_values(array_unique(array_map('basename', $failed)));
$skipped = array_values(array_unique(array_map('basename', $skipped)));
sort($failed);
sort($skipped);

if (isset($options['collect'])) {
    echo json_encode(['version' => $version, 'ref' => $ref, 'failed' => $failed], JSON_PRETTY_PRINT), "\n";
    exit(0);
}

printf("deepclone test suite of the extension (%s), run against the polyfill (PHP %s)\n", $ref, $version);
printf("%d tests, %d failed, %d skipped\n", count(glob($testsDir.'/*.phpt')) ?: 0, count($failed), count($skipped));

foreach ($skipped as $test) {
    printf("SKIPPED: %s\n", $test);
}

$unexpected = array_values(array_diff($failed, array_keys($expected)));
// A test that is skipped does not fail, whether it is expected to or not
$stale = array_values(array_diff(array_diff(array_keys($expected), $failed), $skipped));

// A test that fails on its own, and that passes when the suite runs, is flaky.
$flaky = [];

if ($unexpected) {
    $flaky = retry($unexpected, $runTests, $env, $testsDir);

    foreach ($flaky as $test) {
        printf("FLAKY: %s passes when it runs alone\n", $test);
    }

    $unexpected = array_values(array_diff($unexpected, $flaky));
}

foreach ($unexpected as $test) {
    printf("UNEXPECTED FAILURE: %s\n", $test);
}

foreach ($stale as $test) {
    printf("EXPECTED FAILURE THAT NOW PASSES: %s (%s)\n", $test, $expected[$test]);
}

foreach (array_intersect($failed, array_keys($expected)) as $test) {
    printf("KNOWN DIVERGENCE: %s (%s)\n", $test, $expected[$test]);
}

if ($unexpected) {
    printf("\n%d unexpected failure(s). The polyfill diverges from the extension in a new way.\n", count($unexpected));
    printf("Fix the polyfill, or document the divergence in %s.\n", basename($knownFile));
    exit(1);
}

if ($stale) {
    printf("\n%d known divergence(s) are fixed. Remove them from %s.\n", count($stale), basename($knownFile));
}

printf("\nThe polyfill matches the extension, except for the %d documented divergence(s).\n", count($expected));

exit(0);

/**
 * Merges the divergences that apply to every version with the ones of the running version.
 */
function expectedDivergences(array $known, string $version): array
{
    $expected = $known['default'] ?? [];

    foreach ($known as $key => $divergences) {
        if ('default' === $key || !is_array($divergences)) {
            continue;
        }

        if (versionMatches($key, $version)) {
            $expected += $divergences;
        }
    }

    return $expected;
}

/**
 * Matches a version selector, such as "8.2", "8.4" or ">=8.4", against a version.
 */
function versionMatches(string $selector, string $version): bool
{
    if (str_starts_with($selector, '>=')) {
        return version_compare($version, substr($selector, 2), '>=');
    }

    if (str_starts_with($selector, '<')) {
        return version_compare($version, substr($selector, 1), '<');
    }

    return $selector === $version;
}

/**
 * Fetches the extension, to get its test suite.
 */
function fetchExtension(string $ref, string $dir): bool
{
    $url = 'https://github.com/symfony/php-ext-deepclone.git';

    $commands = [
        ['git', 'init', '--quiet', $dir],
        ['git', '-C', $dir, 'remote', 'add', 'origin', $url],
        ['git', '-C', $dir, 'fetch', '--quiet', '--depth', '1', 'origin', $ref],
        ['git', '-C', $dir, 'checkout', '--quiet', 'FETCH_HEAD'],
    ];

    foreach ($commands as $command) {
        if (0 !== run($command)[0]) {
            return false;
        }
    }

    return true;
}

/**
 * Copies the test suite, and drops the sections that require the extension.
 */
function prepareSuite(string $testsDir, string $tmpDir): bool
{
    if (!is_dir($tmpDir) && !mkdir($tmpDir, 0o777, true) && !is_dir($tmpDir)) {
        return false;
    }

    foreach (glob($testsDir.'/*.phpt') as $test) {
        $content = file_get_contents($test);

        // The suite requires the extension, the polyfill provides the same functions.
        $content = preg_replace('/^--EXTENSIONS--\ndeepclone\n/m', '', $content);

        if (false === file_put_contents($tmpDir.'/'.basename($test), $content)) {
            return false;
        }
    }

    return true;
}

/**
 * Downloads the run-tests.php that goes with the running version of PHP.
 *
 * The branches of php-src hold the run-tests.php of each version, so that the
 * tests of the extension run with the harness of the version they run on.
 */
function downloadRunTests(string $tmpDir, string $version): string
{
    $file = $tmpDir.'/run-tests.php';
    $url = sprintf('https://raw.githubusercontent.com/php/php-src/PHP-%s/run-tests.php', $version);

    printf("Downloading %s\n", $url);

    $content = @file_get_contents($url);

    if (false === $content || !str_contains($content, '<?php')) {
        fwrite(STDERR, sprintf("Could not download %s.\n", $url));
        fwrite(STDERR, "Pass a run-tests.php with --run-tests=FILE instead.\n");

        return $file;
    }

    file_put_contents($file, $content);

    return $file;
}

/**
 * Runs a command and returns its output.
 */
function run(array $command, array $env = [], ?string $target = null, bool $showDiff = false): array
{
    if ($showDiff) {
        $command[] = '--show-diff';
    }

    if (null !== $target) {
        $command[] = $target;
    }

    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);

    if (!is_resource($process)) {
        fwrite(STDERR, "Could not start ".($command[0] ?? '?').".\n");
        exit(1);
    }

    $output = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $status = proc_close($process);

    return [$status, $output];
}

/**
 * Tells whether run-tests.php ran at least one test and printed its summary.
 */
function hasCompleteSummary(string $output): bool
{
    return 1 === preg_match('/^Number of tests\s*:\s*([1-9]\d*)/m', $output);
}

/**
 * Runs the failing tests one by one, and returns the ones that pass on their own.
 */
function retry(array $tests, string $runTests, array $env, string $testsDir): array
{
    $flaky = [];

    foreach ($tests as $test) {
        [, $output] = run([PHP_BINARY, $runTests, '-q', '-d', 'auto_prepend_file='.(__DIR__.'/bootstrap.php')], $env, $testsDir.'/'.$test);

        // A run that did not complete, eg an aborted one, does not prove that the test is flaky
        if (!hasCompleteSummary($output)) {
            continue;
        }

        [$failed] = parseSummary($output);

        if (!$failed) {
            $flaky[] = $test;
        }
    }

    return $flaky;
}

/**
 * Extracts the failed and skipped tests from the summary of run-tests.php.
 */
function parseSummary(string $output): array
{
    $failed = [];
    $skipped = [];

    // The progress lines carry colors and carriage returns.
    $output = preg_replace('/\x1b\[[0-9;]*m/', '', $output);
    $output = str_replace("\r", "\n", $output);

    if (preg_match('/^FAILED TEST SUMMARY$/m', $output, $matches, PREG_OFFSET_CAPTURE)) {
        $section = substr($output, $matches[0][1] + strlen($matches[0][0]));

        if (preg_match('/^={10,}$/m', $section, $end, PREG_OFFSET_CAPTURE)) {
            $section = substr($section, 0, $end[0][1]);
        }

        $failed = extractTests($section);
    }

    // A test that crashes the interpreter is borked, it failed too.
    if (preg_match('/^BORKED TEST SUMMARY$/m', $output, $matches, PREG_OFFSET_CAPTURE)) {
        $section = substr($output, $matches[0][1] + strlen($matches[0][0]));

        if (preg_match('/^={10,}$/m', $section, $end, PREG_OFFSET_CAPTURE)) {
            $section = substr($section, 0, $end[0][1]);
        }

        foreach (extractTests($section) as $test) {
            $failed[] = $test;
        }
    }

    // The skipped tests are listed in the progress lines, with their file on the
    // same line or on the next one.
    $lines = explode("\n", $output);

    foreach ($lines as $index => $line) {
        if (!str_contains($line, 'SKIP ')) {
            continue;
        }

        $context = $line.($lines[$index + 1] ?? '');

        if (preg_match('/\[([^\[\]]+\.phpt)\]/', $context, $match)) {
            $skipped[] = $match[1];
        }
    }

    return [$failed, $skipped];
}

/**
 * Extracts the names of the tests listed in a summary section.
 */
function extractTests(string $section): array
{
    preg_match_all('/\[([^\[\]]+\.phpt)\]/', $section, $matches);

    return $matches[1];
}

/**
 * Removes a directory and its content.
 */
function removeDirectory(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }

    foreach (scandir($dir) as $entry) {
        if ('.' === $entry || '..' === $entry) {
            continue;
        }

        $path = $dir.'/'.$entry;

        if (is_dir($path) && !is_link($path)) {
            removeDirectory($path);
        } else {
            @unlink($path);
        }
    }

    @rmdir($dir);
}
