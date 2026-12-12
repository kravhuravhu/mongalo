#!/usr/bin/env python3
"""
v1.6.2 fix: banner, closing quote, book modals, modal scroll, overlap.

Run from the project root:   python3 v162-fix.py
Revert with:                 git checkout -- public/css/v160

What it does (css only, no Blade / JS changes):
  1. Removes the old appended "v1.6.1" / "v1.6.2" blocks (they sit at end of file).
  2. Appends one clean block to each of app.css, community.css, library.css, home.css.
"""
import re
import sys
from pathlib import Path

CSS = Path('public/css/v160')
MARK = re.compile(r'/\* ─── v1\.6\.[12][^\n]*─── \*/')

BLOCKS = {}

# ════════════════════════════════════════════════════════════
# app.css : banner image (width only, natural height)
# ════════════════════════════════════════════════════════════
BLOCKS['app.css'] = r'''
/* ─── v1.6.2 BANNER IMAGE ─── */
img.banner_img {
    width: 100%;
    height: auto;
    max-width: 100%;
    align-self: flex-start;
}
'''

# ════════════════════════════════════════════════════════════
# community.css : modals (safe centering, scroll, sticky bar)
# ════════════════════════════════════════════════════════════
BLOCKS['community.css'] = r'''
/* ─── v1.6.2 COMMUNITY MODALS ─── */
.in.in--community {

    /* ─── MODALS: SAFE CENTERING + SCROLL ─── */
    & .in__modal,
    & .in__archive-modal {
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        padding: 24px 16px calc(48px + env(safe-area-inset-bottom));

        &.is-open {
            align-items: flex-start;
        }

        & .in__modal-wrap,
        & .in__archive-wrap {
            margin: auto;
        }
    }

    /* ─── BACK / CLOSE BAR ALWAYS VISIBLE ─── */
    & .in__modal .in__modal-bar {
        position: sticky;
        top: 0;
        z-index: 5;
        padding: 10px 8px;
        background: rgba(10, 3, 5, 0.92);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
    }

    /* ─── 540px ─── */
    @media (max-width: 540px) {
        & .in__modal .in__modal-info {
            padding: 22px 18px;
        }

        & .in__modal .in__modal-info .in__countdown .in__countdown-grid {
            flex-wrap: wrap;
        }
    }

    /* ─── 420px ─── */
    @media (max-width: 420px) {
        & .in__modal,
        & .in__archive-modal {
            padding: 12px 10px calc(40px + env(safe-area-inset-bottom));
        }
    }
}
'''

# ════════════════════════════════════════════════════════════
# library.css : book / resource / cart modals + books grid
# ════════════════════════════════════════════════════════════
BLOCKS['library.css'] = r'''
/* ─── v1.6.2 LIBRARY MODALS + BOOKS ─── */
.library {

    /* ─── RESOURCE COVER: RELATIVE, IN FLOW ─── */
    & .library__modal .library__modal-cover .library__modal-cover-img {
        position: relative;
        inset: auto;
        display: block;
        width: 100%;
        max-width: 280px;
        height: auto;
        max-height: 60vh;
        margin: 0 auto;
        object-fit: contain;
        border-radius: 4px;
        box-shadow: 0 18px 36px -12px rgba(0, 0, 0, 0.6);
    }

    & .library__modal .library__modal-cover .library__modal-cover-img[hidden] {
        display: none;
    }

    & .library__modal .library__modal-cover.has-cover-img {
        justify-content: center;
        align-items: center;
        min-height: 0;
        padding: 32px 24px;
    }

    & .library__modal .library__modal-cover.has-cover-img .library__modal-cover-label,
    & .library__modal .library__modal-cover.has-cover-img .library__modal-cover-title,
    & .library__modal .library__modal-cover.has-cover-img .library__modal-cover-icon {
        display: none;
    }

    /* ─── 1024px ─── */
    @media (max-width: 1024px) {
        & .library__page {
            padding-bottom: calc(48px + env(safe-area-inset-bottom));
        }

        & .library__footer {
            margin-top: 40px;
        }

        /* ─── MODAL OVERLAY SCROLLS ─── */
        & .library__modal.is-open {
            flex-direction: column;
            align-items: stretch;
            justify-content: flex-start;
            overflow-y: auto;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
            padding: 0 12px calc(56px + env(safe-area-inset-bottom));
        }

        /* ─── CLOSE BUTTON STICKS AT THE TOP ─── */
        & .library__modal .library__modal-close {
            position: sticky;
            top: 12px;
            right: auto;
            align-self: flex-end;
            flex: 0 0 auto;
            z-index: 60;
            margin: 12px 0 10px;
            background: rgba(15, 26, 48, 0.92);
        }

        /* ─── PANEL GROWS WITH CONTENT (NO SQUEEZED ROWS) ─── */
        & .library__modal .library__modal-panel,
        & .library__modal .library__modal-panel--cart {
            grid-template-columns: 1fr;
            grid-template-rows: none;
            grid-auto-rows: auto;
            flex-shrink: 0;
            max-height: none;
            overflow: visible;
            margin: 0 auto;
        }

        & .library__modal .library__modal-stage {
            padding: 24px 24px 8px;
        }

        & .library__modal .library__modal-body,
        & .library__cart-items-pane {
            overflow: visible;
            padding: 28px 20px 32px;
        }

        & .library__modal .library__modal-cover {
            min-height: 0;
        }

        /* ─── NO FLOATING / BOUNCING BOOKS ─── */
        & .library__book3d {
            animation: none;
            transform: rotateY(-12deg);
        }

        & .library__res:hover {
            transform: none;
        }

        /* ─── BOOK TILES NEVER OVERLAP ─── */
        & .library__bento > *,
        & .library__bento-side > *,
        & .library__bento-more > * {
            min-width: 0;
        }

        & .library__tile .library__tile-title {
            overflow-wrap: anywhere;
        }

        & .library__tile.library__tile--feature {
            min-height: 0;
        }

        & .library__tile.library__tile--feature .library__book3d-wrap {
            padding: 24px 0;
        }

        & .library__res .library__res-foot .library__res-actions {
            flex-wrap: wrap;
            gap: 8px 12px;
        }
    }

    /* ─── 540px ─── */
    @media (max-width: 540px) {
        & .library__modal .library__modal-body,
        & .library__cart-items-pane {
            padding: 24px 16px 28px;
        }

        & .library__tile.library__tile--compact {
            padding: 18px;
            gap: 16px;
        }
    }

    /* ─── 420px ─── */
    @media (max-width: 420px) {
        & .library__modal.is-open {
            padding: 0 8px calc(48px + env(safe-area-inset-bottom));
        }

        & .library__tile.library__tile--compact {
            flex-direction: column;
            align-items: flex-start;
        }

        & .library__tile.library__tile--compact .library__compact-info {
            width: 100%;
        }
    }

    /* ─── 250px ─── */
    @media (max-width: 250px) {
        & .library__modal .library__modal-body,
        & .library__cart-items-pane {
            padding: 16px 12px 24px;
        }
    }

    /* ─── REDUCED MOTION ─── */
    @media (prefers-reduced-motion: reduce) {
        & .library__book3d {
            animation: none;
        }
    }
}
'''

