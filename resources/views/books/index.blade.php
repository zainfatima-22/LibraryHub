<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Books - LibraryHub</title>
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
                    <li><a href="/loans" class="navbar-link">My Loans</a></li>
                @endauth
            </ul>
        </div>
    </nav>

    <div class="container" style="padding: var(--space-8) var(--space-4);">
        <div class="flex justify-between items-center mb-8">
            <h1>Browse Books</h1>
            <div class="flex gap-4">
                <select class="form-select" style="width: 200px;">
                    <option>All Categories</option>
                    <option>Fiction</option>
                    <option>Non-Fiction</option>
                    <option>Science</option>
                </select>
                <select class="form-select" style="width: 200px;">
                    <option>Sort by Title</option>
                    <option>Sort by Author</option>
                    <option>Sort by Year</option>
                </select>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="mb-8">
            <form action="/books" method="GET">
                <input type="text" name="search" class="form-input"
                    placeholder="Search books by title, author, or ISBN..." value="{{ request('search') }}" />
            </form>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        <!-- Books Grid -->
        <div class="grid grid-cols-4">
            @forelse($books as $book)
                <div class="book-card">
                    @if($book->image)
                        <img src="{{ $book->image }}" alt="{{ $book->title }}" class="book-card-image">
                    @else
                        <div class="book-card-image"
                            style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem;">
                            📚
                        </div>
                    @endif
                    <div class="book-card-body">
                        <h3 class="book-card-title">{{ $book->title }}</h3>
                        <p class="book-card-author">
                            by {{ $book->authors->pluck('name')->join(', ') ?: 'Unknown Author' }}
                        </p>
                        <p style="font-size: var(--text-sm); color: var(--color-gray-600); margin-bottom: var(--space-4);">
                            {{ $book->category->name ?? 'Uncategorized' }}
                        </p>

                        @if(isset($book->available_copies) && $book->available_copies > 0)
                            <span class="badge badge-success">{{ $book->available_copies }} Available</span>
                        @else
                            <span class="badge badge-error">Not Available</span>
                        @endif

                        <a href="/books/{{ $book->id }}" class="btn btn-primary btn-sm mt-4" style="width: 100%;">View
                            Details</a>
                    </div>
                </div>
            @empty
                <div style="grid-column: 1 / -1; text-align: center; padding: var(--space-16);">
                    <p style="font-size: var(--text-xl); color: var(--color-gray-500);">No books found</p>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($books->hasPages())
            <div class="mt-8 flex justify-center">
                {{ $books->links() }}
            </div>
        @endif
    </div>
</body>

</html>