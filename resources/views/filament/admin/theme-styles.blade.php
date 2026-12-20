<style>
    .fi-panel-admin .fi-sidebar.fi-sidebar-open {
        border-inline-end: 1px solid var(--gray-200);
    }

    .dark .fi-panel-admin .fi-sidebar.fi-sidebar-open {
        border-inline-end-color: rgba(255, 255, 255, 0.1);
    }

    @media (min-width: 64rem) {
        .fi-panel-admin .fi-sidebar {
            border-inline-end: 1px solid var(--gray-200);
        }

        .dark .fi-panel-admin .fi-sidebar {
            border-inline-end-color: rgba(255, 255, 255, 0.1);
        }
    }

@include('filament.partials.change-password-widget-styles')
</style>
