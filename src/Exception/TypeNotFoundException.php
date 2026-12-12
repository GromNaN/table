<?php

namespace MichaelKaefer\Table\Exception;

use Psr\Container\NotFoundExceptionInterface;

class TypeNotFoundException extends InvalidArgumentException implements NotFoundExceptionInterface
{
}
