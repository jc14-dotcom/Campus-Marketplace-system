# Comprehensive Security & Bug Audit Report

**Codebase**: `C:\laragon\www\marketplace` (Laravel + Inertia.js + Vue 3 Marketplace)
**Date**: June 16, 2026
**Scope**: Routes, Controllers, Models, Migrations, Services, Middleware, Config, Frontend (Vue/Blade), Tests, Events, Scripts, Broadcast channels

---

## Summary

| Severity | Count |
|---|---|
| **Critical** | 2 |
| **High** | 14 |
| **Medium** | 22 |
| **Low** | 18 |
| **Total** | **56** |

---

## CRITICAL Findings (2)

> **Note:** This audit is scoped to a final project / presentation system. Findings are evaluated against the actual use case — not production-grade security assumptions. Mass assignment findings for `sender_id` (Message) and `user_id` (Product) have been reviewed and confirmed safe — controllers explicitly set these fields from auth, not user input.

### 1. Chat Attachments Stored on Public Disk

- **File**: `app/Http/Controllers/ChatController.php:450`
- **Type**: Information Disclosure / Broken Access Control
- **Description**: Chat file attachments are stored using `$file->store('chat-attachments', 'public')`. The `public` disk means files are web-accessible via the `public/storage` symlink. Anyone who discovers or guesses the URL path can access them without authentication.
- **Current Status: REAL BUG** — This is a genuine vulnerability. Any uploaded chat file is accessible at `http://yourdomain.com/storage/chat-attachments/{filename}` with no authentication required. The filenames use UUIDs (hard to guess), but the files are still exposed to anyone who obtains the URL (e.g., browser history, shared links, network interception).
- **Concrete Attack Example**:
  ```
  // User A uploads "transcript.pdf" to chat with User B
  // File stored at: storage/app/public/chat-attachments/a1b2c3d4.pdf
  // Anyone can access:
  GET http://your-project.com/storage/chat-attachments/a1b2c3d4.pdf
  // → Downloads file with NO authentication
  ```
- **Risk Level**: Real vulnerability — should be fixed

### 2. Reverb WebSocket Allows All Origins (`allowed_origins: ['*']`)

- **File**: `config/reverb.php:85`
- **Type**: Cross-Site WebSocket Hijacking
- **Description**: The Reverb application configuration has `'allowed_origins' => ['*']`, meaning any website can establish a WebSocket connection to the Reverb server.
- **Current Status: LOW RISK for presentation** — For a local dev/demo environment, the Reverb server runs on `127.0.0.1:8080`. An attacker would need to know the host/port AND the channel authorization (`routes/channels.php`) still checks conversation membership. However, this is a 2-line fix (env-driven config) and should be addressed.
- **Risk Level**: Low for local demo, but easy to fix

---

## HIGH Findings (14)

### 6. Mass Assignment: `password` in User `$fillable`

- **File**: `app/Models/User.php:31`
- **Type**: Mass Assignment Vulnerability
- **Description**: The `password` field is in `$fillable`. While currently no controller passes unsanitized request data to User mass assignment, this is dangerous. A single coding mistake (e.g., `User::update($request->validated())` on a future Form Request that includes password) would allow password overwrite.

### 7. Any Conversation Participant Can Delete Any Message

- **File**: `app/Http/Controllers/ChatController.php:633-651`
- **Type**: Broken Access Control / Authorization Bypass
- **Description**: The `destroyMessage` method only checks `$this->authorize('view', $conversation)` (line 637), which allows ANY conversation participant to delete ANY message, including messages sent by the other party. There is no ownership check on the message itself (`$message->sender_id === $userId`). A malicious participant could delete all messages from the other party, destroying evidence in disputes.

### 8. Mass Assignment: `buyer_id`/`seller_id`/`participant_*` on Conversation

- **File**: `app/Models/Conversation.php:21-24`
- **Type**: Mass Assignment / Conversation Spoofing
- **Description**: `buyer_id` and `seller_id` are in `$fillable`. Combined with `participant_low_id`/`participant_high_id` also being mass-assignable (lines 23-24), an attacker could create conversations impersonating other users or manipulate participant identities. The `saving` callback normalizes participants but only when both IDs are > 0, leaving edge cases unprotected.

