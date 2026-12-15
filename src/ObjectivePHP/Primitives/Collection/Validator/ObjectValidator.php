<?php

namespace Fei\Entities\ObjectivePHP\Primitives\Collection\Validator;

/**
 * Validates that a value is an instance of a given class or interface
 */
class ObjectValidator
{
    /**
     * @var string
     */
    protected $class;

    /**
     * @param string $class
     */
    public function __construct($class)
    {
        $this->class = (string) $class;
    }

    /**
     * @param mixed $value
     *
     * @return bool
     */
    public function __invoke($value)
    {
        return $value instanceof $this->class;
    }
}
