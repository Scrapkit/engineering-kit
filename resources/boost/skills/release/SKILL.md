---
name: release
description: Release this repository — settle the version, date the changelog, tag, check the GitHub Release, and move the major tag where there is one
disable-model-invocation: true
---

Release this repository. Requested version: $ARGUMENTS (empty: propose one).

The rules are in `references/package-guidelines.md`: read it first. This skill is the
procedure. Publishing and moving a major tag are two separate decisions: ask for each at
its gate, even when the user asked for "a release".

Below, `X.Y.Z` is the version and `vX` its major. Stop and report at the first check
that fails; never work around it.

## When to use this skill

Only when explicitly asked to release a repository that publishes `vX.Y.Z` tags.

## 1. Learn how this repository is released

```bash
git fetch origin
git ls-remote --tags origin
git log origin/main --first-parent --oneline -20
```

Read `CHANGELOG.md` and the workflows in `.github/workflows/` that run on a tag. Settle:

- **Last release**: the highest `vX.Y.Z` tag on the remote. No such tag is a first
  release: say so, and confirm the version with the user.
- **Changelog heading**: `## [X.Y.Z] - date` or `## vX.Y.Z - date`. Keep the one in use.
- **Manifests**: every file that states the version and that the last release changed
  (`git show --stat` on its preparation commit), and every one the release workflow
  compares with the tag.
- **Major tag**: whether the remote has moving tags of the form `vN`. Most repositories
  have none, and then steps 6 and 7 do not apply.
- **State**: take the newest changelog section that has a version, skipping an empty
  `Unreleased` above it. If that version has no tag and the manifests match it, the
  release is already prepared: check it as in steps 2 and 3, then go to step 5.

## 2. Check that main can be released

```bash
git status --porcelain                # must print nothing
git switch main && git pull --ff-only
git log origin/main..main --oneline   # must print nothing
gh pr list                            # tell the user about any open PR
gh run list --branch main -L 20 --json workflowName,headSha,status,conclusion,url
```

The latest run of each CI workflow on main must be green. A workflow limited by `paths`
may have last run on an earlier commit: that run counts only if none of its paths
changed since (`git diff --stat <headSha> HEAD -- <paths>`).

## 3. Settle the version

Compare the unreleased changelog section with what was merged:

```bash
git log <last tag>..HEAD --first-parent --oneline
```

- No unreleased section, or an empty one: there is nothing to release. Stop, and list the
  merged changes without an entry. Internal changes need none; if one affects consumers,
  its entry is missing and has to be written first.
- Derive the version from what consumers see, by the guidelines. If the requested one
  disagrees, say why.
- For a MAJOR, check that every break has its migration steps inline and that what was
  removed had been deprecated. Report what is missing.

Show the version, the reason and the changelog section, and wait for the user's
confirmation.

## 4. Prepare the release

Date the changelog section (today) and set the version in the manifests. Keep an empty
`Unreleased` heading above it only if the repository does. Nothing else goes in this
change.

Deliver it the way the last releases were: normally an issue, a branch and a pull
request, by the project's conventions. Commit straight to main only if the last releases
did, and only after the user confirms it.

With a pull request, stop here: the user merges it. Say that running this skill again
after the merge continues from the tag.

## 5. Gate: publish

The tag goes on the commit of `origin/main` that holds the dated section. Show that
commit, what the tag starts (GitHub Release, npm, …) and the changelog section. Ask
whether to publish `vX.Y.Z`, and wait for the answer.

```bash
git fetch origin
git ls-remote --tags origin vX.Y.Z      # must print nothing
git log -1 --oneline origin/main
git show origin/main:CHANGELOG.md       # the section is there, dated
git tag -a vX.Y.Z -m "vX.Y.Z" origin/main
git push origin refs/tags/vX.Y.Z
```

Then follow the run the tag started; it takes a few seconds to show up:

```bash
gh run list --branch vX.Y.Z --json databaseId,workflowName,status
gh run watch <databaseId> --exit-status
gh release view vX.Y.Z --json url,isDraft,isPrerelease
```

If a run fails, report it and leave the tag where it is: a published tag is never moved
or deleted to retry. If no workflow opens the GitHub Release, offer to create it with the
changelog section as its notes.

## 6. Gate: move the major tag

Only for a repository with moving major tags, and never for a prerelease. Consumer
projects pin `@vX`, so moving it changes what all of them run at once.

```bash
git ls-remote --tags origin 'vX' 'vX^{}'
```

Read it from the remote: `git fetch` does not update a tag that already exists locally.
The commit is on the `^{}` line, or on the only line when there is no `^{}`. Call it
`<previous>`. No output means a new major, whose tag is created and has no `<previous>`.

Show the release link, the move from `<previous>` to `vX.Y.Z`, and the rollback command.
Ask whether to move `vX`, and wait for the answer. If it is no, the release is complete
and `vX` stays.

## 7. Move it

```bash
git tag -fa vX -m "vX (major moving tag)" 'vX.Y.Z^{commit}'
git push --force origin refs/tags/vX
git ls-remote --tags origin 'vX^{}' 'vX.Y.Z^{}'   # both on the same commit
```

Force the push of this one tag only. Never delete it to recreate it: in between, `@vX`
resolves to nothing and every consumer's CI fails.

Rollback, only when the user asks:

```bash
git tag -fa vX -m "vX (major moving tag)" <previous>
git push --force origin refs/tags/vX
```

## 8. Report

The release link, where `vX` is now and its rollback command with the real commit, and
what consumers have to do, if anything.
