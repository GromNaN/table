<?php

namespace MichaelKaefer\Table\Tests\ColumnType;

use MichaelKaefer\Table\ColumnType\CollectionType;
use MichaelKaefer\Table\ColumnType\EnumType;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use MichaelKaefer\Table\Tests\BaseColumnTypeTestCase;
use MichaelKaefer\Table\Tests\Fixture\Enum\Priority;
use MichaelKaefer\Table\Tests\Fixture\Enum\Status;
use MichaelKaefer\Table\Tests\Fixture\Enum\Suit;
use MichaelKaefer\Table\Tests\Fixture\Enum\TranslatableStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

final class EnumTypeTest extends BaseColumnTypeTestCase
{
    public const string TESTED_TYPE = EnumType::class;

    protected function getValidData(): Status
    {
        return Status::Active;
    }

    public function testBlockPrefixes(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, Status::Active);

        $this->assertSame(['enum', 'text', 'column'], $view->vars['block_prefixes']);
    }

    public function testCaseNameIsDefaultLabel(): void
    {
        $this->assertSame('Hearts', $this->createCellView(self::TESTED_TYPE, Suit::Hearts)->vars['value']);
        $this->assertSame('Active', $this->createCellView(self::TESTED_TYPE, Status::Active)->vars['value']);
        $this->assertSame('High', $this->createCellView(self::TESTED_TYPE, Priority::High)->vars['value']);
    }

    public function testTranslatableEnumIsTranslated(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, TranslatableStatus::Archived);

        $this->assertSame('status.archived (enums, en)', $view->vars['value']);
    }

    public function testCaseLabel(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, Status::Archived, [
            'case_label' => static fn (Status $status): string => \ucfirst($status->value).'!',
        ]);

        $this->assertSame('Archived!', $view->vars['value']);
    }

    public function testCaseLabelOverridesTranslatableEnum(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, TranslatableStatus::Active, [
            'case_label' => static fn (TranslatableStatus $status): string => $status->value,
        ]);

        $this->assertSame('active', $view->vars['value']);
    }

    public function testDataVarIsCase(): void
    {
        $this->assertSame(Status::Active, $this->createCellView(self::TESTED_TYPE, Status::Active)->vars['data']);
    }

    #[DataProvider('backingValues')]
    public function testBackingValueWithClass(string $class, int|string $data, string $expected): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, $data, ['class' => $class]);

        $this->assertSame($expected, $view->vars['value']);
    }

    public static function backingValues(): \Generator
    {
        yield 'string backed' => [Status::class, 'archived', 'Archived'];
        yield 'int backed' => [Priority::class, 2, 'High'];
        yield 'translatable' => [TranslatableStatus::class, 'active', 'status.active (enums, en)'];
    }

    public function testCaseWithMatchingClass(): void
    {
        $this->assertSame('Active', $this->createCellView(self::TESTED_TYPE, Status::Active, ['class' => Status::class])->vars['value']);
    }

    public function testCaseOfOtherClass(): void
    {
        $this->expectException(UnexpectedTypeException::class);
        $this->expectExceptionMessageIs(\sprintf('Could not build cell view for a case of "%s". Expected a case of "%s".', Suit::class, Status::class));

        $this->createCellView(self::TESTED_TYPE, Suit::Hearts, ['class' => Status::class]);
    }

    public function testUnknownBackingValue(): void
    {
        $this->expectException(UnexpectedTypeException::class);
        $this->expectExceptionMessageIs(\sprintf('Could not build cell view for value "deleted". It is not a value of "%s".', Status::class));

        $this->createCellView(self::TESTED_TYPE, 'deleted', ['class' => Status::class]);
    }

    public function testBackingValueOfWrongType(): void
    {
        $this->expectException(UnexpectedTypeException::class);
        $this->expectExceptionMessageIs(\sprintf('Could not build cell view for value "foo". It is not a value of "%s".', Priority::class));

        $this->createCellView(self::TESTED_TYPE, 'foo', ['class' => Priority::class]);
    }

    public function testValueWithoutClass(): void
    {
        $this->expectException(UnexpectedTypeException::class);
        $this->expectExceptionMessageIs('Could not build cell view for value of type "string". Expected an enum case or, with the "class" option of a backed enum, one of its values.');

        $this->createCellView(self::TESTED_TYPE, 'active');
    }

    public function testValueWithPureEnumClass(): void
    {
        $this->expectException(UnexpectedTypeException::class);
        $this->expectExceptionMessageIs('Could not build cell view for value of type "string". Expected an enum case or, with the "class" option of a backed enum, one of its values.');

        $this->createCellView(self::TESTED_TYPE, 'Hearts', ['class' => Suit::class]);
    }

    public function testInvalidValueType(): void
    {
        $this->expectException(UnexpectedTypeException::class);
        $this->expectExceptionMessageIs(\sprintf('Could not build cell view for value of type "array". Expected a case or a value of "%s".', Status::class));

        $this->createCellView(self::TESTED_TYPE, ['active'], ['class' => Status::class]);
    }

    public function testClassMustBeEnum(): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->createCellView(self::TESTED_TYPE, Status::Active, ['class' => \stdClass::class]);
    }

    public function testCollectionOfEnums(): void
    {
        $entries = $this->createCellView(CollectionType::class, [Status::Active, Status::Archived], ['entry_type' => self::TESTED_TYPE])->vars['value'];

        $this->assertSame(['Active', 'Archived'], self::cellValues($entries));
    }
}
