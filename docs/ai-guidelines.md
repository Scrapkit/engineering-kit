# AI Guidelines

How we use AI assistants (Claude Code and others) in development. The
Claude-specific operating rules live in [`claude/CLAUDE.md`](../claude/CLAUDE.md)
and are imported into every project; this document covers the human side.

## Ownership

- **You own what you ship.** AI-generated code is reviewed, understood, and
  tested by the developer who commits it, to the same standard as hand-written
  code. "The AI wrote it" is never an explanation in a review or an incident.
- Do not commit code you cannot explain line by line.
- No AI watermark or signature anywhere — not in commits (`Co-Authored-By:
  Claude` and the like), not in PR descriptions, not in code comments. The
  commit is the human's, in full.

## What AI is for

Encouraged: exploration of unfamiliar code, drafting implementations against
existing patterns, writing tests, refactoring with tests green, generating
docs, code review as a *second* pair of eyes.

Requires extra scrutiny: security-sensitive code (auth, payments, crypto),
database migrations on production data, public API design, dependency
choices. AI drafts, a human decides.

## Data rules

- Never paste secrets, tokens, customer data, or production `.env` values
  into a prompt — local tools with repo access read files themselves; they
  don't need credentials inlined in chat.
- Treat prompts like commit messages: assume they may be retained.

## Review of AI-generated changes

Same PR process as any change, plus:

- Verify the change didn't invent APIs — check that called methods/packages
  actually exist at the pinned versions.
- Watch for plausible-but-wrong edge-case handling and for tests that assert
  the implementation rather than the behavior.
- Reject changes that introduce dependencies or patterns foreign to the
  project without justification (the imported CLAUDE.md forbids this; enforce
  it in review too).

## Keeping assistants aligned

- Every project that installs the package imports the org-wide rules via the
  `CLAUDE.md` line added by `php artisan engineering-kit:install`. Don't remove
  the import; add project-specific instructions *below* it.
- Repositories Composer does not reach — anything that is not a PHP project,
  and PHP projects that don't require the kit — get the same rules from the
  Claude Code plugin, which injects them at session start in `Scrapkit/*`
  repositories. The plugin skips the injection when the Composer import is
  already there, so no project ever carries the rules twice.
- Improvements to the org-wide rules go through a PR to this package, so all
  teams get them on their next `composer update`.
- Six reusable prompts ship with the kit — `code-review`,
  `feature-development`, `refactoring`, `quality-audit`, `add-ci-workflows`,
  `release` — as slash commands in Laravel projects and as a Claude Code plugin
  everywhere else. Each one that checks against guidelines carries them in its own `references/` directory,
  so a prompt is never scored against standards from a different release, and
  never silently falls back to invented ones. Installation and the choice
  between the routes are covered in the
  [README](../README.md#the-prompts-as-a-claude-code-plugin).
- `code-review`, `feature-development` and `refactoring` are deprecated and go away
  in 3.0.0. The kit states standards, not a way of working.
- Projects using [Laravel Boost](https://laravel.com/docs/boost) also receive
  the org rules and the six prompts through Boost's package discovery
  (`resources/boost/` in this package) — same source, same Composer version.
  On those projects take the prompts from Boost *or* from the Claude Code
  plugin, not both.
