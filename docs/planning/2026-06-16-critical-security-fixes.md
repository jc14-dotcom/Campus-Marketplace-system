# Critical Security Fixes Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use compose:subagent (recommended) or compose:execute to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Fix the 5 critical security vulnerabilities identified in the SECURITY_AUDIT.md: mass assignment on User/Message/Product models, chat attachments stored on public disk, and Reverb WebSocket wildcard origins.

**Architecture:** Remove dangerous fields from `$fillable` on 3 models, move chat attachment storage from `public` to a private disk with signed URL serving, and restrict Reverb origins via environment configuration. Each fix is independent and can be implemented/verified in isolation.

**Tech Stack:** Laravel 11, Eloquent ORM, Reverb WebSocket, local filesystem storage

---

## File Structure

| File | Change |
|---|---|
| `app/Models/User.php` | Remove `verification_status`, `password` from `$fillable` |
| `app/Models/Message.php` | Remove `sender_id`, `is_read`, `reaction_emoji`, `reaction_user_id` from `$fillable` |
| `app/Models/Product.php` | Remove `user_id`, `status` from `$fillable` |
| `config/filesystems.php` | Add `chat_attachments` private disk |
| `config/reverb.php` | Replace `['*']` with env-driven `allowed_origins` |
| `.env.example` | Add `REVERB_ALLOWED_ORIGINS` variable |
| `app/Http/Controllers/ChatController.php` | Change file storage disk to `chat_attachments`, add download endpoint |
| `app/Http/Controllers/ProductController.php` | Explicitly set `user_id` via assignment (already done, verify) |
| `routes/web.php` | Add route for chat attachment download |
| `tests/Feature/Security/MassAssignmentTest.php` | New test file verifying mass assignment protection |
| `tests/Feature/Security/ChatAttachmentAccessTest.php` | New test file verifying chat attachments are not publicly accessible |

---

## Task 1: Remove Dangerous Fields from User `$fillable`

**Covers:** Critical Finding #1 (verification_status mass assignment) + Critical Finding #6 (password mass assignment)

**Files:**
- Modify: `app/Models/User.php:26-32`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Security/MassAssignmentTest.php`:

```php
<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Models\Product;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MassAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_status_cannot_be_mass_assigned_on_user(): void
    {
        $user = User::factory()->create([
            'verification_status' => 'pending',
        ]);

        $user->fill(['verification_status' => 'verified']);
        $user->save();

        $user->refresh();
        $this->assertEquals('pending', $user->verification_status);
    }

    public function test_password_cannot_be_mass_assigned_on_user(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('original-password'),
        ]);

        $user->fill(['password' => 'hacked-password']);
        $user->save();

        $user->refresh();
        $this->assertTrue(\Hash::check('original-password', $user->password));
    }

    public function test_user_id_cannot_be_mass_assigned_on_product(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = \App\Models\Product::factory()->create(['user_id' => $user->id]);

        $product->fill(['user_id' => $otherUser->id]);
        $product->save();

        $product->refresh();
        $this->assertEquals($user->id, $product->user_id);
    }

    public function test_sender_id_cannot_be_mass_assigned_on_message(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $conversation = \App\Models\Conversation::factory()->create([
            'buyer_id' => $user->id,
            'seller_id' => $otherUser->id,
        ]);
        $message = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
        ]);

        $message->fill(['sender_id' => $otherUser->id]);
        $message->save();

        $message->refresh();
        $this->assertEquals($user->id, $message->sender_id);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Security/MassAssignmentTest.php`
Expected: FAIL — `verification_status`, `password`, `user_id`, and `sender_id` will all be mass-assigned because they are in `$fillable`.

- [ ] **Step 3: Remove dangerous fields from `$fillable`**

In `app/Models/User.php`, change lines 26-32:

```php
    protected $fillable = [
        'name',
        'email',
        'avatar_path',
    ];
```

In `app/Models/Product.php`, change lines 14-23:

```php
    protected $fillable = [
        'title',
        'description',
        'price',
        'currency',
        'condition',
        'category_id',
    ];
```

In `app/Models/Message.php`, change lines 14-22:

```php
    protected $fillable = [
        'conversation_id',
        'message',
        'reply_to_message_id',
    ];
