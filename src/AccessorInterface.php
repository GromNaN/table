<?php

namespace MichaelKaefer\Table;

use Symfony\Component\PropertyAccess\PropertyPathInterface;

interface AccessorInterface
{
    /**
     * @param object|array<mixed> $objectOrArray
     */
    public function getValue(object|array $objectOrArray, ?PropertyPathInterface $propertyPath, ?callable $getter): mixed;

    /**
     * @param object|array<mixed> $objectOrArray
     */
    public function isReadable(object|array $objectOrArray, ?PropertyPathInterface $propertyPath, ?callable $getter): bool;
}
