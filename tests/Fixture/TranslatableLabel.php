<?php

namespace MichaelKaefer\Table\Tests\Fixture;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class TranslatableLabel implements TranslatableInterface
{
    public function __construct(private string $id, private ?string $domain = null)
    {
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans($this->id, [], $this->domain, $locale);
    }
}
