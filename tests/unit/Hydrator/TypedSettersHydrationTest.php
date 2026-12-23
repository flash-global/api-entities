<?php

namespace Tests\Fei\Entities\Hydrator;

use Codeception\Test\Unit;
use Fei\Entities\ContextAwareEntityInterface;
use Fei\Entities\ContextAwareTrait;
use Fei\Entities\Hydrator\ContextAwareEntityHydrator;

class TypedSettersHydrationTest extends Unit
{
    public function testScalarsAreConvertedForTypedSetters()
    {
        $entity = new TypedEntity();

        (new ContextAwareEntityHydrator())->hydrate(
            ['name' => 123, 'price' => '12.5', 'quantity' => '7', 'active' => 1, 0 => 'ignored'],
            $entity
        );

        $this->assertSame('123', $entity->values['name']);
        $this->assertSame(12.5, $entity->values['price']);
        $this->assertSame(7, $entity->values['quantity']);
        $this->assertTrue($entity->values['active']);
    }
}

class TypedEntity implements ContextAwareEntityInterface
{
    use ContextAwareTrait;

    public $values = [];

    public function setName(?string $name)
    {
        $this->values['name'] = $name;
    }

    public function setPrice(float $price)
    {
        $this->values['price'] = $price;
    }

    public function setQuantity(int $quantity)
    {
        $this->values['quantity'] = $quantity;
    }

    public function setActive(bool $active)
    {
        $this->values['active'] = $active;
    }
}
