<?php

namespace Modules\Customers\Filament\Resources\Customers\Pages;

use App\Filament\Concerns\HasHeaderSave;
use App\Filament\Pages\RecordHeading;
use App\Filament\Tables\AdminColumns;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\CustomFields\HandlesCustomFields;
use Modules\Customers\Actions\DeleteCustomer;
use Modules\Customers\CustomerSettings;
use Modules\Customers\Filament\Resources\Customers\CustomerResource;
use Modules\Customers\Models\Customer;

/**
 * @property Customer $record
 */
class EditCustomer extends EditRecord
{
    use HandlesCustomFields;
    use HasHeaderSave;

    protected static string $resource = CustomerResource::class;

    protected function customFieldEntity(): string
    {
        return CustomField::CUSTOMER;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $this->withCustomFields($data, $this->record);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->withoutCustomFields($data);
    }

    protected function afterSave(): void
    {
        $this->saveCustomFields($this->record);
    }

    public function getHeading(): string|Htmlable
    {
        $customer = $this->record;
        $group = CustomerSettings::groupsEnabled() ? $customer->customerGroup?->name : null;
        $initials = collect(preg_split('/\s+/', trim($customer->name)))->filter()->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');

        return RecordHeading::make($customer->name, [
            __('customers::admin.heading.since', ['date' => $customer->created_at?->translatedFormat('j. n. Y')]),
            $customer->last_login_at
                ? __('customers::admin.heading.last_login', ['when' => Str::lcfirst(AdminColumns::relativeDay($customer->last_login_at))])
                : __('customers::admin.heading.never_logged_in'),
        ], initials: $initials, badges: [
            $customer->is_blocked ? ['text' => __('customers::admin.blocked_badge'), 'color' => 'danger'] : null,
            $group ? ['text' => $group, 'color' => 'success'] : null,
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('sendReset')
                    ->label(__('customers::admin.send_reset'))
                    ->icon(Heroicon::OutlinedKey)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->action(function (): void {
                        Password::broker('customers')->sendResetLink(['email' => $this->record->email]);
                        Notification::make()->success()->title(__('customers::admin.reset_sent'))->send();
                    }),
                DeleteAction::make()
                    ->modalDescription(__('customers::admin.delete_help'))
                    ->using(fn (Customer $record) => app(DeleteCustomer::class)->handle($record) ?? true),
            ])->label(__('customers::admin.more_actions'))->link()->color('gray')->icon(Heroicon::ChevronDown)->iconPosition(IconPosition::After),
            $this->headerSaveAction(),
        ];
    }
}
