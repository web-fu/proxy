<?php

declare(strict_types=1);

/**
 * This file is part of web-fu/proxy
 *
 * @copyright Web-Fu <info@web-fu.it>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace WebFu\Proxy\Tests;

/*
 * This file is part of web-fu/proxy
 *
 * @copyright Web-Fu <info@web-fu.it>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use PHPUnit\Framework\TestCase;
use stdClass;
use WebFu\Proxy\Exception\KeyNotFoundException;
use WebFu\Proxy\Exception\KeyNotInitializedException;
use WebFu\Proxy\Exception\UnsupportedOperationException;
use WebFu\Proxy\Proxy;
use WebFu\Proxy\Tests\TestData\ClassWithAllowDynamicProperties;
use WebFu\Proxy\Tests\TestData\ClassWithMagicMethods;
use WebFu\Proxy\Tests\TestData\SimpleClass;

/**
 * @coversDefaultClass \WebFu\Proxy\Proxy
 *
 * @group unit
 */
class ProxyTest extends TestCase
{
    /**
     * @covers ::has
     *
     * @param object|array<array-key, mixed> $element
     *
     * @dataProvider hasDataProvider
     */
    public function testHas(array|object $element, int|string $key, bool $expected): void
    {
        $wrapper = new Proxy($element);
        $this->assertSame($expected, $wrapper->has($key));
    }

    /**
     * @return iterable<array{element: object|array<array-key, mixed>, key: int|string, expected:bool}>
     */
    public function hasDataProvider(): iterable
    {
        $classWithDynamicProperties = new ClassWithAllowDynamicProperties();
        /* @phpstan-ignore-next-line */
        $classWithDynamicProperties->property = 'foo';

        yield 'array.key.int' => [
            'element'  => [1],
            'key'      => 0,
            'expected' => true,
        ];
        yield 'array.key.string' => [
            'element'  => ['foo' => 1],
            'key'      => 'foo',
            'expected' => true,
        ];
        yield 'array.key.not-exist' => [
            'element'  => [],
            'key'      => 0,
            'expected' => false,
        ];
        yield 'class.property.exists' => [
            'element' => new class {
                public string $property;
            },
            'key'      => 'property',
            'expected' => true,
        ];
        yield 'class.magic_method.exists' => [
            'element'  => new ClassWithMagicMethods(),
            'key'      => 'any-property',
            'expected' => true,
        ];
        yield 'class.property.not-exists' => [
            'element' => new class {
            },
            'key'      => 'property',
            'expected' => false,
        ];
        yield 'class.property.is-not-visible' => [
            'element' => new class {
                /**
                 * @phpstan-ignore-next-line
                 */
                private string $property;
            },
            'key'      => 'property',
            'expected' => false,
        ];
        yield 'class.method.exists' => [
            'element' => new class {
                public function method(): void
                {
                }
            },
            'key'      => 'method()',
            'expected' => true,
        ];
        yield 'class.method.not-exists' => [
            'element' => new class {
            },
            'key'      => 'method()',
            'expected' => false,
        ];
        yield 'class.method.is-not-visible' => [
            'element' => new class {
                /**
                 * @phpstan-ignore-next-line
                 */
                private function method(): void
                {
                }
            },
            'key'      => 'method()',
            'expected' => false,
        ];
        yield 'class.dynamic_property.true' => [
            'element'  => $classWithDynamicProperties,
            'key'      => 'property',
            'expected' => true,
        ];
    }

    /**
     * @covers ::getKeys
     *
     * @param object|array<array-key, mixed> $element
     * @param array<int|string>              $expected
     *
     * @dataProvider getKeysDataProvider
     */
    public function testGetKeys(array|object $element, array $expected): void
    {
        $wrapper = new Proxy($element);
        $this->assertSame($expected, $wrapper->getKeys());
    }

