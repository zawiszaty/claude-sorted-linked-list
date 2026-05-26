# PHP Implementation Workflow

Orchestrate the full PHP TDD cycle for the given task: implement → commit → test → analyse → commit → review → fix → commit.

## Commit rules

Create a git commit after every major milestone listed below. Commit message format:
- Use conventional commits: `feat:`, `test:`, `fix:`, `refactor:`
- Subject line: concise description of what changed (max 72 chars)
- Always append the co-author trailer:
  ```
  Co-Authored-By: Claude Sonnet 4.6 <noreply@anthropic.com>
  ```
- Stage only relevant files — never `git add .` blindly.
- Never skip hooks (`--no-verify`).

## Steps

Execute the following steps in order. Do not skip a step. Do not proceed to the next step until the current one passes.

### Step 1 — Implement with php-pro

Spawn the `php-pro` agent with the task description from `$ARGUMENTS`.

Instructions for php-pro:
- Implement the requested feature following the project requirements in `requirements.md`.
- Write clean PHP 8.3+ code with `declare(strict_types=1)` and full type declarations.
- Apply SOLID principles and keep internal state encapsulated.
- After implementing the source code, also write PHPUnit / Pest tests covering all public contracts.
- Tests must cover: happy path, type violations, edge cases (empty list, single element, duplicates, out-of-bounds).

**Commit after Step 1** — message: `feat: <short description of implemented feature>`

### Step 2 — Test analysis with php-test-analyst

Spawn the `php-test-analyst` agent on the files written in Step 1.

- Agent input: list of source files + test files produced in Step 1.
- Collect all Critical gaps (rating 9–10) and Important gaps (5–8).
- If Critical gaps exist, instruct php-pro to add the missing tests, then re-run Step 2.
- Continue iterating until php-test-analyst reports no Critical gaps.

**Commit after Step 2 passes** — message: `test: fill coverage gaps identified by php-test-analyst`
(Skip this commit if no tests were added during iteration.)

### Step 3 — Code review with php-code-reviewer

Spawn the `php-code-reviewer` agent on the source files produced in Step 1.

- Agent input: the source files (not test files) from Step 1.
- Collect all Critical issues (confidence 91–100) and Important issues (80–90).
- If any issues exist, instruct php-pro to fix them, then re-run Steps 2 and 3.
- Continue iterating until php-code-reviewer reports no issues ≥ 80 confidence.

**Commit after Step 3 passes** — message: `fix: address code review findings from php-code-reviewer`
(Skip this commit if no changes were made during iteration.)

### Step 4 — Done

Report to the user:
- List of files created or modified.
- Commits created (hash + message).
- Final php-test-analyst verdict (mutation coverage summary).
- Final php-code-reviewer verdict (no issues).
- Next manual steps: run `./vendor/bin/pest`, `./vendor/bin/phpstan analyse`, `./vendor/bin/infection`.
