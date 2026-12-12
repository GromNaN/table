<?php

namespace MichaelKaefer\Table\Tests\Fixture\Guesser;

final class TypedProperties
{
    public bool $bool = false;
    public ?bool $nullableBool = null;
    public true $true = true;
    public int $int = 0;
    public float $float = 0.0;
    public string $string = '';
    public array $array = [];
    public iterable $iterable = [];
    public ?\DateTimeImmutable $dateTimeImmutable = null;
    public \DateTimeInterface $dateTimeInterface;
    /** @var \ArrayObject<int, mixed> */
    public \ArrayObject $arrayObject;
    public \stdClass $object;
    public mixed $mixed = null;
    public int|string $union = 0;
    private bool $private = false;

    public function isPrivate(): bool
    {
        return $this->private;
    }
}