    /**
     * @return iterable<array{element: object|array<array-key, mixed>, expected: array<int|string>}>
     */
    public function getKeysDataProvider(): iterable
    {
        yield 'numeric.keys' => [
            'element'  => [1, 2, 3],
            'expected' => [0, 1, 2],
        ];
        yield 'numeric.keys.starting_with' => [
            'element'  => [3 => 1, 2, 3],
            'expected' => [3, 4, 5],
        ];
        yield 'numeric.keys.sparse' => [
            'element'  => [3 => 1, -12 => 2, 5 => 3],
            'expected' => [3, -12, 5],
        ];
        yield 'literal.keys' => [
            'element'  => ['foo' => 1, 'bar' => true],
            'expected' => ['foo', 'bar'],
        ];
        yield 'mixed.keys' => [
            'element'  => ['foo' => 1, 'bar'],
            'expected' => ['foo', 0],
        ];
        yield 'class.keys' => [
            'element' => new class {
                public string $property = 'foo';

                public function method(): string
                {
                    return 'foo';
                }
            },
            'expected' => ['property', 'method()'],
        ];
    }

    /**
     * @covers ::get
     *
     * @param object|array<array-key, mixed> $element
     *
     * @dataProvider getDataProvider
     */
    public function testGet(array|object $element, int|string $key, mixed $expected): void
    {
        $proxy = new Proxy($element);
        $this->assertSame($expected, $proxy->get($key));
    }

    /**
     * @return iterable<array{element: object|array<array-key, mixed>, key: int|string, expected: mixed}>
     */
    public function getDataProvider(): iterable
    {
        yield 'array.key.int' => [
            'element'  => [1],
            'key'      => 0,
            'expected' => 1,
        ];
        yield 'array.key.string' => [
            'element'  => ['foo' => 1],
            'key'      => 'foo',
            'expected' => 1,
        ];
        yield 'class.property' => [
            'element' => new class {
                public string $property = 'foo';
            },
            'key'      => 'property',
            'expected' => 'foo',
        ];
        yield 'class.method' => [
            'element' => new class {
                public function method(): string
                {
                    return 'foo';
                }
            },
            'key'      => 'method()',
            'expected' => 'foo',
        ];
    }

    /**
     * @covers ::get
     */
    public function testGetFailsIfKeyDoNotExists(): void
    {
        $element = ['foo' => 'string'];
        $wrapper = new Proxy($element);
        $this->expectException(KeyNotFoundException::class);
        $wrapper->get('bar');

        $element = new SimpleClass();
        $wrapper = new Proxy($element);
        $this->expectException(KeyNotFoundException::class);
        $wrapper->get('not-exists');
    }

    /**
     * @covers ::get
     */
    public function testGetFailsIfKeyIsPrivate(): void
    {
        $element = new class {
            /**
             * @phpstan-ignore-next-line
             */
            private string $property = 'foo';
        };

        $this->expectException(KeyNotFoundException::class);
        $this->expectExceptionMessage('Key `property` not found');

        $proxy = new Proxy($element);
        $proxy->get('property');
    }

    public function testGetFailsIfKeyIsProtected(): void
    {
        $element = new class {
            protected string $property = 'foo';
        };

        $this->expectException(KeyNotFoundException::class);
        $this->expectExceptionMessage('Key `property` not found');

        $proxy = new Proxy($element);
        $proxy->get('property');
    }

    public function testGetFailsIfKeyIsNotInitialized(): void
    {
        $element = new class {
            public string $property;
        };

        $this->expectException(KeyNotInitializedException::class);
        $this->expectExceptionMessage('Key `property` is not initialized');

        $proxy = new Proxy($element);
        $proxy->get('property');
    }

    /**
     * @covers ::set
     */
    public function testSet(): void
    {
        $element = ['foo' => 'string'];
        $wrapper = new Proxy($element);
        $wrapper->set('foo', 'new');

        $this->assertIsArray($element);
        $this->assertSame('new', $element['foo']);

        $element = new SimpleClass();
        $wrapper = new Proxy($element);
        $wrapper->set('public', 'new');

        $this->assertInstanceOf(SimpleClass::class, $element);
        $this->assertSame('new', $element->public);
    }

