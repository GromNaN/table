<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\Exception\TypeNotFoundException;
use Psr\Container\ContainerInterface;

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
            throw new TypeNotFoundException(\sprintf('Type "%s" not found.', $id));
        }

        return $this->types[$id];
    }

    public function has(string $id): bool
    {
        return isset($this->types[$id]);
    }
}
