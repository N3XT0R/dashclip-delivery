# 0017. Check Tests For Flakiness Before Merge And Before Fixing A Red Test

## Status

Accepted

## Context

ADR 0001 defines which kind of test is used for what, ADR 0010 how much a change must be covered.
Neither says whether a test is **deterministic**. A flaky test is sometimes green and sometimes red on
unchanged code. It costs time in two ways:

- **Flaky tests come in unnoticed.** A new test is green in its pull request and later fails at random
  in pull requests that never touched its code.
- **Red tests get "fixed" in the wrong place.** A randomly red test is repaired in whatever branch is
  being worked on, skipped by a re-run, or taken for a real defect of the change. The cause stays and
  the next person starts searching from scratch.

The suite runs with `php artisan test --parallel` (ParaTest) against an in-memory SQLite database per
process, both in CI (GitHub Actions) and locally inside the `sharing` container. Production runs on
MariaDB. The order of test classes per process varies between runs. A flake can therefore rarely be
proven by "just run it again"; the **mechanism** has to be named.

## Decision

1. **New or changed tests are checked against the cause catalog below before merge.** Author and
   reviewer go through the categories. If one applies, the test is made deterministic before merge.
   The author may additionally repeat the test (see "Verification"), but repeating does not replace
   the catalog check.
2. **A red test is classified first, then fixed.** Before any fix these questions are answered and
   written into the pull request or commit:
   - Does the change touch the test or the code under test? (`git diff origin/4.x-dev... -- <paths>`)
   - Was the same test green before in the same branch, or is it green on the integration branch?
   - Does the failure match a catalog category, and which concrete mechanism explains **exactly this**
     assertion message?

   If the answer is "not caused by the change, mechanism found":
   - the fix goes into **its own pull request** with its own issue, not into the pull request where the
     test happened to fail
   - re-running the red job once to unblock the pull request is allowed; the pull request then links
     the flaky issue

   If no mechanism is found, the test is **not** dismissed as flaky. The diagnosis continues, if needed
   in a throwaway branch with diagnostic output.
3. **Flaky tests are made deterministic, not hidden.** Forbidden are `markTestSkipped()`, retry loops
   in tests and relaxed assertions that give up the checked property. Allowed is fixing the random or
   time-dependent input, or making a query unambiguous. Production code is only changed when it is the
   cause itself (for example a missing `orderBy` in a production query).
4. **Every flake found is documented.** Commit message and pull request describe the mechanism (cause,
   why only sometimes, fix), and the case is added under "Known cases" below.

### Cause catalog

| #   | Category                         | Typical failure                                                                   | Why only sometimes                                                                                                                                            | How to recognize                                                                                 | Fix                                                                                                       |
|-----|----------------------------------|-----------------------------------------------------------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------|--------------------------------------------------------------------------------------------------|-----------------------------------------------------------------------------------------------------------|
| K1  | **Time / "now"**                 | Date or period values off by a day, month or year; `null` instead of a date       | The result depends on time of day, weekday, end of month, daylight saving time or time zone of the run                                                       | `now()`, `today()`, `date()`, `time()` in test or code without `Carbon::setTestNow()`             | Fix the clock (ADR 0001); set the time zone explicitly; see "K1 in detail"                                |
| K2  | **Random data**                  | Assertion on case, character set, length or uniqueness fails rarely               | Faker or `random_*` occasionally produce the edge case (only upper case, a collision with `unique()`, a value longer than the column)                       | Assertions whose validity depends on the composition of a random value                           | Set the value relevant to the assertion explicitly in the test                                            |
| K3  | **Ids and auto-increment**       | Wrong record found; field unexpectedly `null`; "expected 1, got 2"                | Ids depend on how many records the seeders and the test created; separate tables can hand out the **same** id                                                | Lookups only by `*_id` without a distinguishing attribute; fixed ids (`find(1)`); morphs without `*_type` | Add a distinguishing attribute to the lookup; never assume fixed ids                                      |
| K4  | **Order without `orderBy`**      | `first()` returns one record or another; lists in a different order               | Without `ORDER BY` the database guarantees no order                                                                                                           | `->first()`, `->get()`, `->pluck()` with an assertion on position and no `orderBy`               | Filter unambiguously or sort explicitly; compare sets instead of order (`assertEqualsCanonicalizing`)     |
| K5  | **Test order / shared state**    | Red only in the full suite or in one parallel process, green when run alone       | A previous test leaves state: static properties, singletons, `config()`, cache, files under `storage/`, container bindings, facade fakes                     | Red only with predecessors; `--order-by=random` with a fixed seed reproduces it                  | Reset state in `tearDown()`; do not write real files (`Storage::fake()`); no static accumulators          |
| K6  | **SQLite versus MariaDB**        | Green in tests, wrong in production (or the other way round)                      | Tests run on SQLite, production on MariaDB: column types, string lengths, collation, case sensitivity, JSON and date functions behave differently           | Column-type or length defects, case-insensitive comparisons, database-specific raw SQL           | Test the property in a way both engines agree on; check type-sensitive changes against MariaDB manually   |
| K7  | **Probabilistic behavior**       | An expected exception rarely does not occur                                       | Algorithms with a success probability (padding checks, sampling, hash collisions)                                                                           | Assertion "always throws" around crypto, hashing or sampling                                     | Assert the actual property (exception **or** result is not the plain text)                               |
| K8  | **CI environment, not the test** | Many unrelated tests fail with the same error, often only in one workflow         | Caches, missing build artifacts (for example `public/build/manifest.json`), different tool versions in the runner                                          | Many independent tests with the same error; a re-run helps "by chance"                           | Do not search in the test code; fix the workflow in its own pull request                                  |
| K9  | **Local versus CI**              | Red locally, green in CI (or the other way round)                                 | The container's `vendor/` does not match `composer.lock`, a missing or changed `.env.testing`, other binaries (FFmpeg) than in CI                           | Different results per place without a code difference                                            | Bring the environment in line (`composer install`, `.env.testing`, binaries); CI is authoritative         |
| K10 | **External systems**             | Timeouts, unexpected responses                                                    | Real network access (missing `Http::fake()`)                                                                                                                  | Real HTTP calls in tests                                                                         | `Http::fake()` with `Http::preventStrayRequests()`                                                        |

