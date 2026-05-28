<?php

namespace Database\Seeders;

use App\Models\MessageAttachment;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class PreviewPurgeSeeder extends Seeder
{
    private const PREVIEW_EMAIL_DOMAINS = [
        '@preview.local',
        '@campusmarket.local',
    ];
    private const PREVIEW_FILE_ROOT = 'preview';

    public function run(): void
    {
        $previewUserIds = User::query()
            ->where(function ($query) {
                foreach (self::PREVIEW_EMAIL_DOMAINS as $index => $domain) {
                    if ($index === 0) {
                        $query->where('email', 'like', '%'.$domain);
                    } else {
                        $query->orWhere('email', 'like', '%'.$domain);
                    }
                }
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $deletedUsers = 0;
        if ($previewUserIds !== []) {
            $deletedUsers = User::query()
                ->whereIn('id', $previewUserIds)
                ->delete();
        }

        $deletedMessageAttachments = MessageAttachment::query()
            ->where('file_path', 'like', self::PREVIEW_FILE_ROOT.'/%')
            ->delete();

        $deletedProductImages = ProductImage::query()
            ->where('image_path', 'like', self::PREVIEW_FILE_ROOT.'/%')
            ->delete();

        $publicDisk = Storage::disk('public');
        if ($publicDisk->exists(self::PREVIEW_FILE_ROOT)) {
            $publicDisk->deleteDirectory(self::PREVIEW_FILE_ROOT);
        }

        if ($this->command) {
            $this->command->info(sprintf(
                'Preview purge complete. Deleted users: %d, message attachments: %d, product images: %d.',
                $deletedUsers,
                $deletedMessageAttachments,
                $deletedProductImages,
            ));
        }
    }
}
