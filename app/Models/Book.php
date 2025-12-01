<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    /** @use HasFactory<\Database\Factories\BookFactory> */
    use HasFactory;

    protected $fillable = [
        'image',
        'title',
        'isbn',
        'description',
        'category_id',
        'publisher_id',
        'published_year',
        'total_copies',
        'available_copies',
    ];

    public function borrows()
    {
        return $this->hasMany(BookUser::class, 'borrowable_id')
            ->where('borrowable_type', Book::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function publisher()
    {
        return $this->belongsTo(Publisher::class);
    }

    public function authors()
    {
        return $this->belongsToMany(Author::class, 'book_author', 'book_id', 'author_id');
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }
}
