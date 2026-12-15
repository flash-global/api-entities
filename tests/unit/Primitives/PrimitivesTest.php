<?php

namespace Tests\Fei\Entities\Primitives;

use Codeception\Test\Unit;
use ObjectivePHP\Primitives\Collection\BreakException;
use ObjectivePHP\Primitives\Collection\Collection;
use ObjectivePHP\Primitives\Exception;
use ObjectivePHP\Primitives\String\Camel;
use ObjectivePHP\Primitives\String\Snake;
use ObjectivePHP\Primitives\String\Str;

class PrimitivesTest extends Unit
{
    public function testTrimKeepsTheSameDefaultCharactersOnEveryPhpVersion()
    {
        $this->assertSame("\fa\f", (string) (new Str(" \n\fa\f\t "))->trim());
        $this->assertSame("a ", (string) (new Str(" a "))->trim(null, Str::LEFT));
        $this->assertSame(" a", (string) (new Str(" a "))->trim(null, Str::RIGHT));
        $this->assertSame("a", (string) (new Str("-a-"))->trim('-'));
    }

    public function testCaseConverters()
    {
        $this->assertSame('FooBar', Camel::case('foo_bar'));
        $this->assertSame('fooBar', Camel::case('foo_bar', Camel::LOWER));
        $this->assertSame('foo_bar', Snake::case('FooBar'));
    }

    public function testCamelRejectsInvalidDelimiter()
    {
        $this->expectException(\InvalidArgumentException::class);
        Camel::case('foo_bar', Camel::UPPER, 42);
    }

    public function testEachCanBeInterrupted()
    {
        $seen = [];
        (new Collection([1, 2, 3]))->each(function ($value) use (&$seen) {
            if ($value === 2) {
                throw new BreakException();
            }
            $seen[] = $value;
        });

        $this->assertSame([1], $seen);
    }

    public function testRestrictToClass()
    {
        $collection = (new Collection())->restrictTo(\DateTime::class, false);
        $collection->append(new \DateTime());
        $this->assertCount(1, $collection);

        $this->expectException(Exception::class);
        $collection->append(new \stdClass());
    }

    public function testCollectionBasics()
    {
        $collection = new Collection(['a' => 1, 'b' => 2]);
        $collection['c'] = 3;
        unset($collection['a']);

        $this->assertCount(2, $collection);
        $this->assertTrue(isset($collection['b']));
        $this->assertSame(['b' => 2, 'c' => 3], iterator_to_array($collection));
        $this->assertSame('{"b":2,"c":3}', json_encode($collection));
        $this->assertSame(['b' => 2, 'c' => 3, 'd' => 4], $collection->merge(['d' => 4])->toArray());
    }
}
