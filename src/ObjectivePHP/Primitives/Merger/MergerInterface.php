<?php

namespace Fei\Entities\ObjectivePHP\Primitives\Merger;

interface MergerInterface
{
    /**
     * Merge two values that share the same key
     *
     * @param mixed $first
     * @param mixed $second
     *
     * @return mixed
     */
    public function merge($first, $second);
}
