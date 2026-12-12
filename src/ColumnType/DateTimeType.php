<?php

namespace MichaelKaefer\Table\ColumnType;

use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\CellContext;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class DateTimeType extends AbstractColumnType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'format' => \DateTimeInterface::RFC3339,
            'timezone' => null,
        ])
            ->setAllowedTypes('format', 'string')
            ->setAllowedTypes('timezone', ['null', 'string', \DateTimeZone::class])
            ->setNormalizer('timezone', static function (Options $options, string|\DateTimeZone|null $value): ?\DateTimeZone {
                if (!\is_string($value)) {
                    return $value;
                }

                try {
                    return new \DateTimeZone($value);
                } catch (\Exception $e) {
                    throw new InvalidOptionsException(\sprintf('The option "timezone" with value "%s" is not a valid timezone.', $value), 0, $e);
                }
            })
            ->setInfo('timezone', 'The timezone the date is displayed in. Null keeps the timezone of the data.');
    }

    public function getParent(): string
    {
        return TextType::class;
    }

    public function transformData(mixed $data, array $options, CellContext $context): string
    {
        if (!$data instanceof \DateTimeInterface) {
            throw new UnexpectedTypeException(\sprintf('Could not build cell view for value of type "%s". Expected value of type "%s".', \get_debug_type($data), \DateTimeInterface::class));
        }

        if (null !== $options['timezone']) {
            // A copy, so that a mutable \DateTime of the row is not changed
            $data = \DateTimeImmutable::createFromInterface($data)->setTimezone($options['timezone']);
        }

        return $data->format($options['format']);
    }
}
