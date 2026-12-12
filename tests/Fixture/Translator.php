<?php

namespace MichaelKaefer\Table\Tests\Fixture;

use Symfony\Contracts\Translation\TranslatorInterface;

final class Translator implements TranslatorInterface
{
    /**
     * @param array<string, mixed> $parameters
     */
    public function trans(string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string
    {
        return \sprintf('%s (%s, %s)', $id, $domain ?? 'messages', $locale ?? $this->getLocale());
    }

    public function getLocale(): string
    {
        return 'en';
    }
}
