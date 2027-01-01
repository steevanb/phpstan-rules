<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Rule;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\{
    IdentifierRuleError,
    Rule,
    RuleErrorBuilder,
};
use PHPStan\Type\TypeCombinator;
use Steevanb\PhpStanRules\Collector\{
    ArgumentCollector,
    DeclarationCollector,
    InheritedImplementationCollector,
    PropertyAssignmentCollector,
    PropertyDeclarationCollector,
    ReturnCollector,
};
use Steevanb\PhpStanRules\PreciseType\{
    RefinementEnum,
    TypeConverter,
    TypeNarrower,
};

/**
 * @phpstan-import-type Declaration from DeclarationCollector
 * @phpstan-import-type PropertyDeclaration from PropertyDeclarationCollector
 * @implements Rule<CollectedDataNode>
 */
final readonly class PreciseTypeRule implements Rule
{
    private const string RETURN_IDENTIFIER = 'steevanb.returnType';

    private const string PARAMETER_IDENTIFIER = 'steevanb.parameterType';

    private const string PROPERTY_IDENTIFIER = 'steevanb.propertyType';

    /** The implementations decide of the other refinements. */
    private const array ABSTRACT_REFINEMENTS = [
        RefinementEnum::MIXED,
        RefinementEnum::OBJECT,
        RefinementEnum::LIST,
    ];

    private bool $isClosedProject;

    private bool $areOverridableMethodsChecked;

    public function __construct(
        private TypeConverter $typeConverter,
        private TypeNarrower $typeNarrower,
        string $projectType,
        bool $checkTooWideReturnTypesInProtectedAndPublicMethods,
    ) {
        $this->isClosedProject = $projectType === 'closed';
        $this->areOverridableMethodsChecked = $this->isClosedProject
            || $checkTooWideReturnTypesInProtectedAndPublicMethods;
    }

    #[\Override]
    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    /** @return list<IdentifierRuleError> */
    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $declarations = $this->groupByOwner($this->flatten($node->get(DeclarationCollector::class)));
        $properties = $this->groupByOwner($this->flatten($node->get(PropertyDeclarationCollector::class)));
        $inheritedImplementations = array_merge(
            ...$this->flatten($node->get(InheritedImplementationCollector::class))
        );
        $overridingKeys = $this->getOverridingKeys($declarations, $inheritedImplementations);
        // The signature of these methods is also imposed by an interface they do not know.
        $imposedKeys = array_column($inheritedImplementations, 0);
        $returnedTypes = $this->getReturnedTypes($node);
        $argumentTypes = $this->getArgumentTypes($node);
        $assignedTypes = $this->getAssignedTypes($node);

        $errors = [];
        foreach ($declarations as $ownerDeclarations) {
            $errors = [
                ...$errors,
                ...$this->checkReturnType($ownerDeclarations, $overridingKeys, $returnedTypes),
                ...$this->checkParameters(
                    $ownerDeclarations,
                    $overridingKeys,
                    $imposedKeys,
                    $argumentTypes,
                    $assignedTypes,
                ),
            ];
        }
        foreach ($properties as $ownerProperties) {
            $errors = [...$errors, ...$this->checkProperty($ownerProperties, $assignedTypes)];
        }

        return $errors;
    }

    /**
     * @template T
     * @param array<string, list<T>> $dataByFile
     * @return list<T>
     */
    private function flatten(array $dataByFile): array
    {
        return array_merge(...array_values($dataByFile));
    }

    /**
     * A method or a property of a trait is analysed once by class using it.
     *
     * @template T of array{owner: string}
     * @param list<T> $declarations
     * @return array<string, non-empty-list<T>>
     */
    private function groupByOwner(array $declarations): array
    {
        $declarationsByOwner = [];
        foreach ($declarations as $declaration) {
            $declarationsByOwner[$declaration['owner']][] = $declaration;
        }

        return $declarationsByOwner;
    }

    /**
     * @param array<string, non-empty-list<Declaration>> $declarations
     * @param list<array{non-empty-string, non-empty-string}> $inheritedImplementations
     * @return array<string, non-empty-list<non-empty-string>>
     */
    private function getOverridingKeys(array $declarations, array $inheritedImplementations): array
    {
        $overridingKeys = [];
        foreach ($inheritedImplementations as [$key, $overriddenKey]) {
            $overridingKeys[$overriddenKey][] = $key;
        }
        foreach ($declarations as $ownerDeclarations) {
            foreach ($ownerDeclarations as $declaration) {
                foreach ($declaration['overriddenKeys'] as $overriddenKey) {
                    $overridingKeys[$overriddenKey][] = $declaration['key'];
                }
            }
        }

        return $overridingKeys;
    }

    /** @return array<string, list<string>> */
    private function getReturnedTypes(CollectedDataNode $node): array
    {
        $types = [];
        foreach ($this->flatten($node->get(ReturnCollector::class)) as [$key, $returnedTypes]) {
            $types[$key] = $returnedTypes ?? ['mixed'];
        }

        return $types;
    }

    /** @return array<string, non-empty-array<int, non-empty-list<string>>|null> null when a callable of the callee exists */
    private function getArgumentTypes(CollectedDataNode $node): array
    {
        $types = [];
        $calls = array_merge(...$this->flatten($node->get(ArgumentCollector::class)));
        // What a method gives to itself says nothing when nobody else calls it.
        $calledKeys = array_column(array_filter($calls, static fn (array $call): bool => $call[2] === false), 0, 0);
        foreach ($calls as [$key, $parameterTypes]) {
            if (array_key_exists($key, $calledKeys)) {
                if ($parameterTypes === null || (array_key_exists($key, $types) && $types[$key] === null)) {
                    $types[$key] = null;
                    continue;
                }

                foreach ($parameterTypes as $position => $argumentTypes) {
                    foreach ($argumentTypes as $argumentType) {
                        $types[$key][$position][] = $argumentType;
                    }
                }
            }
        }

        return $types;
    }

    /** @return array<string, non-empty-list<string>> */
    private function getAssignedTypes(CollectedDataNode $node): array
    {
        $types = [];
        foreach ($this->flatten($node->get(PropertyAssignmentCollector::class)) as $assignments) {
            foreach ($assignments as [$key, $type]) {
                $types[$key][] = $type;
            }
        }

        return $types;
    }

    /**
     * @param non-empty-list<Declaration> $declarations
     * @param array<string, non-empty-list<non-empty-string>> $overridingKeys
     * @param array<string, list<string>> $returnedTypes
     * @return list<IdentifierRuleError>
     */
    private function checkReturnType(array $declarations, array $overridingKeys, array $returnedTypes): array
    {
        $declaration = $declarations[0];
        $isOverridable = array_any(
            $declarations,
            static fn (array $declaration): bool => $declaration['isOverridable']
        );
        if ($declaration['returnType'] === null || ($isOverridable && $this->areOverridableMethodsChecked === false)) {
            return [];
        }

        $inferredTypes = [];
        foreach ($declarations as ['key' => $key]) {
            foreach ([$key, ...$overridingKeys[$key] ?? []] as $returningKey) {
                $inferredTypes = [...$inferredTypes, ...$returnedTypes[$returningKey] ?? []];
            }
        }

        return $this->createErrors(
            $declaration,
            $declaration['line'],
            $declaration['returnType'],
            $inferredTypes,
            false,
            $declaration['isAbstract'] ? self::ABSTRACT_REFINEMENTS : RefinementEnum::cases(),
            self::RETURN_IDENTIFIER,
            sprintf('Return type %%s of %s', $declaration['name']),
            '@return %s',
        );
    }

    /**
     * @param non-empty-list<Declaration> $declarations
     * @param array<string, non-empty-list<non-empty-string>> $overridingKeys
     * @param list<non-empty-string> $imposedKeys
     * @param array<string, non-empty-array<int, non-empty-list<string>>|null> $argumentTypes
     * @param array<string, non-empty-list<string>> $assignedTypes
     * @return list<IdentifierRuleError>
     */
    private function checkParameters(
        array $declarations,
        array $overridingKeys,
        array $imposedKeys,
        array $argumentTypes,
        array $assignedTypes,
    ): array {
        $declaration = $declarations[0];
        if (
            ($this->isClosedProject === false && $declaration['isPrivate'] === false)
            || count(array_intersect(array_column($declarations, 'key'), $imposedKeys)) > 0
        ) {
            return [];
        }

        $calledKeys = [];
        foreach ($declarations as ['key' => $key]) {
            $calledKeys = [...$calledKeys, $key, ...$overridingKeys[$key] ?? []];
        }

        $errors = [];
        foreach ($declaration['parameters'] as $parameter) {
            if ($this->isClosedProject === false && $parameter['isWrittenOutside']) {
                continue;
            }

            $inferredTypes = [];
            foreach ($calledKeys as $key) {
                $types = array_key_exists($key, $argumentTypes) ? $argumentTypes[$key] : [];
                $argumentKeyTypes = is_array($types) ? $types[$parameter['position']] ?? [] : ['mixed'];
                $inferredTypes = [...$inferredTypes, ...$argumentKeyTypes];
            }
            if (count($inferredTypes) > 0 && $parameter['isPromoted']) {
                foreach ($declarations as ['key' => $key]) {
                    $propertyKey = PropertyDeclarationCollector::createPropertyKey(
                        explode('::', $key)[0],
                        $parameter['name'],
                    );
                    $inferredTypes = [...$inferredTypes, ...$assignedTypes[$propertyKey] ?? []];
                }
            }

            $errors = [
                ...$errors,
                ...$this->createErrors(
                    $declaration,
                    $parameter['line'],
                    $parameter['type'],
                    $inferredTypes,
                    true,
                    RefinementEnum::cases(),
                    self::PARAMETER_IDENTIFIER,
                    sprintf('Type %%s of parameter $%s of %s', $parameter['name'], $declaration['name']),
                    '@param %s $' . $parameter['name'],
                ),
            ];
        }

        return $errors;
    }

    /**
     * @param non-empty-list<PropertyDeclaration> $declarations
     * @param array<string, non-empty-list<string>> $assignedTypes
     * @return list<IdentifierRuleError>
     */
    private function checkProperty(array $declarations, array $assignedTypes): array
    {
        $declaration = $declarations[0];
        if ($this->isClosedProject === false && $declaration['isPrivate'] === false) {
            return [];
        }

        $inferredTypes = [];
        foreach ($declarations as ['key' => $key]) {
            $inferredTypes = [...$inferredTypes, ...$assignedTypes[$key] ?? []];
        }
        if (count($inferredTypes) > 0 && is_string($declaration['defaultType'])) {
            $inferredTypes[] = $declaration['defaultType'];
        }

        return $this->createErrors(
            $declaration,
            $declaration['line'],
            $declaration['type'],
            $inferredTypes,
            true,
            RefinementEnum::cases(),
            self::PROPERTY_IDENTIFIER,
            sprintf('Type %%s of property %s', $declaration['name']),
            '@var %s',
        );
    }

    /**
     * @param Declaration|PropertyDeclaration $declaration
     * @param list<string> $inferredTypes
     * @param non-empty-list<RefinementEnum> $allowedRefinements
     * @param non-empty-string $subject
     * @param non-empty-string $phpDoc
     * @return list<IdentifierRuleError>
     */
    private function createErrors(
        array $declaration,
        int $line,
        string $declaredType,
        array $inferredTypes,
        bool $isAbstractionAllowed,
        array $allowedRefinements,
        string $identifier,
        string $subject,
        string $phpDoc,
    ): array {
        if (count($inferredTypes) === 0 || in_array('mixed', $inferredTypes, true)) {
            return [];
        }

        $type = $this->typeConverter->toType($declaredType);
        $narrowedType = $this->typeNarrower->narrow(
            $type,
            TypeCombinator::union(...array_map($this->typeConverter->toType(...), array_unique($inferredTypes))),
            $isAbstractionAllowed,
            $allowedRefinements,
        );
        $declaredMessage = $this->typeConverter->toMessage($type);
        $expectedMessage = $this->typeConverter->toMessage($narrowedType->type);

        return array_map(
            static fn (RefinementEnum $refinement): IdentifierRuleError => RuleErrorBuilder::message(
                sprintf(
                    '%s is not precise enough, %s: write %s.',
                    sprintf($subject, $declaredMessage),
                    $refinement->getReason(),
                    preg_match('/[-<{(]/', $expectedMessage) === 1
                        ? sprintf($phpDoc, $expectedMessage)
                        : $expectedMessage,
                )
            )
                ->identifier($identifier . '.' . $refinement->value)
                ->file($declaration['file'])
                ->line($line)
                ->build(),
            $narrowedType->refinements
        );
    }
}