### 9. Mass Assignment: `user_id` and `seller_id` on Review

- **File**: `app/Models/Review.php:14-15`
- **Type**: Mass Assignment / Review Forgery
- **Description**: Both `user_id` and `seller_id` are in `$fillable`. An attacker could create reviews as another user (`user_id`) or for a different seller (`seller_id`), enabling fake review campaigns, reputation manipulation, and defamation.

### 10. Mass Assignment: `is_read`/`reaction_emoji`/`reaction_user_id` on Message

- **File**: `app/Models/Message.php:17-21`
- **Type**: Mass Assignment / State Manipulation
- **Description**: `is_read`, `reaction_emoji`, and `reaction_user_id` are all in `$fillable`. An attacker could mark other users' messages as read, set fake reactions attributed to other users, or react to any message regardless of conversation participation.

### 11. Mass Assignment: `status` on Product

- **File**: `app/Models/Product.php:21`
- **Type**: Mass Assignment / Business Logic Bypass
- **Description**: `status` is in `$fillable`. Without strict controller-level validation, any user could change a product's status (e.g., marking someone else's product as `'sold'` to hide it, or `'reserved'` to prevent others from buying).

### 12. Missing Rate Limiting on User Registration

- **File**: `routes/auth.php:15-18`
- **Type**: Missing Rate Limiting / Mass Account Creation
- **Description**: The `POST /register` route has no throttle middleware. An attacker can create unlimited accounts, polluting the database and potentially abusing email-based features (notifications, messages, etc.).

### 13. Missing Rate Limiting on Password Reset Request

- **File**: `routes/auth.php:25-29`
- **Type**: Missing Rate Limiting
- **Description**: The `POST /forgot-password` route has no throttle middleware. An attacker can flood any email address with password reset emails, causing email spam and potential denial of service.

### 14. Missing Rate Limiting on Password Confirmation

- **File**: `routes/auth.php:50-53`
- **Type**: Missing Rate Limiting / Brute Force
- **Description**: The `POST /confirm-password` route has no rate limiting. An attacker with a valid session could brute-force the password confirmation to bypass `auth.password_confirmed` middleware gates.

### 15. Session Cookie `secure` Not Enforced

- **File**: `config/session.php:172`
- **Type**: Missing Secure Flag on Session Cookie
- **Description**: `'secure' => env('SESSION_SECURE_COOKIE')` defaults to `null` when the environment variable is not set. Session cookies will be sent over plain HTTP connections, making them vulnerable to interception via man-in-the-middle attacks.

### 16. Reverb Hardcoded Default Secrets

- **File**: `.env.example:65-67`
- **Type**: Weak/Default Credentials
- **Description**: `REVERB_APP_KEY=campus-marketplace-key`, `REVERB_APP_SECRET=campus-marketplace-secret`, `REVERB_APP_ID=campus-marketplace`. If a developer copies `.env.example` to `.env` without generating strong, unique secrets, anyone can impersonate the application to the Reverb server.

### 17. ConversationPolicy Does Not Enforce Block State

- **File**: `app/Policies/ConversationPolicy.php:10-13`
- **Type**: Authorization Bypass / Block Evasion
- **Description**: The `view` policy only checks if the user is a participant (`buyer_id` or `seller_id`). It does NOT check whether either party has blocked the other. A user who has been blocked can still navigate directly to the conversation URL and read all messages.

### 18. Massive Test Coverage Gaps

- **File**: `tests/Feature/` (entire directory)
- **Type**: Missing Test Coverage
- **Description**: Zero tests for: Product CRUD, Chat system (1200+ lines), Reviews, Notifications, Saved Items, User blocking, Marketplace search, All Policies, SellerService/FollowService. Critical authorization and validation scenarios are completely untested.

### 19. Missing Edge-Case Tests for Authorization

- **File**: `tests/Feature/`
- **Type**: Missing Authorization Tests
- **Description**: No tests verify that user A cannot edit/delete user B's products, that non-participants can't access conversations, or that blocked users are properly restricted. The `ConversationPolicy`, `ProductPolicy`, and `SellerPolicy` are all untested.

---

## MEDIUM Findings (22)

