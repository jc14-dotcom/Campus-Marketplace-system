# Campus Marketplace - Delivery Plan (Updated March 31, 2026)

## 1) Completed Foundations
- Service layer added for seller and follow domain logic.
- Policy layer added and registered globally.
- Base controller authorization traits enabled.
- Participant-based chat model retained and extended with inquiry prefill context.

## 2) Completed Seller and Follower Scope
- `user_follows` migration and model added.
- Follow and unfollow endpoints implemented.
- Seller directory page (`/sellers`) with search and pagination implemented.
- Seller profile page (`/sellers/{seller}`) with listing filtering implemented.
- Navigation updated from "Best Sellers" to "Sellers".
- Product page seller card wired to live follow state and counts.
- Chat opening from seller and product pages supports inquiry product context.

## 3) Completed Validation
- Seller and follow routes are registered and reachable.
- Frontend build passes (`npm run build`).
- Feature tests added and passing in MySQL test DB:
  - `tests/Feature/SellerPagesTest.php`
  - `tests/Feature/FollowSellerTest.php`

## 4) Immediate Operational Checklist
After pulling latest code:
1. `php artisan optimize:clear`
2. `php artisan migrate`
3. `npm run dev` (or `npm run build` for production build checks)

If tests fail because SQLite PDO is missing, run tests on a MySQL test database or install SQLite PDO.

## 5) Next Recommended Iteration
1. Documentation parity
- Keep architecture and plan docs updated after each domain change.

2. Regression coverage expansion
- Add integration tests for:
  - chat started from sellers directory and profile
  - inquiry prefill behavior
  - block interaction with follow and message actions

3. Domain hardening
- Add follow and unfollow audit events.
- Consider caching seller directory counts and ranking.

4. Product roadmap still open
- seller ratings and reputation display
- admin moderation enhancements
- richer activity notifications

## 6) Current Seller Release Definition of Done
- `/sellers` loads without SQL schema errors.
- Follow and unfollow update both UI state and database state.
- Seller profile lists seller products with filters.
- Chat opens correctly from seller and product entry points.
- Policies gate protected actions correctly.
- Migration state includes `user_follows` in the active database.
