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

    .fi-panel-admin .rt-inline-status-affix .fi-in-text-affixed {
        align-items: center;
        gap: 0.5rem;
    }

    .fi-panel-admin .rt-inline-status-affix .fi-in-text-affixed-content {
        flex: 0 1 auto;
    }

@include('filament.partials.change-password-widget-styles')
</style>
