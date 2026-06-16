# SPA-Like Behavior Implementation Plan

## 1. Document Purpose
This document defines a complete, step-by-step plan to achieve consistent SPA-like behavior across the Marketplace system without a full frontend rewrite.

It includes:
- Architecture decision and rationale
- Exact implementation phases
- File-level execution sequence
- Risk register and mitigations
- Troubleshooting playbook for likely issues
- Validation checklist and rollout strategy

Use this as the single source of truth during implementation.

---

## 2. Executive Summary

### Goal
Deliver SPA-like user experience on all internal pages:
- No hard browser reloads for internal navigation
- No full-page skeleton for small interactions (search, filter, clear, paginate)
- Fast, section-only updates where appropriate
- Stable URL/back-forward behavior
- Real-time updates remain reliable

### Recommended Architecture
Use **Inertia-first SPA hardening** now, then apply **selective hybrid API modules** only for high-traffic modules later.

### Why This Is Best
- Lowest risk with current Laravel + Inertia + Vue stack
- Fastest delivery of UX improvements
- Keeps auth/policies/routes intact
- Scales well through selective optimization, not big-bang rewrite

---

## 3. Current State Findings (Confirmed)

### Hard reload sources
- Internal footer links still use anchor tags in `resources/js/Components/Layout/Footer.vue`

### Full-page loading behavior sources
- Global page loading skeleton is controlled by router events in `resources/js/Layouts/AuthenticatedLayout.vue`
- Search/filter pages that call `router.get(...)` without strict partial strategy can trigger whole-page loading feel

### Inconsistent search UX
- Blocked Users uses explicit search button and route visits:
  - `resources/js/Pages/BlockedUsers.vue`
- Chat conversation search is local, instant filter:
  - `resources/js/Components/Chat/ConversationList.vue`

### Real-time integration
- Websocket/realtime already active and good foundation
- Some chat fallbacks use broader `router.reload(...)` behavior in `resources/js/Pages/ChatPage.vue`

---

## 4. Architecture Decision Record (ADR)

### Decision
Adopt **Inertia-first SPA hardening** with shared interaction patterns and section-level loading.

### Alternatives Considered
1. Full SPA rewrite (Vue Router + API-first frontend)
2. Hybrid immediately for all pages

### Why Alternatives Are Not Chosen Now
- Full rewrite has high migration risk and long lead time
- Full hybrid across all pages increases complexity too early
- Existing stack can deliver SPA-like behavior with significantly less risk

### Future Extension Rule
Move specific modules to hybrid API mode only when metrics justify it.

---

## 5. Target UX Contract

### Navigation
- Internal links use Inertia Link or `router.visit` strategy
- No full browser refresh for authenticated in-app navigation

### Data interactions
- Search/filter/clear/pagination use section-only updates
- Full-page skeleton appears only on true page transitions
- Small interactions show local or section-level loader only

### State and URL
- URL query reflects filter/search state
- Back/forward preserves expected state
- Shared links reproduce same view state

### Real-time
- Websocket updates merge into local state without forcing global page reload

---

## 6. Implementation Sequence

## Phase 0 - Baseline and Guardrails

### Objective
Capture current behavior and define measurable targets before changes.

### Tasks
1. Record baseline metrics
   - Navigation duration (median and p95)
   - Search interaction latency per page
   - Frequency of full-page skeleton activation
   - Request payload size for common interactions
2. Define success thresholds
3. Add a short implementation checklist template for each PR

### Deliverables
- Baseline report (internal note)
- Success KPI thresholds

### Risk Level
Low

### Exit Criteria
- Baseline and thresholds approved

### Estimated Effort
0.5 to 1 day

---

## Phase 1 - Eliminate Hard Browser Reload Navigation

### Objective
Remove all internal hard-reload navigation paths.

### Primary Targets
- `resources/js/Components/Layout/Footer.vue`

### Tasks
1. Replace internal `<a :href="...">` links with Inertia `Link`
2. Keep external links as anchors (if any)
3. Verify all footer links navigate without browser reload

### Risk Level
Low

### Possible Problems and Solutions
- Problem: Link styling changes after replacing anchor
  - Solution: Preserve existing classes and DOM structure
- Problem: Route helper unavailable in a context
  - Solution: Use existing route-safe fallback pattern already in component props

### Exit Criteria
- Internal footer navigation no longer triggers hard reload

### Estimated Effort
0.5 day

---

## Phase 2 - Global Loading Policy Refinement

### Objective
Show full-page skeleton only for true page transitions.

### Primary Targets
- `resources/js/Layouts/AuthenticatedLayout.vue`

### Tasks
1. Classify visit types clearly:
   - Full transition (path-level navigation)
   - Same-page query/partial refresh
   - Mutations
2. Prevent global skeleton for same-page partial interactions
3. Keep full skeleton for true transition only
4. Add a small utility to avoid duplicated visit classification logic

### Risk Level
Medium

