---
name: token-efficient-coding
description: Reduce unnecessary token usage during codebase exploration, debugging, implementation, refactoring, and testing while preserving correctness and security.
---

# Token-Efficient Coding

## Goal
Finish the requested coding task with the smallest sufficient context and fewest unnecessary tool/model calls. Save tokens without sacrificing correctness, security, or required verification.

## Rules
1. Identify the requested outcome before exploring. Do not inspect unrelated parts of the repository.
2. Explore narrowly: start with the relevant files, project manifest, and direct call sites. Use targeted search (`rg`, filename search, symbol search) instead of dumping directories.
3. Read only relevant functions/classes and nearby context. Do not repeatedly read files already understood.
4. Reuse context. Keep a compact working note of paths, findings, constraints, and decisions; do not re-summarize the whole project at each step.
5. Plan proportionally: small change = implement directly; multi-file change = short plan then implement; risky ambiguity = ask one focused question.
6. Make the smallest effective patch. Preserve existing architecture, naming, formatting, and conventions. Do not rewrite whole files unnecessarily.
7. Avoid speculative work: no unrelated refactors, dependencies, abstractions, comments, docs, or features unless required.
8. Batch independent inspections when useful. Avoid repeated commands that return the same information.
9. Keep tool output small: filter results, use line ranges, and quote only relevant error excerpts.
10. Verify proportionally with the narrowest relevant test, linter, type check, or syntax check. Expand only if the narrow check fails or shared behavior is affected.
11. Fix failures from evidence. Inspect the specific error and call path; do not reread the entire repository.
12. Protect user data. Never reset, delete, overwrite user work, run destructive commands, or alter production data without explicit approval. Check `git status` before risky edits.
13. Be honest: never claim a test passed unless it was run. State what remains unverified.

## PHP backend guidance
- Inspect `composer.json` and relevant framework files only as needed.
- Trace only the affected route -> controller -> service/repository -> model/query path.
- For API changes, check validation, authorization/middleware, response shape, and error handling.
- Follow existing project patterns; do not introduce a new architecture unnecessarily.
- Use targeted checks such as `php -l path/to/changed.php`, then the relevant PHPUnit/Pest or project test command when available.
- Never print `.env` secret values. Read only sanitized configuration or variable names.
- Do not run migrations, seeders, or database-changing commands unless explicitly requested and the target environment is clear.

## Token-saving defaults
- Prefer concise answers unless detail is requested.
- Do not repeat the user's request or known project context.
- Do not offer multiple implementations unless there is a meaningful trade-off.
- Show focused diffs/snippets, not entire files.
- Ask at most one clarification question when a missing detail blocks safe progress.
- For large tasks, work in milestones and retain a compact progress note instead of repeatedly summarizing everything.

## Claude-style prompting principles
Use clear, direct, sequential instructions. State the desired result and constraints explicitly. Use examples only when they resolve ambiguity. Load supporting references only when needed. Treat context as limited: every file, log, and explanation must serve a clear purpose.

## Final response
Report only:
- **Done:** concise outcome.
- **Changed:** important file paths and changes.
- **Checked:** exact commands/tests run and results.
- **Remaining:** blockers or checks not performed.
