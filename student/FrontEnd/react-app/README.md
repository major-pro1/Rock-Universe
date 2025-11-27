React App (Vite) — Rock Universe

This is an initial React scaffold to start migrating forum pages (signup/profile) to React.

Quick start (Windows PowerShell):

cd "c:\Users\Chikonde P Lusuko\Desktop\Rock universe'\student\FrontEnd\react-app"
npm install
npm run dev

Open the URL shown by Vite (usually http://localhost:5173)

What this includes:
- `Signup` component that writes to `localStorage` keys `rockUser` and `rockUsers` so the legacy pages stay in sync.
- `Profile` component that reads `rockUser` and offers a link back to the main app profile (`index.html?openProfile=1`).
- Responsive CSS and hover animations.

Next steps you can ask me to do:
- Convert more forum pages to React components and add proper client-side routing.
- Integrate login/signup with backend `BackEnd/api/*` endpoints instead of saving to `localStorage`.
- Add unit tests, TypeScript, or Tailwind/Bundled Vision UI React integration.