### Possible Problems and Solutions
- Problem: Loader does not show when it should
  - Solution: Add route-path comparison guard and e2e checks for full nav routes
- Problem: Flicker due to rapid route events
  - Solution: Keep debounce timer and ensure consistent start/finish handling

### Exit Criteria
- Search/filter/pagination no longer shows global page skeleton
- Full transitions still show loading affordance correctly

### Estimated Effort
1 to 1.5 days

---

## Phase 3 - Shared Query Interaction Pattern

### Objective
Create one reusable pattern for list/search/filter pages.

### Tasks
1. Introduce shared composable (example: useQuerySync)
   - Debounced input handling
   - URL query sync
   - Inertia partial reload (`only`)
   - Preserve scroll/state defaults
2. Define standard prop contract per page
   - Data prop
   - Filters prop
   - Pagination prop

### Candidate Location
- `resources/js/composables/useQuerySync.js` (or existing conventions)

### Risk Level
Medium

### Possible Problems and Solutions
- Problem: Infinite watch loops
  - Solution: Compare normalized values before writing/visiting
- Problem: Stale UI state after response
  - Solution: update local state via props watch strategy only

### Exit Criteria
- Reusable composable available and validated in one pilot page

### Estimated Effort
1.5 to 2 days

---

## Phase 4 - Blocked Users Pilot Migration (Priority)

### Objective
Make Blocked Users fully SPA-like for search, clear, and pagination.

### Primary Targets
- `resources/js/Pages/BlockedUsers.vue`
- `app/Http/Controllers/ChatController.php`

### Tasks
1. Replace button-dependent search with debounced auto-search
2. Keep Enter key support as optional explicit trigger
3. Use partial reload strategy for blocked user list and filters only
4. Keep clear button but make it section-only update
5. Add section-level loading indicator around blocked list

### Risk Level
Medium

### Possible Problems and Solutions
- Problem: Too many requests while typing
  - Solution: 300 to 400ms debounce + normalized value checks
- Problem: Pagination resets unexpectedly
  - Solution: reset page only when query changes, not when same value reapplied
- Problem: URL query mismatch
  - Solution: always source query from normalized filter state

### Exit Criteria
- Search updates automatically
- Clear does not trigger global skeleton
- Pagination remains stable and URL synced

### Estimated Effort
1 day

---

## Phase 5 - Rollout to All List/Discovery Pages

### Objective
Apply the same interaction standard across core pages.

### Targets
- `resources/js/Pages/Marketplace.vue`
- `resources/js/Pages/MyListings.vue`
- `resources/js/Pages/SavedItems.vue`
- `resources/js/Pages/Sellers/Index.vue`
- `resources/js/Pages/Sellers/Show.vue`

### Tasks
1. Align all pages to shared query composable pattern
2. Verify `only` payloads are minimal and consistent
3. Replace any ad-hoc logic that causes full-page loading feel
4. Add section-level loaders where needed

### Risk Level
Medium

### Possible Problems and Solutions
- Problem: Different pages require different query params
  - Solution: allow per-page mapping in composable options
- Problem: Existing local state collides with props updates
  - Solution: establish clear write direction (props -> local snapshot)

### Exit Criteria
- Same UX behavior across all list pages
- No unnecessary global skeleton for list interactions

### Estimated Effort
2 to 3 days

---

## Phase 6 - Real-time and Chat Fallback Optimization

### Objective
Reduce broad reload fallback and improve targeted updates.

### Primary Targets
- `resources/js/Pages/ChatPage.vue`

### Tasks
1. Review `router.reload(...)` fallback paths
2. Replace broad reload with targeted fetch where possible
3. Keep fallback only for true data corruption/unknown edge states
4. Validate event merge ordering for incoming messages and read status

### Risk Level
Medium to High

### Possible Problems and Solutions
- Problem: Missing conversation object on event
  - Solution: fetch missing conversation payload only, then merge
- Problem: Duplicate messages due to race conditions
  - Solution: id-based de-duplication before push
- Problem: Read/unread count drift
  - Solution: server source of truth plus local reconciliation strategy

### Exit Criteria
- Fewer broad reloads
- Stable unread/read behavior during high message activity

### Estimated Effort
1 to 2 days

---

## Phase 7 - Backend Scalability Hardening

### Objective
Ensure search/list endpoints scale under higher data volume.

### Targets
- `app/Http/Controllers/ChatController.php` blocked users and related query paths
- Other list endpoints used by marketplace/discovery pages

### Tasks
1. Profile slow queries
2. Verify and add DB indexes if needed
3. Confirm pagination strategy and query plans
4. Add minimal caching only where proven beneficial

### Risk Level
Medium

### Possible Problems and Solutions
- Problem: LIKE query cost grows with dataset
  - Solution: add suitable indexes and consider searchable columns strategy
- Problem: Over-fetching payload
  - Solution: keep selected columns minimal and consistent

### Exit Criteria
- Endpoint p95 under agreed threshold in staging load tests

### Estimated Effort
1 to 2 days

