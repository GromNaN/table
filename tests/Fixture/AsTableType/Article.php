<?php

namespace MichaelKaefer\Table\Tests\Fixture\AsTableType;

use MichaelKaefer\Table\Attribute\AsTableType;
use MichaelKaefer\Table\Attribute\TableColumn;
use MichaelKaefer\Table\ColumnType\BooleanType;
use MichaelKaefer\Table\ColumnType\DateTimeType;

#[AsTableType(
    options: ['attr' => ['class' => 'articles']],
    columns: [
        new TableColumn(options: ['getter' => [self::class, 'upperTitle'], 'property_path' => false], name: 'title_upper'),
        new TableColumn(BooleanType::class, name: 'published'),
        new TableColumn(options: ['label' => 'Overridden by property'], name: 'title'),
    ],
)]
final class Article
{
    public function __construct(
        #[TableColumn(options: ['label' => 'Title'])]
        public string $title = '',
        #[TableColumn(DateTimeType::class, ['format' => 'Y-m-d'], 'created')]
        public ?\DateTimeImmutable $createdAt = null,
        public bool $published = false,
        public string $notAColumn = '',
    ) {
    }

    public static function upperTitle(self $article): string
    {
        return \strtoupper($article->title);
    }
}
