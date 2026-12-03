GOAL:    A WordPress developer installs Abilities Relay the same day they watch this
OUTPUT:  HyperFrames, 1920×1080, 30 fps
TIME:    32 s × 30 fps = 960 frames; no music (effects only; music TBD per sound.md §3)
LOOK:    ground: #F6F7F7 (WP admin body bg); ink: #1D2327 (WP admin dark);
         accent: #2271B3 (WP blue), used only on ability-call highlights, confirm CTA, end card;
         success: #00A32A (WP green); border: #C3C4C7;
         display face: Inter 700 48 px −1% tracking;
         body face: Inter 400 24 px 0 tracking; label: Inter 500 18 px 0;
         medium: product UI on clean #F6F7F7 ground + white panels;
         shadow: 0 4px 20px rgba(0,0,0,0.12) on modals/cards only;
         0% grain, 0% vignette

OBJECTS: WP admin chrome: left sidebar #1D2327 240px, top bar #1D2327 46px, body #F6F7F7;
         AI chat bubble: white card 480px wide, 1px #C3C4C7 border, 12px radius, shadow;
         answer row: #00A32A checkmark 20px + Inter 500 20px text;
         diagram node: 180×60px rounded-8 #2271B3 fill white Inter 600 18px text;
         arrow: 2px #C3C4C7 → animate to #2271B3;
         confirm modal: white 480×300px, 12px radius, shadow, #2271B3 button 100% wide;
         WP editor post: white panel, Inter 700 32px title + body text;
         toggle: WP-style 36×20px, blue when on;
         ability row: white 100% wide 56px tall, 1px #C3C4C7 bottom, label + badge

MOTION:  enter: power4.out 0.4s; body-text word blur-in: 0.13s blur(6px)→0, 0.067s stagger;
         diagram stagger: 0.15s node, 0.12s arrow; springs not used (product UI);
         confirm card: scale(0.95)→1 + opacity 0→1 0.3s power4.out on child;
         holds: 0.5s + 0.3s/word; last title line ≥2s;
         exits: power3.in 0.2s, 40–50% shorter than entrances;
         blur-swap between scenes: last 0.25s blur(8px)+opacity→0, first 0.25s blur(8px)→0+opacity→1

SHOTS:
  s1 0–3s:   WP admin dashboard ground. Chat bubble slides in from right (x:80→0, 0.4s power4.out).
             "What is the site title?" types word-by-word (blur, 0.5s total). Green checkmark + 
             "Twenty Twenty-Four" pops in (scale 0.95→1, 0.25s). Hold 0.8s. Blur-swap to s2.
  s2 3–8s:   White ground (#FFFFFF). "How it works" title blurs in per-word (0.2s). 4 diagram nodes
             slide in left-to-right (translateY 24→0, 0.4s power4.out, 0.15s stagger). Arrows draw
             between them (width 0→120px, 0.3s power2.out, 0.12s stagger after node). Hold 1.5s.
             Blur-swap to s3.
  s3 8–15s:  WP admin chrome. Settings panel slides in from bottom (y:40→0, 0.5s power4.out).
             "Abilities Relay" heading blurs in. Toggle animates ON (0.3s, turns #2271B3). Three
             ability rows slide in with stagger (y:20→0, 0.3s, 0.1s stagger). Hold 2s. Blur-swap to s4.
  s4 15–24s: WP admin chrome + chat. Chat bubble present. Write request appears: "Create a post
             about summer sale" (blur word-by-word, 0.5s). Confirm card blooms (child: scale 0.95→1,
             0.3s power4.out). Hold 1s. Cursor-click ripple on Confirm button (scale 1→1.08→1, 0.3s).
             Confirm card exits (child: opacity→0 + y:−16, 0.2s power3.in). WP editor slides up
             from bottom (y:60→0, 0.5s power4.out). Title "Summer Sale" visible. Hold 1.5s.
             Blur-swap to s5.
  s5 24–32s: White ground. "Abilities Relay." title blurs in word-by-word, dead still on land.
             Sub-line "Install. Enable. Done." blurs in 0.3s after. Hold 2s.
             AR monogram (#2271B3 circle 80px) drops in (y:−40→0, 0.4s power4.out). "abilities-relay.dev"
             types in letter by letter (0.05s stagger). Hold 2s.

BANNED:  dark void, glow, particles, gradients, purple/blue mesh, cream-serif-mono look, 
         everything fading/sliding-up at once, three cards in a row, docked logo in corner,
         breathing/floating loops on titles or UI, titles that drift after landing, bounce on UI

QA:      s1@2s: chat bubble visible, answer row showing with checkmark;
         s2@5.5s: all 4 nodes and arrows visible;
         s3@12s: toggle ON (blue), three ability rows showing;
         s4@19.5s: confirm modal fully visible and legible;
         s4@22.5s: post editor visible with "Summer Sale";
         s5@28s: title dead still, subline visible