### 20. LIKE Wildcard Injection in Search Queries

- **Files**: `MarketplaceController.php:50`, `SavedItemController.php:35`, `ProductController.php:36`, `SellerService.php:54,139`, `ChatController.php:598`
- **Type**: SQL LIKE Injection (Query Manipulation)
- **Description**: User-supplied search terms are directly interpolated into LIKE patterns: `'%'.$search.'%'`. While Laravel parameterizes the values (preventing true SQL injection), the `%` and `_` LIKE wildcards are NOT escaped. An attacker can inject `%` to match all records or use `_` to match single characters. The wildcard characters should be escaped using `addslashes()` or `str_replace(['%', '_'], ['\\%', '\\_'], $search)`.

### 21. Missing Security Headers

- **File**: `bootstrap/app.php:14-19`
- **Type**: Missing Security Headers
- **Description**: The middleware stack only includes `HandleInertiaRequests`, `PreventAuthenticatedResponseCaching`, and `AddLinkHeadersForPreloadedAssets`. There is NO middleware for:
  - **Content-Security-Policy (CSP)**: Vulnerable to XSS attacks
  - **X-Frame-Options / frame-ancestors**: Clickjacking possible
  - **Strict-Transport-Security (HSTS)**: Browsers won't be forced to use HTTPS
  - **X-Content-Type-Options**: Browsers may MIME-sniff responses

### 22. No CORS Configuration

- **File**: (missing `config/cors.php`)
- **Type**: Missing Configuration
- **Description**: In Laravel 11, the default CORS configuration allows all origins (`'*'`), all methods, and all headers. Any website can make cross-origin requests to the application's web routes.

### 23. Email Verification Disabled

- **File**: `app/Models/User.php:5`
- **Type**: Authentication Weakness
- **Description**: `MustVerifyEmail` is commented out (`// use Illuminate\Contracts\Auth\MustVerifyEmail;`). Users can register and immediately use the full application without verifying their email address. This enables account impersonation and spam account creation.

### 24. Missing Rate Limiting on State-Changing Web Endpoints

- **File**: `routes/web.php` (multiple routes)
- **Type**: Missing Rate Limiting
- **Description**: The following state-changing endpoints have no rate limiting:
  - `POST /products` — product creation spam
  - `POST /chat/conversations` — conversation flooding
  - `POST /chat/messages` — message flooding
  - `PATCH /products/{product}/mark-sold` — rapid state manipulation
  - `DELETE /products/{product}` — mass deletion
  - `POST /sellers/{seller}/follow` — follow/unfollow spam
  - `POST /chat/conversations/{conversation}/rate-seller` — review manipulation

### 25. No Content Security Policy

- **File**: `resources/views/app.blade.php`
- **Type**: Missing CSP Headers
- **Description**: The main Blade layout has no Content Security Policy meta tag or header. Inline scripts, external resources from any domain, and WebSocket connections have no origin restriction.

### 26. Inertia Shares Full User Model to Frontend

- **File**: `app/Http/Middleware/HandleInertiaRequests.php:49-53`
- **Type**: Information Disclosure
- **Description**: The entire `$user` object is shared via Inertia, which means all non-hidden Eloquent attributes (including `email`, `verification_status`, `avatar_path`, `created_at`, `updated_at`) are serialized and sent to the browser. If any sensitive fields are added to the model in the future, they'll be automatically exposed.

### 27. Missing Soft Deletes on Critical Models

- **Files**: `app/Models/Product.php`, `app/Models/Message.php`, `app/Models/Conversation.php`, `app/Models/Review.php`
- **Type**: Data Loss / Missing Soft Deletes
- **Description**: All critical business entities use hard deletes with `cascadeOnDelete`. When a user is deleted, ALL their products, conversations, messages, and reviews are permanently destroyed. In a marketplace:
  - Messages are evidence of transactions and agreements
  - Reviews represent permanent reputation data
  - Products with `cascadeOnDelete` from users means a banned user's scam listings vanish from history
  - Conversations contain negotiation records
  None of these models use `SoftDeletes`. Data is irrecoverable.

### 28. Race Condition in Conversation Creation

