<?php

namespace MichaelKaefer\Table\ColumnType;

use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\CellContext;
use MichaelKaefer\Table\Exception\LogicException;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class NumberType extends AbstractColumnType
{
    /**
     * The significant digits of a float if the "scale" option is null, like PHP
     * when converting a float to a string (the default of the "precision" ini
     * setting). More digits would show the imprecision of floats, e.g.
     * 0.30000000000000004 instead of 0.3.
     */
    private const int FLOAT_PRECISION = 14;

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'scale' => null,
            'rounding_mode' => \RoundingMode::HalfAwayFromZero,
            'grouping' => false,
            'decimal_separator' => '.',
            'thousands_separator' => ',',
            'locale_aware' => false,
            'locale' => null,
        ])
            ->setAllowedTypes('scale', ['null', 'int'])
            ->setAllowedValues('scale', static fn (?int $value): bool => null === $value || $value >= 0)
            ->setAllowedTypes('rounding_mode', \RoundingMode::class)
            ->setAllowedTypes('grouping', 'bool')
            ->setAllowedTypes('decimal_separator', 'string')
            ->setAllowedTypes('thousands_separator', 'string')
            ->setAllowedTypes('locale_aware', 'bool')
            ->setAllowedTypes('locale', ['null', 'string'])
            ->setNormalizer('locale_aware', static function (Options $options, bool $value): bool {
                if ($value && !\class_exists(\NumberFormatter::class)) {
                    throw new LogicException('The option "locale_aware" of the NumberType requires the "intl" PHP extension.');
                }

                return $value;
            })
            ->setInfo('scale', 'The number of decimals. Null shows the decimals of the data (of a numeric string as given, e.g. "12.50").')
            ->setInfo('rounding_mode', 'How the number is rounded to the scale.')
            ->setInfo('grouping', 'Whether thousands are grouped, e.g. "1,234".')
            ->setInfo('decimal_separator', 'Not used if "locale_aware" is true.')
            ->setInfo('thousands_separator', 'Used if "grouping" is true. Not used if "locale_aware" is true.')
            ->setInfo('locale_aware', 'Formats the number with \NumberFormatter and the separators of the locale. Requires ext-intl.')
            ->setInfo('locale', 'The locale if "locale_aware" is true. Null uses \Locale::getDefault(), which Symfony sets to the locale of the request.');
    }

    public function getParent(): string
    {
        return TextType::class;
    }

    /**
     * @param array{
     *     scale: int<0, max>|null,
     *     rounding_mode: \RoundingMode,
     *     grouping: bool,
     *     decimal_separator: string,
     *     thousands_separator: string,
     *     locale_aware: bool,
     *     locale: string|null,
     *     ...<string, mixed>
     * } $options
     */
    public function transformData(mixed $data, array $options, CellContext $context): string
    {
        if (!\is_int($data) && !\is_float($data) && !(\is_string($data) && \is_numeric($data))) {
            throw new UnexpectedTypeException(\sprintf('Could not build cell view for value of type "%s". Expected an int, a float or a numeric string.', \get_debug_type($data)));
        }

        $scale = $options['scale'] ?? self::scale($data);
        // Adding 0.0 turns -0.0 (e.g. -0.001 rounded) into 0.0, which \NumberFormatter would render as "-0"
        $number = \round((float) $data, $scale, $options['rounding_mode']) + 0.0;

        if (!$options['locale_aware']) {
            return \number_format($number, $scale, $options['decimal_separator'], $options['grouping'] ? $options['thousands_separator'] : '');
        }

        $formatter = new \NumberFormatter($options['locale'] ?? \Locale::getDefault(), \NumberFormatter::DECIMAL);
        $formatter->setAttribute(\NumberFormatter::GROUPING_USED, $options['grouping'] ? 1 : 0);
        $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, $scale);
        $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, $scale);

        $formatted = $formatter->format($number);

        if (false === $formatted) {
            throw new LogicException(\sprintf('Could not format the number: %s', $formatter->getErrorMessage()));
        }

        return $formatted;
    }

    /**
     * The number of decimals of the data: of a numeric string as given (e.g. a
     * Doctrine decimal "12.50" has 2), of a float as far as it is precise.
     */
    private static function scale(int|float|string $data): int
    {
        if (\is_int($data)) {
            return 0;
        }

        // Strings in exponential notation (e.g. "1.5e3") are handled like floats
        if (\is_string($data) && false === \stripos($data, 'e')) {
            $decimals = \strrchr(\trim($data), '.');

            return false === $decimals ? 0 : \strlen($decimals) - 1;
        }

        // E.g. "1234567.891", "1E+20" or "1.5E-7"
        \preg_match('/^\d+(?:\.(\d+))?(?:E([+-]\d+))?$/', \sprintf('%.'.self::FLOAT_PRECISION.'G', \abs((float) $data)), $matches);

        return \max(0, \strlen($matches[1] ?? '') - (int) ($matches[2] ?? 0));
    }
}
