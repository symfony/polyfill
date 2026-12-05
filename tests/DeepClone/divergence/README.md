# The divergence with the extension

The extension and the polyfill implement the same feature, and the extension is
the reference. This directory runs the test suite of the extension against the
polyfill, and fails when the polyfill diverges from the extension in a way that
is not documented.

## How it works

`run.php` fetches the test suite of `symfony/php-ext-deepclone`, drops the
`--EXTENSIONS-- deepclone` section of its `.phpt` files, and runs them with the
polyfill loaded, instead of the extension. The failures are then compared with
the divergences listed in `known-divergences.json`:

- a test that fails and that is not listed is an unexpected failure: the job
  fails, because the polyfill diverges in a new way;
- a test that is listed and that passes is a stale entry: the job warns, because
  the list must be cleaned up when the polyfill catches up with the extension;
- a test that fails and that is listed is an expected divergence: the job
  passes.

The tests that fail on their own, and that pass when the suite runs, are
reported as flaky, and they do not fail the job.

## Running it locally

```sh
composer install
php tests/DeepClone/divergence/run.php --show-diff
```

The harness runs the test suite of the latest release of the extension. Bump
`$ref` in `run.php` with each release of the extension, and update the known
divergences with it, so that a change in the main branch of the extension cannot
turn an unrelated pull request red. Pass `--ref=main` to try the next one.

The harness downloads the `run-tests.php` of the running version of PHP from the
matching branch of php-src. Pass `--run-tests=FILE` to use another one.

## The known divergences

`known-divergences.json` lists the tests that fail with the polyfill, and why.
The keys are the versions of PHP the divergences apply to: `default` applies to
every version, `8.4` to PHP 8.4 only, and `>=8.5` to PHP 8.5 and later.

Most of them cannot be fixed in PHP:

- the polyfill does not create the lazy ghosts that hold the closures of the
  graph, and does not defer their `__wakeup()` and `__unserialize()`: the
  extension does it in C;
- it cannot reference the callables that the attributes declare: PHP provides
  no reflection hook for them. It references the closures that are declared in
  constant expressions, except the ones that share a line, and it evaluates the
  constant expressions of a class once per process;
- it cannot create a closure over a static method of a parent class that keeps
  the class it is called on: PHP provides no way to create such a closure;
- it raises the warnings of `serialize()` as `E_USER_*` notices, where the
  extension raises them as `E_*` ones: PHP offers no way to raise a native
  warning with a custom message.
