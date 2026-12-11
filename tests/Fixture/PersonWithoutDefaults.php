<?php

namespace MichaelKaefer\Table\Tests\Fixture;

/**
 * Typed properties without default values stay uninitialized until set.
 */
class PersonWithoutDefaults
{
    public string $name;

    public bool $active;

    public ?PersonCountry $country;
}
