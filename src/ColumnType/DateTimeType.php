<?php

namespace MichaelKaefer\Table\ColumnType;

use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\CellContext;
use MichaelKaefer\Table\Exception\LogicException;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class DateTimeType extends AbstractColumnType
{
    /**
     * The values of the \IntlDateFormatter constants NONE, FULL, LONG, MEDIUM
     * and SHORT. They are not referenced directly, because ext-intl is optional.
     */
    private const array INTL_FORMATS = [-1, 0, 1, 2, 3];

    public function configureOptions(OptionsResolver $resolver): void
    {
        $intlNormalizer = static function (Options $options, ?int $value): ?int {
            if (null !== $value && !\class_exists(\IntlDateFormatter::class)) {
                throw new LogicException('The options "date_format" and "time_format" of the DateTimeType require the "intl" PHP extension.');
            }

            return $value;
        };

        $resolver->setDefaults([
            'format' => 'Y-m-d H:i',
            'date_format' => null,
            'time_format' => null,
            'locale' => null,
            'timezone' => null,
        ])
            ->setAllowedTypes('format', 'string')
            ->setAllowedTypes('date_format', ['null', 'int'])
            ->setAllowedValues('date_format', [null, ...self::INTL_FORMATS])
            ->setAllowedTypes('time_format', ['null', 'int'])
            ->setAllowedValues('time_format', [null, ...self::INTL_FORMATS])
            ->setAllowedTypes('locale', ['null', 'string'])
            ->setAllowedTypes('timezone', ['null', 'string', \DateTimeZone::class])
            ->setNormalizer('date_format', $intlNormalizer)
            ->setNormalizer('time_format', $intlNormalizer)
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
            ->setInfo('format', 'The PHP date format. Not used if "date_format" or "time_format" is set.')
            ->setInfo('date_format', 'An \IntlDateFormatter constant (e.g. \IntlDateFormatter::MEDIUM) to format the date locale aware. Requires ext-intl.')
            ->setInfo('time_format', 'An \IntlDateFormatter constant (e.g. \IntlDateFormatter::SHORT) to format the time locale aware. Requires ext-intl.')
            ->setInfo('locale', 'The locale of "date_format" and "time_format". Null uses \Locale::getDefault(), which Symfony sets to the locale of the request.')
            ->setInfo('timezone', 'The timezone the date is displayed in. Null keeps the timezone of the data.');
    }

    public function getParent(): string
    {
        return TextType::class;
    }

    /**
     * @param array{
     *     format: string,
     *     date_format: int|null,
     *     time_format: int|null,
     *     locale: string|null,
     *     timezone: \DateTimeZone|null,
     *     ...<string, mixed>
     * } $options
     */
    public function transformData(mixed $data, array $options, CellContext $context): string
    {
        if (!$data instanceof \DateTimeInterface) {
            throw new UnexpectedTypeException(\sprintf('Could not build cell view for value of type "%s". Expected value of type "%s".', \get_debug_type($data), \DateTimeInterface::class));
        }

        if (null !== $options['timezone']) {
            // A copy, so that a mutable \DateTime of the row is not changed
            $data = \DateTimeImmutable::createFromInterface($data)->setTimezone($options['timezone']);
        }

        if (null === $options['date_format'] && null === $options['time_format']) {
            return $data->format($options['format']);
        }

        // Uses the timezone of the date. If only one of both is set, the other part is omitted.
        $formatted = \IntlDateFormatter::formatObject(
            $data,
            [$options['date_format'] ?? \IntlDateFormatter::NONE, $options['time_format'] ?? \IntlDateFormatter::NONE],
            $options['locale'] ?? \Locale::getDefault(),
        );

        if (false === $formatted) {
            throw new LogicException(\sprintf('Could not format the date: %s', \intl_get_error_message()));
        }

        return $formatted;
    }
}
