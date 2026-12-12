<?php

namespace MichaelKaefer\Table\Guess;

/**
 * Contains a guessed column type and its options.
 */
class TypeGuess extends Guess
{
    /**
     * @param string               $type       The guessed column type
     * @param array<string, mixed> $options    The options for the guessed column type
     * @param int                  $confidence The confidence that the guessed type and options are correct
     */
    public function __construct(private readonly string $type, private readonly array $options, int $confidence)
    {
        parent::__construct($confidence);
    }

    public function getType(): string
    {
        return $this->type;
    }

    /**
     * @return array<string, mixed>
     */
    public function getOptions(): array
    {
        return $this->options;
    }
}
