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
`backup/roby-0.4.5`. v0.5.1 took #967, #969 and #1003, so those commits dropped out.

| Commit subject | Kind | Upstream | Status |
|---|---|---|---|
| Open the next conversation after the open one leaves the list | feature | [#709](https://github.com/karatektus/pl_mail/issues/709), [#856](https://github.com/karatektus/pl_mail/issues/856) | PR [#966](https://github.com/karatektus/pl_mail/pull/966) merged into milestone/v0.6.0, rewritten on its settings catalogue, so it cannot be cherry-picked here; drop both commits at the v0.6.0 rebase. Same setting key `reading.auto_advance`, same values: the choice carries over |
| Let a key of its own archive and move on, so e can stay a plain archive | feature | [#856](https://github.com/karatektus/pl_mail/issues/856) | as above; v0.6.0 has it as the keymap action `archive_next`, unbound by default, so bind it again after the upgrade (`reading.auto_advance_key` is then unused) |
| Fork: CI on `roby` and this ledger | fork-only | never | kept |
| Let a reply send and archive its conversation | feature | [#1012](https://github.com/karatektus/pl_mail/issues/1012) | accepted, milestone v0.5.2; PR [#1157](https://github.com/karatektus/pl_mail/pull/1157) open against milestone/v0.6.0 and up to date with it; the PR has moved on to v0.6.0's settings catalogue and keymap, so at the v0.6.0 rebase take the PR's version, not these three commits; same setting key; no migration |
| Let Ctrl+Shift+Enter send the other way | feature | [#1012](https://github.com/karatektus/pl_mail/issues/1012) | as above |
| Call the chevron's plain send Send, not Send without archiving | feature | [#1012](https://github.com/karatektus/pl_mail/issues/1012) | as above |
| Let a sender's mail stay as it was sent on a dark reading pane | feature | [#1181](https://github.com/karatektus/pl_mail/issues/1181) | accepted; PR [#1187](https://github.com/karatektus/pl_mail/pull/1187) open against milestone/v0.6.0 and up to date with it. Carries the PR's own migration `Version20261217120000` (`trusted_image_sender` → `sender_exception` + `purpose`), the one exception to the no-migration rule: if upstream merges it changed, run its `down()` on live before the rebase, then take upstream's |
| Keep Show images and Show as sent for the message they were pressed on | feature | [#1188](https://github.com/karatektus/pl_mail/issues/1188) | proposed (enhancement, needs-triage); PR [#1189](https://github.com/karatektus/pl_mail/pull/1189) open against milestone/v0.6.0 and up to date with it, on top of #1187. Carries its own migration `Version20261217180000` (`message.images_shown`, `message.shown_as_sent`): same exception and exit as #1181, its `down()` on live before a rebase if upstream takes it changed or refuses it |
| Show the desktop layout of mail built for the phone first | bug | [#1191](https://github.com/karatektus/pl_mail/issues/1191) | PR [#1192](https://github.com/karatektus/pl_mail/pull/1192) open against milestone/v0.6.0 (branch `fix/desktop-media-query`). Backfill `safe-html-wide-screen-media`; no migration. The next commit adds its Korean strings, which v0.6.0 has no catalogue for |
| Put the quoted-text pill on a line of its own, and fill it | bug | [#1193](https://github.com/karatektus/pl_mail/issues/1193) | PR [#1194](https://github.com/karatektus/pl_mail/pull/1194) open against milestone/v0.6.0 (branch `fix/quote-pill-own-line`). No migration, no backfill (render time). The fragment is `changelog.d/quote-pill-own-line.md` here, `1193-` on the branch |
| Make web addresses written out in a mail clickable | feature | [#620](https://github.com/karatektus/pl_mail/issues/620) | not offered yet (issue is needs-triage, by someone else). HTML and plain-text mail, http(s) and www only. No migration, no backfill (render time) |
| Make lists, fonts, sizes, colours and emoji with the browser's own commands, so undo works (two commits) | bug | [#1215](https://github.com/karatektus/pl_mail/issues/1215) | PR [#1217](https://github.com/karatektus/pl_mail/pull/1217) open against milestone/v0.6.0, branch `fix/compose-list-undo` off milestone/v0.6.0. Related: [#1055](https://github.com/karatektus/pl_mail/issues/1055) reports the same oddities. No migration, no backfill |
| Keep Show as sent under the header while the mail scrolls | bug (UI) | [#1219](https://github.com/karatektus/pl_mail/issues/1219) | PR [#1220](https://github.com/karatektus/pl_mail/pull/1220) open against milestone/v0.6.0 (branch `fix/as-sent-row-pinned`, button only: the "Always show" options come with #1187). No migration, no backfill |
| Redraw a designed mail in the theme's colours on a dark sheet | feature | [#1232](https://github.com/karatektus/pl_mail/issues/1232) | PR [#1233](https://github.com/karatektus/pl_mail/pull/1233) open against milestone/v0.6.0 (branch `feat/dark-colour-remap`; two commits here). Replaces the invert filter, which stays as the fallback. No setting, no migration, no backfill (render time) |
| Let archiving mark mail as read | feature | [#1242](https://github.com/karatektus/pl_mail/issues/1242), PR [#1243](https://github.com/karatektus/pl_mail/pull/1243) | Off by default, setting key `reading.archive_marks_read`. The v0.6.0 version is on branch `feat/archive-marks-read` (adds the settings catalogue and `Preferences/get`, leaves out Send & archive until #1157 is in); at the v0.6.0 rebase take that one. No migration, no backfill |
| Copy a login code by clicking its card | feature | [#1248](https://github.com/karatektus/pl_mail/issues/1248) | PR [#1249](https://github.com/karatektus/pl_mail/pull/1249) open against milestone/v0.6.0 (branch `feat/copy-login-code`). Related: [#356](https://github.com/karatektus/pl_mail/issues/356) plans a Copy button for the strip above the mail list. No setting, no migration, no backfill |

## CI

`e2e.yml` and `docker.yml` also run on a push to `roby`: the full suite, and an image at
`ghcr.io/robertobasile84/pl_mail:sha-<commit>` (and the moving `:roby`). Deploy the `sha-` tag of
a commit whose suite is green; the two workflows run side by side, so a published image is not
proof of a green suite.
