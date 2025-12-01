<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - LibraryHub</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container navbar-container">
            <a href="/" class="navbar-brand">📚 LibraryHub</a>
            <ul class="navbar-nav">
                <li><a href="/books" class="navbar-link">Browse Books</a></li>
                <li><a href="/dashboard" class="navbar-link">Dashboard</a></li>
                <li><a href="/loans" class="navbar-link">My Loans</a></li>
                <li><a href="/admin" class="navbar-link">Admin</a></li>
            </ul>
        </div>
    </nav>

    <div class="container" style="padding: var(--space-8) var(--space-4);">
        <h1 class="mb-8">My Dashboard</h1>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <!-- Stats Cards -->
        <div class="grid grid-cols-4 mb-8">
            <div class="card text-center">
                <h3 style="font-size: var(--text-3xl); color: var(--color-primary); margin-bottom: var(--space-2);">
                    {{ $activeLoansCount ?? 0 }}
                </h3>
                <p style="color: var(--color-gray-600);">Active Loans</p>
            </div>
            <div class="card text-center">
                <h3 style="font-size: var(--text-3xl); color: var(--color-secondary); margin-bottom: var(--space-2);">
                    {{ $reservationsCount ?? 0 }}
                </h3>
                <p style="color: var(--color-gray-600);">Reservations</p>
            </div>
            <div class="card text-center">
                <h3 style="font-size: var(--text-3xl); color: var(--color-warning); margin-bottom: var(--space-2);">
                    ${{ number_format($totalFines ?? 0, 2) }}
                </h3>
                <p style="color: var(--color-gray-600);">Outstanding Fines</p>
            </div>
            <div class="card text-center">
                <h3 style="font-size: var(--text-3xl); color: var(--color-info); margin-bottom: var(--space-2);">
                    {{ $totalBooksRead ?? 0 }}
                </h3>
                <p style="color: var(--color-gray-600);">Books Read</p>
            </div>
        </div>

        <!-- Current Loans -->
        <div class="card mb-8">
            <div class="card-header">
                <h2 class="card-title">Current Loans</h2>
            </div>
            <div class="card-body">
                @if(isset($activeLoans) && $activeLoans->count() > 0)
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Borrowed</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activeLoans as $loan)
                                <tr>
                                    <td>
                                        <strong>{{ $loan->borrowable->title ?? 'Unknown' }}</strong>
                                    </td>
                                    <td>{{ $loan->borrowed_at->format('M d, Y') }}</td>
                                    <td>{{ $loan->due_date->format('M d, Y') }}</td>
                                    <td>
                                        @if($loan->due_date < now())
                                            <span class="badge badge-error">Overdue</span>
                                        @elseif($loan->due_date->diffInDays(now()) <= 3)
                                            <span class="badge badge-warning">Due Soon</span>
                                        @else
                                            <span class="badge badge-success">Active</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="flex gap-2">
                                            <form action="/loans/{{ $loan->id }}/return" method="POST" style="display: inline;">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">Return</button>
                                            </form>
                                            @if($loan->renewal_count < 2 && $loan->due_date >= now())
                                                <form action="/loans/{{ $loan->id }}/renew" method="POST" style="display: inline;">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-secondary">Renew</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="text-center" style="color: var(--color-gray-500); padding: var(--space-8);">
                        No active loans. <a href="/books" style="color: var(--color-primary);">Browse books</a> to get
                        started!
                    </p>
                @endif
            </div>
        </div>

        <!-- Reservations -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">My Reservations</h2>
            </div>
            <div class="card-body">
                @if(isset($reservations) && $reservations->count() > 0)
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Reserved On</th>
                                <th>Queue Position</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reservations as $reservation)
                                <tr>
                                    <td><strong>{{ $reservation->book->title ?? 'Unknown' }}</strong></td>
                                    <td>{{ $reservation->reserved_at->format('M d, Y') }}</td>
                                    <td>{{ $reservation->queue_position ?? 'N/A' }}</td>
                                    <td>
                                        @if($reservation->status === 'ready')
                                            <span class="badge badge-success">Ready to Borrow</span>
                                        @elseif($reservation->status === 'pending')
                                            <span class="badge badge-warning">Pending</span>
                                        @else
                                            <span class="badge badge-info">{{ ucfirst($reservation->status) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <form action="/reservations/{{ $reservation->id }}" method="POST"
                                            style="display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">Cancel</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="text-center" style="color: var(--color-gray-500); padding: var(--space-8);">
                        No active reservations.
                    </p>
                @endif
            </div>
        </div>
    </div>
</body>

</html>