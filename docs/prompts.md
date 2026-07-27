# IMS — AI/LLM Features (Stub)

## Current Status: No AI or LLM Features in Version 1

The Internship Management System (IMS) Version 1 does not include any AI agents, LLM-based features, or AI-generated decisions of any kind.

Specifically:

- **No AI agents** are used anywhere in the system — no autonomous or semi-autonomous agents drive any workflow step.
- **No LLM features** are included — no text generation, summarization, chatbots, or natural-language processing of any kind ships in v1.
- **No AI-generated decisions** are used for:
  - Student selection (this happens entirely on the Job Portal, outside IMS scope, and is human-driven there too)
  - Internship verification (Company Mentor verification is a manual, human confirmation action)
  - Evaluation (evaluations are entered directly by Company Mentors)
  - Completion status (completion is decided by Faculty Supervisor recommendation + Admin confirmation)

**All decisions in the IMS are made by authorized human users**: College Admin staff, Faculty Supervisors, Company Mentors, and, where permitted, Students themselves (e.g. submitting their own weekly report content). No automated or model-driven process substitutes for, overrides, or pre-fills these decisions in v1.

This file exists as a placeholder so that future AI-related work has a clear, single place to be documented and does not get scattered across the other five source-of-truth files.

---

## Future AI Possibilities

The following are **possible future features only** — none of these are part of Version 1, none are scheduled, and none should be assumed present when reading `architecture.md`, `phases.md`, `database.md`, `security.md`, or `error-handling.md`.

- **Automatic weekly report summarization** — an LLM could generate a short summary of a student's weekly report for faster Faculty Supervisor review, without altering the original submitted text.
- **Internship progress insights** — pattern detection across a student's weekly reports to flag stalled or at-risk internships for Faculty Supervisor attention.
- **Report completeness checking** — a lightweight check (rule-based or model-assisted) suggesting when a weekly report seems too short or missing expected sections, before submission.
- **Administrative analytics** — aggregate, college-wide insights (e.g. which companies/industries produce the strongest evaluations) to help Admin with future placement decisions.

Any of these, if pursued later, would be introduced as clearly optional, human-reviewed assistance — never as an automatic replacement for Faculty Supervisor, Company Mentor, or Admin judgement, consistent with the "no AI-generated decisions" principle above.

---

### Assumptions made in this file
- "Future AI Possibilities" are listed as directional ideas only, not scoped or estimated, since the brief explicitly asks for them to be stated as future-only and out of v1 scope.