- **File**: `app/Http/Controllers/ChatController.php:321-330`
- **Type**: Race Condition (TOCTOU)
- **Description**: The code checks if a conversation exists (line 321) and then creates it (line 330) without a database lock or `firstOrCreate` atomic operation. Two simultaneous requests from the same buyer to the same seller could create duplicate conversations.

### 29. N+1 Notification Spam on Product Creation

- **File**: `app/Http/Controllers/ProductController.php:114-116`
- **Type**: Denial of Service
- **Description**: `$seller->followers()->each(function ($follower) use ($seller, $product) { $follower->notify(...); })` sends individual notifications to ALL followers. For a seller with thousands of followers, this creates a synchronous loop that could exhaust memory or time out. Notifications should be dispatched via queued jobs.

### 30. Unbounded Conversation List in Chat Index

- **File**: `app/Http/Controllers/ChatController.php:42-59`
- **Type**: Performance Issue
- **Description**: The `index()` method loads ALL conversations for a user without pagination. The summary relations include `messages` (latest message) and `buyer`/`seller` with aggregations, making this potentially very expensive for users with many conversations.

### 31. Missing CHECK Constraint on reviews.rating

- **File**: `database/migrations/2026_06_04_103353_create_reviews_table.php:19`
- **Type**: Missing Database Constraint
- **Description**: The `rating` column is `tinyInteger unsigned` with a comment `Rating from 1 to 5`, but there is no `CHECK` constraint to enforce this range at the database level. Any value from 0 to 255 can be stored.

### 32. Spoofable MIME Type for Chat Attachments

- **File**: `app/Http/Controllers/ChatController.php:456`
- **Type**: Input Validation Weakness
- **Description**: `$file->getClientMimeType()` is used to store the MIME type in the database. This value comes from the client's HTTP request and can be trivially spoofed. Use `$file->getMimeType()` which reads the actual file content.

### 33. Orphaned Files on Message/Conversation Deletion

- **File**: `app/Http/Controllers/ChatController.php:356-378, 633-652`
- **Type**: Resource Leak / Storage Abuse
- **Description**: When a conversation or message is deleted, the associated file attachments on the `public` disk are NOT deleted. Deleted files remain publicly accessible via their URLs and storage space is never reclaimed.

### 34. Partner Email Exposed in Chat

- **File**: `app/Http/Controllers/ChatController.php:883`
- **Type**: Information Disclosure / Privacy Violation
- **Description**: The conversation summary exposes `'partnerEmail' => $partner?->email ?? ''` to every authenticated user. This leaks the email address of the other party in every conversation to the frontend, which could violate privacy expectations and regulations (GDPR).

### 35. Email Change Without Password Re-confirmation

- **File**: `app/Http/Controllers/ProfileController.php:31-59`
- **Type**: Missing Authorization
- **Description**: The profile update endpoint allows changing the email address without requiring password re-confirmation. An attacker who gains access to a user's session can change the email address and potentially take over the account.

### 36. WebSocket Allows Non-TLS Fallback

- **File**: `resources/js/echo.js:1-16`
- **Type**: Insecure WebSocket Connection
- **Description**: The `forceTLS` flag defaults to `false` when `VITE_REVERB_SCHEME` is not set or is `http`. WebSocket connections will be made over unencrypted `ws://` instead of `wss://`, exposing real-time chat messages to network-level eavesdropping.

### 37. Client-Side Authorization Logic Easily Bypassed

- **File**: `resources/js/Pages/ProductPage.vue:23-26, 309-323`
- **Type**: Client-Side Authorization Bypass
- **Description**: Several critical operations rely solely on a `canEdit` boolean prop. While the server enforces permissions via Inertia route handling, the client-side logic can be manipulated via browser DevTools to temporarily expose UI elements.

### 38. URL Construction from User-Controlled Query Parameters

- **File**: `resources/js/Pages/ProductPage.vue:59-124`, `resources/js/Pages/ProductEdit.vue:38-51`
- **Type**: Open Redirect / Parameter Injection
- **Description**: The `backLink` and `editLink` computed properties construct URLs from query parameters that the user controls. A crafted URL could potentially inject unexpected query parameters.

### 39. Channel Authorization Doesn't Check Block State

