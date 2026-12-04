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

Base: `v0.4.5`.

| Commit subject | Kind | Upstream | Status |
|---|---|---|---|
| Keep whole words in mail table columns on a phone (#747) (#750) | backport | [#747](https://github.com/karatektus/pl_mail/issues/747) / [#750](https://github.com/karatektus/pl_mail/pull/750) | upstream's own commit, in `milestone/v0.5.0` |
| Show attachments sent as inline without a Content-ID (#754) | bug | [#753](https://github.com/karatektus/pl_mail/issues/753) / [#754](https://github.com/karatektus/pl_mail/pull/754) | merged into `milestone/v0.5.0` |
| Show why a send could not be built instead of failing silently (#840) | bug | [#841](https://github.com/karatektus/pl_mail/issues/841) / [#840](https://github.com/karatektus/pl_mail/pull/840) | merged into `milestone/v0.5.0` |
| Count only last copies towards a mass disappearance | bug | [#845](https://github.com/karatektus/pl_mail/issues/845) / [#846](https://github.com/karatektus/pl_mail/pull/846) | PR closed, replaced upstream by [#876](https://github.com/karatektus/pl_mail/pull/876), merged into `milestone/v0.5.0`: drop this commit there |
| Open the next conversation after the open one leaves the list | feature | [#709](https://github.com/karatektus/pl_mail/issues/709), [#856](https://github.com/karatektus/pl_mail/issues/856) | accepted for v0.5.0, PR [#880](https://github.com/karatektus/pl_mail/pull/880) open |
| Let a key of its own archive and move on, so e can stay a plain archive | feature | [#856](https://github.com/karatektus/pl_mail/issues/856) | accepted for v0.5.0, PR [#880](https://github.com/karatektus/pl_mail/pull/880) open |
| Proxy a picture's source sets like an image's src | bug | [#860](https://github.com/karatektus/pl_mail/issues/860) / [#859](https://github.com/karatektus/pl_mail/pull/859) | merged into `milestone/v0.5.0` |
| Show a mail on the page colour it sets for itself | bug | [#861](https://github.com/karatektus/pl_mail/issues/861) / [#858](https://github.com/karatektus/pl_mail/pull/858) | merged into `milestone/v0.5.0` |
| Keep a mail's stylesheet when it declares the XHTML namespace | bug | [#865](https://github.com/karatektus/pl_mail/issues/865) / [#866](https://github.com/karatektus/pl_mail/pull/866) | merged into `milestone/v0.5.0` (this copy has no `ja` strings: 0.4.5 has no Japanese catalogue) |
| Keep an encoded slash in a proxied image's address | bug | [#863](https://github.com/karatektus/pl_mail/issues/863) / [#864](https://github.com/karatektus/pl_mail/pull/864) | merged into `milestone/v0.5.0` |
| Unlink a Gmail label deleted in Gmail | bug | [#867](https://github.com/karatektus/pl_mail/issues/867) / [#868](https://github.com/karatektus/pl_mail/pull/868) | merged into `milestone/v0.5.0` (no `RemoteLabelLinker` before 0.5.0, so this copy leaves it out) |
| Leave no gap where an image could not be loaded | bug | [#888](https://github.com/karatektus/pl_mail/issues/888) / [#890](https://github.com/karatektus/pl_mail/pull/890) | PR open, against `milestone/v0.5.0` |
| Make the message frame as tall as its content, also when that shrinks | bug | [#889](https://github.com/karatektus/pl_mail/issues/889) / [#890](https://github.com/karatektus/pl_mail/pull/890) | PR open, against `milestone/v0.5.0` |
| Keep a mail's narrow-screen rules off the desktop layout | bug | [#928](https://github.com/karatektus/pl_mail/issues/928) / [#929](https://github.com/karatektus/pl_mail/pull/929) | merged into `milestone/v0.5.0` (this copy has no `ja` strings: 0.4.5 has no Japanese catalogue) |
| Say which view the lists show when the list's switch flips it | feature | not offered yet | fork-only for now; branch `feat/view-switch-toast` off `milestone/v0.5.0` keeps the upstream copy (this copy has no `ja` strings) |
| Fork: CI on `roby` and this ledger | fork-only | never | kept |

## CI

`e2e.yml` and `docker.yml` also run on a push to `roby`: the full suite, and an image at
`ghcr.io/robertobasile84/pl_mail:sha-<commit>` (and the moving `:roby`). Deploy the `sha-` tag of
a commit whose suite is green; the two workflows run side by side, so a published image is not
proof of a green suite.