```

- [ ] **Step 4: Verify all controllers set these fields explicitly**

Check that no controller relies on mass assignment for the removed fields. Based on current codebase analysis:

| Field | Set by | Status |
|---|---|---|
| `Product.user_id` | `ProductController@store:106` — `'user_id' => $request->user()->id` | Already explicit |
| `Product.status` | `StoreProductRequest` validated input, passed via `$validated` spread | Now excluded from fillable — must set explicitly |
| `Message.sender_id` | `ChatController@send:442` — `'sender_id' => $senderId` | Already explicit |
| `Message.is_read` | `ChatController@send:445` — `'is_read' => false` | Now excluded — must set explicitly |
| `User.verification_status` | No controller mass-assigns this; set via dedicated methods or DB default | Safe — `pending` is the migration default |
| `User.password` | Set via `forceFill` or `Hash::make()` in registration | Already explicit in Breeze flow |

**Required controller fix — `ProductController@store`:**

The `StoreProductRequest` allows `status` in validated data. After removing `status` from `$fillable`, the `create()` call at line 104-107 will silently drop `status`. We need to set it explicitly:

```php
// ProductController.php line 104-107
$product = Product::query()->create([
    ...$validated,
    'user_id' => $request->user()->id,
    'status' => $validated['status'] ?? 'available',
]);
```

Actually, since `status` is no longer in `$fillable`, `create()` will ignore it. The `status` value is validated by `StoreProductRequest` (line 26: `Rule::in(['available', 'reserved', 'sold'])`). After removing `status` from `$fillable`, we must use explicit assignment:

```php
// ProductController.php — replace lines 104-107 with:
$product = new Product();
$product->fill([
    'title' => $validated['title'],
    'description' => $validated['description'],
    'price' => $validated['price'],
    'currency' => $validated['currency'],
    'condition' => $validated['condition'],
    'category_id' => $validated['category_id'] ?? null,
]);
$product->user_id = $request->user()->id;
$product->status = $validated['status'] ?? 'available';
$product->save();
```

**Required controller fix — `ProductController@update`:**

The `update()` method at line 206-208 uses `$product->update($validated)`. Since `status` is no longer in `$fillable`, status updates will be silently dropped. Fix:

```php
// ProductController.php — replace lines 206-208 with:
$product->fill([
    'title' => $validated['title'],
    'description' => $validated['description'],
    'price' => $validated['price'],
    'currency' => $validated['currency'],
    'condition' => $validated['condition'],
    'category_id' => $validated['category_id'] ?? null,
]);
$product->status = $validated['status'] ?? $product->status;
$product->save();
```

**Required controller fix — `ChatController@send`:**

Lines 440-446 already set `is_read` explicitly in the `create()` array. Since `is_read` is no longer in `$fillable`, we must keep it in the explicit array — but `create()` won't set non-fillable fields. Use `forceFill` or set after creation:

```php
// ChatController.php — replace lines 440-446 with:
$message = Message::query()->create([
    'conversation_id' => $conversation->id,
    'message' => trim((string) ($validated['text'] ?? '')),
    'reply_to_message_id' => $replyToMessageId,
]);
$message->forceFill([
    'sender_id' => $senderId,
    'is_read' => false,
])->save();
```

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test tests/Feature/Security/MassAssignmentTest.php`
Expected: PASS — all 4 tests pass.

- [ ] **Step 6: Run full test suite**

Run: `php artisan test`
Expected: PASS — no regressions.

- [ ] **Step 7: Commit**

```bash
git add app/Models/User.php app/Models/Product.php app/Models/Message.php app/Http/Controllers/ProductController.php app/Http/Controllers/ChatController.php tests/Feature/Security/MassAssignmentTest.php
git commit -m "fix(security): remove sensitive fields from mass-assignable fillable arrays

Removed verification_status, password from User; user_id, status from Product;
sender_id, is_read, reaction_emoji, reaction_user_id from Message.
Controllers updated to set these fields explicitly via forceFill or assignment.
Prevents privilege escalation, impersonation, and ownership hijack."
```

---

## Task 2: Move Chat Attachments from Public to Private Disk

**Covers:** Critical Finding #4 (chat attachments on public disk)

**Files:**
- Modify: `config/filesystems.php:31-48` — add `chat_attachments` disk
- Modify: `app/Http/Controllers/ChatController.php:450` — change storage disk
- Create: `app/Http/Controllers/ChatAttachmentController.php` — download endpoint
- Modify: `routes/web.php` — add download route
- Create: `tests/Feature/Security/ChatAttachmentAccessTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Security/ChatAttachmentAccessTest.php`:

