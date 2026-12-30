<?php

declare(strict_types=1);

return ['includes' => [
    __DIR__ . '/argument.templateType.php',
    __DIR__ . '/argument.type.php',
    __DIR__ . '/assign.propertyType.php',
    __DIR__ . '/assignOp.invalid.php',
    __DIR__ . '/binaryOp.invalid.php',
    __DIR__ . '/booleanAnd.rightAlwaysFalse.php',
    __DIR__ . '/callable.nonCallable.php',
    __DIR__ . '/foreach.nonIterable.php',
    __DIR__ . '/if.alwaysTrue.php',
    __DIR__ . '/method.childReturnType.php',
    __DIR__ . '/method.nameNotString.php',
    __DIR__ . '/method.notFound.php',
    __DIR__ . '/missingType.iterableValue.php',
    __DIR__ . '/missingType.parameter.php',
    __DIR__ . '/offsetAccess.invalidOffset.php',
    __DIR__ . '/offsetAccess.nonArray.php',
    __DIR__ . '/offsetAccess.nonOffsetAccessible.php',
    __DIR__ . '/offsetAccess.notFound.php',
    __DIR__ . '/return.type.php',
    __DIR__ . '/staticMethod.nameNotString.php',
    __DIR__ . '/varTag.nativeType.php',
]];
