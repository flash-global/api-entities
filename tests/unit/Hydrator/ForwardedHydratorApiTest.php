<?php

namespace Tests\Fei\Entities\Hydrator;

use Codeception\Test\Unit;
use Fei\Entities\Hydrator\ContextAwareEntityHydrator;
use Laminas\Hydrator\Filter\MethodMatchFilter;
use Laminas\Hydrator\HydratorInterface;
use Laminas\Hydrator\NamingStrategy\IdentityNamingStrategy;
use Laminas\Hydrator\Strategy\ClosureStrategy;

class ForwardedHydratorApiTest extends Unit
{
    public function testHydratorIsALaminasHydrator()
    {
        $this->assertInstanceOf(HydratorInterface::class, new ContextAwareEntityHydrator());
    }

    public function testStrategiesAreForwardedAndFluent()
    {
        $hydrator = new ContextAwareEntityHydrator();
        $strategy = new ClosureStrategy(
            function ($value) {
                return strtoupper($value);
            },
            function ($value) {
                return strtolower($value);
            }
        );

        $this->assertSame($hydrator, $hydrator->addStrategy('foo', $strategy));
        $this->assertTrue($hydrator->hasStrategy('foo'));
        $this->assertSame($strategy, $hydrator->getStrategy('foo'));

        $entity = new SomeEntity();
        $hydrator->hydrate(['foo' => 'VALUE', 'bar' => 'VALUE'], $entity);
        $this->assertSame('value', $entity->getFoo());
        $this->assertSame('VALUE', $entity->getBar());
        $this->assertSame('VALUE', $hydrator->extract($entity)['foo']);

        $this->assertSame($hydrator, $hydrator->removeStrategy('foo'));
        $this->assertFalse($hydrator->hasStrategy('foo'));
    }

    public function testFiltersAcceptTheFormerIntegerConditions()
    {
        $hydrator = new ContextAwareEntityHydrator();
        $entity = (new SomeEntity())->setFoo('foo')->setBar('bar');

        $this->assertSame($hydrator, $hydrator->addFilter('noBar', new MethodMatchFilter('getBar'), 2));
        $this->assertTrue($hydrator->hasFilter('noBar'));
        $this->assertArrayNotHasKey('bar', $hydrator->extract($entity));

        $this->assertSame($hydrator, $hydrator->removeFilter('noBar'));
        $this->assertArrayHasKey('bar', $hydrator->extract($entity));
    }

    public function testNamingStrategyAndOptionsAreForwarded()
    {
        $hydrator = new ContextAwareEntityHydrator();

        $this->assertTrue($hydrator->getUnderscoreSeparatedKeys());
        $this->assertSame($hydrator, $hydrator->setUnderscoreSeparatedKeys(false));
        $this->assertFalse($hydrator->getUnderscoreSeparatedKeys());

        $naming = new IdentityNamingStrategy();
        $this->assertSame($hydrator, $hydrator->setNamingStrategy($naming));
        $this->assertTrue($hydrator->hasNamingStrategy());
        $this->assertSame($naming, $hydrator->getNamingStrategy());
        $this->assertSame('fooBar', $hydrator->hydrateName('fooBar'));
        $this->assertSame('fooBar', $hydrator->extractName('fooBar'));

        $this->assertFalse($hydrator->getMethodExistsCheck());
        $this->assertSame($hydrator, $hydrator->setMethodExistsCheck(true));
        $this->assertTrue($hydrator->getMethodExistsCheck());
    }
}
