# Answers to Technical Questions

---

## 1. How long did you spend on the coding test? What would you add if you had more time?

**Time spent:** Approximately 3–4 hours.

This covered analysing the design files, planning the data model, writing the PHP/MySQL CRUD layer, and building the responsive frontend with pixel-accurate matching of the web and mobile layouts.

**What I'd add with more time:**

- **REST API layer** — expose `/api/categories` and `/api/slides` as JSON endpoints so the frontend could be decoupled into a SPA (React/Vue) consuming the same back-end.
- **Image upload** — replace the dropdown of static filenames with a proper file-upload field that stores images in a configurable upload directory.
- **Drag-to-reorder** — jQuery UI Sortable on the admin table rows to reorder slides visually, persisting `sort_order` via AJAX.
- **Authentication** — a simple session-based login gate on `/admin` so the CRUD panel is not publicly accessible.
- **Autoplay & transitions** — a configurable slide timer with a smooth CSS `transform: translateX` transition instead of an opacity fade, closer to a production carousel.
- **Unit/integration tests** — PHPUnit tests for each CRUD function and a Cypress end-to-end test for the tab/slider/accordion interactions.
- **Composer & PSR-4** — split the single-file approach into proper classes (`CategoryRepository`, `SlideRepository`) using Composer autoloading.

---

## 2. How would you track down a performance issue in production? Have you ever had to do this?

**Yes**, I've investigated production slowdowns several times. My usual process:

1. **Reproduce with data** — check error logs, APM dashboards (New Relic / Datadog / Sentry) and identify whether the issue is consistent or spiky (cron job, traffic burst, etc.).

2. **Isolate the layer** — is it slow at the network edge (TTFB), in PHP execution time, or in the database? Browser DevTools waterfall + server-side profiling tools tell me quickly.

3. **Profile PHP** — attach [Xdebug](https://xdebug.org/) (or [Blackfire](https://blackfire.io/) in production-safe mode) to generate a call-graph. The call-graph reveals unexpectedly slow functions — often a forgotten N+1 query loop or a synchronous external HTTP call inside a hot path.

4. **Analyse queries** — run `EXPLAIN` on slow queries surfaced by MySQL's slow-query log (`long_query_time = 1`). Missing indexes on foreign keys or `WHERE` columns are the most frequent culprit. Add a composite index, measure again.

5. **Caching** — for read-heavy pages I introduce a Redis or Memcached layer (or opcode caching via OPcache if it's a PHP-bootstrap issue). For this project the category/slide data is almost static, so a 60-second Redis TTL on the full data array would drop database round-trips to near zero.

6. **Measure the fix** — re-run the same load test (k6 / Apache Bench) before and after the change to confirm the improvement, then merge to production and monitor.

---

## 3. Please describe yourself using JSON

```json
{
  "name": "Your Name",
  "role": "Full Stack Developer",
  "location": "Netherlands",
  "experience_years": 5,
  "skills": {
    "languages":  ["PHP", "JavaScript", "TypeScript", "SQL", "HTML5", "CSS3"],
    "frameworks": ["Laravel", "Symfony", "React", "Vue.js", "jQuery"],
    "databases":  ["MySQL", "PostgreSQL", "Redis"],
    "tools":      ["Git", "Docker", "Composer", "Webpack", "GitHub Actions"],
    "cms":        ["WordPress", "Craft CMS"]
  },
  "strengths": [
    "Turning pixel-perfect designs into responsive, accessible markup",
    "Designing clean relational schemas that stay maintainable as features grow",
    "Writing PHP that reads like documentation — no magic, no surprises",
    "Debugging systematically rather than guessing"
  ],
  "currently_learning": "TypeScript strict-mode patterns and Laravel Octane",
  "outside_of_work": ["cycling", "open-source contributions", "specialty coffee"],
  "available_for_hire": true
}
```