    /**
     * @covers ::set
     */
    public function testSetFailsIfKeyDoNotExists(): void
    {
        $element = ['foo' => 'string'];
        $wrapper = new Proxy($element);
        $this->expectException(KeyNotFoundException::class);
        $this->expectExceptionMessage('Key `not-exists` not found');
        $wrapper->set('not-exists', 'new');

        $element = new SimpleClass();
        $wrapper = new Proxy($element);
        $this->expectException(KeyNotFoundException::class);
        $this->expectExceptionMessage('Key `not-exists` not found');
        $wrapper->set('not-exists', 'new');
    }

    /**
     * @covers ::set
     */
    public function testSetFailsIfKeyIsMethod(): void
    {
        $element = new class {
            public function method(): void
            {
            }
        };

        $this->expectException(UnsupportedOperationException::class);
        $this->expectExceptionMessage('Cannot set a class method');

        $proxy = new Proxy($element);
        $proxy->set('method()', 'bar');
    }

    /**
     * @covers ::isInitialised
     *
     * @param object|array<array-key, mixed> $element
     *
     * @dataProvider initialisedDataProvider
     */
    public function testIsInitialised(array|object $element, int|string $key, bool $expected): void
    {
        $proxy = new Proxy($element);
        $this->assertSame($expected, $proxy->isInitialised($key));
    }

    /**
     * @return iterable<array{element: object|array<array-key, mixed>, key: int|string, expected: mixed}>
     */
    public function initialisedDataProvider(): iterable
    {
        $classWithDynamicProperties = new ClassWithAllowDynamicProperties();
        /* @phpstan-ignore-next-line */
        $classWithDynamicProperties->property = 'foo';

        yield 'array.key-exist.not-null' => [
            'element'  => ['foo' => 1],
            'key'      => 'foo',
            'expected' => true,
        ];
        yield 'array.key-exist.null' => [
            'element'  => ['foo' => null],
            'key'      => 'foo',
            'expected' => true,
        ];
        yield 'class.key-exist.not-null' => [
            'element' => new class {
                public string $property = 'foo';
            },
            'key'      => 'property',
            'expected' => true,
        ];
        yield 'class.key-exist.null' => [
            'element' => new class {
                public int|null $property = null;
            },
            'key'      => 'property',
            'expected' => true,
        ];
        yield 'class.key-exist.uninitialised' => [
            'element' => new class {
                public string $property;
            },
            'key'      => 'property',
            'expected' => false,
        ];
        yield 'class.dynamic_property.true' => [
            'element'  => $classWithDynamicProperties,
            'key'      => 'property',
            'expected' => true,
        ];
        yield 'class.method.true' => [
            'element' => new class {
                public function method(): void
                {
                }
            },
            'key'      => 'method()',
            'expected' => true,
        ];
    }

    /**
     * @covers ::isInitialised
     */
    public function testIsInitialisedFailsIfNoKey(): void
    {
        $element = ['foo' => 'string'];

        $this->expectException(KeyNotFoundException::class);
        $this->expectExceptionMessage('Key `bar` not found');

        $proxy = new Proxy($element);
        $proxy->isInitialised('bar');

        $element = new class {
        };

        $this->expectException(KeyNotFoundException::class);
        $this->expectExceptionMessage('Key `foo` not found');

        $proxy = new Proxy($element);
        $proxy->isInitialised('foo');
    }

    /**
     * @covers ::getProxy
     */
    public function testGetProxy(): void
    {
        $element      = new stdClass();
        $element->foo = new SimpleClass();
        $proxy        = new Proxy($element);
        $this->assertInstanceOf(Proxy::class, $proxy->getProxy('foo'));
    }

    public function testGetProxyFailsIfPathNotFound(): void
    {
        $element = new stdClass();
        $proxy   = new Proxy($element);

        $this->expectException(KeyNotFoundException::class);
        $this->expectExceptionMessage('Key `foo` not found');

        $proxy->getProxy('foo');
    }

    /**
     * @covers ::getProxy
     */
    public function testGetProxyFailsIfScalarValue(): void
    {
        $element      = new stdClass();
        $element->foo = 'bar';
        $proxy        = new Proxy($element);

        $this->expectException(UnsupportedOperationException::class);
        $this->expectExceptionMessage('Cannot create a proxy for a scalar value');

        $proxy->getProxy('foo');
    }

