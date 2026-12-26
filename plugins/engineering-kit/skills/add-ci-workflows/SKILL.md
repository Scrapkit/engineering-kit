---
name: add-ci-workflows
description: Add or align a project's CI — the GitHub Actions caller workflows that run Scrapkit/ci-pipeline. Use when a project has no CI, hand-written CI, or callers on an old version.
---

Align this project's `.github/workflows/` with the standard published by
`Scrapkit/ci-pipeline`. Extra instructions from the user: $ARGUMENTS

A **reusable workflow** lives in `Scrapkit/ci-pipeline`; a **caller workflow** is the
project's file that calls it. The standard — which callers, which file names, which
content — is whatever `ci-pipeline` publishes at its latest major tag. Read it there on
every run.

## 1. Fetch the standard

```bash
git ls-remote --tags https://github.com/Scrapkit/ci-pipeline
```

Take the highest tag of the form `vN` (`v2`, not `v2.4.5`) and clone it into a new
temporary directory outside the project:

```bash
git clone --quiet --depth 1 --branch vN https://github.com/Scrapkit/ci-pipeline "$(mktemp -d)/ci-pipeline"
```

Read `examples/catalog.json`, and the section "Caller workflows and their catalog" of
its `README.md`, which defines every field.

If the network, the tag or the catalog is missing, stop: report what failed and leave
the project untouched. The standard comes from the clone alone, never from memory, from
`main` or from another project.

## 2. Match the project

- Evaluate `when` for **every** catalog entry against the project's files. Direct
  dependencies only, dev ones included.
- For each entry that holds, choose the inputs from `inputs` and `notes`. Pass
  `php-version` or `node-version` only when the project declares no version itself.
- An app (it has an `artisan` file) is tested on one PHP version, its server's. When
  `composer.json` has no `config.platform.php`, report the version CI will resolve and
  ask whether it is the server's; changing `composer.json` is the user's call.
- A package's matrix covers the versions it supports: compare `php` and `laravel` with
  its constraints and with the matrix it already runs.

## 3. Classify the existing workflows

Give **every** file already in `.github/workflows/` exactly one outcome:

| Found | Outcome |
| --- | --- |
| A caller identical to the standard, inputs aside | Keep |
| A caller that differs: version, file name, triggers, `paths`, extra inputs | Align: the standard file plus the project's own values for the entry's `inputs` |
| A hand-written job a matched entry covers | Replace with the caller |
| A hand-written job that covers more than its entry | Keep, and report what `ci-pipeline` would need |
| A job no entry covers (deploy, Dependabot auto-merge, …) | Keep |

An entry covers a test job when it runs the same suite on at least the same versions,
systems and services: a smaller matrix is not coverage. It covers a static check (style,
analysis, audit) when it runs the same tool, whatever PHP or Node version the job had
hard-coded. A job that fixes and commits code style is covered by the check of the same
tool: CI verifies, it does not write.

A file that mixes covered and uncovered jobs loses the covered ones only.

## 4. Propose the plan

Show one table — file, action (add, align, replace, keep, delete), reason — then:

- every local difference the alignment drops: triggers, `paths`, inputs, versions;
- for a major version jump, the breaking changes `ci-pipeline`'s `CHANGELOG.md` lists
  between the two;
- `expectedFor` tools the project lacks: report them, install nothing;
- check names that change. A branch protection rule or ruleset that requires an old name
  blocks every pull request until it is updated. List the required ones with
  `gh api repos/{owner}/{repo}/rules/branches/{branch}` when `gh` can read them, else say
  they were not checked.

Wait for the user's confirmation before writing.

## 5. Apply

Copy each example to its `target` as it is, comments included, and append only the chosen
inputs under `with:`. Delete the files the plan replaces.

Done when, for every matched entry, `diff` between the example in the clone and the
project's file shows nothing but the `with:` block, and no other file changed outside the
plan. Remove the clone.

Leave the changes in the working tree and summarise them. Create an issue, branch, commit
or pull request only when the user asks, following the project's conventions.
