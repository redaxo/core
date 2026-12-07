<?php

declare(strict_types=1);

namespace Redaxo\PHPStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\Coalesce;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ExtendedParametersAcceptor;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\ObjectWithoutClassType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Renderable;

use function count;
use function in_array;
use function sprintf;

/**
 * Reports escaped translations (`I18n::msg()`) passed where a `string` is plain text that gets escaped again.
 *
 * Parameters and properties typed `string|Renderable` treat a string as plain text, so the translation would be
 * escaped twice; they get a `Translatable` instead.
 *
 * @implements Rule<Node>
 */
final readonly class EscapedTranslationAsTextRule implements Rule
{
    private const array ESCAPING_METHODS = ['msg', 'msginlocale'];

    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {}

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($node instanceof Assign) {
            return $this->processAssign($node, $scope);
        }

        if ($node instanceof CallLike && !$node->isFirstClassCallable()) {
            return $this->processCall($node, $scope);
        }

        return [];
    }

    /** @return list<IdentifierRuleError> */
    private function processAssign(Assign $node, Scope $scope): array
    {
        if (!$node->var instanceof PropertyFetch || !$node->var->name instanceof Identifier || !$this->containsEscapedTranslation($node->expr, $scope)) {
            return [];
        }

        $type = $scope->getType($node->var->var);
        $name = $node->var->name->toString();
        if (!$type->hasInstanceProperty($name)->yes()) {
            return [];
        }

        $property = $type->getInstanceProperty($name, $scope);
        if (!$this->isTextOrRenderable($property->getWritableType())) {
            return [];
        }

        return [$this->error(sprintf('property $%s', $name), $node)];
    }

    /** @return list<IdentifierRuleError> */
    private function processCall(CallLike $node, Scope $scope): array
    {
        $args = $node->getArgs();
        $escaped = array_filter($args, fn (Arg $arg): bool => $this->containsEscapedTranslation($arg->value, $scope));
        if (!$escaped) {
            return [];
        }

        [$acceptor, $description] = $this->resolveAcceptor($node, $scope) ?? [null, null];
        if (null === $acceptor) {
            return [];
        }

        $parameters = $acceptor->getParameters();
        $errors = [];
        foreach ($escaped as $position => $arg) {
            $parameter = null;
            if (null !== $arg->name) {
                foreach ($parameters as $candidate) {
                    if ($candidate->getName() === $arg->name->toString()) {
                        $parameter = $candidate;
                        break;
                    }
                }
            } else {
                $parameter = $parameters[$position] ?? null;
                if (null === $parameter && $acceptor->isVariadic() && count($parameters) > 0) {
                    $parameter = $parameters[count($parameters) - 1];
                }
            }

            if (null !== $parameter && $this->isTextOrRenderable($parameter->getType())) {
                $errors[] = $this->error(sprintf('parameter $%s of %s', $parameter->getName(), $description), $arg);
            }
        }

        return $errors;
    }

    /** @return array{ExtendedParametersAcceptor, string}|null */
    private function resolveAcceptor(CallLike $node, Scope $scope): ?array
    {
        if ($node instanceof New_) {
            if (!$node->class instanceof Name) {
                return null;
            }
            $class = $scope->resolveName($node->class);
            if (!$this->reflectionProvider->hasClass($class)) {
                return null;
            }
            $reflection = $this->reflectionProvider->getClass($class);
            if (!$reflection->hasConstructor()) {
                return null;
            }
            $method = $reflection->getConstructor();

            return [ParametersAcceptorSelector::selectFromArgs($scope, $node->getArgs(), $method->getVariants()), $class . '::__construct()'];
        }

        if ($node instanceof StaticCall) {
            if (!$node->class instanceof Name || !$node->name instanceof Identifier) {
                return null;
            }
            $type = new ObjectType($scope->resolveName($node->class));
        } elseif ($node instanceof MethodCall || $node instanceof NullsafeMethodCall) {
            if (!$node->name instanceof Identifier) {
                return null;
            }
            $type = $scope->getType($node->var);
        } elseif ($node instanceof FuncCall) {
            if (!$node->name instanceof Name || !$this->reflectionProvider->hasFunction($node->name, $scope)) {
                return null;
            }
            $function = $this->reflectionProvider->getFunction($node->name, $scope);

            return [ParametersAcceptorSelector::selectFromArgs($scope, $node->getArgs(), $function->getVariants()), $function->getName() . '()'];
        } else {
            return null;
        }

        $name = $node->name->toString();
        if (!$type->hasMethod($name)->yes()) {
            return null;
        }
        $method = $type->getMethod($name, $scope);

        return [
            ParametersAcceptorSelector::selectFromArgs($scope, $node->getArgs(), $method->getVariants()),
            $method->getDeclaringClass()->getName() . '::' . $method->getName() . '()',
        ];
    }

    private function containsEscapedTranslation(Expr $expr, Scope $scope): bool
    {
        return match (true) {
            $expr instanceof StaticCall => $expr->class instanceof Name
                && $expr->name instanceof Identifier
                && I18n::class === $scope->resolveName($expr->class)
                && in_array($expr->name->toLowerString(), self::ESCAPING_METHODS, true),
            $expr instanceof Concat, $expr instanceof Coalesce => $this->containsEscapedTranslation($expr->left, $scope) || $this->containsEscapedTranslation($expr->right, $scope),
            $expr instanceof Ternary => (null !== $expr->if && $this->containsEscapedTranslation($expr->if, $scope)) || $this->containsEscapedTranslation($expr->else, $scope),
            default => false,
        };
    }

    private function isTextOrRenderable(Type $type): bool
    {
        return $type->isSuperTypeOf(new StringType())->yes()
            && $type->isSuperTypeOf(new ObjectType(Renderable::class))->yes()
            && !$type->isSuperTypeOf(new ObjectWithoutClassType())->yes();
    }

    private function error(string $target, Node $node): IdentifierRuleError
    {
        return RuleErrorBuilder::message(sprintf(
            '%s treats a string as plain text, so the escaped translation of I18n::msg() would be escaped twice. Pass a Translatable instead.',
            ucfirst($target),
        ))
            ->identifier('redaxo.escapedTranslationAsText')
            ->line($node->getStartLine())
            ->build();
    }
}
