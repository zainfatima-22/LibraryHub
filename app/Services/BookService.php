<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookUser;
use Illuminate\Support\Facades\DB;

class BookService
{
    /**
     * Get all books with optional filters
     */
    public function getAllBooks(array $filters = [])
    {
        $query = Book::with(['category', 'publisher', 'authors']);

        // Search by title or ISBN
        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter by category
        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        // Filter by publisher
        if (isset($filters['publisher_id'])) {
            $query->where('publisher_id', $filters['publisher_id']);
        }

        // Filter by author
        if (isset($filters['author_id'])) {
            $query->whereHas('authors', function ($q) use ($filters) {
                $q->where('authors.id', $filters['author_id']);
            });
        }

        // Filter by availability
        if (isset($filters['available']) && $filters['available']) {
            $query->where('available_copies', '>', 0);
        }

        // Sort
        $sortBy = $filters['sort_by'] ?? 'title';
        $sortOrder = $filters['sort_order'] ?? 'asc';
        $query->orderBy($sortBy, $sortOrder);

        return $query->paginate($filters['per_page'] ?? 12);
    }

    /**
     * Get a single book with all relations
     */
    public function getBook($id)
    {
        return Book::with(['category', 'publisher', 'authors', 'reservations'])
            ->findOrFail($id);
    }

    /**
     * Create a new book
     */
    public function createBook(array $data)
    {
        DB::beginTransaction();
        try {
            $book = Book::create([
                'title' => $data['title'],
                'isbn' => $data['isbn'],
                'description' => $data['description'] ?? null,
                'category_id' => $data['category_id'],
                'publisher_id' => $data['publisher_id'],
                'published_year' => $data['published_year'] ?? null,
                'image' => $data['image'] ?? null,
                'total_copies' => $data['total_copies'] ?? 1,
                'available_copies' => $data['total_copies'] ?? 1,
            ]);

            // Attach authors
            if (isset($data['author_ids'])) {
                $book->authors()->attach($data['author_ids']);
            }

            DB::commit();
            return $book->load(['category', 'publisher', 'authors']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update a book
     */
    public function updateBook($id, array $data)
    {
        DB::beginTransaction();
        try {
            $book = Book::findOrFail($id);

            $book->update([
                'title' => $data['title'] ?? $book->title,
                'isbn' => $data['isbn'] ?? $book->isbn,
                'description' => $data['description'] ?? $book->description,
                'category_id' => $data['category_id'] ?? $book->category_id,
                'publisher_id' => $data['publisher_id'] ?? $book->publisher_id,
                'published_year' => $data['published_year'] ?? $book->published_year,
                'image' => $data['image'] ?? $book->image,
                'total_copies' => $data['total_copies'] ?? $book->total_copies,
            ]);

            // Update authors if provided
            if (isset($data['author_ids'])) {
                $book->authors()->sync($data['author_ids']);
            }

            DB::commit();
            return $book->load(['category', 'publisher', 'authors']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Delete a book
     */
    public function deleteBook($id)
    {
        $book = Book::findOrFail($id);

        // Check if book has active loans
        $activeLoans = BookUser::where('borrowable_id', $id)
            ->where('borrowable_type', Book::class)
            ->whereNull('returned_at')
            ->count();

        if ($activeLoans > 0) {
            throw new \Exception('Cannot delete book with active loans');
        }

        return $book->delete();
    }

    /**
     * Check if book is available
     */
    public function isAvailable($bookId)
    {
        $book = Book::findOrFail($bookId);
        return $book->available_copies > 0;
    }

    /**
     * Get available copies count
     */
    public function getAvailableCopies($bookId)
    {
        $book = Book::findOrFail($bookId);
        return $book->available_copies;
    }

    /**
     * Search books
     */
    public function searchBooks($searchTerm)
    {
        return Book::with(['category', 'publisher', 'authors'])
            ->where(function ($query) use ($searchTerm) {
                $query->where('title', 'like', "%{$searchTerm}%")
                    ->orWhere('isbn', 'like', "%{$searchTerm}%")
                    ->orWhere('description', 'like', "%{$searchTerm}%")
                    ->orWhereHas('authors', function ($q) use ($searchTerm) {
                        $q->where('name', 'like', "%{$searchTerm}%");
                    });
            })
            ->paginate(12);
    }
}
