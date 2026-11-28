# Self-hosted Inter

The stylesheet expects exactly one file at this path:

```
public/assets/fonts/inter-var.woff2
```

`src/bootstrap.php` (`font_face_css()`) only emits the `@font-face` rule when that
file exists, so the application renders with the system UI font stack until the
font is added. No 404 is produced in the meantime.

## Why the file is not committed by the agent

The font is a binary asset and must be obtained by the project owner so the
licence terms are accepted by the person distributing the coursework build.

## How to add it (two options)

1. **Variable font (recommended)** — download `InterVariable.woff2` from the
   Inter release page (rsms/inter, `docs/font-files/InterVariable.woff2`) or from
   Google Fonts ("Inter", variable axis `wght`), rename it to
   `inter-var.woff2`, and place it in this directory.
2. **Local build** — if Inter is installed on your machine, export a latin-subset
   variable woff2 from the installed font with any font tool and save it under the
   same name.

The single file covers every weight used by the design system
(400 regular / 500 medium / 600 semibold / 700 marketing display) because the
`@font-face` rule declares `font-weight: 100 900`.

## Licence

Inter is licensed under the **SIL Open Font License, Version 1.1** (OFL-1.1).
The licence permits embedding and redistribution with software, provided the
copyright notice and licence text travel with the font. When you add the file:

- keep the upstream `LICENSE.txt` next to it as `inter-LICENSE.txt`, and
- do not sell the font on its own.

OFL-1.1 full text: https://openfontlicense.org/open-font-license-official-text/

## Verifying it works

1. Load any page and open DevTools → Network; filter `Font`.
2. Expect exactly one request: `inter-var.woff2` → `200`, type `font/woff2`.
3. DevTools → Elements → Computed on `body`: `font-family` should resolve to
   `Inter` first, not the fallback.
4. Hard-reload once and confirm there is no layout shift after the swap
   (`font-display: swap` trades a brief fallback render for no blocking).