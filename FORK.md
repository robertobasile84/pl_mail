# This fork

`roby` is upstream's release tag plus the commits below, one per item, and it is what runs on my
server. It is rebased onto each upstream release; a commit upstream has taken drops out then.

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

Base: `v0.5.1`. The 0.5.0 history is on branch `backup/roby-0.5.0`, the 0.4.5 one on
`backup/roby-0.4.5`. Dropped at this rebase, merged upstream in 0.5.1: #967 (#888, #889), #969
(#968), #1003 (#1002).

| Commit subject | Kind | Upstream | Status |
|---|---|---|---|
| Open the next conversation after the open one leaves the list | feature | [#709](https://github.com/karatektus/pl_mail/issues/709), [#856](https://github.com/karatektus/pl_mail/issues/856) | accepted, milestone v0.5.2; PR [#966](https://github.com/karatektus/pl_mail/pull/966) open, same commits |
| Let a key of its own archive and move on, so e can stay a plain archive | feature | [#856](https://github.com/karatektus/pl_mail/issues/856) | as above |
| Let a reply send and archive its conversation | feature | [#1012](https://github.com/karatektus/pl_mail/issues/1012) | proposed, waiting for `accepted`; branch `feat/send-and-archive`, no PR yet; no migration |
| Fork: CI on `roby` and this ledger | fork-only | never | kept |

## CI

`e2e.yml` and `docker.yml` also run on a push to `roby`: the full suite, and an image at
`ghcr.io/robertobasile84/pl_mail:sha-<commit>` (and the moving `:roby`). Deploy the `sha-` tag of
a commit whose suite is green; the two workflows run side by side, so a published image is not
proof of a green suite.
