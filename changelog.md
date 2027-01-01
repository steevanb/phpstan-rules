### master

- **Breaking**: PHP `^8.6` and PHPStan `^2.4.1` are required.
- Add rule `PreciseTypeRule`: the type of a return, a parameter or a property, or its PHPDoc, less precise than what PHPStan infers is reported. It is enabled by default: new errors can appear.

### [0.2.0](../../compare/0.1.1...0.2.0) - 2026-12-24

- Add rule `DisallowAbsenceComparisonRule`: `!==` and `!=` with `null`, `false`, `[]` or `''`, and `preg_match()` compared to `1` with them, are reported.
- Add rule `DisallowUnwantedBranchFirstRule`: a ternary or an `if` / `else` whose first branch is the unwanted one is reported.

### [0.1.1](../../compare/0.1.0...0.1.1) - 2026-12-19

- Fix `DisallowConstantsInTestsExtension`: allow `::class`, that PHPStan 2.4 reports as a class constant.

### [0.1.0](../../releases/tag/0.1.0) - 2026-10-07

- Add rule `DisallowUnnecessaryNamedArgumentsRule`.
- Add rule `CoverageTargetRule`.
- Add extension `DisallowConstantsInTestsExtension`.
