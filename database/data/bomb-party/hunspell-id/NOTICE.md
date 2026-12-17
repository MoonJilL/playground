# hunspell-id Data Pack Notice

This directory contains an unmodified copy of the Indonesian Hunspell
dictionary and affix files, plus license and provenance notices. The files are
stored inside `database/`, which is blocked from direct web access by
`database/.htaccess`.

## Source

- Upstream project: <https://github.com/shuLhan/hunspell-id>
- Upstream description: Indonesian dictionary for Hunspell (M. Shulhan)
- Canonical project page (recorded by upstream): <https://kilabit.info/project/hunspell-id/>
- Retrieved commit: `5939c33c8c7b2df9691d9173ca84c8a987902e1f`
- Commit date: 2026-04-09T14:06:01Z
- Retrieval date: 2026-12-15
- Raw files:
  - `https://raw.githubusercontent.com/shuLhan/hunspell-id/5939c33c8c7b2df9691d9173ca84c8a987902e1f/id_ID.dic`
  - `https://raw.githubusercontent.com/shuLhan/hunspell-id/5939c33c8c7b2df9691d9173ca84c8a987902e1f/id_ID.aff`
  - `https://raw.githubusercontent.com/shuLhan/hunspell-id/5939c33c8c7b2df9691d9173ca84c8a987902e1f/.reuse/dep5`
  - `https://raw.githubusercontent.com/shuLhan/hunspell-id/5939c33c8c7b2df9691d9173ca84c8a987902e1f/debian/copyright`

## File integrity

SHA-256 checksums of the unmodified files:

| File | Bytes | SHA-256 |
|---|---:|---|
| `id_ID.dic` | 453706 | `42cf27a0ba5966eaf72846419200a0318ef4db42066947bd840b140604b3385c` |
| `id_ID.aff` | 15274 | `c625d5b237a489c452cf1f9c666600103e8093667dff89e7030a24217995dc79` |
| `COPYING` | 7652 | `97628afebc60f026f5c2b25d7491c46a5c4ee61f693e7cfa07fbd2c03605979b` |
| `id_ID.dep5` | 1198 | `6b1b5a679475db58d1e8ca324bbd4b513893de712d6624c15a4b0af2a9b80930` |
| `debian-copyright.txt` | 2684 | `cbb150b3d521f12dee54605a53922d1d52c737cf6fbb569e8a202789b21c062c` |

`COPYING` is the GNU Lesser General Public License version 3 text taken from
LibreOffice `dictionaries/id/LICENSE-dict`. `id_ID.dep5` and
`debian-copyright.txt` are unmodified provenance snapshots from the upstream
repository.

## Declared license

- `id_ID.aff` begins with:
  - `SPDX-FileCopyrightText: 2022 hunspell-id Authors`
  - `SPDX-License-Identifier: LGPL-3.0-only`
- Upstream `.reuse/dep5` declares `id_ID.dic` as `LGPL-3.0-only`.
- LibreOffice and Debian distribute the dictionary under LGPL-3.0.
- `id_ID.dic` has no license header of its own; its license is established by
  the upstream repository metadata, the LibreOffice packaging, and the Debian
  copyright file included here.

The `.aff` comments also record earlier GPL releases:

- Version 1 released under GPL on 30 January 2004 by Benitius Brevoort.
- Version 2 released under GPL on 30 June 2014 by Benitius Brevoort.

The SPDX metadata in the current upstream revision declares
`LGPL-3.0-only`. This project relies on that declaration and the distributor
metadata, not on a legal opinion.

## Copyright holders recorded by Debian

- Copyright (C) 2004 Kurniadi, Volker Muller, Arno Brevoort
- Copyright (C) 2009 Ammar Shadiq
- Copyright (C) 2014 Viko Adi Rahmawan, Benetius Brevoort
- Copyright (C) 2015-2017 ShuLhan
- Copyright: hunspell-id Authors (current upstream metadata)

## KBBI provenance

The Debian copyright file states that the dictionary is based on an Indonesian
wordlist created by Kurniadi, Volker Muller, and Arno Brevoort for Myspell and
is covered by their original LGPL license. It also states that the affix file
is new while the `.dic` file was updated against *Kamus Besar Bahasa Indonesia*
(KBBI), 3rd edition.

The upstream repository does not include an explicit KBBI redistribution
license. Only bare single-word headwords from the dictionary are used in this
project. No definitions, example sentences, or KBBI prose are copied. This
provenance ambiguity is disclosed here and was accepted conditionally for the
Bomb Party data pack; see `docs/BOMB_PARTY_ARCHITECTURE.md` section 11.3.

The Debian copyright file also includes the historical BSD-style myspell /
Geoff Kuenning redistribution clauses. Those clauses are reproduced in
`debian-copyright.txt`.

## Modifications in this project

`id_ID.dic` and `id_ID.aff` are stored unmodified. The derived dictionary seed
is produced by `tools/build-bomb-party-lexicon.php`; it is a modified version
of the `.dic` data and is distributed under `LGPL-3.0-only` with the same
notices. See `CHANGES.md` for the transformation list.

The derived `bp_dictionary` and `bp_prompts` rows are data, separate from the
application code. The application code does not copy or embed dictionary
content.

## Required attribution

If Bomb Party is enabled, the public credits must include:

> Kamus: hunspell-id (LGPL-3.0)

If these license conditions are not accepted, remove this data pack and
re-seed from another source without changing the Bomb Party engine or schema.
