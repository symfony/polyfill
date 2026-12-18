Symfony Polyfill / Php85
========================

This component provides features added to PHP 8.5 core:

- [`get_error_handler` and `get_exception_handler`](https://wiki.php.net/rfc/get-error-exception-handler)
- [`NoDiscard`](https://wiki.php.net/rfc/marking_return_value_as_important)
- [`array_first` and `array_last`](https://wiki.php.net/rfc/array_first_last)
- [`DelayedTargetValidation`](https://wiki.php.net/rfc/delayedtargetvalidation_attribute)
- [`Filter\FilterException class`](https://wiki.php.net/rfc/filter_throw_on_failure)
- [`Filter\FilterFailedException class`](https://wiki.php.net/rfc/filter_throw_on_failure)
- [`locale_is_right_to_left`](https://php.watch/versions/8.5/locale_is_right_to_left-Locale-isRightToleft)
- [`Uri\Rfc3986\Uri` class](https://wiki.php.net/rfc/url_parsing_api) (requires PHP >= 8.2; read-only, see below)
- [`Uri\UriException` class](https://wiki.php.net/rfc/url_parsing_api)
- [`Uri\InvalidUriException` class](https://wiki.php.net/rfc/url_parsing_api)
- [`Uri\UriComparisonMode` enum](https://wiki.php.net/rfc/url_parsing_api) (requires PHP >= 8.1)

The `Uri\Rfc3986\Uri` polyfill is read-only: it parses and validates URIs and
provides the getters, `toString()` and `toRawString()` of the native class.
Passing a base URL to the constructor or to `parse()`, calling `with*()`,
`resolve()` or `equals()`, and serializing or unserializing an instance throw a
`LogicException`. `Uri\WhatWg\Url` is not provided.

The values returned for a given URI are meant to be the ones of the native class
of PHP >= 8.5.13, but the object itself is not a drop-in replacement in every
respect: instances compare by their components with `==` and `<` (all native
instances are loosely equal), `var_export()`, `(array)` casts and reflection
expose the private state of the polyfill, `null` is not accepted as a URI in
coercive typing mode, and exceptions report the file and line of the polyfill.

More information can be found in the
[main Polyfill README](https://github.com/symfony/polyfill/blob/main/README.md).

License
=======

This library is released under the [MIT license](LICENSE).