- **File**: `routes/channels.php:10-18`
- **Type**: Authorization Inconsistency
- **Description**: The `chat.{conversationId}` channel correctly checks participant membership, but does NOT check if the user is blocked. A blocked user can still listen to the channel (blocking only prevents sending messages via the controller).

### 40. Broadcasting Events Block HTTP Response

- **Files**: All 5 Event classes in `app/Events/` (`MessageSent.php`, `MessageReactionUpdated.php`, `UnreadMessagesCountUpdated.php`, `MessagesRead.php`, `MessageDeleted.php`)
- **Type**: Performance Issue
- **Description**: All events use `ShouldBroadcastNow` which broadcasts synchronously. Under high load, this could cause request timeouts since broadcasting blocks the HTTP response. Should use `ShouldBroadcast` with queued broadcasting.

### 41. Queue `after_commit` Is `false`

- **File**: `config/queue.php:44,53,64,73`
- **Type**: Data Consistency Issue
- **Description**: All queue connections have `'after_commit' => false`. This means queued jobs (notifications, broadcasts) will be dispatched even if the database transaction rolls back, leading to broadcasts/notifications for failed operations.

### 42. Password Confirmation Timeout Too Long

- **File**: `config/auth.php:115`
- **Type**: Weak Security Configuration
- **Description**: `AUTH_PASSWORD_TIMEOUT` defaults to 10800 seconds (3 hours). For a marketplace with financial implications, this window is excessively long. Consider reducing to 1200-1800 seconds (20-30 minutes).

---

## LOW Findings (18)

### 43. `v-html` on Pagination Labels

- **Files**: `resources/js/Pages/Marketplace.vue:296,308`, `MyListings.vue:412,424`, `SavedItems.vue:244,256`, `Sellers/Show.vue:471,483`, `Sellers/Index.vue:321,333`
- **Type**: Cross-Site Scripting (XSS) Potential
- **Description**: The `v-html` directive renders `link.label` from pagination data. While Laravel's paginator labels are typically safe HTML, the pattern is fragile. If pagination label generation is ever customized to include user data, this becomes an XSS vector.

### 44. Sensitive Data in Inertia Page Props

- **Files**: `resources/js/Pages/ChatPage.vue`, `resources/js/contracts.js`
- **Type**: Sensitive Data Exposure
- **Description**: User emails (`partnerEmail`), numeric IDs (`currentUserId`), full user objects including email and avatar are embedded in the page JSON via Inertia props. Any client-side JavaScript (including injected scripts) has access to this data.

### 45. Sensitive Data in `localStorage`

- **Files**: `resources/js/app.js`, `resources/js/composables/useDemoBoosting.js`, `resources/js/utils/nativeLogout.js`
- **Type**: Data Exposure
- **Description**: Demo boost data with payment methods (GCash, Maya), expiry dates stored in localStorage. While demo data, any XSS vulnerability would have access to all localStorage data.

### 46. Global `window` Variable Exposure

- **Files**: `resources/js/app.js`, `resources/js/echo.js`, `resources/js/bootstrap.js`, `resources/js/Layouts/AuthenticatedLayout.vue`
- **Type**: Information Exposure
- **Description**: `window.Echo`, `window.Pusher`, `window.axios` (with CSRF cookie), and `window.__appOnlineUserIds` (array of all online user IDs) are exposed on the global object. Any script can access them.

### 47. No Frontend Rate Limiting on Message Send

- **Files**: `resources/js/Pages/ChatPage.vue:690-798`, `resources/js/Components/Chat/MessageInput.vue:523-550`
- **Type**: Race Condition / Spam
- **Description**: The `handleSend` function does not prevent rapid double-submission. The send button is not explicitly disabled during the async HTTP call. Multiple rapid messages create optimistic entries and fire concurrent HTTP requests.

### 48. Dead Code: CartController

- **File**: `app/Http/Controllers/CartController.php`
- **Type**: Dead Code
- **Description**: The `CartController` class exists but is NOT referenced in any route file. It is dead code that could confuse future developers. It also has no authentication middleware and stores only a session count (not actual cart items).

### 49. Dead Code: NewMessageNotification

- **File**: `app/Notifications/NewMessageNotification.php`
- **Type**: Dead Code
- **Description**: This notification class exists but is never dispatched anywhere in the codebase. The chat system uses `MessageSent` broadcast events instead.

