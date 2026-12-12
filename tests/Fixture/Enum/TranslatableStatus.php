<?php

namespace MichaelKaefer\Table\Tests\Fixture\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum TranslatableStatus: string implements TranslatableInterface
{
    case Active = 'active';
    case Archived = 'archived';

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('status.'.$this->value, [], 'enums', $locale);
    }
}
