@extends('layouts.admin')

@section('title', 'Notification test')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Notification test</h1>
            <p class="page-subtitle">Verify Pusher Channels and Pusher Beams.</p>
        </div>
        <a class="button button-red admin-header-button" href="{{ route('admin.dashboard') }}">
            <i class="bi bi-grid-1x2"></i> Dashboard
        </a>
    </div>

    <div class="dashboard-grid dashboard-grid-2 admin-panels">
        <section class="card admin-panel">
            <div class="admin-panel-heading">
                <div>
                    <h2>Pusher Channels</h2>
                    <p>Live admin alert test</p>
                </div>
                <span class="panel-icon"><i class="bi bi-broadcast"></i></span>
            </div>
            <div class="p-3">
                <p>
                    Status:
                    <strong class="{{ $channelConfigured ? 'text-success' : 'text-danger' }}">
                        {{ $channelConfigured ? 'Configured' : 'Not configured' }}
                    </strong>
                </p>
                <button id="pusher-channel-test" class="button button-red" type="button" @disabled(! $channelConfigured)>
                    Send channel test
                </button>
                <p id="pusher-channel-status" class="mt-3 mb-0" aria-live="polite"></p>
            </div>
        </section>

        <section class="card admin-panel">
            <div class="admin-panel-heading">
                <div>
                    <h2>Pusher Beams</h2>
                    <p>Browser push notification test</p>
                </div>
                <span class="panel-icon"><i class="bi bi-phone"></i></span>
            </div>
            <div class="p-3">
                <p>
                    Status:
                    <strong class="{{ $beamsConfigured ? 'text-success' : 'text-danger' }}">
                        {{ $beamsConfigured ? 'Configured' : 'Not configured' }}
                    </strong>
                </p>
                <button id="beams-test-enable" class="button button-red" type="button" @disabled(! $beamsConfigured || ! $isHttps)>
                    Enable this browser
                </button>
                <button id="beams-test-send" class="button button-red ms-2" type="button" @disabled(! $beamsConfigured)>
                    Send Beams test
                </button>
                <p id="beams-test-status" class="mt-3 mb-0" aria-live="polite">
                    @unless ($isHttps)
                        Browser push requires HTTPS.
                    @endunless
                </p>
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            document.getElementById('pusher-channel-test')?.addEventListener('click', async (event) => {
                const button = event.currentTarget;
                const status = document.getElementById('pusher-channel-status');
                button.disabled = true;
                status.textContent = 'Sending test event...';

                try {
                    const response = await fetch('/admin/notifications/test/channel', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        credentials: 'same-origin',
                    });
                    const data = await response.json();
                    status.textContent = data.message;
                    status.className = data.success ? 'mt-3 mb-0 text-success' : 'mt-3 mb-0 text-danger';
                } catch (error) {
                    status.textContent = 'The test event could not be sent.';
                    status.className = 'mt-3 mb-0 text-danger';
                } finally {
                    button.disabled = false;
                }
            });
        </script>
    @endpush
@endsection