#### K1 in detail: time, dates, "now"

`Carbon::setTestNow()` in `setUp()` is required (ADR 0001), but not always enough:

| Case                    | Why the test still flips                                                                                                      | Fix                                                                                     |
|-------------------------|-------------------------------------------------------------------------------------------------------------------------------|-----------------------------------------------------------------------------------------|
| **Database time**       | `setTestNow` only affects PHP. `CURRENT_TIMESTAMP`, `useCurrent()` and database defaults use the real clock                   | Set time values from PHP or fill them explicitly in the test                            |
| **Data providers**      | Data providers are static and run before `setUp()`, so `now()` there returns the real time                                    | Fixed date strings in providers; derive relative values inside the test                 |
| **Month arithmetic**    | `addMonth()` overflows: 31 January plus one month is 3 March                                                                  | `addMonthNoOverflow()`; put the test time deliberately on a month end and cross-check   |
| **Time zone**           | The application runs in UTC while expectations are often local; the calendar day jumps around midnight and at DST changes    | Set the time zone explicitly; do not put the test time at 00:00 unless that is tested   |
| **Precision**           | Carbon has microseconds, `datetime` columns store seconds; between two `now()` calls time passes                              | Compare on seconds or strings; set test times without microseconds                      |
| **Waiting and expiry**  | `sleep()` or real TTLs depend on the runner's speed                                                                           | Move time with `Carbon::setTestNow()` or `$this->travel()` instead of waiting           |
| **Faker dates**         | Faker date methods use the real clock and random values, independent of the test time                                         | Set period-relevant dates explicitly, matching the test time                            |

Rule of thumb: for a date failure, first ask **which clock** produced the value (Carbon test time,
database, or a data provider before `setUp()`), then whether the value sits on a boundary (month end,
midnight, time zone or DST change).

### Verification

First go through the catalog (decision 1). The runs below complement it but prove nothing: a green
repeat does not rule out K3, K5 or K8.

```bash
# repeat one test (stops at the first failure); finds K2/K7 only at a high failure rate
docker compose exec sharing vendor/bin/phpunit --filter '<Class>::<test>' --repeat 50

# a class in random order; keep the seed and reuse it when red; for K4/K5
docker compose exec sharing vendor/bin/phpunit --filter '<Class>' --order-by=random --random-order-seed <N>
```

For K3 a counter-check helps: force the colliding condition in the test (for example equal ids with
`forceFill`). The test must be red without the fix and green with it.

### Known cases

| Issue / PR | Test | Category | Mechanism | Fix |
|------------|------|----------|-----------|-----|
| - (2026-12) | `PreviewServiceTest` (all preview tests) | K9 | The container's `vendor/` still had `pbmedia/laravel-ffmpeg` 8.10 while `composer.lock` required 9.1 (`MediaOpenerFactory::disk()` missing). After `composer install`, laravel-ffmpeg 9 rejected the container's Debian FFmpeg 7.1 (`FFmpeg 9.0 or later is required`) | `composer install` in the container; `FFMPEG_VERIFY_VERSION=false` locally as described in `docs/setup.md` |
| #601 (2026-12) | `ToggleOfferWatchlistTest::testMarksAndUnmarksWithoutTouchingStatusOrDeadline` | K1 | The expected deadline was a second `now()->addDays(5)->startOfSecond()` computed at the end of the test without a fixed clock. Crossing a second boundary during the test made it one second later than the stored `expires_at` | Compute the deadline once and compare against that value |

## Consequences

Positive consequences:

- flaky tests are found before they block unrelated pull requests
- red tests are fixed in the right place: own pull request, own issue, a proven mechanism instead of a
  re-run or a fix in the wrong branch
- the catalog of known cases makes past diagnoses reusable; the first question for a new flake is
  "which category?"

Trade-offs:

- more effort in review, because the catalog has to be gone through for new tests
- a proven mechanism can be hard to find (K5, K8); until then a test stays "suspicious" instead of
  being dismissed as flaky
- the catalog needs maintenance; without new entries it loses its value
