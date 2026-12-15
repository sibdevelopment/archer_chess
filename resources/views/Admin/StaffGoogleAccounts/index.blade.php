@extends('layouts.admin')

@section('title', 'Staff Google Accounts')

@section('content')
    <div class="container-fluid py-4">
        <h1 class="h4 mb-3">Staff Google Accounts</h1>
        @if (session('google_status'))
            <div class="alert alert-success" role="status">{{ session('google_status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif
        <form method="GET" action="{{ route('staff-google-accounts.index') }}" class="d-flex gap-2 mb-3">
            <input type="search" class="form-control w-auto" name="search" value="{{ $search }}" aria-label="Search staff">
            <button type="submit" class="btn btn-outline-primary">Search</button>
        </form>
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr><th>Staff member</th><th>Roles</th><th>Google account</th><th>Access</th></tr>
                </thead>
                <tbody>
                @forelse ($staff as $user)
                    <tr>
                        <td>{{ $user->full_name }}<br><small>{{ $user->email }}</small></td>
                        <td>{{ $user->getRoleNames()->implode(', ') }}</td>
                        <td>
                            <form method="POST" action="{{ route('staff-google-accounts.update', $user->id) }}" class="d-flex gap-2">
                                @csrf
                                @method('PUT')
                                <input type="email" name="google_email" required maxlength="254" autocomplete="off" aria-label="Google account for {{ $user->full_name }}" class="form-control form-control-sm" value="{{ $user->linked_google_email }}">
                                <button type="submit" class="btn btn-sm btn-primary">Save</button>
                            </form>
                        </td>
                        <td>
                            @if ($user->linked_google_email)
                                <form method="POST" action="{{ route('staff-google-accounts.destroy', $user->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <span class="me-2">{{ $user->linked_google_subject ? 'Linked' : 'Awaiting first sign-in' }}</span>
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Revoke</button>
                                </form>
                            @else
                                Not linked
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">No staff accounts found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $staff->links() }}
    </div>
@endsection
