# Campus Marketplace - Current System Architecture (March 31, 2026)

## 1) Product Scope
- Campus-only second-hand marketplace.
- Buyer and seller negotiation is done through in-app chat.
- Payments and meetups happen outside the platform.

## 2) Technology Stack
- Backend: Laravel 12, PHP 8.3
- Frontend: Inertia.js, Vue 3, Vite, Tailwind CSS, Flowbite
- Database: MySQL (primary), SQLite (optional test setup)
- Realtime: Laravel Reverb and Echo
- Authentication: Laravel Breeze
- RBAC: spatie/laravel-permission

## 3) Architecture Style
The system follows a layered Laravel architecture:
- Controllers: request orchestration and response shaping
- Services: domain/business logic
- Policies: authorization rules
- Models: Eloquent domain entities and relations
- Events/channels: realtime chat propagation

## 4) Implemented Core Domains
### Marketplace
- Product CRUD, image upload, browse/search/filter, wishlist save and unsave.

### Messaging
- Participant-based conversations (`buyer_id`, `seller_id`).
- One conversation per participant pair (normalized participant IDs).
- Message reactions, replies, forwarding, reporting, and attachment support.
- Unread counters with realtime broadcasting.

### Seller Discovery and Follow
- Seller directory page with search and ranked listing.
- Seller profile page with seller-specific listing filters.
- Follow and unfollow API with persistence in `user_follows`.
- Seller action entry points from product and sellers pages:
  - follow/unfollow
  - open chat
  - open seller profile

### User Blocking
- Block state is enforced in follow and message actions.

## 5) Key Backend Components
Controllers:
- `ProductController`
- `ChatController`
- `SellerController`
- `FollowController`

Services:
- `SellerService`
- `FollowService`

Policies:
- `ProductPolicy`
- `ConversationPolicy`
- `SellerPolicy`

## 6) Database Design (Current)
Core tables include:
- `users`, `roles`, `permissions`, `model_has_roles`, `role_has_permissions`
- `products`, `product_images`, `categories`
- `conversations`, `messages`, `message_attachments`, `message_reactions`
- `wishlists`
- `user_blocks`
- `user_follows`
- `student_verifications`, `ratings`, `reports`
- Laravel infrastructure tables (`sessions`, `cache`, `jobs`, and related tables)

### Follow Table
`user_follows`
- `id`
- `follower_id` -> `users.id`
- `following_id` -> `users.id`
- timestamps
- unique key: (`follower_id`, `following_id`)

## 7) Runtime Troubleshooting Note
If `/sellers` throws "Table 'marketplace.user_follows' doesn't exist":
- Run `php artisan migrate`

If migration history and schema are out of sync:
- Run `php artisan migrate:rollback --step=1`
- Run `php artisan migrate`

To verify table presence in MySQL:
- `SHOW TABLES LIKE 'user_follows';`

## 8) Frontend Navigation and UX
- Navigation label changed from "Best Sellers" to "Sellers".
- Sellers flow supports:
  - directory search
  - seller profile and listing filtering
  - follow toggle
  - message seller
- Product page seller card now reflects live follow state and follower count.

## 9) Authorization Strategy
- Controllers call `authorize(...)` for protected actions.
- Policy classes define product, conversation, and seller rules.
- Base controller includes `AuthorizesRequests` and `ValidatesRequests`.

## 10) Realtime and Chat Context
- Chat remains participant-based.
- Seller and product entry points can pass inquiry context.
- Chat composer supports prefill text for inquiry bootstrap.

## 11) Validation Snapshot
- Static diagnostics: clean
- Frontend production build: passing
- Seller and follow feature tests: passing in MySQL test DB