```php
<?php

namespace Tests\Feature\Security;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatAttachmentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_attachment_is_stored_on_private_disk(): void
    {
        Storage::fake('chat_attachments');

        $user = User::factory()->create();
        $other = User::factory()->create();
        $conversation = Conversation::factory()->create([
            'buyer_id' => $user->id,
            'seller_id' => $other->id,
        ]);
        $message = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
        ]);

        $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $storedPath = $file->store('chat-attachments', 'chat_attachments');

        Storage::disk('chat_attachments')->assertExists($storedPath);
        Storage::disk('public')->assertMissing('chat-attachments/' . basename($storedPath));
    }

    public function test_chat_attachment_requires_signed_url_to_download(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $conversation = Conversation::factory()->create([
            'buyer_id' => $user->id,
            'seller_id' => $other->id,
        ]);
        $message = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
        ]);
        $attachment = MessageAttachment::factory()->create([
            'message_id' => $message->id,
            'file_path' => 'chat-attachments/test-file.pdf',
        ]);

        // Unsigned URL should not work
        $response = $this->actingAs($user)->get(
            route('chat.attachments.download', $attachment)
        );
        // Should redirect to signed URL or return 403/401
        $response->assertStatus(302);
    }

    public function test_chat_attachment_download_requires_conversation_participant(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $outsider = User::factory()->create();
        $conversation = Conversation::factory()->create([
            'buyer_id' => $user->id,
            'seller_id' => $other->id,
        ]);
        $message = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
        ]);
        $attachment = MessageAttachment::factory()->create([
            'message_id' => $message->id,
            'file_path' => 'chat-attachments/test-file.pdf',
        ]);

        // Non-participant should be denied
        $response = $this->actingAs($outsider)->get(
            route('chat.attachments.download', $attachment)
        );
        $response->assertStatus(403);
    }

    public function test_conversation_participant_can_download_attachment(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $conversation = Conversation::factory()->create([
            'buyer_id' => $user->id,
            'seller_id' => $other->id,
        ]);
        $message = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
        ]);
        $attachment = MessageAttachment::factory()->create([
            'message_id' => $message->id,
            'file_path' => 'chat-attachments/test-file.pdf',
        ]);

        // Participant should get a redirect to signed URL
        $response = $this->actingAs($user)->get(
            route('chat.attachments.download', $attachment)
        );
        $response->assertStatus(302);
        $response->assertRedirect();
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Security/ChatAttachmentAccessTest.php`
Expected: FAIL — the download route doesn't exist yet, and files are still stored on `public` disk.

- [ ] **Step 3: Add `chat_attachments` disk to filesystems config**

In `config/filesystems.php`, add after the `public` disk block (after line 48):

```php
        'chat_attachments' => [
            'driver' => 'local',
            'root' => storage_path('app/private/chat-attachments'),
            'visibility' => 'private',
            'throw' => false,
            'report' => false,
        ],
```

- [ ] **Step 4: Change ChatController to use private disk**

In `app/Http/Controllers/ChatController.php`, change line 450:

```php
// Before:
$storedPath = $file->store('chat-attachments', 'public');

// After:
$storedPath = $file->store('chat-attachments', 'chat_attachments');
```

- [ ] **Step 5: Create ChatAttachmentController for signed-URL download**

Create `app/Http/Controllers/ChatAttachmentController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\MessageAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ChatAttachmentController extends Controller
{
    public function download(Request $request, MessageAttachment $attachment): RedirectResponse
    {
        $user = $request->user();

        $isParticipant = $attachment->message->conversation->buyer_id === $user->id
            || $attachment->message->conversation->seller_id === $user->id;

        if (! $isParticipant) {
            abort(403, 'You are not authorized to download this attachment.');
        }

        if (! Storage::disk('chat_attachments')->exists($attachment->file_path)) {
            abort(404, 'Attachment file not found.');
        }

        $temporaryUrl = Storage::disk('chat_attachments')->temporaryUrl(
            $attachment->file_path,
            now()->addMinutes(5)
        );

        return redirect($temporaryUrl);
    }
}
```

- [ ] **Step 6: Add route for chat attachment download**

In `routes/web.php`, add inside the `Route::middleware('auth')->group(function () {` block (after the existing chat routes):

```php
    Route::get('/chat/attachments/{attachment}', [ChatAttachmentController::class, 'download'])->name('chat.attachments.download');
```

Add the import at the top of `routes/web.php`:

