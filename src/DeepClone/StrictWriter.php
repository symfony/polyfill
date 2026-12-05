<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Symfony\Polyfill\DeepClone;

/**
 * Writes objects to properties in strict mode.
 *
 * With strict types, PHP checks the object against the type of the property and does not convert it, like unserialize()
 * does. The conversion would call __toString() on an object that might not be hydrated yet.
 *
 * @internal
 */
final class StrictWriter
{
    public static function create(?string $scope): \Closure
    {
        $write = static function ($object, $name, $value): void {
            $object->$name = $value;
        };

        return null === $scope ? $write : \Closure::bind($write, null, $scope);
    }

    /**
     * Same as create(), but binds the property to a reference instead of copying the value.
     */
    public static function createReference(?string $scope): \Closure
    {
        $bind = static function ($object, $name, &$value): void {
            $object->$name = &$value;
        };

        return null === $scope ? $bind : \Closure::bind($bind, null, $scope);
    }
}