### 50. Orphaned Database Tables

- **File**: `database/migrations/2026_03_16_074507_create_marketplace_core_tables.php:77-106`
- **Type**: Dead Schema / Maintenance Risk
- **Description**: The `ratings` table (superseded by `reviews`), `reports` table, and `student_verifications` table are created in the core migration but have no corresponding Eloquent models in `app/Models/`. Creates confusion and potential data inconsistencies.

### 51. Seeder Hardcoded Weak Password

- **Files**: `database/seeders/PreviewDataSeeder.php:29`, `database/seeders/DatabaseSeeder.php:26`
- **Type**: Insecure Default
- **Description**: The seed password is the literal string `'password'`. The `PreviewDataSeeder` outputs the password to the console. If run in staging or non-local environments, weak credentials are exposed.

### 52. `products.condition` Has No Database Constraint

- **File**: `database/migrations/2026_03_16_074507_create_marketplace_core_tables.php:32`
- **Type**: Missing Constraint / Potential XSS
- **Description**: The `condition` column is `string` with no enum or CHECK constraint. Any arbitrary string can be stored, which could cause XSS if rendered without escaping.

### 53. `verification_status` Has No Database Constraint

- **File**: `database/migrations/2026_03_16_074507_create_marketplace_core_tables.php:15`
- **Type**: Missing Constraint
- **Description**: `verification_status` is `string` with default `'pending'`. No CHECK constraint restricts values to valid states (`pending`, `verified`, `rejected`). Any arbitrary string can be stored.

### 54. Missing Fulltext Index on Products

- **File**: `database/migrations/2026_03_17_120000_add_performance_indexes.php`
- **Type**: Missing Index
- **Description**: No fulltext index on `products.title` or `products.description`. Search queries use `LIKE '%term%'` which cannot use B-tree indexes and degrades to full table scans.

### 55. Product Status Controllable at Creation

- **File**: `app/Http/Requests/StoreProductRequest.php:26`
- **Type**: Business Logic Flaw
- **Description**: Users can set `status` to `sold` or `reserved` when creating a product, bypassing intended product lifecycle flow. Products should start as `available` and only transition through explicit actions.

### 56. Default APP_URL Uses HTTP

- **File**: `.env.example:5`
- **Type**: Security Configuration
- **Description**: `APP_URL=http://127.0.0.1:8000` — if deployed without changing to HTTPS, all generated links (password reset, email verification) will use HTTP.

### 57. LOG_LEVEL Defaults to Debug

- **File**: `.env.example:20`
- **Type**: Information Disclosure
- **Description**: `LOG_LEVEL=debug` — In production, debug-level logs can contain sensitive information (user data, request parameters, database queries).

### 58. `MessageAttachment.original_name` Not Sanitized

- **File**: `app/Models/MessageAttachment.php:15`
- **Type**: Potential XSS / Path Traversal
- **Description**: `original_name` is the user-provided filename. If rendered in HTML without escaping, it could contain XSS payloads. If used in file system operations without sanitization, it could enable path traversal.

### 59. Missing WebSocket Error Handlers

- **Files**: `resources/js/Layouts/AuthenticatedLayout.vue:196-255`, `resources/js/Pages/ChatPage.vue:619`
- **Type**: Missing Error Boundaries
- **Description**: Echo subscription handlers do not include `.error()` handlers. If the WebSocket connection fails or authorization fails, there is no user-facing feedback. The application silently fails to receive real-time updates.

---

## Critical Findings Analysis (Detailed)

> Context: This is a final project / presentation system. Auto-verification (`verification_status` in `$fillable`) is intentional and has been removed from critical findings. Mass assignment for `sender_id` (Message) and `user_id` (Product) has been reviewed and confirmed safe.

---

### Finding #1: Chat Attachments on Public Disk — REAL BUG (Fix Recommended)

**The vulnerability:**
```php
// ChatController@send:450
$storedPath = $file->store('chat-attachments', 'public');
```

**What happens:**
1. User A uploads `transcript.pdf` to chat with User B
2. File stored at `storage/app/public/chat-attachments/a1b2c3d4.pdf`
3. The `public/storage` symlink makes it web-accessible
4. Anyone can download it at `http://yourdomain.com/storage/chat-attachments/a1b2c3d4.pdf` — no login required

