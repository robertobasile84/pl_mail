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
| Let a reply send and archive its conversation | feature | [#1012](https://github.com/karatektus/pl_mail/issues/1012) | merged into milestone/v0.6.0 on 2026-12-23 (PR [#1157](https://github.com/karatektus/pl_mail/pull/1157)), partly reworked there; drop these three commits at the v0.6.0 rebase. Same setting key; no migration |
| Let Ctrl+Shift+Enter send the other way | feature | [#1012](https://github.com/karatektus/pl_mail/issues/1012) | as above |
| Call the chevron's plain send Send, not Send without archiving | feature | [#1012](https://github.com/karatektus/pl_mail/issues/1012) | as above |
| Let a sender's mail stay as it was sent on a dark reading pane | feature | [#1181](https://github.com/karatektus/pl_mail/issues/1181) | merged into milestone/v0.6.0 on 2026-12-23 with #1189, which contained it (PR [#1187](https://github.com/karatektus/pl_mail/pull/1187) closed for that reason). Drop at the rebase. Migration `Version20261217120000` went in unchanged: nothing to do on live |
| Keep Show images and Show as sent for the message they were pressed on | feature | [#1188](https://github.com/karatektus/pl_mail/issues/1188) | merged into milestone/v0.6.0 on 2026-12-23 (PR [#1189](https://github.com/karatektus/pl_mail/pull/1189)), changed: choices are per person, in the table `message_display_choice`. Drop at the rebase. Our `Version20261217180000` is gone upstream: see "Moving to v0.6.0" |
| Show the desktop layout of mail built for the phone first | bug | [#1191](https://github.com/karatektus/pl_mail/issues/1191) | merged into milestone/v0.6.0 on 2026-12-23 (PR [#1192](https://github.com/karatektus/pl_mail/pull/1192)), rules checked again at render. Drop at the rebase, the Korean strings too |
| Put the quoted-text pill on a line of its own, and fill it | bug | [#1193](https://github.com/karatektus/pl_mail/issues/1193) | merged into milestone/v0.6.0 on 2026-12-23 (PR [#1194](https://github.com/karatektus/pl_mail/pull/1194)). Drop at the rebase |
| Make web addresses written out in a mail clickable | feature | [#620](https://github.com/karatektus/pl_mail/issues/620) | PR [#1261](https://github.com/karatektus/pl_mail/pull/1261) open against milestone/v0.6.0 (branch `feat/620-bare-address-links`); if still open at the rebase, take the branch's version. No migration, no backfill (render time) |
| Make lists, fonts, sizes, colours and emoji with the browser's own commands, so undo works (two commits) | bug | [#1215](https://github.com/karatektus/pl_mail/issues/1215) | merged into milestone/v0.6.0 on 2026-12-23 (PR [#1217](https://github.com/karatektus/pl_mail/pull/1217)). Drop both at the rebase |
| Keep Show as sent under the header while the mail scrolls | bug (UI) | [#1219](https://github.com/karatektus/pl_mail/issues/1219) | merged into milestone/v0.6.0 on 2026-12-23 (PR [#1220](https://github.com/karatektus/pl_mail/pull/1220)), as a link beside the date instead of a pinned row. Drop at the rebase |
| Redraw a designed mail in the theme's colours on a dark sheet | feature | [#1232](https://github.com/karatektus/pl_mail/issues/1232) | merged into milestone/v0.6.0 on 2026-12-23 (PR [#1233](https://github.com/karatektus/pl_mail/pull/1233)). Drop both at the rebase |
| Let archiving mark mail as read | feature | [#1242](https://github.com/karatektus/pl_mail/issues/1242), PR [#1243](https://github.com/karatektus/pl_mail/pull/1243) | merged into milestone/v0.6.0 on 2026-12-23 (PR [#1243](https://github.com/karatektus/pl_mail/pull/1243)); covers Send & archive and JMAP too. Same setting key. Drop at the rebase |
| Copy a login code by clicking its card | feature | [#1248](https://github.com/karatektus/pl_mail/issues/1248) | PR [#1249](https://github.com/karatektus/pl_mail/pull/1249) open against milestone/v0.6.0 (branch `feat/copy-login-code`, rebased 2026-12-23); if still open at the rebase, take the branch's version. No setting, no migration, no backfill |

## Moving to v0.6.0

What stays on `roby`: the CI commit, #1249 and #1261, the last two only while upstream has not
merged them. Both change `docs/features/mail.md`, so the second one picked needs the German page's
`translated-from` hash recomputed (`sha1sum docs/features/mail.md`).

- Live has run `Version20261217180000`, which upstream replaced with `Version20261224120000`. After
  the upgrade, drop `message.images_shown` and `message.shown_as_sent` and that version's row; copy
  the choices kept there into `message_display_choice` first, if they are wanted.
- Bind `archive_next` again: `reading.auto_advance_key` is not read any more.
- The base brings about 27 migrations, so going back means restoring the backup, not only the tag.

## CI

`e2e.yml` and `docker.yml` also run on a push to `roby`: the full suite, and an image at
`ghcr.io/robertobasile84/pl_mail:sha-<commit>` (and the moving `:roby`). Deploy the `sha-` tag of
a commit whose suite is green; the two workflows run side by side, so a published image is not
proof of a green suite.
