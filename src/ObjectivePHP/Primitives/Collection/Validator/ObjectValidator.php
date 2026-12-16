<?php

namespace Fei\Entities\ObjectivePHP\Primitives\Collection\Validator;

class ObjectValidator
{
    protected $class;

    public function __construct($class)
    {
        $this->class = (string) $class;
    }

    public function __invoke($value)
    {
        return $value instanceof $this->class;
    }
}