    /**
     * @covers ::create
     *
     * @param object|array<array-key, mixed> $element
     *
     * @dataProvider createDataProvider
     */
    public function testCreate(array|object $element): void
    {
        $proxy = new Proxy($element);
        $proxy->create('foo', new SimpleClass());

        $this->assertInstanceOf(SimpleClass::class, $proxy->get('foo'));
    }

    /**
     * @return iterable<array{element: object|array<array-key, mixed>}>
     */
    public function createDataProvider(): iterable
    {
        yield 'array' => [
            'element' => [],
        ];
        yield 'stdClass' => [
            'element' => new stdClass(),
        ];
        yield 'classAllowDynamicProperties' => [
            'element' => new ClassWithAllowDynamicProperties(),
        ];
        yield 'classWithMagicMethods' => [
            'element' => new ClassWithMagicMethods(),
        ];
    }

    /**
     * @covers ::create
     */
    public function testCreateWorkAsSetIfPropertyExists(): void
    {
        $element              = new stdClass();
        $element->foo         = new SimpleClass();
        $element->foo->public = 'test';

        $foo         = new SimpleClass();
        $foo->public = 'test2';

        $proxy = new Proxy($element);

        $proxy->create('foo', $foo);

        $expected              = new stdClass();
        $expected->foo         = new SimpleClass();
        $expected->foo->public = 'test2';

        $this->assertEquals($expected, $element);
    }

    /**
     * @covers ::create
     */
    public function testCreateFailsIfNoDynamicPropertiesAllowed(): void
    {
        $element = new SimpleClass();

        $proxy = new Proxy($element);

        $this->expectException(UnsupportedOperationException::class);
        $this->expectExceptionMessage('Cannot create a new property');

        $proxy->create('foo', SimpleClass::class);
    }

    /**
     * @covers ::unset
     */
    public function testUnset(): void
    {
        $element = [
            'foo' => 1,
        ];

        $proxy = new Proxy($element);
        $proxy->unset('foo');

        $this->assertIsArray($element);
        $this->assertArrayNotHasKey('foo', $element);

        $element = new class {
            public string $property = 'foo';
        };

        $proxy = new Proxy($element);
        $proxy->unset('property');

        $this->assertFalse(isset($element->property));
    }

    /**
     * @covers ::unset
     */
    public function testUnsetChangesNothingIfNothingToUnset(): void
    {
        $element = ['bar' => 'baz'];

        $proxy = new Proxy($element);
        $proxy->unset('foo');

        $this->assertEquals(['bar' => 'baz'], $element);

        $element = new SimpleClass();

        $proxy = new Proxy($element);
        $proxy->unset('propertyNotExists');

        $expected = new SimpleClass();

        $this->assertEquals($expected, $element);
    }

    /**
     * @covers ::unset
     */
    public function testUnsetFailsIfKeyIsMethod(): void
    {
        $element = new class {
            public function method(): void
            {
            }
        };

        $proxy = new Proxy($element);

        $this->expectException(UnsupportedOperationException::class);
        $this->expectExceptionMessage('Cannot unset a class method');

        $proxy->unset('method()');
    }

    /**
     * @covers ::dynamicKeysAllowed
     *
     * @param object|array<array-key, mixed> $element
     *
     * @dataProvider dynamicKeysAllowedDataProvider
     */
    public function testDynamicKeysAllowed(array|object $element, bool $expected): void
    {
        $proxy = new Proxy($element);
        $this->assertSame($expected, $proxy->dynamicKeysAllowed());
    }

    /**
     * @return iterable<array{element: object|array<array-key, mixed>, expected: bool}>
     */
    public function dynamicKeysAllowedDataProvider(): iterable
    {
        yield 'array' => [
            'element'  => [],
            'expected' => true,
        ];
        yield 'stdClass' => [
            'element'  => new stdClass(),
            'expected' => true,
        ];
        yield 'classWithAllowDynamicProperties' => [
            'element'  => new ClassWithAllowDynamicProperties(),
            'expected' => true,
        ];
        yield 'classWithMagicMethods' => [
            'element'  => new ClassWithMagicMethods(),
            'expected' => true,
        ];
        yield 'class' => [
            'element'  => new SimpleClass(),
            'expected' => false,
        ];
    }
}
