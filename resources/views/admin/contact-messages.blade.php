@extends('layouts.admin')

@section('title', 'Contact messages')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Contact messages</h1>
            <p class="page-subtitle">{{ $unreadCount }} unread message{{ $unreadCount === 1 ? '' : 's' }}</p>
        </div>
    </div>

    <section class="card admin-panel">
        <div class="admin-panel-heading">
            <div><h2>Messages from customers</h2><p>Stored here for replies from your email account</p></div>
        </div>
        <div class="d-flex gap-2 mb-3">
            <a class="button {{ $filter === 'all' ? 'button-red' : 'button-outline' }}" href="{{ route('admin.contact-messages', ['status' => 'all']) }}">All</a>
            <a class="button {{ $filter === 'unread' ? 'button-red' : 'button-outline' }}" href="{{ route('admin.contact-messages', ['status' => 'unread']) }}">Unread</a>
            <a class="button {{ $filter === 'read' ? 'button-red' : 'button-outline' }}" href="{{ route('admin.contact-messages', ['status' => 'read']) }}">Read</a>
        </div>
        <div class="table-responsive">
            <table class="table admin-table align-middle mb-0">
                <thead><tr><th>Name</th><th>Email</th><th>Received</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($messages as $contactMessage)
                        <tr>
                            <td>{{ $contactMessage->name }}</td>
                            <td><a href="mailto:{{ $contactMessage->email }}">{{ $contactMessage->email }}</a></td>
                            <td>{{ $contactMessage->created_at->format('d M Y · H:i') }}</td>
                            <td>
                                @if ($contactMessage->read_at)
                                    <span class="status-pill status-paid">Read</span>
                                @else
                                    <span class="status-pill status-pending">Unread</span>
                                @endif
                            </td>
                            <td><a class="admin-row-link" href="{{ route('admin.contact-messages.show', $contactMessage) }}">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="admin-empty">No contact messages have been received.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($messages->hasPages())
            <div class="mt-3">{{ $messages->links() }}</div>
        @endif
    </section>
@endsection
