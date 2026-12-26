# CI callers are read from ci-pipeline, not shipped in the kit

The `add-ci-workflows` skill adds and aligns the caller workflows of consumer projects.
It holds only the procedure: the callers, their file names and the rule for which project
needs which are read from `Scrapkit/ci-pipeline` at its latest major tag, on every run.
Neither the Composer package nor the plugin ships them, so a new or changed workflow
reaches projects with a `ci-pipeline` release alone.

## Considered Options

- **Models bundled in the skill**, like the other skills' `references/`. Works offline and
  is pinned by the plugin version, but it is a second copy that drifts from the workflows
  it calls, and every new workflow would need a kit release too.
- **Copies written by `engineering-kit:install` / `engineering-kit:update`.** They only
  compare bytes: they can't tell a project's own input from an outdated file, or decide
  whether a hand-written workflow is covered. They also miss projects without Composer.

## Consequences

- The skill needs access to GitHub. Without it, it stops and writes nothing.
- Two runs can give different results if `ci-pipeline` moved its major tag in between.
- The catalog's format (`examples/catalog.json`) is a contract between the repositories:
  a change that breaks its readers needs a new major of `ci-pipeline`.
