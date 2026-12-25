# Code review

How to review changes to this app: a Laravel, Livewire/Volt and Flux app that watches publisher pages, emails when a book becomes available, and keeps a catalogue of owned books. Production uses PostgreSQL and a database queue. Merging to `master` deploys and runs migrations.

## What to report

Report **medium severity and above**. No nits.

- **High**: security, data loss, money, or a broken deploy. For example: one account reading or changing another's books; a secret in a log, workflow or release archive; a migration that fails or destroys rows on existing data; a new required variable that stops the deploy.
- **Medium**: user-visible wrong behaviour in realistic use. For example: a missed, duplicated or false "available" email; a form that errors on normal input; a queued check that never completes; a parser reporting `Available` for a sold-out book.

Style, lint and comment or doc wording issues go in one short "Lower priority" note at the end, grouped, not as separate findings. Leave the note out if there's nothing to say.

For each finding, name the input or sequence of events that triggers it, the wrong result, the impact and a concrete fix. State assumptions you couldn't verify. For docs, quote the statement and name the code that contradicts it. Skip speculative refactors and code the change doesn't touch or affect. Finding nothing is a fine result.

## Project rules

**Security**
- Data pages stay behind `auth`. Livewire public properties and methods are client-callable: scope every lookup through `auth()->user()->books()` / `->libraryBooks()` and validate input before saving or querying.
- Registration stays disabled.
- Book URLs and scraped pages are untrusted: watch for server-side request forgery and unsafe output in Blade views (including `href`) and emails.
- Never log secrets or credentials.

**Checking and notifications**
- A fetch or parse failure must not throw out of a check or produce a false `Available`.
- `DefaultChecker` stays last; books with `override` set are never checked.
- Email is sent only on a change into `Available`. Jobs retry: a retry must not send twice or lose a notification.
- A secondary source changes the status only on a confident, in-stock match.
- Outbound requests need timeouts, and a job's worst-case total stays below its `$timeout`, which stays below the queue's `retry_after`. Parser changes need a test with representative page content.

**Data, deploy and operations**
- Migrations must be safe on existing PostgreSQL data and work with the old code: they run before the new release goes live, and a rollback doesn't undo them.
- A new top-level file or directory needed at runtime must be added to the release archive list in `.github/workflows/ci.yml`.
- A variable production needs goes in `infra/secrets.list` and `infra/env.example`; the secret must hold it before merging.
- `infra/` changes need their manual server step documented.
- Read settings through `config()`, not `env()`, outside config files.
- Watch for N+1 queries and repeated work on every `wire:poll` render.
- Tests use Pest and never call external services. Use pnpm for JavaScript and Composer for PHP.

## Docs

A behaviour change updates the affected docs (`readme.md`, `infra/README.md`, `REVIEW.md`, `.env.example`, `infra/env.example`) in the same PR, and the local `CLAUDE.md` too.

## Past incidents

Each of these was fixed. Check that a change doesn't bring it back.

- Anyone could register, and accounts saw each other's books: new queries and pages must be scoped to the signed-in user.
- A migration rollback could fail halfway on duplicate ISBNs: `down()` must check the data before altering the schema.
- A malicious workflow sent repository secrets to an outside host: check workflow changes for new triggers, permissions and network calls.
- A server deploy left a repository access token in each release: releases must contain no credentials.
- The pnpm release-age cooldown was set where it had no effect: confirm a supply-chain setting is read by the pinned tool version.
- The deploy job could fall back to a tool version without the command it needs: pin versions of deploy tooling.
- A deploy could keep serving old code from cache: keep the PHP reload and queue worker restart.
- CI tests failed because views need built assets: build assets before running tests.
- A book showed as sold out because "Sold out" appeared in a page script: parsers must match the specific element.
- Books showed as available just because "pre-order" text was absent: require positive evidence for `Available`.
- Statements such as `try` directly in Alpine attributes broke sort persistence: wrap them in a function.
- The library's "newest" date fell back to the record's creation date: don't substitute timestamps for missing dates.
- A hyphenated ISBN was too long for its column in production, and a repeated one hit the unique index: normalise with `App\Support\Isbn` and check duplicates before saving. SQLite tests don't enforce column lengths.
- A failed "available" email was never retried because the status had already been saved: a failed send must leave the change detectable.
- A check with slow sources could outlive the queue worker's default timeout: give such jobs a `$timeout` that covers their requests.