**Concrete attack example:**
```
// Step 1: User A sends a file in chat
POST /chat/messages
attachments[0] = (uploaded "confidential.pdf")

// Step 2: File is stored publicly
// storage/app/public/chat-attachments/uuid-here.pdf

// Step 3: Attacker (or anyone) accesses it directly
GET http://your-project.com/storage/chat-attachments/uuid-here.pdf
// → Downloads the file. No authentication. No authorization.
```

**Impact for a presentation system:**
- If you demo chat with sample files, those files are publicly accessible
- Test data with personal info would be exposed
- Evaluators may check for this during code review

**Recommended fix:** Move to private disk + signed URL endpoint.

**Verdict:** Real vulnerability. Fix recommended even for a demo.

---

### Finding #2: Reverb WebSocket Wildcard Origins — LOW RISK (Optional Fix)

**The configuration:**
```php
// config/reverb.php:85
'allowed_origins' => ['*'],
```

**What this means:** Any website can connect to your Reverb WebSocket server. However:
- Reverb runs on `127.0.0.1:8080` (local dev) — an attacker needs to know this
- Channel authorization (`routes/channels.php`) checks conversation membership
- For a local demo, this is not exposed to the public internet

**Recommended fix (2 lines):** Make it env-driven:
```php
// config/reverb.php:85
'allowed_origins' => array_map('trim', explode(',', env('REVERB_ALLOWED_ORIGINS', 'http://127.0.0.1:8000'))),
```

**Verdict:** Low risk for a presentation system. Easy fix if desired.

---

## Top 10 Priority Fixes (Revised for Presentation System)

1. **Move chat attachments to `private` disk** with signed/temporary URLs — the only real critical vulnerability.

2. **Restrict Reverb `allowed_origins`** via env config — optional but easy (2-line change).

3. **Add message ownership check** in `ChatController::destroyMessage()` — verify `$message->sender_id === auth()->id()` before allowing deletion.

4. **Add `throttle` middleware** to registration, password reset, password confirmation, chat, follow, and notification routes.

5. **Escape LIKE wildcards** (`%` and `_`) in all search queries across 6+ files using `str_replace(['%', '_'], ['\\%', '\\_'], $search)`.

6. **Add security header middleware** — CSP, HSTS, X-Frame-Options, X-Content-Type-Options in `bootstrap/app.php`.

7. **Enable email verification** — uncomment `MustVerifyEmail` in `app/Models/User.php`. *(Note: Only if you need email verification; currently auto-verified by design.)*

8. **Add comprehensive test coverage** — Product CRUD, Chat system, Reviews, Notifications, and all Policy authorization rules are completely untested.

9. **Add `SoftDeletes`** to Product, Message, Conversation, and Review models to prevent permanent data loss and enable audit trails.

10. **Remove `password` from User `$fillable`** — defense-in-depth against future code that might mass-assign from user input.

---

## Positive Observations

The codebase also demonstrates several good security practices:

1. **CSRF protection is properly configured** — The Blade template includes `csrf_token()` meta tag, and axios is configured with `X-Requested-With: XMLHttpRequest`. All mutating Inertia requests automatically include CSRF tokens.

2. **No `eval()`, `document.write()`, or `innerHTML` usage** — The codebase does not use any of the most dangerous DOM APIs.

3. **No hardcoded secrets, API keys, or tokens in code** — Environment variables are used properly via `import.meta.env.VITE_*`.

4. **Strong input normalization** — The `contracts.js` type normalizers and composable functions properly coerce and validate data types before use.

5. **Proper cleanup in `onBeforeUnmount`** — Most components properly remove event listeners, clear timers, and revoke object URLs when unmounted.

6. **No direct `v-for` on user-controlled arrays without `:key`** — All `v-for` directives use proper `:key` bindings.

7. **No `window.open()` or `target="_blank"` without `rel="noopener"`** — The few `target="_blank"` instances include `rel="noopener noreferrer"`.

---

*This audit was generated on June 16, 2026. Findings should be triaged and addressed based on risk assessment and available resources.*
