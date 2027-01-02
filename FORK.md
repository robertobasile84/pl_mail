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

Base: `v0.6.0`.

| Commit subject | Kind | Upstream | Status |
|---|---|---|---|
| Fork: CI on `roby` and this ledger | fork-only | never | kept |
| Keep list counts in the database instead of counting on every view (#1308) | backport, migration `20261226120000` | v0.6.1 | drops at v0.6.1 |
| Ask conversation lists and tab counts by label ids (#1298) | backport | v0.6.1 | drops at v0.6.1 |
| Let two writers of one conversation take turns (#1314) | backport, migration `20261227120000` | v0.6.1 | drops at v0.6.1 |
| Fold the sender lists in settings, and remember how each was left | feature | #1317, PR #1318 merged | drops at v0.6.1 |
| Blur the main pane only over a picture | bug | not proposed yet | on `roby` |
| Draw a picture in the size its sender declared | bug | #1362, PR #1365 merged | drops at v0.6.1 |
| Forget the copy a move left behind when the mail turns up elsewhere | bug | #1366, PR #1367 merged | drops at v0.6.1 |
| Count what another client changed before it moved the mail | bug | #1391, merged as upstream's PR #1400 | drops at v0.6.1 |
| Keep a message's pictures off the reader's session | bug | #1370, PR #1371 merged | drops at v0.6.1 |
| Sender discs off leaves a square checkbox, like the toolbar's | feature | #1368, PR #1373 merged, rebuilt on upstream's Dense rows | drops at v0.6.1 |
| A Quote button sets the writer's chosen lines off with a bar | feature | #1385, PR #1386 merged | drops at v0.6.1 |
| Indented text is the writer's own, not the message being answered | bug | #1383, PR #1384 merged | drops at v0.6.1 |
| Pasted white text and default sizes take the composer's own | bug | not proposed yet, waits for the live test; branch `fix/pasted-white-text` | on `roby` |
| Pasted white text is judged by how it is painted | bug | goes with the one above | on `roby` |
| Labels and files under a hovered row let the click through | backport, one line of #1294 | v0.6.1 | drops at v0.6.1 |
| A click on a row's date opens the row | bug | #1392, PR #1395 merged | drops at v0.6.1 |
| A draft being sent says so, and a window does not outlive it | bug | #1393, PR #1396 merged | drops at v0.6.1 |
| What upstream changed in our merged pull requests | backport, from #1318 and #1386 | v0.6.1 | drops at v0.6.1 |
| A save that finds its message sent says so | backport, from #1396 | v0.6.1 | drops at v0.6.1 |

The two backported migrations are upstream's own files, unchanged. Going back to an image without them
means running their `down` first (newest first) or restoring the backup taken before the deploy.

v0.6.0 took everything else: #966, #1157, #1189 (with #1187), #1192, #1194, #1217, #1220, #1233,
#1243, #1249 and #1261.

## CI

`e2e.yml` and `docker.yml` also run on a push to `roby`: the full suite, and an image at
`ghcr.io/robertobasile84/pl_mail:sha-<commit>` (and the moving `:roby`). Deploy the `sha-` tag of
a commit whose suite is green; the two workflows run side by side, so a published image is not
proof of a green suite.
