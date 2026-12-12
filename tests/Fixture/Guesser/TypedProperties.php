<?php

namespace MichaelKaefer\Table\Tests\Fixture\Guesser;

use MichaelKaefer\Table\Tests\Fixture\Enum\Status;
use MichaelKaefer\Table\Tests\Fixture\Enum\Suit;

final class TypedProperties
{
    public bool $bool = false;
    public ?bool $nullableBool = null;
    public true $true = true;
    public int $int = 0;
    public float $float = 0.0;
    public string $string = '';
    /** @var array<mixed> */
    public array $array = [];
    /** @var iterable<mixed> */
    public iterable $iterable = [];
    public ?\DateTimeImmutable $dateTimeImmutable = null;
    public \DateTimeInterface $dateTimeInterface;
    /** @var \ArrayObject<int, mixed> */
    public \ArrayObject $arrayObject;
    public ?Status $backedEnum = null;
    public Suit $pureEnum = Suit::Hearts;
    public \stdClass $object;
    public mixed $mixed = null;
    public int|string $union = 0;
    private bool $private = false;

    public function isPrivate(): bool
    {
        return $this->private;
    }
}
