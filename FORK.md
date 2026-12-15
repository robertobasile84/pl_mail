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

Base: `v0.5.0`. The 0.4.5 history is on branch `backup/roby-0.4.5`.

| Commit subject | Kind | Upstream | Status |
|---|---|---|---|
| Open the next conversation after the open one leaves the list | feature | [#709](https://github.com/karatektus/pl_mail/issues/709), [#856](https://github.com/karatektus/pl_mail/issues/856) | accepted, milestone v0.5.1; PR [#966](https://github.com/karatektus/pl_mail/pull/966) open (replaces #880) |
| Let a key of its own archive and move on, so e can stay a plain archive | feature | [#856](https://github.com/karatektus/pl_mail/issues/856) | as above |
| Leave no gap where an image could not be loaded | bug | [#888](https://github.com/karatektus/pl_mail/issues/888) | milestone v0.5.1; PR [#967](https://github.com/karatektus/pl_mail/pull/967) open (replaces #890) |
| Make the message frame as tall as its content, also when that shrinks | bug | [#889](https://github.com/karatektus/pl_mail/issues/889) | as above |
| Say which view the lists show when the list's switch flips it | bug | [#968](https://github.com/karatektus/pl_mail/issues/968) | milestone v0.5.1; PR [#969](https://github.com/karatektus/pl_mail/pull/969) open |
| Fork: CI on `roby` and this ledger | fork-only | never | kept |
| fix(compose): a reply keeps the recipient's name from the message | bug | [#1002](https://github.com/karatektus/pl_mail/issues/1002) | PR [#1003](https://github.com/karatektus/pl_mail/pull/1003) open; PR commit adds a browser spec and renames the fragment, runtime code identical |
| Let a reply send and archive its conversation | feature | [#1012](https://github.com/karatektus/pl_mail/issues/1012) | accepted, milestone v0.5.2; branch `feat/send-and-archive` rebased on milestone/v0.5.1, no PR yet (no milestone/v0.5.2 branch); no migration |
| Let Ctrl+Shift+Enter send the other way | feature | [#1012](https://github.com/karatektus/pl_mail/issues/1012) | asked for on #1012; second commit on `feat/send-and-archive` |
| Call the chevron's plain send Send, not Send without archiving | feature | [#1012](https://github.com/karatektus/pl_mail/issues/1012) | third commit on `feat/send-and-archive` |

## CI

`e2e.yml` and `docker.yml` also run on a push to `roby`: the full suite, and an image at
`ghcr.io/robertobasile84/pl_mail:sha-<commit>` (and the moving `:roby`). Deploy the `sha-` tag of
a commit whose suite is green; the two workflows run side by side, so a published image is not
proof of a green suite.
