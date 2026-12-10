{{-- Doplnkové texty rámu: „Administrácia“ pod názvom obchodu a verzia systému pod menom používateľa. --}}
<style>
    :root {
        --admin-subtitle: @js(__('admin.shell.subtitle'));
    }

    .fi-sidebar .fi-user-menu-trigger-text::after {
        content: @js(__('admin.shell.version', ['version' => \App\Filament\Shell\AdminShell::version()]));
    }
</style>