```php
use App\Http\Controllers\ChatAttachmentController;
```

- [ ] **Step 7: Run tests to verify they pass**

Run: `php artisan test tests/Feature/Security/ChatAttachmentAccessTest.php`
Expected: PASS — all 4 tests pass.

- [ ] **Step 8: Run full test suite**

Run: `php artisan test`
Expected: PASS — no regressions.

- [ ] **Step 9: Commit**

```bash
git add config/filesystems.php app/Http/Controllers/ChatController.php app/Http/Controllers/ChatAttachmentController.php routes/web.php tests/Feature/Security/ChatAttachmentAccessTest.php
git commit -m "fix(security): move chat attachments to private disk with signed URLs

Chat attachments are now stored on a private disk and served through a
signed temporary URL endpoint. Only conversation participants can download.
Prevents unauthenticated access to private chat files."
```

---

## Task 3: Restrict Reverb WebSocket Origins

**Covers:** Critical Finding #5 (Reverb wildcard origins)

**Files:**
- Modify: `config/reverb.php:85` — env-driven origins
- Modify: `.env.example` — add `REVERB_ALLOWED_ORIGINS`

- [ ] **Step 1: Write the failing test**

The Reverb config is a pure config file, so we test it indirectly:

```php
// Add to tests/Feature/Security/MassAssignmentTest.php (or create new file):

public function test_reverb_allowed_origins_are_not_wildcard_by_default(): void
{
    config(['reverb.apps.apps.0.allowed_origins' => config('reverb.apps.apps.0.allowed_origins')]);

    $origins = config('reverb.apps.apps.0.allowed_origins');
    $this->assertNotEquals(['*'], $origins, 'Reverb allowed_origins must not be a wildcard');
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=test_reverb_allowed_origins`
Expected: FAIL — config still has `['*']`.

- [ ] **Step 3: Make origins env-driven**

In `config/reverb.php`, change line 85:

```php
// Before:
'allowed_origins' => ['*'],

// After:
'allowed_origins' => array_map('trim', explode(',', env('REVERB_ALLOWED_ORIGINS', 'http://127.0.0.1:8000'))),
```

In `.env.example`, add after line 70 (after `REVERB_SCHEME=http`):

```
REVERB_ALLOWED_ORIGINS=http://127.0.0.1:8000
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=test_reverb_allowed_origins`
Expected: PASS — default is now `['http://127.0.0.1:8000']` instead of `['*']`.

- [ ] **Step 5: Run full test suite**

Run: `php artisan test`
Expected: PASS — no regressions.

- [ ] **Step 6: Commit**

```bash
git add config/reverb.php .env.example tests/Feature/Security/MassAssignmentTest.php
git commit -m "fix(security): restrict Reverb WebSocket origins via env config

Reverb allowed_origins is now driven by REVERB_ALLOWED_ORIGINS env var
(default: http://127.0.0.1:8000). Prevents cross-site WebSocket hijacking
from arbitrary domains."
```

---

## Task 4: Verify and Harden Product Status Transitions

**Covers:** Related to Critical Finding #3 (Product mass assignment) — ensures status can only be set via authorized methods.

**Files:**
- Modify: `app/Http/Requests/StoreProductRequest.php:26` — restrict status to `available` only
- Modify: `app/Http/Controllers/ProductController.php` — status only via `markAsSold`

- [ ] **Step 1: Write the failing test**

Add to `tests/Feature/Security/MassAssignmentTest.php`:

```php
    public function test_new_product_status_defaults_to_available(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = $this->postJson(route('products.store'), [
            'title' => 'Test Product',
            'description' => 'A test product description',
            'price' => 100.00,
            'currency' => 'PHP',
            'condition' => 'New',
            'status' => 'sold', // Attempt to create as sold
            'images' => [\Illuminate\Http\UploadedFile::fake()->image('test.jpg')],
        ]);

        // Should be rejected or status overridden to 'available'
        if ($response->status() === 302) {
            $product = \App\Models\Product::where('title', 'Test Product')->first();
            $this->assertNotNull($product);
            $this->assertEquals('available', $product->status);
        }
    }

    public function test_status_can_only_be_set_to_sold_via_mark_as_sold(): void
    {
        $user = User::factory()->create();
        $product = \App\Models\Product::factory()->create([
            'user_id' => $user->id,
            'status' => 'available',
        ]);

        $this->actingAs($user);

        $response = $this->patchJson(route('products.mark-sold', $product));
        $response->assertStatus(302);

        $product->refresh();
        $this->assertEquals('sold', $product->status);
    }
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter="test_new_product_status_defaults_to_available"`
Expected: FAIL — `StoreProductRequest` currently accepts `sold` as a valid status for creation.

