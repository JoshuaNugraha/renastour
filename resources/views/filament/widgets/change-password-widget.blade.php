@php
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Icons\Heroicon;

    $profileUrl = $this->getProfileUrl();
@endphp

<x-filament-widgets::widget class="fi-account-widget rt-change-password-widget">
    <x-filament::section>
        <div class="rt-change-password-widget-icon" aria-hidden="true">
            <x-filament::icon :icon="Heroicon::OutlinedKey" :size="IconSize::Medium" />
        </div>

        <div class="fi-account-widget-main">
            <h2 class="fi-account-widget-heading">
                Ganti Password
            </h2>

            <p class="fi-account-widget-user-name">
                Perbarui nama atau password akun Anda
            </p>
        </div>

        @if (filled($profileUrl))
            <x-filament::button
                color="gray"
                :href="$profileUrl"
                :icon="Heroicon::OutlinedPencilSquare"
                tag="a"
            >
                Edit Profil
            </x-filament::button>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
