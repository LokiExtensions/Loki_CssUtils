# Preserve parser validation

- Date: 2026-12-15
- Status: Accepted

## Context

`CssClass` and `CssStyle` accept parser arrays. The parameter documentation promised that every entry implemented the corresponding parser interface, so static analysis treated the runtime checks as redundant.

## Decision

Document that the constructors can receive mixed entries and keep the interface checks. Only entries implementing the corresponding parser interface may process CSS.

## Consequences

- Configured parsers still run in order, and invalid entries are still skipped.
- Constructor signatures and dependency injection configuration are unchanged.
