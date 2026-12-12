<?php

namespace MichaelKaefer\Table\ColumnType;

use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\CellContext;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatableInterface;

final class EnumType extends AbstractColumnType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'class' => null,
            'case_label' => null,
        ])
            ->setAllowedTypes('class', ['null', 'string'])
            ->setAllowedValues('class', static fn (?string $value): bool => null === $value || \enum_exists($value))
            ->setAllowedTypes('case_label', ['null', 'callable'])
            ->setInfo('class', 'The enum class. Required if the data are the values of a backed enum instead of its cases.')
            ->setInfo('case_label', 'A callable returning the label of a case, e.g. fn (Status $status): string => ucfirst($status->value). By default the case itself if it implements TranslatableInterface, else its name.');
    }

    public function getParent(): string
    {
        return TextType::class;
    }

    /**
     * @param array{
     *     class: class-string<\UnitEnum>|null,
     *     case_label: (callable(\UnitEnum): (string|TranslatableInterface))|null,
     *     ...<string, mixed>
     * } $options
     */
    public function transformData(mixed $data, array $options, CellContext $context): string|TranslatableInterface
    {
        $case = self::case($data, $options['class']);

        if (null !== $options['case_label']) {
            return $options['case_label']($case);
        }

        // Translated by the CellViewFactory
        if ($case instanceof TranslatableInterface) {
            return $case;
        }

        return $case->name;
    }

    /**
     * @param class-string<\UnitEnum>|null $class
     */
    private static function case(mixed $data, ?string $class): \UnitEnum
    {
        if ($data instanceof \UnitEnum) {
            if (null !== $class && !$data instanceof $class) {
                throw new UnexpectedTypeException(\sprintf('Could not build cell view for a case of "%s". Expected a case of "%s".', $data::class, $class));
            }

            return $data;
        }

        if (null === $class || !\is_a($class, \BackedEnum::class, true)) {
            throw new UnexpectedTypeException(\sprintf('Could not build cell view for value of type "%s". Expected an enum case or, with the "class" option of a backed enum, one of its values.', \get_debug_type($data)));
        }

        if (!\is_int($data) && !\is_string($data)) {
            throw new UnexpectedTypeException(\sprintf('Could not build cell view for value of type "%s". Expected a case or a value of "%s".', \get_debug_type($data), $class));
        }

        try {
            return $class::from($data);
        } catch (\ValueError|\TypeError $e) {
            throw new UnexpectedTypeException(\sprintf('Could not build cell view for value "%s". It is not a value of "%s".', $data, $class), 0, $e);
        }
    }
}
