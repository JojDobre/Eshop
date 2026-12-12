<?php

namespace Tests\Feature\Admin;

use App\Core\Content\ShopLocales;
use App\Filament\Pages\Settings\ManageGeneralSettings;
use App\Filament\Resources\MenuItems\MenuItemResource;
use App\Filament\Resources\MenuItems\Pages\ManageMenuItems;
use App\Models\MenuItem;
use App\Settings\GeneralSettings;
use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\ProductLabels\Pages\ManageProductLabels;
use Modules\Catalog\Filament\Resources\Products\Pages\EditProduct;
use Modules\Catalog\Filament\Resources\Products\RelationManagers\OptionsRelationManager;
use Modules\Catalog\Models\ProductLabel;
use Tests\Feature\Shop\ShopTestCase;

/**
 * Preklady textov v administrácii: záznamy upravované v okne (štítky, položky menu…) a texty nastavení.
 */
class AdminTranslationsTest extends ShopTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $settings = app(GeneralSettings::class);
        $settings->locales_enabled = true;
        $settings->locales = ['cs', 'en'];
        $settings->save();
        app(ShopLocales::class)->refresh();
    }

    public function test_label_translations_are_saved_from_modal(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(ManageProductLabels::class)
            ->fillForm([
                'name' => 'Novinka',
                'color' => '#123456',
                'text_color' => '#FFFFFF',
                'translation_name_cs' => 'Novinka CZ',
                'translation_name_en' => 'New',
            ], 'panelForm')->call('savePanel')
            ->assertHasNoFormErrors([], 'panelForm');

        $label = ProductLabel::query()->sole();
        $this->assertSame('Novinka', $label->getTranslation('name', 'sk', false));
        $this->assertSame('Novinka CZ', $label->getTranslation('name', 'cs', false));
        $this->assertSame('New', $label->getTranslation('name', 'en', false));

        // Vymazaný preklad = v danom jazyku sa zobrazí predvolený text.
        Livewire::test(ManageProductLabels::class)
            ->call('editInPanel', (string) $label->id)
            ->assertSchemaStateSet(['translation_name_cs' => 'Novinka CZ', 'translation_name_en' => 'New'], 'panelForm')
            ->fillForm(['translation_name_cs' => 'Nové zboží', 'translation_name_en' => ''], 'panelForm')
            ->call('savePanel')
            ->assertHasNoFormErrors([], 'panelForm');

        $label->refresh();
        $this->assertSame('Nové zboží', $label->getTranslation('name', 'cs', false));
        $this->assertSame('', $label->getTranslation('name', 'en', false));
        $this->assertSame('Novinka', $label->getTranslation('name', 'en'));
    }

    public function test_option_value_and_menu_item_translations(): void
    {
        $product = $this->product('Tričko');
        $this->actingAs($this->superAdmin());

        Livewire::test(OptionsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
            ->callTableAction('create', data: [
                'name' => 'Farba',
                'translation_name_en' => 'Colour',
                'values' => [['value' => 'Modrá', 'translation_value_en' => 'Blue', 'translation_value_cs' => 'Modrá']],
            ])
            ->assertHasNoTableActionErrors();

        $option = $product->options()->with('values')->sole();
        $this->assertSame('Colour', $option->getTranslation('name', 'en', false));
        $this->assertSame('Blue', $option->values->sole()->getTranslation('value', 'en', false));

        Livewire::test(ManageMenuItems::class)
            ->fillForm([
                'location' => array_key_first(MenuItemResource::locations()),
                'type' => 'url',
                'target' => '/kontakt',
                'label' => 'Kontakt',
                'translation_label_en' => 'Contact',
            ], 'panelForm')->call('savePanel')
            ->assertHasNoFormErrors([], 'panelForm');

        $this->assertSame('Contact', MenuItem::query()->sole()->getTranslation('label', 'en', false));
    }

    public function test_settings_texts_are_translated_and_keep_disabled_languages(): void
    {
        $this->actingAs($this->superAdmin());
        $settings = app(GeneralSettings::class);
        $settings->translations = ['tagline' => ['de' => 'Frische Eier']];
        $settings->save();

        Livewire::test(ManageGeneralSettings::class)
            ->fillForm(['tagline' => 'Čerstvé vajcia', 'translations.tagline.cs' => 'Čerstvá vejce', 'translations.tagline.en' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app(GeneralSettings::class)->refresh();
        $this->assertEquals(['de' => 'Frische Eier', 'cs' => 'Čerstvá vejce'], $settings->translations['tagline']);
        $this->assertSame('Čerstvá vejce', $settings->localized('tagline', 'cs'));
        $this->assertSame('Čerstvé vajcia', $settings->localized('tagline', 'en'));
        $this->assertSame('Čerstvé vajcia', $settings->localized('tagline', 'sk'));

        $this->get('/cz')->assertOk()->assertSee('Čerstvá vejce')->assertDontSee('Čerstvé vajcia');
    }
}
