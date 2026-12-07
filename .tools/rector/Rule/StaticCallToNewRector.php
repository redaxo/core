<?php

declare(strict_types=1);

namespace Redaxo\Rector\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\Rector\AbstractRector;
use Redaxo\Rector\ValueObject\StaticCallToNew;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\ConfiguredCodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;
use Webmozart\Assert\Assert;

/**
 * Replaces the rule of the same name, which rector has dropped.
 */
final class StaticCallToNewRector extends AbstractRector implements ConfigurableRectorInterface
{
    /** @var list<StaticCallToNew> */
    private array $configuration = [];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Turn static calls into object instantiations', [
            new ConfiguredCodeSample(
                <<<'CODE_SAMPLE'
                    RuntimeException::create('message');
                    CODE_SAMPLE,
                <<<'CODE_SAMPLE'
                    new RuntimeException('message');
                    CODE_SAMPLE,
                [new StaticCallToNew('Redaxo\Core\Exception\RuntimeException', 'create')],
            ),
        ]);
    }

    /** @return array<class-string<Node>> */
    public function getNodeTypes(): array
    {
        return [StaticCall::class];
    }

    /** @param StaticCall $node */
    public function refactor(Node $node): ?Node
    {
        if (!$node->class instanceof Name) {
            return null;
        }

        foreach ($this->configuration as $config) {
            if ($this->isName($node->class, $config->class) && $this->isName($node->name, $config->method)) {
                return new New_(new FullyQualified($config->class), $node->args);
            }
        }

        return null;
    }

    /** @param array<mixed> $configuration */
    public function configure(array $configuration): void
    {
        Assert::allIsInstanceOf($configuration, StaticCallToNew::class);
        $this->configuration = $configuration;
    }
}
