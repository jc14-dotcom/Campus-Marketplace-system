<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\MessageReaction;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Models\UserFollow;
use App\Models\Wishlist;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class PreviewDataSeeder extends Seeder
{
    private const VIEWER_NAME = 'Alex Rivera';
    private const VIEWER_EMAIL = 'alex.rivera@campusmarket.local';
    private const SEED_EMAIL_DOMAIN = '@campusmarket.local';
    private const PREVIEW_FILE_ROOT = 'preview';

    private string $previewPassword = '';

    public function run(): void
    {
        $this->previewPassword = env('PREVIEW_PASSWORD') ?: Str::random(24);

        $categoryLookup = Category::query()
            ->pluck('id', 'name');

        if ($categoryLookup->isEmpty()) {
            $this->command?->warn('Preview seeding skipped because no categories exist. Run CategorySeeder first.');
            return;
        }

        $mediaLibrary = $this->prepareMediaLibrary();

        $viewer = $this->createViewer($mediaLibrary['avatars'][0] ?? null);
        $sellers = $this->createSellers(collect($mediaLibrary['avatars'])->slice(1)->values());

        [$sellerProductsBySellerId, $sellerProducts] = $this->createSellerProducts(
            $sellers,
            $categoryLookup,
            $mediaLibrary['productImagesByCategory']
        );

        $viewerProducts = $this->createViewerProducts($viewer, $categoryLookup, $mediaLibrary['productImagesByCategory']);

        $this->createFollowGraph($viewer, $sellers);
        $this->createWishlists($viewer, $sellerProducts);

        $this->createConversationsAndMessages(
            $viewer,
            $sellers,
            $sellerProductsBySellerId,
            $mediaLibrary['chatFiles'],
            $mediaLibrary['productImagesByCategory']
        );

        if ($this->command) {
            $previewUserCount = User::query()
                ->where('email', 'like', '%'.self::SEED_EMAIL_DOMAIN)
                ->count();

            $previewProductCount = Product::query()
                ->whereHas('user', fn ($query) => $query->where('email', 'like', '%'.self::SEED_EMAIL_DOMAIN))
                ->count();

            $previewConversationCount = Conversation::query()
                ->whereHas('buyer', fn ($query) => $query->where('email', 'like', '%'.self::SEED_EMAIL_DOMAIN))
                ->orWhereHas('seller', fn ($query) => $query->where('email', 'like', '%'.self::SEED_EMAIL_DOMAIN))
                ->count();

            $this->command->info(sprintf(
                'Preview data ready. Users: %d, products: %d, conversations: %d, viewer products: %d.',
                $previewUserCount,
                $previewProductCount,
                $previewConversationCount,
                $viewerProducts->count(),
            ));
            $this->command->line('Preview login: '.self::VIEWER_EMAIL.' / '.$this->previewPassword);
        }
    }

    /**
     * @return array{avatars: array<int, string>, productImagesByCategory: array<string, array<int, string>>, chatFiles: array<int, array<string, mixed>>}
     */
    private function prepareMediaLibrary(): array
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory(self::PREVIEW_FILE_ROOT.'/avatars');
        $disk->makeDirectory(self::PREVIEW_FILE_ROOT.'/products');
        $disk->makeDirectory(self::PREVIEW_FILE_ROOT.'/chat');

        $avatarPaths = [];
        foreach ($this->avatarImageUrls() as $index => $url) {
            $avatarPaths[] = $this->downloadImageWithFallback(
                $url,
                sprintf(self::PREVIEW_FILE_ROOT.'/avatars/avatar-%02d', $index + 1),
                'Avatar '.($index + 1)
            );
        }

        $productImagePathsByCategory = [];
        foreach ($this->productImageUrlsByCategory() as $category => $urls) {
            $categorySlug = Str::slug($category);
            $paths = [];

            foreach ($urls as $index => $url) {
                $paths[] = $this->downloadImageWithFallback(
                    $url,
                    sprintf(self::PREVIEW_FILE_ROOT.'/products/%s-%02d', $categorySlug, $index + 1),
                    $category.' '.($index + 1)
                );
            }

            $productImagePathsByCategory[$category] = array_values(array_unique($paths));
        }

        $chatFiles = [
            $this->createChatTextFile(
                'meetup-checklist.txt',
                "Meetup checklist:\n- Library gate\n- 4:30 PM\n- Bring exact change"
            ),
            $this->createChatTextFile(
                'payment-options.txt',
                "Accepted payment:\n- Cash\n- GCash\n- Bank transfer"
            ),
            $this->createChatTextFile(
                'shipping-note.txt',
                "Shipping note:\nItem can be dropped at Student Center before 3 PM."
            ),
        ];

        return [
            'avatars' => $avatarPaths,
            'productImagesByCategory' => $productImagePathsByCategory,
            'chatFiles' => $chatFiles,
        ];
    }

    private function createViewer(?string $avatarPath): User
    {
        $viewer = User::query()->create([
            'name' => self::VIEWER_NAME,
            'email' => self::VIEWER_EMAIL,
            'avatar_path' => $avatarPath,
            'verification_status' => 'verified',
            'email_verified_at' => now(),
            'password' => Hash::make($this->previewPassword),
        ]);

        $viewer->assignRole('Student');

        return $viewer;
    }

    /**
     * @param Collection<int, string> $avatarPaths
     * @return Collection<int, User>
     */
    private function createSellers(Collection $avatarPaths): Collection
    {
        $sellerNames = [
            'Ariane Dela Cruz',
            'Miguel Santos',
            'Patricia Lim',
            'Noel Villanueva',
            'Rica Bautista',
            'Ethan Navarro',
            'Kylie Ramos',
            'Jerome Castillo',
            'Dianne Mendoza',
            'Paolo Torres',
            'Selene Cabrera',
            'Ivan Mercado',
        ];

        return collect($sellerNames)
            ->values()
            ->map(function (string $name, int $index) use ($avatarPaths) {
                $avatarPath = $avatarPaths->get($index % max(1, $avatarPaths->count()));

                $seller = User::query()->create([
                    'name' => $name,
                    'email' => sprintf('seller%02d@campusmarket.local', $index + 1),
                    'avatar_path' => $avatarPath,
                    'verification_status' => 'verified',
                    'email_verified_at' => now(),
                    'password' => Hash::make($this->previewPassword),
                ]);

                $seller->assignRole('Student');

                return $seller;
            });
    }

    /**
     * @param Collection<string, int> $categoryLookup
     * @param array<string, array<int, string>> $productImagesByCategory
     * @return array{0: array<int, array<int, Product>>, 1: Collection<int, Product>}
     */
    private function createSellerProducts(Collection $sellers, Collection $categoryLookup, array $productImagesByCategory): array
    {
        $blueprints = $this->productBlueprints();
        $statusCycle = ['available', 'available', 'available', 'reserved', 'available', 'sold'];
        $blueprintCount = count($blueprints);

        $productsBySellerId = [];
        $allProducts = collect();
        $globalIndex = 0;

        foreach ($sellers->values() as $sellerIndex => $seller) {
            for ($slot = 0; $slot < 4; $slot++) {
                $blueprint = $blueprints[($sellerIndex * 4 + $slot) % $blueprintCount];
                $status = $statusCycle[$globalIndex % count($statusCycle)];
                $categoryId = $this->resolveCategoryId($categoryLookup, $blueprint['category']);

                $product = Product::query()->create([
                    'user_id' => (int) $seller->id,
                    'category_id' => $categoryId,
                    'title' => sprintf('%s %02d', $blueprint['title'], $globalIndex + 1),
                    'description' => $blueprint['description'],
                    'price' => (float) ($blueprint['price'] + (($sellerIndex % 4) * 35) + ($slot * 10)),
                    'currency' => 'PHP',
                    'condition' => $blueprint['condition'],
                    'status' => $status,
                ]);

                $this->attachProductImages($product, $productImagesByCategory, (string) $blueprint['category'], $globalIndex);

                $productsBySellerId[(int) $seller->id][] = $product;
                $allProducts->push($product);

                $globalIndex++;
            }
        }

        return [$productsBySellerId, $allProducts];
    }

    /**
     * @param Collection<string, int> $categoryLookup
     * @param array<string, array<int, string>> $productImagesByCategory
     * @return Collection<int, Product>
     */
    private function createViewerProducts(User $viewer, Collection $categoryLookup, array $productImagesByCategory): Collection
    {
        $viewerListings = [
            ['title' => 'Graphing Calculator FX-991ES', 'category' => 'Gadgets & Devices', 'price' => 950, 'condition' => 'Good', 'status' => 'available'],
            ['title' => 'Dorm Table Fan', 'category' => 'Dorm & Living Essentials', 'price' => 420, 'condition' => 'Good', 'status' => 'available'],
            ['title' => 'Campus Hoodie Navy', 'category' => 'Uniforms & School Apparel', 'price' => 650, 'condition' => 'Like New', 'status' => 'reserved'],
            ['title' => 'Used Programming Textbook Bundle', 'category' => 'Books & Reviewers', 'price' => 750, 'condition' => 'Fair', 'status' => 'sold'],
            ['title' => 'Mini Bluetooth Speaker', 'category' => 'Gadgets & Devices', 'price' => 580, 'condition' => 'Good', 'status' => 'available'],
            ['title' => 'Backpack with Laptop Sleeve', 'category' => 'Bags & Accessories', 'price' => 690, 'condition' => 'Good', 'status' => 'available'],
        ];

        return collect($viewerListings)->values()->map(function (array $listing, int $index) use ($viewer, $categoryLookup, $productImagesByCategory) {
            $product = Product::query()->create([
                'user_id' => (int) $viewer->id,
                'category_id' => $this->resolveCategoryId($categoryLookup, (string) $listing['category']),
                'title' => (string) $listing['title'],
                'description' => 'Personal listing uploaded for marketplace screenshots.',
                'price' => (float) $listing['price'],
                'currency' => 'PHP',
                'condition' => (string) $listing['condition'],
                'status' => (string) $listing['status'],
            ]);

            $this->attachProductImages($product, $productImagesByCategory, (string) $listing['category'], 200 + $index);

            return $product;
        });
    }

    private function createFollowGraph(User $viewer, Collection $sellers): void
    {
        $sellerList = $sellers->values();

        $sellerList->take(8)->each(function (User $seller) use ($viewer) {
            UserFollow::query()->firstOrCreate([
                'follower_id' => (int) $viewer->id,
                'following_id' => (int) $seller->id,
            ]);
        });

        $count = $sellerList->count();
        foreach ($sellerList as $index => $seller) {
            if ($count <= 1) {
                break;
            }

            $nextSeller = $sellerList->get(($index + 1) % $count);
            if ($nextSeller && (int) $nextSeller->id !== (int) $seller->id) {
                UserFollow::query()->firstOrCreate([
                    'follower_id' => (int) $seller->id,
                    'following_id' => (int) $nextSeller->id,
                ]);
            }

            if ($index % 3 === 0) {
                $altSeller = $sellerList->get(($index + 4) % $count);
                if ($altSeller && (int) $altSeller->id !== (int) $seller->id) {
                    UserFollow::query()->firstOrCreate([
                        'follower_id' => (int) $seller->id,
                        'following_id' => (int) $altSeller->id,
                    ]);
                }
            }
        }
    }

    private function createWishlists(User $viewer, Collection $sellerProducts): void
    {
        $wishlistProducts = $sellerProducts
            ->filter(fn (Product $product) => (string) $product->status === 'available')
            ->take(18)
            ->values();

        foreach ($wishlistProducts as $product) {
            Wishlist::query()->firstOrCreate([
                'user_id' => (int) $viewer->id,
                'product_id' => (int) $product->id,
            ]);
        }
    }

    /**
     * @param array<int, array<int, Product>> $productsBySellerId
     * @param array<int, array<string, mixed>> $chatFiles
     * @param array<string, array<int, string>> $productImagesByCategory
     */
    private function createConversationsAndMessages(
        User $viewer,
        Collection $sellers,
        array $productsBySellerId,
        array $chatFiles,
        array $productImagesByCategory
    ): void {
        $chatSellers = $sellers->take(8)->values();

        foreach ($chatSellers as $conversationIndex => $seller) {
            $sellerProducts = collect($productsBySellerId[(int) $seller->id] ?? []);
            /** @var Product|null $product */
            $product = $sellerProducts->first(fn (Product $item) => (string) $item->status === 'available')
                ?? $sellerProducts->first();

            if (! $product) {
                continue;
            }

            $conversation = Conversation::query()->create([
                'product_id' => (int) $product->id,
                'buyer_id' => (int) $viewer->id,
                'seller_id' => (int) $seller->id,
            ]);

            $script = $this->buildConversationScript((string) $product->title, $conversationIndex);

            $lastSellerLineIndex = -1;
            foreach ($script as $lineIndex => $line) {
                if ($line['sender'] === 'seller') {
                    $lastSellerLineIndex = $lineIndex;
                }
            }

            $baseTimestamp = now()->subDays(max(1, 9 - $conversationIndex))->setTime(8 + ($conversationIndex % 4), 10);
            $createdMessages = collect();

            foreach ($script as $lineIndex => $line) {
                $senderId = $line['sender'] === 'seller'
                    ? (int) $seller->id
                    : (int) $viewer->id;

                $isRead = true;
                if (
                    $line['sender'] === 'seller'
                    && $conversationIndex % 2 === 0
                    && $lineIndex === $lastSellerLineIndex
                ) {
                    $isRead = false;
                }

                $timestamp = $baseTimestamp->copy()->addMinutes(($lineIndex * 11) + (($conversationIndex % 3) * 2));

                $message = Message::query()->create([
                    'conversation_id' => (int) $conversation->id,
                    'sender_id' => $senderId,
                    'message' => (string) $line['text'],
                    'is_read' => $isRead,
                ]);

                $message->forceFill([
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ])->saveQuietly();

                $createdMessages->push($message);
            }

            $replyTarget = $createdMessages->first(fn (Message $message) => (int) $message->sender_id === (int) $seller->id);
            if ($replyTarget) {
                $replyTime = $baseTimestamp->copy()->addMinutes(120 + ($conversationIndex * 4));

                $replyMessage = Message::query()->create([
                    'conversation_id' => (int) $conversation->id,
                    'sender_id' => (int) $viewer->id,
                    'message' => 'Thanks! Noted on the meetup details.',
                    'reply_to_message_id' => (int) $replyTarget->id,
                    'is_read' => true,
                ]);

                $replyMessage->forceFill([
                    'created_at' => $replyTime,
                    'updated_at' => $replyTime,
                ])->saveQuietly();

                $createdMessages->push($replyMessage);
            }

            $this->attachConversationFiles($createdMessages, $chatFiles, $productImagesByCategory, $conversationIndex);
            $this->seedMessageReactions($createdMessages, $viewer, $seller, $conversationIndex);

            $latestMessage = $createdMessages->sortByDesc('created_at')->first();
            if ($latestMessage) {
                $conversation->forceFill([
                    'updated_at' => $latestMessage->created_at,
                ])->saveQuietly();
            }
        }
    }

    /**
     * @param Collection<int, Message> $createdMessages
     * @param array<int, array<string, mixed>> $chatFiles
     * @param array<string, array<int, string>> $productImagesByCategory
     */
    private function attachConversationFiles(
        Collection $createdMessages,
        array $chatFiles,
        array $productImagesByCategory,
        int $conversationIndex
    ): void {
        /** @var Message|null $textAttachmentMessage */
        $textAttachmentMessage = $createdMessages->get(2);
        $chatFile = $chatFiles[$conversationIndex % max(1, count($chatFiles))] ?? null;

        if ($textAttachmentMessage && is_array($chatFile)) {
            MessageAttachment::query()->create([
                'message_id' => (int) $textAttachmentMessage->id,
                'original_name' => (string) $chatFile['name'],
                'file_path' => (string) $chatFile['path'],
                'mime_type' => (string) $chatFile['mime'],
                'file_size' => (int) $chatFile['size'],
            ]);
        }

        $imagePool = collect($productImagesByCategory)
            ->flatten(1)
            ->filter(fn ($path) => is_string($path) && $path !== '')
            ->values()
            ->all();

        if ($imagePool === []) {
            return;
        }

        /** @var Message|null $imageAttachmentMessage */
        $imageAttachmentMessage = $createdMessages->get(4);
        if (! $imageAttachmentMessage) {
            return;
        }

        $imagePath = $imagePool[$conversationIndex % count($imagePool)];
        $disk = Storage::disk('public');

        $mimeType = match (strtolower(pathinfo($imagePath, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'image/jpeg',
        };
        $fileSize = (int) ($disk->size($imagePath) ?: 0);

        MessageAttachment::query()->create([
            'message_id' => (int) $imageAttachmentMessage->id,
            'original_name' => sprintf('item-photo-%02d.%s', $conversationIndex + 1, $this->extensionFromMime($mimeType)),
            'file_path' => $imagePath,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
        ]);
    }

    /**
     * @param Collection<int, Message> $messages
     */
    private function seedMessageReactions(Collection $messages, User $viewer, User $seller, int $conversationIndex): void
    {
        if (! Schema::hasTable('message_reactions')) {
            return;
        }

        $reactionTarget = $messages->first(fn (Message $message) => (int) $message->sender_id === (int) $seller->id);
        if (! $reactionTarget) {
            return;
        }

        $emojis = ['👍', '🔥', '✅', '👏', '🤝', '🙂'];
        $viewerEmoji = $emojis[$conversationIndex % count($emojis)];
        $sellerEmoji = $emojis[($conversationIndex + 2) % count($emojis)];

        MessageReaction::query()->updateOrCreate([
            'message_id' => (int) $reactionTarget->id,
            'user_id' => (int) $viewer->id,
        ], [
            'emoji' => $viewerEmoji,
        ]);

        MessageReaction::query()->updateOrCreate([
            'message_id' => (int) $reactionTarget->id,
            'user_id' => (int) $seller->id,
        ], [
            'emoji' => $sellerEmoji,
        ]);
    }

    /**
     * @param Collection<string, int> $categoryLookup
     */
    private function resolveCategoryId(Collection $categoryLookup, string $categoryName): ?int
    {
        $resolved = $categoryLookup->get($categoryName);
        if ($resolved !== null) {
            return (int) $resolved;
        }

        $fallback = $categoryLookup->first();

        return $fallback !== null ? (int) $fallback : null;
    }

    /**
     * @param array<string, array<int, string>> $productImagesByCategory
     */
    private function attachProductImages(Product $product, array $productImagesByCategory, string $categoryName, int $seed): void
    {
        $imagePool = $productImagesByCategory[$categoryName] ?? [];
        if ($imagePool === []) {
            foreach ($productImagesByCategory as $paths) {
                if (is_array($paths) && $paths !== []) {
                    $imagePool = $paths;
                    break;
                }
            }
        }

        if ($imagePool === []) {
            return;
        }

        $imageCount = match ($seed % 5) {
            0 => 3,
            1 => 2,
            default => 1,
        };

        for ($sortOrder = 0; $sortOrder < $imageCount; $sortOrder++) {
            $imagePath = $imagePool[($seed + $sortOrder) % count($imagePool)];

            ProductImage::query()->create([
                'product_id' => (int) $product->id,
                'image_path' => $imagePath,
                'sort_order' => $sortOrder,
            ]);
        }
    }

    /**
     * @return array<int, array{sender: string, text: string}>
     */
    private function buildConversationScript(string $productTitle, int $conversationIndex): array
    {
        $buyerOpeners = [
            'Hi! Is this still available?',
            'Hello, I am interested in this listing.',
            'Good day! Can I ask if this is still on hand?',
        ];

        $sellerReplies = [
            'Yes, it is still available.',
            'Still available and in good condition.',
            'Yes, this listing is active.',
        ];

        $buyerFollowUps = [
            'Can you share your last price?',
            'Could you send a quick condition update?',
            'Would you consider a student discount?',
        ];

        $sellerClosers = [
            'Sure, we can meet near the library gate this afternoon.',
            'I can reserve it until tomorrow if you confirm today.',
            'Meetup at Student Center works for me.',
        ];

        return [
            [
                'sender' => 'buyer',
                'text' => sprintf('%s (%s)', $buyerOpeners[$conversationIndex % count($buyerOpeners)], $productTitle),
            ],
            [
                'sender' => 'seller',
                'text' => $sellerReplies[$conversationIndex % count($sellerReplies)],
            ],
            [
                'sender' => 'buyer',
                'text' => $buyerFollowUps[$conversationIndex % count($buyerFollowUps)],
            ],
            [
                'sender' => 'seller',
                'text' => 'I uploaded a quick reference file for you.',
            ],
            [
                'sender' => 'buyer',
                'text' => 'Thanks! That helps a lot.',
            ],
            [
                'sender' => 'seller',
                'text' => $sellerClosers[$conversationIndex % count($sellerClosers)],
            ],
            [
                'sender' => 'buyer',
                'text' => 'Great, I will confirm once I arrive.',
            ],
            [
                'sender' => 'seller',
                'text' => 'Noted. I will bring the item and receipt copy.',
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function avatarImageUrls(): array
    {
        return [
            'https://randomuser.me/api/portraits/men/32.jpg',
            'https://randomuser.me/api/portraits/women/44.jpg',
            'https://randomuser.me/api/portraits/men/46.jpg',
            'https://randomuser.me/api/portraits/women/52.jpg',
            'https://randomuser.me/api/portraits/men/58.jpg',
            'https://randomuser.me/api/portraits/women/60.jpg',
            'https://randomuser.me/api/portraits/men/63.jpg',
            'https://randomuser.me/api/portraits/women/68.jpg',
            'https://randomuser.me/api/portraits/men/69.jpg',
            'https://randomuser.me/api/portraits/women/71.jpg',
            'https://randomuser.me/api/portraits/men/75.jpg',
            'https://randomuser.me/api/portraits/women/76.jpg',
            'https://randomuser.me/api/portraits/men/79.jpg',
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function productImageUrlsByCategory(): array
    {
        return [
            'Uniforms & School Apparel' => [
                'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=1400&q=80',
                'https://images.unsplash.com/photo-1489987707025-afc232f7ea0f?auto=format&fit=crop&w=1400&q=80',
            ],
            'Books & Reviewers' => [
                'https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?auto=format&fit=crop&w=1400&q=80',
                'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?auto=format&fit=crop&w=1400&q=80',
            ],
            'School Supplies' => [
                'https://images.unsplash.com/photo-1455390582262-044cdead277a?auto=format&fit=crop&w=1400&q=80',
                'https://images.unsplash.com/photo-1434030216411-0b793f4b4173?auto=format&fit=crop&w=1400&q=80',
            ],
            'Lab Tools & Equipment' => [
                'https://images.unsplash.com/photo-1532094349884-543bc11b234d?auto=format&fit=crop&w=1400&q=80',
                'https://images.unsplash.com/photo-1576086213369-97a306d36557?auto=format&fit=crop&w=1400&q=80',
            ],
            'Sports & Activity Gear' => [
                'https://images.unsplash.com/photo-1546519638-68e109498ffc?auto=format&fit=crop&w=1400&q=80',
                'https://images.unsplash.com/photo-1461896836934-ffe607ba8211?auto=format&fit=crop&w=1400&q=80',
            ],
            'Gadgets & Devices' => [
                'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=1400&q=80',
                'https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=1400&q=80',
            ],
            'Laptops & Computers' => [
                'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=1400&q=80',
                'https://images.unsplash.com/photo-1517336714739-489689fd1ca8?auto=format&fit=crop&w=1400&q=80',
            ],
            'Dorm & Living Essentials' => [
                'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=1400&q=80',
                'https://images.unsplash.com/photo-1484101403633-562f891dc89a?auto=format&fit=crop&w=1400&q=80',
            ],
            'Bags & Accessories' => [
                'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=1400&q=80',
                'https://images.unsplash.com/photo-1512436991641-6745cdb1723f?auto=format&fit=crop&w=1400&q=80',
            ],
            'Musical & Creative Tools' => [
                'https://images.unsplash.com/photo-1511379938547-c1f69419868d?auto=format&fit=crop&w=1400&q=80',
                'https://images.unsplash.com/photo-1513364776144-60967b0f800f?auto=format&fit=crop&w=1400&q=80',
            ],
            'Services & Tickets' => [
                'https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=1400&q=80',
                'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=1400&q=80',
            ],
            'Others' => [
                'https://images.unsplash.com/photo-1472289065668-ce650ac443d2?auto=format&fit=crop&w=1400&q=80',
                'https://images.unsplash.com/photo-1497215728101-856f4ea42174?auto=format&fit=crop&w=1400&q=80',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function productBlueprints(): array
    {
        return [
            ['category' => 'Uniforms & School Apparel', 'title' => 'Engineering Polo Shirt', 'description' => 'Clean fit with school patch, ready for class.', 'price' => 420, 'condition' => 'Good'],
            ['category' => 'Books & Reviewers', 'title' => 'Calculus Reviewer Bundle', 'description' => 'Problem sets with annotated solutions.', 'price' => 350, 'condition' => 'Good'],
            ['category' => 'School Supplies', 'title' => 'Stationery Starter Pack', 'description' => 'Notebooks, pens, and sticky notes set.', 'price' => 230, 'condition' => 'Like New'],
            ['category' => 'Lab Tools & Equipment', 'title' => 'Chemistry Lab Goggles', 'description' => 'Scratch-free goggles used for one term.', 'price' => 280, 'condition' => 'Like New'],
            ['category' => 'Sports & Activity Gear', 'title' => 'Basketball Training Ball', 'description' => 'Indoor court ball with strong grip.', 'price' => 640, 'condition' => 'Good'],
            ['category' => 'Gadgets & Devices', 'title' => 'Scientific Calculator', 'description' => 'Perfect for engineering and accounting classes.', 'price' => 900, 'condition' => 'Good'],
            ['category' => 'Laptops & Computers', 'title' => '13-inch Student Laptop Sleeve', 'description' => 'Padded sleeve with charger pocket.', 'price' => 490, 'condition' => 'Like New'],
            ['category' => 'Dorm & Living Essentials', 'title' => 'Desk Lamp with USB Port', 'description' => 'Bright adjustable lamp for dorm study nights.', 'price' => 530, 'condition' => 'Good'],
            ['category' => 'Bags & Accessories', 'title' => 'Canvas Tote for School', 'description' => 'Lightweight bag for daily classes.', 'price' => 380, 'condition' => 'Good'],
            ['category' => 'Musical & Creative Tools', 'title' => 'Portable MIDI Keyboard', 'description' => 'Great for beginner music production.', 'price' => 1450, 'condition' => 'Good'],
            ['category' => 'Services & Tickets', 'title' => 'Design Commission Slot', 'description' => 'Poster and pubmat design package.', 'price' => 800, 'condition' => 'Like New'],
            ['category' => 'Others', 'title' => 'Mystery School Bundle', 'description' => 'Mixed useful items for semester prep.', 'price' => 260, 'condition' => 'Fair'],
            ['category' => 'Uniforms & School Apparel', 'title' => 'PE Shirt Navy', 'description' => 'Original issue, lightly used.', 'price' => 300, 'condition' => 'Good'],
            ['category' => 'Books & Reviewers', 'title' => 'Programming Fundamentals Textbook', 'description' => 'Minimal highlights and complete pages.', 'price' => 620, 'condition' => 'Good'],
            ['category' => 'School Supplies', 'title' => 'A4 Binder and Dividers', 'description' => 'Organized set for major subjects.', 'price' => 190, 'condition' => 'Like New'],
            ['category' => 'Lab Tools & Equipment', 'title' => 'Drafting Triangle Set', 'description' => 'Precision rulers and case included.', 'price' => 250, 'condition' => 'Good'],
            ['category' => 'Sports & Activity Gear', 'title' => 'Badminton Racket Pair', 'description' => 'Balanced pair with fresh grip.', 'price' => 980, 'condition' => 'Good'],
            ['category' => 'Gadgets & Devices', 'title' => 'Noise Cancelling Earbuds', 'description' => 'Useful for online classes and commute.', 'price' => 1250, 'condition' => 'Like New'],
            ['category' => 'Laptops & Computers', 'title' => 'Wireless Mouse and Pad', 'description' => 'Reliable battery life and quiet click.', 'price' => 410, 'condition' => 'Good'],
            ['category' => 'Dorm & Living Essentials', 'title' => 'Foldable Laundry Basket', 'description' => 'Space-saving basket for small dorm rooms.', 'price' => 240, 'condition' => 'Good'],
            ['category' => 'Bags & Accessories', 'title' => 'Laptop Backpack 15-inch', 'description' => 'Water-resistant and lightweight.', 'price' => 790, 'condition' => 'Good'],
            ['category' => 'Musical & Creative Tools', 'title' => 'Acrylic Paint Starter Set', 'description' => 'Paint tubes and brushes included.', 'price' => 560, 'condition' => 'Like New'],
            ['category' => 'Services & Tickets', 'title' => 'Event Photo Coverage Slot', 'description' => 'Covers student org events up to 2 hours.', 'price' => 950, 'condition' => 'Like New'],
            ['category' => 'Others', 'title' => 'Campus Essentials Crate', 'description' => 'Mix of practical student daily items.', 'price' => 320, 'condition' => 'Good'],
        ];
    }

    /**
     * @return array{name: string, path: string, mime: string, size: int}
     */
    private function createChatTextFile(string $filename, string $contents): array
    {
        $path = self::PREVIEW_FILE_ROOT.'/chat/'.$filename;
        Storage::disk('public')->put($path, $contents);

        $size = (int) (Storage::disk('public')->size($path) ?: strlen($contents));

        return [
            'name' => $filename,
            'path' => $path,
            'mime' => 'text/plain',
            'size' => $size,
        ];
    }

    private function downloadImageWithFallback(string $url, string $targetBasePath, string $label): string
    {
        try {
            $response = Http::timeout(20)
                ->retry(2, 200)
                ->withHeaders([
                    'User-Agent' => 'MarketplacePreviewSeeder/1.0',
                ])
                ->get($url);

            if ($response->successful()) {
                $contentType = strtolower((string) ($response->header('Content-Type') ?? 'image/jpeg'));
                if (str_starts_with($contentType, 'image/')) {
                    $extension = $this->extensionFromMime($contentType);
                    $path = $targetBasePath.'.'.$extension;
                    Storage::disk('public')->put($path, $response->body());
                    return $path;
                }
            }
        } catch (Throwable) {
            // Fallback SVG is generated below when download fails.
        }

        return $this->createFallbackSvg($targetBasePath.'.svg', $label);
    }

    private function createFallbackSvg(string $path, string $label): string
    {
        $hash = substr(md5($label), 0, 6);
        $bgColor = '#'.$hash;
        $safeLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="900" viewBox="0 0 1200 900" role="img" aria-label="{$safeLabel}">
  <rect width="1200" height="900" fill="{$bgColor}"/>
  <rect x="80" y="80" width="1040" height="740" rx="36" fill="rgba(255,255,255,0.22)"/>
  <text x="600" y="470" text-anchor="middle" font-size="64" font-family="Arial, sans-serif" fill="#ffffff">{$safeLabel}</text>
</svg>
SVG;

        Storage::disk('public')->put($path, $svg);

        return $path;
    }

    private function extensionFromMime(string $mimeType): string
    {
        $normalized = strtolower(trim(explode(';', $mimeType)[0]));

        return match ($normalized) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'image/svg+xml' => 'svg',
            'image/jpg', 'image/jpeg' => 'jpg',
            default => 'jpg',
        };
    }
}
