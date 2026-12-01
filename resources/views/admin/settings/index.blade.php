 
<x-admin-layout>
    @php
        $settings = [
            [
                'title' => 'Payment Settings',
                'description' => 'Manage the QR code displayed on the customer payment page.',
                'icon' => 'qr',
                'status' => 'QR Payment',
                'route' => route('admin.settings.payment'),
            ],
            [
                'title' => 'User Admin Settings',
                'description' => 'Manage administrator accounts and create new admins.',
                'icon' => 'users',
                'status' => 'Admin Management',
                'route' => null,
            ],
        ];
    @endphp

    <section class="settings-page">
        <div class="settings-heading">
            <div>
                <p class="settings-eyebrow">SYSTEM CONFIGURATION</p>
                <h1>Settings</h1>
                <p class="settings-subtitle">
                    Manage your RoSys payment options and administrator accounts.
                </p>
            </div>
        </div>

        <div class="settings-grid">
            @foreach ($settings as $setting)
                @if ($setting['route'])
                    <a href="{{ $setting['route'] }}"
                       class="settings-card settings-card-link">
                @else
                    <article class="settings-card">
                @endif

                    <div class="settings-card-top">
                        <div class="settings-icon">
                            @if ($setting['icon'] === 'qr')
                                <svg viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.6"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">
                                    <rect x="3" y="3" width="7" height="7" rx="1"/>
                                    <rect x="14" y="3" width="7" height="7" rx="1"/>
                                    <rect x="3" y="14" width="7" height="7" rx="1"/>
                                    <path d="M14 14h3v3h-3zM20 14v2M14 20h2M19 19h2v2h-2z"/>
                                </svg>
                            @else
                                <svg viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.6"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">
                                    <circle cx="9" cy="8" r="3.5"/>
                                    <path d="M2.5 20c0-3.5 3-5.5 6.5-5.5s6.5 2 6.5 5.5"/>
                                    <path d="M16 5a3.5 3.5 0 0 1 0 6.5M18 15c2 .6 3.5 2.2 3.5 5"/>
                                </svg>
                            @endif
                        </div>

                        <span class="settings-card-arrow" aria-hidden="true">
                            →
                        </span>
                    </div>

                    <h2>{{ $setting['title'] }}</h2>

                    <p class="settings-card-description">
                        {{ $setting['description'] }}
                    </p>

                    <span class="settings-tag">
                        {{ $setting['status'] }}
                    </span>

                @if ($setting['route'])
                    </a>
                @else
                    </article>
                @endif
            @endforeach
        </div>

        <div class="settings-note">
            <div class="settings-note-icon">i</div>
            <div>
                <h3>About Settings</h3>
                <p>
                    Use Payment Settings to configure customer QR payments.
                    Use User Admin Settings to manage who can access the
                    RoSys administration dashboard.
                </p>
            </div>
        </div>
    </section>
</x-admin-layout>