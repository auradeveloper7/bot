# Master Rules

Official operating rules for this project. Cursor rules under `.cursor/rules/` must stay aligned with this file.

1. **Token economy** — least Cursor tokens, most useful output.
2. **No full-repo scans** — agents must not scan the entire repository.
3. **Task file boundary** — each task may read/change only its Allowed Files.
4. **No out-of-scope work** — no global refactors, unsolicited polish, or scope creep.
5. **Task-local tests first** — run only tests related to the active task first.
6. **One branch per task** — never mix tasks on one branch.
7. **One shop per seller (V1)** — each seller account has exactly one shop.
8. **One bot token per shop (V1)** — each shop has exactly one bot token.
9. **Telegram Mini App only** — the shop is offered only inside Telegram Mini App.
10. **Templates = appearance** — templates control look only; capabilities are independent.
11. **V1 exclusions** — no ad network, web version, custom domain, mobile app, AI, or third-party plugins.
12. **No secrets in Git** — never commit secrets, tokens, passwords, or `.env`.
13. **Brain = source of truth** — decisions not recorded in `.project-brain/` are not official.
14. **Handoff discipline** — update `AGENT_HANDOFF.md` only on agent switch, mid-task pause, or save-version.
15. **Save command** — on «تا اینجا ذخیره کن», verify status/tests/secrets; commit, push, and tag only if healthy.
16. **Stop on risk** — conflict, failing tests, or sensitive files block push and tag.
17. **Dual local + shared GitHub** — two people, two machines, one remote.
18. **Small numbered tasks** — independent, max one working day each.
19. **Minimal prompt** — normal task prompt may be only `Do TASK-XXX.`
20. **Explicit handoff read** — a new agent reads handoff files only when the user explicitly says so.
