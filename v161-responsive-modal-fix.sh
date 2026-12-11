#!/usr/bin/env bash
# v161 responsive + modal fix: append-only patch (no existing rule is altered).
# Run from the project root:  bash v161-responsive-modal-fix.sh
# Revert with: git checkout -- public/css/v160
set -euo pipefail

CSS=public/css/v160
for f in app community library home; do
  [ -f "$CSS/$f.css" ] || { echo "Missing $CSS/$f.css, run from project root"; exit 1; }
done

# ════════════════════════════════════════════════════════════
# app.css  (global: cta modal, scroll, end-of-page padding)
# ════════════════════════════════════════════════════════════
cat >> "$CSS/app.css" <<'EOF'

/* ─── v1.6.1 MODAL + SCROLL FIX ─── */
body {
    overflow-x: clip;
}

main {
    padding-bottom: env(safe-area-inset-bottom);
}

body.modal-open {
    overflow: hidden;
}

.cta-modal {
    align-items: flex-start;
    height: 100vh;
    height: 100dvh;
    overflow-y: auto;
    overscroll-behavior: contain;
    -webkit-overflow-scrolling: touch;
    padding: 16px 16px calc(32px + env(safe-area-inset-bottom));

    & .cta-modal__panel {
        margin: auto;
    }
}

@media (max-width: 540px) {
    .cta-modal {
        padding: 12px 12px calc(40px + env(safe-area-inset-bottom));
    }
}

@media (max-width: 420px) {
    .cta-modal {
        padding: 10px 10px calc(40px + env(safe-area-inset-bottom));
    }
}
EOF

# ════════════════════════════════════════════════════════════
# community.css  (register modal, archive modal, rows, past strip)
# ════════════════════════════════════════════════════════════
cat >> "$CSS/community.css" <<'EOF'

