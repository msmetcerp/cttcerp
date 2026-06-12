@php
    $user = filament()->auth()->user();
@endphp

<x-filament-widgets::widget class="fi-account-widget fi-account-widget-full">
    <x-filament::section>
        <div class="fi-account-widget-inner">
            <div class="fi-account-widget-profile">
                <x-filament-panels::avatar.user
                    size="lg"
                    :user="$user"
                    loading="lazy"
                />

                <div class="fi-account-widget-main">
                    <h2 class="fi-account-widget-heading">
                        {{ __('filament-panels::widgets/account-widget.welcome', ['app' => config('app.name')]) }}
                    </h2>

                    <p class="fi-account-widget-user-name">
                        {{ filament()->getUserName($user) }}
                    </p>
                </div>
            </div>

            <form
                action="{{ filament()->getLogoutUrl() }}"
                method="post"
                class="fi-account-widget-logout-form"
            >
                @csrf

                <x-filament::button
                    color="gray"
                    :icon="\Filament\Support\Icons\Heroicon::ArrowLeftEndOnRectangle"
                    :icon-alias="\Filament\View\PanelsIconAlias::WIDGETS_ACCOUNT_LOGOUT_BUTTON"
                    labeled-from="sm"
                    tag="button"
                    type="submit"
                    class="fi-account-widget-logout-button"
                >
                    {{ __('filament-panels::widgets/account-widget.actions.logout.label') }}
                </x-filament::button>
            </form>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

@once
    @push('styles')
        <style>
            .fi-account-widget-full .fi-section {
                width: 100%;
            }

            .fi-account-widget-full .fi-section-content {
                display: block;
                width: 100%;
            }

            .fi-account-widget-full .fi-account-widget-inner {
                display: flex;
                width: 100%;
                flex-direction: column;
                align-items: stretch;
                gap: 1rem;
            }

            .fi-account-widget-full .fi-account-widget-profile {
                display: flex;
                min-width: 0;
                flex: 1 1 auto;
                align-items: center;
                gap: 0.75rem;
            }

            .fi-account-widget-full .fi-account-widget-main {
                min-width: 0;
                flex: 1 1 auto;
            }

            .fi-account-widget-full .fi-account-widget-heading,
            .fi-account-widget-full .fi-account-widget-user-name {
                overflow-wrap: anywhere;
            }

            .fi-account-widget-full .fi-account-widget-logout-form {
                margin: 0;
                width: 100%;
            }

            .fi-account-widget-full .fi-account-widget-logout-button {
                width: 100%;
                justify-content: center;
            }

            @media (min-width: 640px) {
                .fi-account-widget-full .fi-account-widget-inner {
                    flex-direction: row;
                    align-items: center;
                    justify-content: space-between;
                    gap: 1.5rem;
                }

                .fi-account-widget-full .fi-account-widget-logout-form {
                    width: auto;
                    flex-shrink: 0;
                }

                .fi-account-widget-full .fi-account-widget-logout-button {
                    width: auto;
                }
            }
        </style>
    @endpush
@endonce
