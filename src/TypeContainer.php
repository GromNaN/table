<?php

namespace MichaelKaefer\Table;

use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * A simple in-memory container holding already instantiated types.
 *
 * @internal
 */
final readonly class TypeContainer implements ContainerInterface
{
    /**
     * @param array<string, object> $types
     */
    public function __construct(private array $types = [])
    {
    }

    public function get(string $id): object
    {
        if (!isset($this->types[$id])) {
            throw new class(\sprintf('Type "%s" not found.', $id)) extends \InvalidArgumentException implements NotFoundExceptionInterface {};
        }

        return $this->types[$id];
    }

    public function has(string $id): bool
    {
        return isset($this->types[$id]);
    }
}