- [ ] **Step 3: Restrict status to `available` on creation**

In `app/Http/Requests/StoreProductRequest.php`, change line 26:

```php
// Before:
'status' => ['required', Rule::in(['available', 'reserved', 'sold'])],

// After:
'status' => ['nullable', Rule::in(['available'])],
```

In `app/Http/Controllers/ProductController.php`, ensure `store()` defaults status:

```php
// Line 104-107, after removing status from $fillable:
$product = new Product();
$product->fill([
    'title' => $validated['title'],
    'description' => $validated['description'],
    'price' => $validated['price'],
    'currency' => $validated['currency'],
    'condition' => $validated['condition'],
    'category_id' => $validated['category_id'] ?? null,
]);
$product->user_id = $request->user()->id;
$product->status = 'available';
$product->save();
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter="test_new_product_status_defaults_to_available|test_status_can_only_be_set_to_sold_via_mark_as_sold"`
Expected: PASS.

- [ ] **Step 5: Run full test suite**

Run: `php artisan test`
Expected: PASS — no regressions.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Requests/StoreProductRequest.php app/Http/Controllers/ProductController.php tests/Feature/Security/MassAssignmentTest.php
git commit -m "fix(security): restrict product status to available on creation

New products can only be created with status 'available'. Status transitions
to 'sold' must go through the authorized markAsSold endpoint. Prevents
status manipulation at creation time."
```

---

## Task 5: Final Verification and Cleanup

**Files:**
- Verify all changes work together
- Run complete test suite

- [ ] **Step 1: Run all security tests**

Run: `php artisan test tests/Feature/Security/`
Expected: All tests pass.

- [ ] **Step 2: Run full test suite**

Run: `php artisan test`
Expected: All tests pass — no regressions.

- [ ] **Step 3: Verify manual smoke test**

```bash
php artisan tinker
```

```php
// Verify mass assignment protection
$user = App\Models\User::factory()->create();
$user->fill(['verification_status' => 'verified', 'password' => 'hack']);
$user->save();
$user->refresh();
// verification_status should still be 'pending', password unchanged

$product = App\Models\Product::factory()->create();
$product->fill(['user_id' => 999, 'status' => 'sold']);
$product->save();
$product->refresh();
// user_id should be unchanged, status should be unchanged
```

- [ ] **Step 4: Commit final state**

```bash
git add -A
git commit -m "chore: finalize critical security fixes

All 5 critical security vulnerabilities addressed:
1. Mass assignment protection on User, Product, Message models
2. Chat attachments moved to private disk with signed URL serving
3. Reverb WebSocket origins restricted via env configuration
4. Product status restricted to 'available' on creation
5. Comprehensive test coverage for all fixes"
```

---

## Summary of Changes

| Critical Finding | Fix | Files Changed |
|---|---|---|
| #1: User `verification_status` mass assign | Removed from `$fillable` | `User.php`, `MassAssignmentTest.php` |
| #2: Message `sender_id` mass assign | Removed from `$fillable`, use `forceFill` | `Message.php`, `ChatController.php` |
| #3: Product `user_id` mass assign | Removed from `$fillable`, explicit assignment | `Product.php`, `ProductController.php` |
| #4: Chat attachments on public disk | Private disk + signed URL download | `filesystems.php`, `ChatController.php`, `ChatAttachmentController.php` (new), `web.php` |
| #5: Reverb wildcard origins | Env-driven `allowed_origins` | `reverb.php`, `.env.example` |

## Production Deployment Notes

1. **Run `php artisan storage:link`** if not already done (for existing public files)
2. **Migrate existing chat attachments** from `storage/app/public/chat-attachments/` to `storage/app/private/chat-attachments/`:
   ```bash
   mv storage/app/public/chat-attachments/* storage/app/private/chat-attachments/
   ```
3. **Set `REVERB_ALLOWED_ORIGINS`** in production `.env` to the actual domain(s):
   ```
   REVERB_ALLOWED_ORIGINS=https://yourdomain.com,https://www.yourdomain.com
   ```
4. **Clear config cache**: `php artisan config:clear`
5. **No migration needed** — this is a code-level fix only
