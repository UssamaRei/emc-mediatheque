# Project rules

## Scope and workflow

- Subject 4 of the EMC PFE Challenge: a network of two media libraries.
- Symfony 7.4, PHP 8.2+, MySQL 8, Doctrine ORM and migrations.
- Work in small verified increments and continue autonomously; the user explicitly removed pauses on 2026-12-02.
- Before each task, recheck the supplied `enonce-pfe-challenge.zip` (README, approach and topic 4) and update `docs/CHALLENGE.md` against verified results.
- YAGNI/KISS: implement only the current task.
- Explain each non-trivial choice in one line in docs/DECISIONS.md.
- Every business rule needs success and failure tests in the same task.
- Use Conventional Commits: feat:, test:, fix:, docs:.
- Push each verified task commit to `origin/main` before pausing; the public challenge repository is `https://github.com/UssamaRei/emc-mediatheque`.
- Preserve commits; never squash, rebase or force-push challenge history.
- Never commit secrets or personal data.

## Code

- No custom interfaces unless mocked in a test; the user's sole exception is a weather client, which this project does not need.
- No Helper, Util, Abstract or Manager classes.
- Put business rules in entities or one service per use case.
- Controllers: at most 10 lines per action, limited to validation, calling a service and rendering.
- Methods: fewer than 15 lines; short, plain names.
- Use enums, readonly, constructor promotion and match where appropriate.
- Use domain exceptions; no blanket try/catch.
- No docblocks; comments explain only non-obvious reasons.
- Apply these code rules to authored application code, not vendor code or required framework inheritance.
