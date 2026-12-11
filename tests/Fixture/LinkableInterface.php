<?php

namespace MichaelKaefer\Table\Tests\Fixture;

interface LinkableInterface
{
    public function getId(): ?int;

    public function getName(): ?string;
}
