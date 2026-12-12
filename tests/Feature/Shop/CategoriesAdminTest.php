<?php

namespace Tests\Feature\Shop;

use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Categories\Pages\CreateCategory;
use Modules\Catalog\Filament\Resources\Categories\Pages\ListCategories;
use Modules\Catalog\Models\Category;

class CategoriesAdminTest extends ShopTestCase
{
    public function test_category_tree_shows_subcategories_warnings_and_settings_menu(): void
    {
        $this->actingAs($this->superAdmin());
        $kitchen = Category::query()->create(['name' => 'Kuchyňa', 'slug' => 'kuchyna']);
        Category::query()->create(['name' => 'Riad', 'slug' => 'riad', 'parent_id' => $kitchen->getKey()]);

        $this->get('/admin/categories')->assertOk()
            ->assertSee('/kuchyna/riad')
            ->assertSee(__('catalog::admin.category.no_image_warning'))
            ->assertSee(__('catalog::admin.category.collapse_all'))
            ->assertSee(__('catalog::admin.category.menu_categories'));

        Livewire::test(ListCategories::class)
            ->set('activeTab', 'warnings')
            ->assertCanSeeTableRecords(Category::query()->get());
    }

    public function test_add_subcategory_prefills_parent(): void
    {
        $this->actingAs($this->superAdmin());
        $kitchen = Category::query()->create(['name' => 'Kuchyňa', 'slug' => 'kuchyna']);

        Livewire::withQueryParams(['parent' => $kitchen->getKey()])
            ->test(CreateCategory::class)
            ->assertSet('data.parent_id', $kitchen->getKey());
    }
}
