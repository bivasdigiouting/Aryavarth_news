<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $breaking = $this->category('Breaking News', null, 1);
        $india = $this->category('India', null, 2);
        $world = $this->category('World', null, 3);

        $this->seedChildren($india, [
            'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh', 'Goa',
            'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jharkhand', 'Karnataka', 'Kerala',
            'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland',
            'Odisha', 'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura',
            'Uttar Pradesh', 'Uttarakhand', 'West Bengal', 'Andaman and Nicobar Islands',
            'Chandigarh', 'Dadra and Nagar Haveli and Daman and Diu', 'Delhi',
            'Jammu and Kashmir', 'Ladakh', 'Lakshadweep', 'Puducherry',
        ]);
        $this->seedChildren($world, [
            'Africa', 'Asia', 'Europe', 'Middle East', 'North America', 'Oceania', 'South America',
        ]);
    }

    /**
     * @param  array<int, string>  $names
     */
    private function seedChildren(Category $parent, array $names): void
    {
        foreach ($names as $index => $name) {
            $this->category($name, $parent, $index + 1);
        }
    }

    private function category(string $name, ?Category $parent, int $sortOrder): Category
    {
        return Category::updateOrCreate(
            ['slug' => Str::slug($name)],
            [
                'name' => $name,
                'parent_id' => $parent?->id,
                'show_in_menu' => true,
                'is_active' => true,
                'sort_order' => $sortOrder,
            ],
        );
    }
}
