ROCK-UNIVERSE Frontend additions

What I added:
- `FrontEnd/forums/` — independent frontend prototype pages for each requested feature (virtual classroom, course planner, AI assistant in library, tutoring marketplace, career, campus life, marketplace, mentorship, groups, admin panel).

How to test locally:
1. Open `FrontEnd/index.html` in a browser (double-click or serve via a simple static server).
2. From the home page you'll see new buttons (created in the next step) linking to the `forums/` pages.

Notes & next steps (backend/integration):
- These are frontend prototypes that store data in localStorage. To make them production-ready you should implement server-side endpoints (PHP in `BackEnd/`) for authentication, data persistence, payments, mobile-money splitting, and real-time features.
- Payment flows are simulated and only show the split; do not rely on them for real transactions.
- I added an `admin_panel.html` for configuring the school's account for ad splits; the marketplace page uses this value when present.

If you want, I can now wire the homepage to these new forum pages and add draggable/floating behavior and a group creation modal on the main page.