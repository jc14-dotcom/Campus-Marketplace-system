<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Uniforms & School Apparel',
            'Books & Reviewers',
            'School Supplies',
            'Lab Tools & Equipment',
            'Sports & Activity Gear',
            'Gadgets & Devices',
            'Laptops & Computers',
            'Dorm & Living Essentials',
            'Bags & Accessories',
            'Musical & Creative Tools',
            'Services & Tickets',
            'Others',
        ];

        $desiredSlugs = collect($names)
            ->map(fn (string $name) => Str::slug($name))
            ->values();

        foreach ($names as $name) {
            Category::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );
        }

        $othersCategory = Category::query()->firstWhere('slug', Str::slug('Others'));

        if (! $othersCategory) {
            return;
        }

        $obsoleteCategoryIds = Category::query()
            ->whereNotIn('slug', $desiredSlugs)
            ->pluck('id');

        if ($obsoleteCategoryIds->isEmpty()) {
            return;
        }

        Product::query()
            ->whereIn('category_id', $obsoleteCategoryIds)
            ->update(['category_id' => $othersCategory->id]);

        Category::query()
            ->whereIn('id', $obsoleteCategoryIds)
            ->delete();
    }
}
