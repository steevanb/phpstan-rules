---
name: release
description: How to release a new version of steevanb/phpstan-rules from A to Z — choose the version, write changelog.md, open the release pull request, review it, wait for the CI, merge it, then create the tag and the GitHub release. Use only when the user asks to release or to publish a version, with or without its number.
---

# Release

Releases what is on `origin/master`. Asking for a release is the agreement for every step below, the merge of the
release pull request and the tag included: go to the end without asking. Stop and report at the first step that
fails, never work around it. A published tag is never moved nor deleted: a mistake is fixed by the next version.

Only the release pull request is merged here. The other open ones are left alone: when one of them seems meant for
this version, say so and ask before starting.

## 1. Look at what is released

```bash
git status --porcelain
git fetch --tags origin
git tag --sort=-version:refname | head -1
git log --reverse --format='%h %s%n%b' <last>..origin/master
gh pr list
```

Stop when the working tree is not clean, or when there is no commit since the last tag.

## 2. Choose the version

The number given by the user wins. Otherwise, tags are `X.Y.Z`, without a `v`, and the biggest change decides:

| Change since the last tag | `0.Y.Z` | From `1.0.0` |
| --- | --- | --- |
| Break: removed or renamed rule, identifier or parameter, higher minimum version of PHP or PHPStan | `Y + 1` | `X + 1` |
| New rule, or a rule reporting more: the rules are enabled by default, so an upgrade can show new errors | `Y + 1` | `Y + 1` |
| Fix, false positive removed | `Z + 1` | `Z + 1` |

A change of the tests, the CI or the tooling only does not reach the users: say so and ask whether to release it.

## 3. Write the changelog

```bash
git switch -c release-<version> origin/master
```

In `changelog.md`, `### master` stays at the top, empty, and the version comes right below it, with what was under
`### master` and what the commits of step 1 add:

```markdown
### master

### [<version>](../../compare/<last>...<version>) - YYYY-MM-DD

- [BC Break] Remove rule `FooRule`.
- Add rule `BarRule`: what it reports.
- Fix `BazRule`: what changes for the user.
```

One line per change a user of the library sees, with the names in backquotes, the breaks first. Read the diff when a
commit message does not say enough. What only concerns the tests, the CI or the tooling is left out.

## 4. Open the pull request

```bash
bin/ci/validate.py
git add changelog.md
git commit -m "Release <version>"
git push -u origin release-<version>
gh pr create --base master --title "Release <version>" --body "<the lines of the changelog>"
```

## 5. Review it

Read `gh pr diff <number>` again: only `changelog.md` changes, the version, the two versions of the link and the date
are right, and each line matches a commit of step 1. Fix it with `git commit --amend` and
`git push --force-with-lease`. This review is the approval: GitHub refuses `gh pr review --approve` on a pull request
opened by the same account, so do not run it.

## 6. Wait for the CI, then merge

The checks take a few seconds to appear after the push: until then, `gh pr checks` fails with `no checks reported`,
which is not a failure of the CI.

```bash
until gh pr checks <number> 2>&1 | grep -q validate; do sleep 5; done
gh pr checks <number> --watch --fail-fast
gh pr merge <number> --rebase --delete-branch --match-head-commit "$(git rev-parse release-<version>)"
```

Merge only when every check is green. The repository only allows *Rebase and merge*. When `master` moved in the
meantime, go back to step 1: the changelog has to list what was added.

## 7. Wait for the CI of master

The merge writes a new commit on `master`, which has its own CI run. It is the commit to tag.

```bash
git switch master && git pull --ff-only
git log -1 --format='%H %s'
until gh run list --commit "$(git rev-parse HEAD)" --json databaseId --jq '.[0].databaseId' | grep -q .; do sleep 5; done
gh run watch --exit-status "$(gh run list --commit "$(git rev-parse HEAD)" --json databaseId --jq '.[0].databaseId')"
```

The subject must be `Release <version>`, otherwise stop. When the run fails, do not tag.

## 8. Create the tag

The GitHub release creates the tag on the remote. Its notes are the lines of the version in `changelog.md`:

```bash
gh release create <version> --target "$(git rev-parse HEAD)" --title <version> --notes "<the lines of the changelog>"
git fetch --tags origin
git rev-parse <version> HEAD
```

The two hashes must be the same.

## 9. Check Packagist

Packagist reads the tag by itself, within a few minutes:

```bash
curl -s https://repo.packagist.org/p2/steevanb/phpstan-rules.json | grep -o '"version":"[^"]*"' | head -1
```

When the version is still missing after five minutes, report it: the release itself is done.

Report the version, the links of the pull request and of the GitHub release, and what Packagist answers.
