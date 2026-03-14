<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index()
    {
        $books = Book::where('user_id', request()->user()?->id ?? 1)->get()->groupBy('status');
        return response()->json($books);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'ol_key' => 'nullable|string',
            'title' => 'required|string',
            'author' => 'nullable|string',
            'cover_id' => 'nullable|string',
            'status' => 'required|in:want,reading,finished',
            'current_page' => 'integer|min:0',
            'total_pages' => 'required|integer|min:1',
            'rating' => 'nullable|integer|between:1,5',
            'notes' => 'nullable|string'
        ]);

        $currentPage = ($validated['status'] === 'finished') ? $validated['total_pages'] : ($validated['current_page'] ?? 0);

        // Defaulting to user ID 1 for now if no auth is configured
        $user = $request->user() ?? \App\Models\User::find(1);

        $book = $user->books()->create(array_merge($validated, [
            'current_page' => $currentPage
        ]));

        return response()->json($book, 201);
    }

    public function update(Request $request, Book $book)
    {
        // Ensure the book belongs to the user
        $userId = $request->user()?->id ?? 1;
        if ($book->user_id !== $userId) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'current_page' => 'nullable|integer|min:0|max:' . $book->total_pages,
            'status'       => 'nullable|in:want,reading,finished',
            'rating'       => 'nullable|integer|min:1|max:5',
            'notes'        => 'nullable|string',
        ]);

        // Business Logic: If status is manually moved to finished, sync page count
        if (isset($validated['status']) && $validated['status'] === 'finished') {
            $validated['current_page'] = $book->total_pages;
        } elseif (isset($validated['current_page']) && $validated['current_page'] == $book->total_pages) {
            $validated['status'] = 'finished';
        }

        $book->update($validated);
        return response()->json($book);
    }

    public function destroy(Book $book)
    {
        $book->delete();
        return response()->json(['message' => 'Book deleted successfully']);
    }
}
