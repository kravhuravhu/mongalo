<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $query = Book::query();

        /* ─── SEARCH ─── */
        if ($request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhere('subtitle', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        /* ─── FILTER ─── */
        if ($request->filter === 'paid') {
            $query->where('is_free', false);
        } elseif ($request->filter === 'free') {
            $query->where('is_free', true);
        } elseif ($request->filter === 'featured') {
            $query->where('is_featured', true);
        }

        /* ─── SORT BY LATEST ─── */
        $query->orderBy('created_at', 'desc');

        $books = $query->paginate(20);

        /* ─── AJAX REQUEST ─── */
        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.books._table', compact('books'))->render(),
                'total' => $books->total(),
            ]);
        }

        // ─── NORMAL REQUEST ───
        return view('admin.books.index', compact('books'));
    }

    public function create()
    {
        return view('admin.books.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|max:255',
            'subtitle' => 'nullable|max:255',
            'description' => 'nullable',
            'price' => 'nullable|numeric|min:0',
            'is_free' => 'boolean',
            'is_featured' => 'boolean',
            'offers_hardcopy' => 'boolean',
            'hardcopy_price' => 'nullable|numeric|min:0',
            'cover_color' => 'nullable|max:50',
            'cover_image' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'book_file' => 'nullable|file|mimes:pdf,epub,mobi,docx|max:51200',
            'category' => 'nullable|string|max:60',
            'custom_category' => 'nullable|string|max:60',
        ], [
            'book_file.max' => 'The book file must not be greater than 50MB.',
            'book_file.mimes' => 'The book file must be a PDF, EPUB, MOBI, or DOCX file.',
            'cover_image.max' => 'The cover image must not be greater than 2MB.',
            'cover_image.mimes' => 'The cover image must be a JPEG, PNG, or WEBP file.',
        ]);

        $isFree = $request->boolean('is_free');
        $hasFile = $request->hasFile('book_file');
        $offersHardcopy = $request->boolean('offers_hardcopy') || ($isFree && !$hasFile);
        $price = $isFree ? 0.00 : (float) ($request->price ?? 0);
        $hardcopyPrice = ($offersHardcopy && !$isFree) ? (float) ($request->hardcopy_price ?? 0) : null;

        if (!$isFree && $offersHardcopy) {
            if ($hardcopyPrice <= 0) {
                return back()
                    ->withInput()
                    ->withErrors(['hardcopy_price' => 'Please enter a hard copy price greater than 0.']);
            }
            if ($price > 0 && $hardcopyPrice <= $price) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'hardcopy_price' => 'The hard copy price must be higher than the digital price (manufacturing + printing costs).',
                    ]);
            }
        }

        if (!$isFree && !$hasFile && !$offersHardcopy) {
            return back()
                ->withInput()
                ->withErrors(['book_file' => 'Upload a digital file or enable Hard Copy for a paid book.']);
        }

        $category = $this->resolveCategory($request);

        $bookData = [
            'title' => $request->title,
            'slug' => Book::generateUniqueSlug($request->title),
            'subtitle' => $request->subtitle,
            'description' => $request->description,
            'price' => $price,
            'is_free' => $isFree,
            'is_featured' => $request->boolean('is_featured'),
            'offers_hardcopy' => $offersHardcopy,
            'hardcopy_price' => $hardcopyPrice,
            'category' => $category,
            'cover_color' => $request->cover_color ?? '#B8926A',
            'sort_order' => Book::count() + 1,
        ];

        /* ─── UPLOAD COVER IMAGE ─── */
        if ($request->hasFile('cover_image')) {
            $coverFile = $request->file('cover_image');
            $coverName = 'cover-' . time() . '.' . $coverFile->getClientOriginalExtension();
            $coverFile->storeAs('books/covers', $coverName, 'public');
            $bookData['cover_image'] = $coverName;
        }

        /* ─── UPLOAD BOOK FILE ─── */
        if ($request->hasFile('book_file')) {
            $bookFile = $request->file('book_file');
            $ext = strtolower($bookFile->getClientOriginalExtension());
            $fileName = Str::slug($request->title) . '-' . time() . '.' . $ext;
            $bookFile->storeAs('books/files', $fileName, 'public');
            
            $bookData['book_file'] = $fileName;
            $bookData['file_type'] = $ext;
            $bookData['file_size'] = $this->formatFileSize($bookFile->getSize());
        }

        $book = Book::create($bookData);

        Log::info('Book created by admin', [
            'book_id' => $book->id,
            'book_title' => $book->title,
            'admin_id' => session('admin_id'),
            'admin_name' => session('admin_name'),
            'ip' => $request->ip(),
        ]);

        return redirect()->route('admin.books.index')->with('success', 'Book created successfully!');
    }

    public function edit(Book $book)
    {
        return view('admin.books.edit', compact('book'));
    }

    public function update(Request $request, Book $book)
    {
        $request->validate([
            'title' => 'required|max:255',
            'subtitle' => 'nullable|max:255',
            'description' => 'nullable',
            'price' => 'nullable|numeric|min:0',
            'is_free' => 'boolean',
            'is_featured' => 'boolean',
            'offers_hardcopy' => 'boolean',
            'hardcopy_price' => 'nullable|numeric|min:0',
            'cover_color' => 'nullable|max:50',
            'cover_image' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'book_file' => 'nullable|file|mimes:pdf,epub,mobi,docx|max:51200',
            'category' => 'nullable|string|max:60',
            'custom_category' => 'nullable|string|max:60',
            'sort_order' => 'nullable|integer|min:1',
        ]);

        $isFree = $request->boolean('is_free');
        $willHaveFile = $request->hasFile('book_file') || (!$request->boolean('remove_book_file') && !empty($book->book_file));
        $offersHardcopy = $request->boolean('offers_hardcopy') || ($isFree && !$willHaveFile);
        $price = $isFree ? 0.00 : (float) ($request->price ?? 0);
        $hardcopyPrice = ($offersHardcopy && !$isFree) ? (float) ($request->hardcopy_price ?? 0) : null;

        if (!$isFree && $offersHardcopy) {
            if ($hardcopyPrice <= 0) {
                return back()
                    ->withInput()
                    ->withErrors(['hardcopy_price' => 'Please enter a hard copy price greater than 0.']);
            }
            if ($price > 0 && $hardcopyPrice <= $price) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'hardcopy_price' => 'The hard copy price must be higher than the digital price (manufacturing + printing costs).',
                    ]);
            }
        }

        if (!$isFree && !$willHaveFile && !$offersHardcopy) {
            return back()
                ->withInput()
                ->withErrors(['book_file' => 'Upload a digital file or enable Hard Copy for a paid book.']);
        }

        $category = $this->resolveCategory($request);

        $bookData = [
            'title' => $request->title,
            'slug' => Book::generateUniqueSlug($request->title, $book->id),
            'subtitle' => $request->subtitle,
            'description' => $request->description,
            'price' => $price,
            'is_free' => $isFree,
            'is_featured' => $request->boolean('is_featured'),
            'offers_hardcopy' => $offersHardcopy,
            'hardcopy_price' => $hardcopyPrice,
            'cover_color' => $request->cover_color ?? '#B8926A',
            'category' => $category,
            'sort_order' => $request->sort_order ?? $book->sort_order,
        ];

        /* ─── UPLOAD COVER IMAGE ─── */
        if ($request->hasFile('cover_image')) {
            /* ─── DELETE OLD COVER ─── */
            if ($book->cover_image) {
                Storage::disk('public')->delete('books/covers/' . $book->cover_image);
            }
            
            $coverFile = $request->file('cover_image');
            $coverName = 'cover-' . time() . '.' . $coverFile->getClientOriginalExtension();
            $coverFile->storeAs('books/covers', $coverName, 'public');
            $bookData['cover_image'] = $coverName;
        } elseif ($request->boolean('remove_cover_image') && $book->cover_image) {
            Storage::disk('public')->delete('books/covers/' . $book->cover_image);
            $bookData['cover_image'] = null;
        }

        /* ─── UPLOAD BOOK FILE ─── */
        if ($request->hasFile('book_file')) {
            /* ─── DELETE OLD FILE ─── */
            if ($book->book_file) {
                Storage::disk('public')->delete('books/files/' . $book->book_file);
            }
            
            $bookFile = $request->file('book_file');
            $ext = strtolower($bookFile->getClientOriginalExtension());
            $fileName = Str::slug($request->title) . '-' . time() . '.' . $ext;
            $bookFile->storeAs('books/files', $fileName, 'public');
            
            $bookData['book_file'] = $fileName;
            $bookData['file_type'] = $ext;
            $bookData['file_size'] = $this->formatFileSize($bookFile->getSize());
        } elseif ($request->boolean('remove_book_file') && $book->book_file) {
            Storage::disk('public')->delete('books/files/' . $book->book_file);
            $bookData['book_file'] = null;
            $bookData['file_type'] = null;
            $bookData['file_size'] = null;
        }

        $book->update($bookData);

        Log::info('Book updated by admin', [
            'book_id' => $book->id,
            'book_title' => $book->title,
            'admin_id' => session('admin_id'),
            'admin_name' => session('admin_name'),
            'ip' => $request->ip(),
        ]);

        return redirect()->route('admin.books.index')->with('success', 'Book updated successfully!');
    }

    public function destroy(Book $book, Request $request)
    {
        Log::info('Book deleted by admin', [
            'book_id' => $book->id,
            'book_title' => $book->title,
            'admin_id' => session('admin_id'),
            'admin_name' => session('admin_name'),
            'ip' => $request->ip(),
        ]);

        /* ─── DELETE FILES ─── */
        if ($book->cover_image) {
            Storage::disk('public')->delete('books/covers/' . $book->cover_image);
        }
        if ($book->book_file) {
            Storage::disk('public')->delete('books/files/' . $book->book_file);
        }

        $book->delete();
        return redirect()->route('admin.books.index')->with('success', 'Book deleted successfully!');
    }

    /* ─── HELPER ─── */
    private function resolveCategory(Request $request): ?string
    {
        $category = trim((string) $request->input('category', ''));
        if ($category === 'other' && $request->filled('custom_category')) {
            return Str::slug($request->input('custom_category'), '_');
        }

        return $category !== '' ? $category : null;
    }

    private function formatFileSize($bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }
}