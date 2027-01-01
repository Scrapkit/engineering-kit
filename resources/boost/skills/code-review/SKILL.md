---
name: code-review
description: Deprecated, removed in 3.0.0. Use /code-review instead. Review the current changes against the Scrapkit engineering standards
---

> **Deprecated since 2.7.0, removed in 3.0.0.** The replacement is Claude Code's `/code-review`.
> Say so to the user in one line, then carry on.

Review the pending changes (working tree diff, or the PR branch if given as
argument: $ARGUMENTS) against the Scrapkit standards.

## When to use this skill

When asked to review a diff, pending changes, or a PR branch against the
Scrapkit engineering standards — before merging, or when finishing a task.

Process:

1. Read the diff and the surrounding code of every touched file.
2. Evaluate in this order: correctness, security, tests, performance,
   maintainability, standards compliance (Pint/ESLint/PHPStan clean).
   Use `references/pull-request-guidelines.md` and
   `references/security-guidelines.md` as the checklist.
3. Report findings ranked by severity. For each finding give: file:line, what
   is wrong, a concrete failure scenario, and a suggested fix.
4. Do not report style nits the formatters would catch — run the formatters
   instead.
5. If nothing is wrong, say so plainly; do not invent findings.
