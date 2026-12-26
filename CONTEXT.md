# engineering-kit

The Scrapkit engineering standards, and the ways they reach the repositories that follow
them.

## Language

**Consumer project**:
A Scrapkit repository that follows the kit's standards, be it a Laravel app or a package.
_Avoid_: client, caller repo, downstream

**Reusable workflow**:
A GitHub Actions workflow published by `Scrapkit/ci-pipeline` for consumer projects to
call. The kit never holds one.
_Avoid_: worker, shared workflow, CI template

**Caller workflow**:
A workflow file a consumer project owns, whose only job is to call a reusable workflow
with the project's triggers and inputs.
_Avoid_: worker, CI worker, wrapper, stub
