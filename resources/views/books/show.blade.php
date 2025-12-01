<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $book->title }} - LibraryHub</title>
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
                @auth
                    <li><a href="/dashboard" class="navbar-link">Dashboard</a></li>
                @endauth
            </ul>
        </div>
    </nav>

    <div class="container" style="padding: var(--space-8) var(--space-4);">
        <a href="/books" style="color: var(--color-primary); margin-bottom: var(--space-6); display: inline-block;">←
            Back to Books</a>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        <div class="grid grid-cols-3" style="gap: var(--space-8);">
            <!-- Book Image -->
            <div>
                @if($book->image)
                    <img src="{{ $book->image }}" alt="{{ $book->title }}"
                        style="width: 100%; border-radius: var(--radius-xl); box-shadow: var(--shadow-xl);">
                @else
                    <div
                        style="width: 100%; aspect-ratio: 2/3; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: var(--radius-xl); display: flex; align-items: center; justify-content: center; color: white; font-size: 5rem;">
                        📚
                    </div>
                @endif
            </div>

            <!-- Book Details -->
            <div style="grid-column: span 2;">
                <h1 style="margin-bottom: var(--space-4);">{{ $book->title }}</h1>

                <div style="margin-bottom: var(--space-6);">
                    <p style="font-size: var(--text-lg); color: var(--color-gray-700); margin-bottom: var(--space-2);">
                        <strong>Author(s):</strong> {{ $book->authors->pluck('name')->join(', ') ?: 'Unknown' }}
                    </p>
                    <p style="font-size: var(--text-lg); color: var(--color-gray-700); margin-bottom: var(--space-2);">
                        <strong>Category:</strong> {{ $book->category->name ?? 'Uncategorized' }}
                    </p>
                    <p style="font-size: var(--text-lg); color: var(--color-gray-700); margin-bottom: var(--space-2);">
                        <strong>Publisher:</strong> {{ $book->publisher->name ?? 'Unknown' }}
                    </p>
                    @if($book->published_year)
                        <p style="font-size: var(--text-lg); color: var(--color-gray-700); margin-bottom: var(--space-2);">
                            <strong>Published:</strong> {{ $book->published_year }}
                        </p>
                    @endif
                    @if($book->isbn)
                        <p style="font-size: var(--text-lg); color: var(--color-gray-700); margin-bottom: var(--space-2);">
                            <strong>ISBN:</strong> {{ $book->isbn }}
                        </p>
                    @endif
                </div>

                <!-- Availability -->
                <div class="card mb-6">
                    <h3 class="card-title">Availability</h3>
                    @if(isset($book->available_copies) && $book->available_copies > 0)
                        <p
                            style="font-size: var(--text-2xl); color: var(--color-success); font-weight: 700; margin-bottom: var(--space-4);">
                            {{ $book->available_copies }} of {{ $book->total_copies ?? 1 }} copies available
                        </p>
                        @auth
                            <form action="/loans/borrow" method="POST">
                                @csrf
                                <input type="hidden" name="book_id" value="{{ $book->id }}">
                                <button type="submit" class="btn btn-primary btn-lg">Borrow This Book</button>
                            </form>
                        @else
                            <a href="/login" class="btn btn-primary btn-lg">Login to Borrow</a>
                        @endauth
                    @else
                        <p
                            style="font-size: var(--text-xl); color: var(--color-error); font-weight: 700; margin-bottom: var(--space-4);">
                            Currently Unavailable
                        </p>
                        @auth
                            <form action="/reservations" method="POST">
                                @csrf
                                <input type="hidden" name="book_id" value="{{ $book->id }}">
                                <button type="submit" class="btn btn-secondary btn-lg">Reserve This Book</button>
                            </form>
                        @else
                            <a href="/login" class="btn btn-secondary btn-lg">Login to Reserve</a>
                        @endauth
                    @endif
                </div>

                <!-- Description -->
                @if($book->description)
                    <div class="card">
                        <h3 class="card-title">Description</h3>
                        <p>{{ $book->description }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</body>

</html>