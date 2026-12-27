# This fork

`roby` is upstream's release tag plus the commits below, one per item. It is rebased onto each
upstream release, and a commit upstream has taken drops out then. While it carries no app change, my
server runs upstream's own image; when it carries one, the server runs the image built here.

Rules:

- **A bug** is fixed on a branch off upstream's current milestone branch and proposed there, then
  cherry-picked here so it runs at once.
- **A fix upstream already has but has not released** is backported as upstream's own commit
  (`git cherry-pick -x`), below ours, so it drops out unchanged at the next release.
- **A feature** lands here first. It is offered upstream when it would be useful to others; if
  upstream declines it, it stays here as **kept**.
- **No database migration in a fork-only commit.** Settings go in the user settings bag. A
  migration upstream does not have is the one thing that can fork the data, not just the code.
- **Rebase at upstream release tags, not on every commit to `main`.** `git rerere` is on, and
  `git range-diff` shows what a rebase changed.

## Ledger

Base: `v0.6.0`. Older histories are on `backup/roby-0.5.1`, `backup/roby-0.5.0` and
`backup/roby-0.4.5`.

| Commit subject | Kind | Upstream | Status |
|---|---|---|---|
| Fork: CI on `roby` and this ledger | fork-only | never | kept |
| Fold the sender lists in settings, and remember how each was left | feature | not proposed yet | on `roby` |
| Blur the main pane only over a picture | bug | not proposed yet | on `roby` |
| Let 1Password skip the Reading settings page | trial | not proposed yet | dropped if Safari still scrolls in jerks |

v0.6.0 took everything else: #966, #1157, #1189 (with #1187), #1192, #1194, #1217, #1220, #1233,
#1243, #1249 and #1261.

## CI

`e2e.yml` and `docker.yml` also run on a push to `roby`: the full suite, and an image at
`ghcr.io/robertobasile84/pl_mail:sha-<commit>` (and the moving `:roby`). Deploy the `sha-` tag of
a commit whose suite is green; the two workflows run side by side, so a published image is not
proof of a green suite.
