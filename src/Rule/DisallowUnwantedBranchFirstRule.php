<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Rule;

use PhpParser\Node;
use PhpParser\Node\{
    Expr,
    Expr\BinaryOp\Equal,
    Expr\BinaryOp\Identical,
    Expr\BooleanNot,
    Expr\Instanceof_,
    Expr\Ternary,
    Stmt\Else_,
    Stmt\If_,
};
use PHPStan\Analyser\Scope;
use PHPStan\Node\Printer\ExprPrinter;
use PHPStan\Rules\{
    IdentifierRuleError,
    Rule,
    RuleErrorBuilder,
};
use PHPStan\Type\Constant\ConstantBooleanType;
use Steevanb\PhpStanRules\Condition\{
    AbsenceComparison,
    AbsenceComparisonFactory,
    AbsenceEnum,
    WantedConditionPrinter,
};

/** @implements Rule<Node> */
final readonly class DisallowUnwantedBranchFirstRule implements Rule
{
    private const string TERNARY_IDENTIFIER = 'steevanb.unwantedTernaryBranchFirst';

    private const string IF_IDENTIFIER = 'steevanb.unwantedIfBranchFirst';

    public function __construct(
        private AbsenceComparisonFactory $absenceComparisonFactory,
        private WantedConditionPrinter $wantedConditionPrinter,
        private ExprPrinter $exprPrinter,
    ) {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return Node::class;
    }

    /** @return list<IdentifierRuleError> */
    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return match (true) {
            $node instanceof Ternary && $node->if instanceof Expr
                => $this->checkCondition($node->cond, $scope, self::TERNARY_IDENTIFIER),
            $node instanceof If_ && $this->hasTwoBranches($node)
                => $this->checkCondition($node->cond, $scope, self::IF_IDENTIFIER),
            default => [],
        };
    }

    /** "else if" is parsed as an "else" containing a single "if": it is a chain, as "elseif" */
    private function hasTwoBranches(If_ $if): bool
    {
        return count($if->elseifs) === 0
            && $if->else instanceof Else_
            && (count($if->else->stmts) === 1 && $if->else->stmts[0] instanceof If_) === false;
    }

    /** @return list<IdentifierRuleError> */
    private function checkCondition(Expr $condition, Scope $scope, string $identifier): array
    {
        $wantedCondition = $this->getWantedCondition($condition, $scope);

        return is_string($wantedCondition)
            ? [
                RuleErrorBuilder::message(
                    sprintf(
                        'The first branch of %s is not the wanted one, test what is wanted and swap the branches: %s.',
                        $this->exprPrinter->printExpr($condition),
                        $wantedCondition,
                    )
                )
                    ->identifier($identifier)
                    ->build(),
            ]
            : [];
    }

    private function getWantedCondition(Expr $condition, Scope $scope): ?string
    {
        if ($condition instanceof BooleanNot) {
            return $condition->expr instanceof Instanceof_ ? $this->exprPrinter->printExpr($condition->expr) : null;
        }

        $comparison = $condition instanceof Identical || $condition instanceof Equal
            ? $this->absenceComparisonFactory->create($condition)
            : null;

        return match (true) {
            $comparison instanceof AbsenceComparison === false => null,
            $comparison->absence === AbsenceEnum::FALSE && $comparison->expression instanceof Instanceof_
                => $this->exprPrinter->printExpr($comparison->expression),
            $comparison->absence === AbsenceEnum::FALSE && $this->canBeTrue($comparison->expression, $scope) => null,
            default => $this->wantedConditionPrinter->print($comparison, $scope),
        };
    }

    /** The false of a boolean is one of its two values, the false of int|false is an absence */
    private function canBeTrue(Expr $expression, Scope $scope): bool
    {
        return $scope->getType($expression)->isSuperTypeOf(new ConstantBooleanType(true))->no() === false;
    }
}
