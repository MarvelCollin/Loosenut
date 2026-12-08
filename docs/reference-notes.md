# Reference notes: shutabug.com (home page only)

Studied on 8 December 2026 in Brave through chrome-devtools, home page only, at 1463px wide and at 390px (phone emulation). No other pages were opened.

## What the page is

An online shop for an illustrator's art prints. The whole home page is one screen (document height equals the viewport, 740px): a 3D gallery you walk round. There is no long scroll on the home page; the wheel moves you through the gallery instead.

## Effects and interactions

| Effect | What it does | How it is made |
| --- | --- | --- |
| Walk-through gallery | A curved white gallery wall seen from inside, the prints hung on it under soft pools of light, a dark floor and ceiling. The camera travels along the curve. | three.js through react-three-fiber (`__r3f` and `WebGLRenderer` in the Next.js chunks, `GLTFLoader` present), one full-screen `<canvas>`. |
| Wheel and drag to walk | Mouse wheel or a drag moves you along the wall; `cursor: grab` / `grabbing` on the stage; `touch-action: none`. Arrow buttons (round, bottom right) step one print at a time. On the phone the hint changes to "Swipe to walk round, tap a painting to look closer". | Pointer and wheel listeners on the stage element over the canvas. |
| Live caption | "You are walking past" in small spaced caps, then the title of the print nearest the centre in a big condensed display face, changing as you move ("It's 2008 and you're watching MTV" became "The Beautiful Game" after a few wheel ticks). One link under it: "Enter the collection". | DOM text over the canvas, updated from the camera position. Title split for the change (a `splitText` helper is in the bundle). |
| Wall labels | Each print has a small museum label card beside it (artist, title, series), drawn in the 3D scene at an angle with the wall. | Text textures in the scene. |
| Gallery / List toggle | A pill switch top right. "List" swaps the 3D room for a plain list: series heading with count, then one row per print with a large picture, title and series. The choice is remembered (`localStorage 'shuta-view'`). If WebGL is missing the list is shown plain. | `data-view` and `data-list-style="motion|plain"` set on `<html>` by an inline script before paint. |
| List row reveal | In the list, each picture is revealed upward by a clip (`clip-path: inset(100% 0 0)` to `inset(0)`) while it scales from 1.14 to 1; the rule under each row draws in with `scaleX(0)` to `1`; text fades up after a 160ms delay. Each row has its own `--reveal-delay`. | CSS transitions switched by a `data-shown` attribute (IntersectionObserver). Custom ease `cubic-bezier(.22,1,.36,1)`. |
| Boot reveal | On the first visit of the session the header, the toggle, the caption and the labels start hidden and slide in (translateY .5rem) once the room is ready. Skipped when `prefers-reduced-motion: reduce`, when the list view is chosen, or on later visits (`sessionStorage 'shutabug:home-reveal'`). | `html[data-booting]` set by an inline script before paint; CSS hides the chrome while it is set. |
| Film grain | A fine noise over the whole stage at 12% opacity. | An SVG `feTurbulence` data URI as a background, `mix-blend-mode` from a token, `pointer-events: none`. |
| Cursor trail | A trail layer follows the pointer above the page. | A fixed full-screen element with `mix-blend-mode: difference`. |
| Newsletter postcard | "Postcards from Lagos" arrives bottom left as a card that unfolds like a folded postcard (`rotateX(-180deg)` to `0` in two halves with a shade passing over the fold), its text writing in after. Closing or posting folds it away ("posted" keyframes drop it and fade it). | CSS keyframes `unfold`, `fold`, `shade`, `write`, `posted`, `setAside`, with custom lift and fall easings. |
| Clip rises | Elsewhere pictures rise into place with `clip-path: inset(100% 0 0)` plus `translateY(64px)`; a film opens from `inset(10% 16% round 18px)` to full bleed. | CSS keyframes. |
| Hover and focus | Links draw an underline from the left (`::after` with `scaleX` on `transform-origin: 0`); buttons fade; round icon buttons invert. | CSS transitions, durations .16s / .32s / .64s as tokens. |
| Reduced motion | Every block has a `prefers-reduced-motion` rule: drawers and the postcard just fade in 0.2s, reveals are dropped, the boot reveal is skipped. | Media queries per component. |

## Type, colour, rhythm

- Black ground (`#000`), white ink, a warm grey (`#8a8a83`) for secondary text. The colour comes entirely from the illustrations.
- Two faces: a quirky condensed display (Kon-Tiki Aloha JF, Typekit) in capitals for titles, and a soft text serif (Kalice) for everything else, including navigation. Small spaced capitals for chrome labels.
- The 3D room is the whole hero: no headline block, no button row. The page title is the artist's name in an `h1`; the only call to action is a text link under the caption.
- Light header bar with a blurred veil; a single 1px rule under it.

## Stack found

Next.js (Turbopack chunks), React, three.js through react-three-fiber, GSAP present in three chunks, a split-text helper, PostHog analytics, Typekit fonts. No Lenis, Locomotive, Barba, Lottie or Swiper.

## What site 2 takes from it, and what it changes

Kept as a kind of effect, rebuilt for a bike repair shop:

1. Walk-through wall becomes **the hook wall**: the workshop wall where bikes and old posters hang. A curved wall of panels (each service with its photograph and its repair ticket, and 1890s bicycle posters between them) that you walk past by scrolling, dragging or the arrow buttons. Built with CSS 3D transforms driven by GSAP and ScrollTrigger, not WebGL: much lighter, and every panel is a normal Elementor container a client can edit.
2. "You are walking past" becomes **"On the stand"**: the big condensed title under the wall names the job you are passing and its price, and changes as you move.
3. Gallery / List becomes **Wall / List**, remembered in `localStorage`; reduced motion and no-script get the list.
4. List row clip reveal, rule draw-in and delayed text are reused for the price list and service rows.
5. Boot reveal: the header and caption arrive once the wall has hung its panels, once per session.
6. Grain stays, as workshop grit.
7. The cursor trail becomes a tyre track that follows a fine pointer and fades, `mix-blend-mode: difference`.
8. The newsletter postcard becomes **the repair tag**: the quote form arrives as a paper tag that unfolds on its fold.

Not taken: the name, logo, illustrations, text, the three.js room and its exact layout, the Typekit faces (site 2 uses free Google faces, self-hosted), the newsletter.
