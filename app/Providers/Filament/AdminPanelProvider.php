<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Filament\Pages\Dashboard;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('TechStore Admin')
            ->databaseNotifications()
            ->databaseNotificationsPollingInterval(10)
            ->colors([
                'primary' => Color::Indigo,
                'danger'  => Color::Rose,
                'gray'    => Color::Slate,
                'info'    => Color::Blue,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
            ])
            ->font('Inter')
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('17rem')
            // Custom Dark Navy Sidebar (edit the hex codes below to match your brand)
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn(): HtmlString => new HtmlString('
                    <style>
                        /* =========================================
                        LIGHT MODE (Default)
                        ========================================= */
                        .fi-sidebar,
                        .fi-sidebar-header {
                            background-color: #f8fafc !important; /* Soft Light Slate */
                            border-right: 1px solid #e2e8f0;
                            transition: background-color 0.2s ease, border-color 0.2s ease;
                        }

                        .fi-sidebar-header .fi-logo {
                            color: #0f172a !important;
                        }

                        .fi-sidebar-group-label {
                            color: #64748b !important;
                            text-transform: uppercase;
                            font-size: 0.72rem;
                            letter-spacing: 0.06em;
                        }

                        .fi-sidebar-item-label,
                        .fi-sidebar-item-icon,
                        .fi-sidebar-group-collapse-btn {
                            color: #334155 !important;
                        }

                        /* Light Mode Hover */
                        .fi-sidebar-item-btn:hover,
                        .fi-sidebar-item > a:hover {
                            background-color: #e2e8f0 !important;
                        }
                        .fi-sidebar-item-btn:hover .fi-sidebar-item-label,
                        .fi-sidebar-item-btn:hover .fi-sidebar-item-icon,
                        .fi-sidebar-item > a:hover .fi-sidebar-item-label,
                        .fi-sidebar-item > a:hover .fi-sidebar-item-icon {
                            color: #0f172a !important;
                        }

                        /* Light Mode Active Item */
                        .fi-sidebar-item.fi-active .fi-sidebar-item-btn,
                        .fi-sidebar-item.fi-active > a,
                        .fi-sidebar-item-active > a {
                            background-color: #eef2ff !important; /* Indigo-50 */
                        }
                        .fi-sidebar-item.fi-active .fi-sidebar-item-label,
                        .fi-sidebar-item.fi-active .fi-sidebar-item-icon,
                        .fi-sidebar-item-active .fi-sidebar-item-label,
                        .fi-sidebar-item-active .fi-sidebar-item-icon {
                            color: #4f46e5 !important; /* Indigo-600 */
                            font-weight: 600;
                        }

                        /* =========================================
                        DARK MODE (When Filament Dark Theme is On)
                        ========================================= */
                        html.dark .fi-sidebar,
                        html.dark .fi-sidebar-header {
                            background-color: #0f172a !important; /* Dark Slate Navy */
                            border-right: 1px solid #1e293b;
                        }

                        html.dark .fi-sidebar-header .fi-logo {
                            color: #ffffff !important;
                        }

                        html.dark .fi-sidebar-group-label {
                            color: #94a3b8 !important;
                        }

                        html.dark .fi-sidebar-item-label,
                        html.dark .fi-sidebar-item-icon,
                        html.dark .fi-sidebar-group-collapse-btn {
                            color: #cbd5e1 !important;
                        }

                        /* Dark Mode Hover */
                        html.dark .fi-sidebar-item-btn:hover,
                        html.dark .fi-sidebar-item > a:hover {
                            background-color: #1e293b !important;
                        }
                        html.dark .fi-sidebar-item-btn:hover .fi-sidebar-item-label,
                        html.dark .fi-sidebar-item-btn:hover .fi-sidebar-item-icon,
                        html.dark .fi-sidebar-item > a:hover .fi-sidebar-item-label,
                        html.dark .fi-sidebar-item > a:hover .fi-sidebar-item-icon {
                            color: #ffffff !important;
                        }

                        /* Dark Mode Active Item */
                        html.dark .fi-sidebar-item.fi-active .fi-sidebar-item-btn,
                        html.dark .fi-sidebar-item.fi-active > a,
                        html.dark .fi-sidebar-item-active > a {
                            background-color: #4f46e5 !important; /* Indigo-600 */
                        }
                        html.dark .fi-sidebar-item.fi-active .fi-sidebar-item-label,
                        html.dark .fi-sidebar-item.fi-active .fi-sidebar-item-icon,
                        html.dark .fi-sidebar-item-active .fi-sidebar-item-label,
                        html.dark .fi-sidebar-item-active .fi-sidebar-item-icon {
                            color: #ffffff !important;
                        }
                    </style>
                ')
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn(): HtmlString => new HtmlString("
                    <script>
                        document.addEventListener('DOMContentLoaded', () => {
                            let lastCount = null;

                            function playOrderChime() {
                                try {
                                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                                    const playTone = (freq, start, duration) => {
                                        const osc = ctx.createOscillator();
                                        const gain = ctx.createGain();
                                        osc.type = 'sine';
                                        osc.frequency.setValueAtTime(freq, ctx.currentTime + start);
                                        gain.gain.setValueAtTime(0.15, ctx.currentTime + start);
                                        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + start + duration);
                                        osc.connect(gain);
                                        gain.connect(ctx.destination);
                                        osc.start(ctx.currentTime + start);
                                        osc.stop(ctx.currentTime + start + duration);
                                    };
                                    playTone(880, 0, 0.15);     // A5
                                    playTone(1174.66, 0.15, 0.3); // D6
                                } catch (e) {}
                            }

                            setInterval(() => {
                                const badge = document.querySelector('.fi-topbar-database-notifications-btn .fi-badge');
                                const count = badge ? parseInt(badge.textContent.trim(), 10) || 0 : 0;

                                if (lastCount !== null && count > lastCount) {
                                    playOrderChime();
                                }
                                lastCount = count;
                            }, 3000);
                        });
                    </script>
                ")
            )
            ->maxContentWidth('full')
            ->spa()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
