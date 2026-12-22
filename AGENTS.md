# SkillPath conventions

- Follow the approved Phase 3 brief and PROGRESS.md. Read PROJECT_REQUIREMENTS.md if supplied. Publish complete modules in subphase order and keep partially authored units out of the learner roadmap.
- Use Laravel 13, PHP 8.5 for development, Livewire 4, Blade, Flux, Tailwind 4, Alpine provided by Livewire, Chart.js and SQLite. Keep Composer and npm lockfiles in sync.
- Follow existing PSR-4 structure, Laravel Pint, typed methods and Larastan relationship generics. Use named routes, Eloquent relationships, thin controllers and small reusable Blade components.
- Keep learning routes under the current team prefix with authentication, verification and membership checks. Preserve Fortify, settings, teams, invitations and passkeys. Never accept a learner ID, score or answer key from the client.
- Scope progress and attempts to the signed-in user. Keep paths independent. Use stable curriculum slugs and ordered lessons. Never seed a default login. Keep validation, grading and dataset paths on the server.
- Write lessons with an objective, runnable example, expected result and exercise. Disable raw HTML and unsafe URL schemes in Markdown. Never execute learner code on the server.
- Use the shared responsive layout and Flux appearance preference. Provide labels, keyboard controls, readable contrast in both themes and text equivalents for chart data. Check small screens and Livewire navigation.
- Use additive migrations and repeatable seeders. Never reset or truncate working data, rotate an existing key, or commit .env, SQLite files, verification URLs, logs or credentials.
- Keep database timestamps in UTC and group learning dates in Asia/Manila. Cap study credits on the server. Keep reward events unique per learner, preserve original attempt snapshots, and exclude individual retries from full quiz averages and XP.
- Use Pest feature tests with in-memory SQLite. Run npm.cmd run build before view tests. Run php artisan test --filter=Learning for targeted checks and composer ci:check for Pint, Larastan and the full suite.
- Update PROGRESS.md with verified work, unresolved issues and scope boundaries. Keep README.md PowerShell instructions current.
- Keep Laravel units under resources/courses/laravel and publish via course.json. Preserve lesson, question and exam identifiers. Keep the original storefront track independent of numbered modules. Add at least ten lessons per module, five exercises and ten questions per lesson, thirty new questions per module exam and fifty per level exam.
- Run php artisan course:check before php artisan db:seed. Test published code using isolated practice files. Only render trusted static course examples in sandboxed previews. Escape submissions, notes and answer content. Keep mastery, XP and prerequisites server-side.