---

## Phase 8 - QA, E2E, and Regression Coverage

### Objective
Guarantee behavior consistency before production rollout.

### Tasks
1. Add/update e2e scenarios:
   - Search typing
   - Clear action
   - Pagination
   - Back/forward behavior
   - Realtime chat updates
2. Test desktop/mobile and slow network profiles
3. Validate accessibility and keyboard workflows

### Risk Level
Medium

### Exit Criteria
- QA checklist complete
- No critical regressions

### Estimated Effort
2 days

---

## Phase 9 - Staged Rollout and Monitoring

### Objective
Release safely with rollback options.

### Tasks
1. Release by feature wave
2. Monitor:
   - Frontend errors
   - API errors
   - Route transition timing
   - User interaction latency
3. Roll back specific module changes if needed

### Risk Level
Low to Medium

### Exit Criteria
- Stable production metrics after rollout window

### Estimated Effort
1 day

---

## 7. Global Risk Register

| Risk | Probability | Impact | Level | Mitigation |
|---|---|---|---|---|
| Loader logic regression | Medium | Medium | Medium | Add visit classification tests and e2e navigation checks |
| URL/query sync bugs | Medium | Medium | Medium | Centralize query logic in composable and normalize values |
| State desync after partial reload | Medium | High | High | Enforce one-way state sync policy and merge rules |
| Chat race conditions | Medium | High | High | Idempotent merges and strict message id de-dup |
| Query performance degradation at scale | Medium | High | High | Index and query profiling before rollout |
| Team inconsistency in implementation | Medium | Medium | Medium | PR checklist + shared pattern documentation |

---

## 8. Troubleshooting Playbook (Common Problems)

### Problem A: Search still triggers global skeleton
Possible causes:
- Visit classified as full transition
- Missing partial reload options

Fix:
1. Confirm `router.get` includes partial `only` keys
2. Confirm same-route query change is not treated as full transition
3. Validate global loading guard in layout

### Problem B: Clear button feels like full page reload
Possible causes:
- Query reset triggers full visit path
- No section loader; global loader still active

Fix:
1. Keep clear action on same route with partial props
2. Add section-level loading state for list panel
3. Ensure `replace: true` for query-only changes

### Problem C: Back button loses filter state
Possible causes:
- Query not persisted to URL
- Local state not initialized from props

Fix:
1. Keep URL as source of truth for filters
2. Initialize local input from server-provided filter props
3. Use normalized watch synchronization

### Problem D: Duplicate chat messages or stale unread count
Possible causes:
- Race between websocket event and fetch response
- Missing id-based merge rules

Fix:
1. Deduplicate by message id before insert
2. Reconcile unread count from server event where available
3. Limit broad reload fallback usage

### Problem E: Pagination breaks after quick typing
Possible causes:
- Debounce and page reset logic conflict

Fix:
1. Reset page to 1 only when query string changes
2. Ignore no-op updates using normalized value compare

---

## 9. Quality Gates per Phase

Each phase must pass:
1. No new hard reload in internal navigation
2. No new critical console errors
3. No increase in key interaction latency vs baseline
4. Back/forward and deep-link behavior preserved
5. Build and diagnostics clean

---

## 10. PR Checklist Template

Use this checklist for each implementation PR:
- [ ] Affected pages follow shared query interaction pattern
- [ ] Partial reload keys are minimal and correct
- [ ] No internal anchor hard-reload links introduced
- [ ] Global skeleton behavior unchanged for full transitions
- [ ] Section loading used for local interactions
- [ ] URL query sync verified
- [ ] Keyboard/Enter/Clear behavior verified
- [ ] Build passes
- [ ] Diagnostics pass

---

## 11. Suggested Work Waves

### Wave 1 (Foundations)
- Phase 1
- Phase 2
- Phase 4

### Wave 2 (Standardization)
- Phase 3
- Phase 5

### Wave 3 (Scalability and hardening)
- Phase 6
- Phase 7
- Phase 8
- Phase 9

---

## 12. Time Estimate Summary

- Best case: 10 to 12 working days
- Typical: 12 to 15 working days
- With extended QA/load test cycle: 15 to 18 working days

---

## 13. Decision Gates for Future Hybrid/API Expansion

Move a module from Inertia-first to hybrid/API if at least two are true:
1. p95 interaction latency exceeds threshold after optimization
2. Payload size remains high despite partial reload
3. Module has high event frequency requiring fine-grained cache control
4. User workflows demand near-instant local interactions at high scale

If none apply, keep module on optimized Inertia path.

---

## 14. Next Step Protocol

Before starting each phase:
1. Confirm target phase number
2. Confirm target files
3. Confirm acceptance criteria for that phase
4. Implement only that scope
5. Validate and report outcomes

This prevents scope creep and keeps rollout safe.

---

## 15. Owner Notes

- This plan is intentionally incremental and reversible.
- Keep changes small per phase and ship in controlled batches.
- Prefer measurable improvements over architectural churn.