/* ─── v1.6.1 MODAL + RESPONSIVE FIX ─── */
.in.in--community {

    /* ─── MODALS: SAFE CENTERING + SCROLL ─── */
    & .in__modal,
    & .in__archive-modal {
        align-items: flex-start;
        height: 100vh;
        height: 100dvh;
        overflow-y: auto;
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

    /* ─── MODAL BAR ALWAYS REACHABLE (BACK / CLOSE) ─── */
    & .in__modal .in__modal-bar {
        position: sticky;
        top: -24px;
        z-index: 5;
        padding: 12px 8px;
        background: rgba(10, 3, 5, 0.92);
    }

    /* ─── 1200px ─── */
    @media (max-width: 1200px) {
        & .in__hero {
            padding: 28px 40px 64px;
        }

        & .in__programs .in__programs-title {
            font-size: 60px;
        }

        & .in__past .in__past-title {
            font-size: 48px;
        }

        & .in__modal .in__modal-info,
        & .in__modal .in__modal-form {
            padding: 36px;
        }
    }

    /* ─── 1024px ─── */
    @media (max-width: 1024px) {
        & .in__hero {
            padding: 24px 28px 56px;
        }

        & .in__modal .in__modal-info,
        & .in__modal .in__modal-form {
            grid-column: 1 / -1;
        }

        & .in__modal .in__modal-info {
            padding: 28px;
            gap: 24px;
            border-right: none;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        & .in__modal .in__modal-form {
            padding: 32px 28px;
        }

        & .in__modal .in__modal-info .in__modal-title,
        & .in__modal .in__modal-form .in__modal-heading {
            font-size: 34px;
        }

        & .in__past .in__past-strip,
        & .in__past .in__past-strip.is-expanded {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        & .in__programs .in__rows .in__row .in__row-main .in__row-title {
            font-size: 30px;
        }
    }

    /* ─── 820px ─── */
    @media (max-width: 820px) {
        & .in__programs,
        & .in__past {
            padding-left: 18px;
            padding-right: 18px;
        }

        & .in__programs .in__programs-title {
            font-size: 48px;
        }

        & .in__past .in__past-title {
            font-size: 40px;
        }

        & .in__programs .in__tabs .in__tab {
            padding: 14px 20px;
            font-size: 13px;
        }

        & .in__archive-card {
            grid-template-columns: 220px 1fr;
        }
    }

    /* ─── 720px ─── */
    @media (max-width: 720px) {
        & .in__hero {
            padding: 20px 18px 48px;
        }

        & .in__programs {
            padding-top: 56px;
            padding-bottom: 56px;
            gap: 32px;
        }

        & .in__past {
            padding-bottom: 56px;
        }

        & .in__past .in__past-head {
            flex-direction: column;
            align-items: flex-start;
        }

        & .in__past .in__past-strip,
        & .in__past .in__past-strip.is-expanded {
            grid-template-columns: 1fr;
        }

        & .in__programs .in__rows .in__row {
            grid-template-columns: 1fr;
            gap: 10px;
        }

        & .in__programs .in__rows .in__row .in__row-date,
        & .in__programs .in__rows .in__row .in__row-main,
        & .in__programs .in__rows .in__row .in__row-side {
            grid-column: 1 / -1;
            justify-content: flex-start;
        }

        & .in__programs .in__rows .in__row .in__row-main .in__row-title {
            font-size: 28px;
        }

        & .in__programs .in__invite {
            padding: 36px 20px;
        }

        & .in__programs .in__invite h3 {
            font-size: 30px;
        }

        & .in__archive-card {
            grid-template-columns: 1fr;
        }

        & .in__archive-media {
            min-height: 220px;
        }

        & .in__archive-close {
            top: 8px;
            right: 8px;
        }

        & .in__modal .in__modal-form .in__form .in__form-foot {
            flex-direction: column;
            align-items: stretch;
        }

        & .in__modal .in__modal-form .in__form .in__form-foot .in__submit {
            width: 100%;
            justify-content: center;
        }
    }

    /* ─── 540px ─── */
    @media (max-width: 540px) {
        & .in__programs .in__programs-title {
            font-size: 38px;
        }

        & .in__past .in__past-title {
            font-size: 32px;
        }

        & .in__modal .in__modal-info,
        & .in__modal .in__modal-form {
            padding: 22px 18px;
        }

        & .in__modal .in__modal-info .in__modal-title,
        & .in__modal .in__modal-form .in__modal-heading {
            font-size: 28px;
        }

        & .in__modal .in__modal-info .in__countdown .in__countdown-grid {
            font-size: 32px;
        }

        & .in__programs .in__rows .in__row .in__row-main .in__row-title {
            font-size: 24px;
        }
    }

    /* ─── 480px ─── */
    @media (max-width: 480px) {
        & .in__modal {
            border-radius: 0;
        }

        & .in__modal .in__modal-card,
        & .in__archive-card {
            border-radius: 16px;
        }

        & .in__past .in__past-card-media {
            flex-basis: 64px;
            width: 64px;
            height: 86px;
        }
    }

    /* ─── 420px ─── */
    @media (max-width: 420px) {
        & .in__modal,
        & .in__archive-modal {
            padding: 12px 10px calc(40px + env(safe-area-inset-bottom));
        }

        & .in__programs,
        & .in__past {
            padding-left: 14px;
            padding-right: 14px;
        }

        & .in__modal .in__modal-info .in__countdown .in__countdown-grid {
            font-size: 26px;
            gap: 4px;
        }

        & .in__past .in__past-card-title {
            font-size: 18px;
        }
    }

    /* ─── 350px ─── */
    @media (max-width: 350px) {
        & .in__programs .in__programs-title {
            font-size: 30px;
        }

        & .in__past .in__past-title {
            font-size: 26px;
        }

        & .in__modal .in__modal-info,
        & .in__modal .in__modal-form {
            padding: 18px 14px;
        }

        & .in__modal .in__modal-info .in__modal-title,
        & .in__modal .in__modal-form .in__modal-heading {
            font-size: 24px;
        }
    }

    /* ─── 300px ─── */
    @media (max-width: 300px) {
        & .in__modal .in__modal-info .in__countdown .in__countdown-grid {
            font-size: 22px;
        }

        & .in__programs .in__tabs .in__tab {
            padding: 12px 12px;
            font-size: 12px;
        }
    }

    /* ─── 250px ─── */
    @media (max-width: 250px) {
        & .in__programs .in__programs-title {
            font-size: 24px;
        }

        & .in__modal .in__modal-info,
        & .in__modal .in__modal-form {
            padding: 14px 10px;
        }
    }
}
EOF

# ════════════════════════════════════════════════════════════
# library.css  (book modal: cover relative, scrollable, back button)
# SELECTORS ARE BEST-GUESS: library.css was not in the upload.
# Rename .library / .book-modal__* to match your real classes.
# ════════════════════════════════════════════════════════════
cat >> "$CSS/library.css" <<'EOF'

/* ─── v1.6.1 BOOK MODAL FIX ─── */
.library {

    /* ─── OVERLAY: SAFE CENTERING + SCROLL ─── */
    & .book-modal {
        align-items: flex-start;
        height: 100vh;
        height: 100dvh;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        padding: 24px 16px calc(48px + env(safe-area-inset-bottom));

        &.is-open {
            align-items: flex-start;
        }

        & .book-modal__panel {
            display: flex;
            flex-direction: column;
            margin: auto;
            max-height: none;
        }

        /* ─── COVER: IN FLOW, NO FLOAT ANIMATION ─── */
        & .book-modal__cover {
            position: relative;
            inset: auto;
            top: auto;
            left: auto;
            transform: none;
            animation: none;
            width: 100%;
            max-width: 240px;
            margin: 0 auto 20px;

            & img {
                width: 100%;
                height: auto;
            }
        }

        /* ─── BACK BUTTON ALWAYS REACHABLE ─── */
        & .book-modal__bar,
        & .book-modal__back {
            position: sticky;
            top: -24px;
            z-index: 5;
        }
    }

    /* ─── 1024px ─── */
    @media (min-width: 1025px) {
        & .book-modal .book-modal__panel {
            flex-direction: row;
            gap: 32px;
        }

        & .book-modal .book-modal__cover {
            flex: 0 0 260px;
            margin: 0;
        }
    }

    /* ─── 540px ─── */
    @media (max-width: 540px) {
        & .book-modal .book-modal__cover {
            max-width: 190px;
        }
    }

    /* ─── 420px ─── */
    @media (max-width: 420px) {
        & .book-modal {
            padding: 12px 10px calc(40px + env(safe-area-inset-bottom));
        }

        & .book-modal .book-modal__cover {
            max-width: 160px;
        }
    }

    /* ─── 350px ─── */
    @media (max-width: 350px) {
        & .book-modal .book-modal__cover {
            max-width: 130px;
        }
    }
}
EOF

# ════════════════════════════════════════════════════════════
# home.css  (closing quote follows the last word)
# SELECTOR IS BEST-GUESS: home.css was not in the upload.
# ════════════════════════════════════════════════════════════
cat >> "$CSS/home.css" <<'EOF'

/* ─── v1.6.1 CLOSING QUOTE FIX ─── */
.home {

    /* ─── QUOTE MARK INLINE AFTER LAST WORD ─── */
    & .home__quote p::after,
    & .home__quote-close {
        position: static;
        display: inline;
        margin-left: 0.1em;
        line-height: 0;
    }
}
EOF

echo "Done. Review with: git diff --stat public/css/v160"
