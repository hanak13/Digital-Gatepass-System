# Agent Instructions

Before making UI, UX, performance, motion, or compliance changes in this repository, read [00-ROUTER-INSTRUCTIONS.txt](agent-design-engineering-prompts/00-ROUTER-INSTRUCTIONS.txt) and load **only** the relevant module(s) from `agent-design-engineering-prompts/prompts/`.

## Project Context
- This is an existing PHP/MySQL/CSS/JS application (**Digital Gatepass System**).
- Existing styling lives in `theme.css`, `dark-overrides.css`, `responsive.css`, and `toast.css`—preserve existing brand colors and CSS variables (`01-ui-ux-17-rules.txt` Rule #4; skip `08-curated-color-palettes.txt`).
- Do not apply landing-page motion/WebGL rules (`03-landing-motion-8-rules.txt`) to internal admin/staff/security dashboards unless explicitly requested.
