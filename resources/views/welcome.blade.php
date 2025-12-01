<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LibraryHub - Modern Library Management</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
                    <li><a href="/admin" class="navbar-link">Admin</a></li>
                @else
                    <li><a href="/login" class="btn btn-primary btn-sm">Login</a></li>
                @endauth
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1 class="hero-title">Discover Your Next Great Read</h1>
            <p class="hero-subtitle">Access thousands of books, manage your reading journey, and explore new worlds</p>

            <!-- Search Bar -->
            <div class="search-bar">
                <form action="/books" method="GET">
                    <input type="text" name="search" class="search-input"
                        placeholder="Search for books, authors, or ISBN..." />
                </form>
            </div>

            <div class="flex justify-center gap-4 mt-8">
                <a href="/books" class="btn btn-lg" style="background: white; color: var(--color-primary);">Browse
                    Collection</a>
                @guest
                    <a href="/register" class="btn btn-secondary btn-lg">Get Started</a>
                @endguest
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section style="padding: var(--space-16) 0; background: var(--color-white);">
        <div class="container">
            <div class="grid grid-cols-4">
                <div class="text-center">
                    <h3 style="font-size: var(--text-4xl); color: var(--color-primary); margin-bottom: var(--space-2);">
                        10,000+</h3>
                    <p style="color: var(--color-gray-600);">Books Available</p>
                </div>
                <div class="text-center">
                    <h3 style="font-size: var(--text-4xl); color: var(--color-primary); margin-bottom: var(--space-2);">
                        5,000+</h3>
                    <p style="color: var(--color-gray-600);">Active Members</p>
                </div>
                <div class="text-center">
                    <h3 style="font-size: var(--text-4xl); color: var(--color-primary); margin-bottom: var(--space-2);">
                        50+</h3>
                    <p style="color: var(--color-gray-600);">Categories</p>
                </div>
                <div class="text-center">
                    <h3 style="font-size: var(--text-4xl); color: var(--color-primary); margin-bottom: var(--space-2);">
                        24/7</h3>
                    <p style="color: var(--color-gray-600);">Online Access</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Books -->
    <section style="padding: var(--space-16) 0;">
        <div class="container">
            <h2 class="text-center mb-8">Featured Books</h2>
            <div class="grid grid-cols-4">
                @for ($i = 1; $i <= 4; $i++)
                    <div class="book-card">
                        <div class="book-card-image" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        </div>
                        <div class="book-card-body">
                            <h3 class="book-card-title">Sample Book {{ $i }}</h3>
                            <p class="book-card-author">by Author Name</p>
                            <span class="badge badge-success">Available</span>
                            <a href="/books/{{ $i }}" class="btn btn-primary btn-sm mt-4" style="width: 100%;">View
                                Details</a>
                        </div>
                    </div>
                @endfor
            </div>
            <div class="text-center mt-8">
                <a href="/books" class="btn btn-primary btn-lg">View All Books</a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section style="padding: var(--space-16) 0; background: var(--color-white);">
        <div class="container">
            <h2 class="text-center mb-8">Why Choose LibraryHub?</h2>
            <div class="grid grid-cols-3">
                <div class="card text-center">
                    <div style="font-size: 3rem; margin-bottom: var(--space-4);">📖</div>
                    <h3 class="card-title">Vast Collection</h3>
                    <p>Access thousands of books across all genres and categories</p>
                </div>
                <div class="card text-center">
                    <div style="font-size: 3rem; margin-bottom: var(--space-4);">⚡</div>
                    <h3 class="card-title">Easy Borrowing</h3>
                    <p>Quick and simple book borrowing process with instant confirmation</p>
                </div>
                <div class="card text-center">
                    <div style="font-size: 3rem; margin-bottom: var(--space-4);">🔔</div>
                    <h3 class="card-title">Smart Notifications</h3>
                    <p>Get reminders for due dates and availability updates</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div>
                    <h4 class="footer-title">LibraryHub</h4>
                    <p>Your gateway to knowledge and imagination</p>
                </div>
                <div>
                    <h4 class="footer-title">Quick Links</h4>
                    <a href="/books" class="footer-link">Browse Books</a>
                    <a href="/about" class="footer-link">About Us</a>
                    <a href="/contact" class="footer-link">Contact</a>
                </div>
                <div>
                    <h4 class="footer-title">Support</h4>
                    <a href="/faq" class="footer-link">FAQ</a>
                    <a href="/help" class="footer-link">Help Center</a>
                    <a href="/terms" class="footer-link">Terms of Service</a>
                </div>
                <div>
                    <h4 class="footer-title">Connect</h4>
                    <p>Follow us on social media</p>
                </div>
            </div>
            <div class="text-center mt-8"
                style="padding-top: var(--space-8); border-top: 1px solid var(--color-gray-700);">
                <p>&copy; 2025 LibraryHub. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>

</html>