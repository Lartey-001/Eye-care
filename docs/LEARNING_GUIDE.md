# Learning Guide

Concepts in the order we met them, with the project file where each one appears.

## Session 1 — Environment and safety

### PHP extensions and `php.ini`
PHP is a small core plus optional **extensions** (DLLs on Windows). `php.ini` decides which ones load; a line starting with `;` is a comment, so it's switched off.
- **GD** creates and edits images (resize, re-encode). We'll use it for gallery images.
- **EXIF** reads camera metadata (orientation, GPS), so we can rotate photos correctly *before* stripping that metadata.
- Check with `php -m`. Find the loaded file with `php --ini`.

### Composer: `require` vs `require-dev`, `composer.json` vs `composer.lock`
- `composer.json` says which packages you *accept* (`^8.1` = any 8.x from 8.1 upwards).
- `composer.lock` records the *exact* versions installed, so every machine gets identical code.
- `require-dev` packages (PHPUnit, Pint, Boost) are skipped in production with `composer install --no-dev`.
- `composer audit` checks installed versions against published security advisories. We fixed advisories in Symfony components with `composer update "symfony/*" --with-dependencies`.

### Environments and the test database
- Laravel reads settings from `.env`; `APP_ENV` names the environment (`local`, `testing`, `production`).
- PHPUnit sets variables from `phpunit.xml` before Laravel boots. Laravel never overwrites an existing variable, so tests get `eye_care_testing`.
- **Defensive programming:** `tests/TestCase.php` *refuses* to run against any other database. Don't rely on configuration alone when a mistake would destroy data.

### Laravel Boost (developer tool)
Helps AI assistants. It writes version-specific guidelines into `CLAUDE.md`/`AGENTS.md` and registers an **MCP server** (`.mcp.json` → `php artisan boost:mcp`) that lets an assistant inspect routes, the schema, logs and documentation. It's a dev-only dependency and is not part of the application your users run.

## Session 1 (continued) — Task 1.2: Authentication

### How a login works
HTTP has no memory. After a successful login Laravel stores a **session** row (`sessions` table: "session abc123 → user 7") and gives the browser an encrypted **cookie** holding only `abc123`. The browser sends the cookie back on every request, and Laravel uses it to look up who you are. Logout deletes the session.

### Password hashing
Passwords are stored as a **hash**, a one-way transformation (bcrypt). Laravel checks a login by hashing what you typed and comparing the result with the stored hash. Nobody, including admins, can read the original password. In code: the `'password' => 'hashed'` cast on `User`, and `Hash::make()` / `Hash::check()`.

### Headless authentication (Fortify)
Fortify supplies routes, controllers, validation, rate limiting and tokens, **but no pages**. We register our views in `FortifyServiceProvider::configureViews()`. The parts we may customise were published into our app as **Action classes** in `app/Actions/Fortify/`. For example, `CreateNewUser::create()` decides what happens when someone registers.

### Service providers
Classes listed in `bootstrap/providers.php`. Laravel runs each provider's `boot()` method on every request, which makes it the place to configure packages: Fortify views, rate limiters, the password policy (`AppServiceProvider`).

### Middleware: `auth` and `verified`
Middleware is a checkpoint a request passes through before reaching the route. In `routes/web.php`, `/dashboard` uses:
- `auth`: not logged in → redirect to `/login`.
- `verified`: email not verified → redirect to `/email/verify`. This works because `User` *implements* the `MustVerifyEmail` **interface**, a PHP contract that says "this class supports verification".

### Signed URLs
The verification link contains a `signature`, a code computed from the URL and the app's secret `APP_KEY`. If anyone edits the URL (another user's id, a later expiry), the signature no longer matches and Laravel returns 403. `EmailVerificationTest` proves this.

### Rate limiting
`RateLimiter::for('login', …)` allows 5 attempts per minute per *email + IP* combination. The 6th returns HTTP **429 Too Many Requests**. This slows down password guessing.

### Anonymous Blade components and props
A file in `resources/views/components/` becomes a tag:
- `components/form/input.blade.php` → `<x-form.input>`
- `components/layouts/auth.blade.php` → `<x-layouts.auth>`

`@props([...])` declares the parameters. Any attribute that isn't a prop (e.g. `autocomplete`, `required`) lands in `$attributes` and is passed through to the `<input>`. `{{ $slot }}` is the content between the opening and closing tags; `<x-slot:footer>` fills a **named** slot.

### Accessibility in forms (WCAG 2.1 AA)
Every input has a `<label for>`. Errors are linked to their input with `aria-describedby` and flagged with `aria-invalid`, so screen readers announce them. `autocomplete` values let password managers and phones fill fields correctly.

---

## Practice tasks
1. **Read the guard.** Open `tests/TestCase.php`. Without running anything, write down what happens, and in what order, if someone changes `phpunit.xml` to `<env name="DB_DATABASE" value="eye_care"/>`. Which line stops it? Why does it matter that the check is in `createApplication()` and not in `setUp()`? *(Hint: look at where `setUpTraits()` is called in `vendor/laravel/framework/src/Illuminate/Foundation/Testing/Concerns/InteractsWithTestCaseLifecycle.php`.)*
2. **Write your first test.** Create `tests/Feature/HealthCheckTest.php` with `php artisan make:test --phpunit HealthCheckTest`. Make it request `/up` (Laravel's built-in health route, see `bootstrap/app.php`) and assert a 200 response. Run only your test with `--filter`. Show me your code and I'll review it.
3. **Change the app name.** The pages say "Laravel" because `APP_NAME=Laravel` in `.env`. Change it to a placeholder such as `"Eye Care"` (quotes are needed because of the space). Reload `/login`. Then answer: which Blade expression printed it, and why do we use `config('app.name')` instead of `env('APP_NAME')` in views? *(Hint: look up what happens to `env()` after `php artisan config:cache`.)*
4. **Trace a failed login.** Sign in with a wrong password. Using the files in this task, explain how the red error message travels from Fortify to the screen. Which Blade directive displays it? Which attribute connects it to the input for screen readers?
5. **Add a field (no solution given).** The `<x-form.input>` component has a `hint` prop. Add a hint under the *Email address* field on the registration page saying we'll send a verification link. Then check in the browser's developer tools that `aria-describedby` now points to the hint.
