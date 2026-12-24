<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Rule;

use PhpParser\Node;
use PhpParser\Node\{
    Expr,
    Expr\BinaryOp,
    Expr\BinaryOp\Identical,
    Expr\BinaryOp\NotEqual,
    Expr\BinaryOp\NotIdentical,
    Expr\FuncCall,
    Name,
    Scalar\Int_,
};
use PHPStan\Analyser\Scope;
use PHPStan\Node\Printer\ExprPrinter;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\{
    IdentifierRuleError,
    Rule,
    RuleErrorBuilder,
};
use Steevanb\PhpStanRules\Condition\{
    AbsenceComparison,
    AbsenceComparisonFactory,
    AbsenceEnum,
    WantedConditionPrinter,
};

/** @implements Rule<BinaryOp> */
final readonly class DisallowAbsenceComparisonRule implements Rule
{
    private const string NULL_IDENTIFIER = 'steevanb.notNullComparison';

    private const string FALSE_IDENTIFIER = 'steevanb.notFalseComparison';

    private const string EMPTY_ARRAY_IDENTIFIER = 'steevanb.notEmptyArrayComparison';

    private const string EMPTY_STRING_IDENTIFIER = 'steevanb.notEmptyStringComparison';

    private const string PREG_MATCH_IDENTIFIER = 'steevanb.notPregMatchComparison';

    public function __construct(
        private AbsenceComparisonFactory $absenceComparisonFactory,
        private WantedConditionPrinter $wantedConditionPrinter,
        private ExprPrinter $exprPrinter,
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return BinaryOp::class;
    }

    /** @return list<IdentifierRuleError> */
    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node instanceof NotIdentical === false && $node instanceof NotEqual === false) {
            return [];
        }

        $absenceComparison = $this->absenceComparisonFactory->create($node);
        if ($absenceComparison instanceof AbsenceComparison) {
            return [
                RuleErrorBuilder::message(
                    sprintf(
                        'Condition %s tests what is not wanted, test what is wanted: %s.',
                        $this->exprPrinter->printExpr($node),
                        $this->wantedConditionPrinter->print($absenceComparison, $scope),
                    )
                )
                    ->identifier($this->getIdentifier($absenceComparison->absence))
                    ->build(),
            ];
        }

        $pregMatch = $this->getPregMatchComparedToOne($node, $scope);
        if ($pregMatch instanceof FuncCall) {
            return [
                RuleErrorBuilder::message(
                    sprintf(
                        'Condition %s tests what is not wanted, test what is wanted and swap the branches: %s.',
                        $this->exprPrinter->printExpr($node),
                        $this->exprPrinter->printExpr(new Identical($pregMatch, new Int_(1))),
                    )
                )
                    ->identifier(self::PREG_MATCH_IDENTIFIER)
                    ->build(),
            ];
        }

        return [];
    }

    private function getIdentifier(AbsenceEnum $absence): string
    {
        return match ($absence) {
            AbsenceEnum::NULL => self::NULL_IDENTIFIER,
            AbsenceEnum::FALSE => self::FALSE_IDENTIFIER,
            AbsenceEnum::EMPTY_ARRAY => self::EMPTY_ARRAY_IDENTIFIER,
            AbsenceEnum::EMPTY_STRING => self::EMPTY_STRING_IDENTIFIER,
        };
    }

    private function getPregMatchComparedToOne(BinaryOp $node, Scope $scope): ?FuncCall
    {
        return match (true) {
            $this->isOne($node->right) => $this->getPregMatch($node->left, $scope),
            $this->isOne($node->left) => $this->getPregMatch($node->right, $scope),
            default => null,
        };
    }

    private function isOne(Expr $operand): bool
    {
        return $operand instanceof Int_ && $operand->value === 1;
    }

    private function getPregMatch(Expr $operand, Scope $scope): ?FuncCall
    {
        return $operand instanceof FuncCall
            && $operand->name instanceof Name
            && $this->reflectionProvider->resolveFunctionName($operand->name, $scope) === 'preg_match'
                ? $operand
                : null;
    }
}