# ════════════════════════════════════════════════════════════
# home.css : closing quote inline + cards grow with content
# ════════════════════════════════════════════════════════════
BLOCKS['home.css'] = r'''
/* ─── v1.6.2 HOME ─── */
.home {

    /* ─── CLOSING QUOTE: INLINE AFTER THE LAST WORD ─── */
    & .home__vision .home__vision-quote-wrap .home__vision-mark.home__vision-mark--close {
        display: none;
    }

    & .home__vision .home__vision-quote-wrap .home__vision-quote::after {
        content: '\f10e';
        display: inline-block;
        margin-left: 0.3em;
        font-family: 'Font Awesome 7 Free', 'Font Awesome 6 Free';
        font-weight: 900;
        font-style: normal;
        font-size: 0.85em;
        line-height: 1;
        vertical-align: 0.2em;
        color: rgba(226, 166, 59, 0.4);
        opacity: 0;
        animation: homeFadeIn 1s ease 3s forwards;
    }

    & .home__footer {
        padding-bottom: calc(32px + env(safe-area-inset-bottom));
    }

    /* ─── 1200px ─── */
    @media (max-width: 1200px) {
        & .home__card,
        & .home__card.home__card--community {
            height: auto;
            min-height: 390px;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }

        & .home__card .home__card-body {
            position: relative;
        }
    }

    /* ─── 1024px ─── */
    @media (max-width: 1024px) {
        & .home__card,
        & .home__card.home__card--community {
            min-height: 340px;
        }

        & .home__card.home__card--community {
            min-height: 300px;
        }
    }

    /* ─── 720px ─── */
    @media (max-width: 720px) {
        & .home__card,
        & .home__card.home__card--community {
            min-height: 360px;
        }
    }

    /* ─── 540px ─── */
    @media (max-width: 540px) {
        & .home__card,
        & .home__card.home__card--community {
            min-height: 330px;
        }
    }

    /* ─── 420px ─── */
    @media (max-width: 420px) {
        & .home__card,
        & .home__card.home__card--community {
            min-height: 300px;
        }
    }

    /* ─── 300px ─── */
    @media (max-width: 300px) {
        & .home__card,
        & .home__card.home__card--community {
            min-height: 270px;
        }
    }

    /* ─── 250px ─── */
    @media (max-width: 250px) {
        & .home__card,
        & .home__card.home__card--community {
            min-height: 250px;
        }
    }
}
'''


def main():
    for name in BLOCKS:
        if not (CSS / name).exists():
            sys.exit('Missing %s, run this from the project root.' % (CSS / name))

    for name, block in BLOCKS.items():
        path = CSS / name
        text = path.read_text(encoding='utf-8')

        removed = 0
        match = MARK.search(text)
        if match:
            removed = len(text) - match.start()
            text = text[:match.start()].rstrip() + '\n'

        text = text + '\n' + block.strip('\n') + '\n'
        path.write_text(text, encoding='utf-8')

        opens, closes = text.count('{'), text.count('}')
        status = 'OK' if opens == closes else 'BRACES DO NOT MATCH (%d vs %d)' % (opens, closes)
        print('%-14s removed %5d old chars, appended clean block  [%s]' % (name, removed, status))

    print('\nDone. Review with: git diff --stat public/css/v160')


if __name__ == '__main__':
    main()
