<?php

namespace MichaelKaefer\Table\Accessor;

use MichaelKaefer\Table\AccessorInterface;
use MichaelKaefer\Table\Exception\InvalidArgumentException;
use Symfony\Component\PropertyAccess\Exception\AccessException as PropertyAccessException;
use Symfony\Component\PropertyAccess\Exception\UnexpectedTypeException;
use Symfony\Component\PropertyAccess\Exception\UninitializedPropertyException;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\PropertyAccess\PropertyPathInterface;

/**
 * Reads values by property path.
 *
 * A property that exists but is not initialized, and a path that runs into
 * null (e.g. "country.name" while country is null), are readable and yield
 * null. Only a path that does not exist at all is not readable.
 */
final readonly class PropertyPathAccessor implements AccessorInterface
{
    private PropertyAccessorInterface $propertyAccessor;

    public function __construct(?PropertyAccessorInterface $propertyAccessor = null)
    {
        $this->propertyAccessor = $propertyAccessor ?? PropertyAccess::createPropertyAccessor();
    }

    public function getValue(object|array $objectOrArray, ?PropertyPathInterface $propertyPath, ?callable $getter): mixed
    {
        if (null === $propertyPath) {
            throw new InvalidArgumentException('Unable to read from the given data as no property path is defined.');
        }

        try {
            return $this->propertyAccessor->getValue($objectOrArray, $propertyPath);
        } catch (UninitializedPropertyException) {
            return null;
        } catch (UnexpectedTypeException $e) {
            if ($this->hasNullOnPath($objectOrArray, $propertyPath)) {
                return null;
            }

            throw $e;
        }
    }

    public function isReadable(object|array $objectOrArray, ?PropertyPathInterface $propertyPath, ?callable $getter): bool
    {
        if (null === $propertyPath) {
            return false;
        }

        if ($this->propertyAccessor->isReadable($objectOrArray, $propertyPath)) {
            return true;
        }

        // Symfony's isReadable() is false for uninitialized properties and for
        // paths running into null as well, so the exception tells them apart
        // from a path that does not exist
        try {
            $this->propertyAccessor->getValue($objectOrArray, $propertyPath);
        } catch (UninitializedPropertyException) {
            return true;
        } catch (UnexpectedTypeException) {
            return $this->hasNullOnPath($objectOrArray, $propertyPath);
        } catch (PropertyAccessException) {
            return false;
        }

        return true;
    }

    /**
     * Whether the traversal of the path stopped at null (and not at another
     * scalar like a string, which is a wrong path).
     *
     * @param object|array<mixed> $objectOrArray
     */
    private function hasNullOnPath(object|array $objectOrArray, PropertyPathInterface $propertyPath): bool
    {
        for ($parent = $propertyPath->getParent(); null !== $parent; $parent = $parent->getParent()) {
            if ($this->propertyAccessor->isReadable($objectOrArray, $parent)) {
                return null === $this->propertyAccessor->getValue($objectOrArray, $parent);
            }
        }

        return false;
    }
}
