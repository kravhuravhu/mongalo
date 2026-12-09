@extends('admin.layouts.admin')

@section('title', 'Edit Book | ' . env('PROJECT_NAME', 'IN.iN'))
@section('page-title', 'Edit Book')
@section('breadcrumb', 'Books / Edit')

@section('content')

<div class="books-form">
    <div class="books-form__header">
        <a href="{{ route('admin.books.index') }}" class="btn btn--secondary">
            <i class="fas fa-arrow-left"></i> Back to Books
        </a>
    </div>

    <div class="books-form__card">
        <form method="POST" action="{{ route('admin.books.update', $book) }}" class="admin-form form-loading" id="bookEditForm" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            {{-- ─── TITLE ─── --}}
            <div class="form-group">
                <label for="title">Title <span class="required">*</span></label>
                <input type="text" name="title" id="title" placeholder="Divine Identity" value="{{ old('title', $book->title) }}" required>
                @error('title')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            {{-- ─── SUBTITLE ─── --}}
            <div class="form-group">
                <label for="subtitle">Subtitle</label>
                <input type="text" name="subtitle" id="subtitle" placeholder="Discovering Who You Are in Christ" value="{{ old('subtitle', $book->subtitle) }}">
                @error('subtitle')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            {{-- ─── DESCRIPTION ─── --}}
            <div class="form-group">
                <label for="description">Description</label>
                <textarea name="description" id="description" rows="5" placeholder="Write a brief description of the book...">{{ old('description', $book->description) }}</textarea>
                @error('description')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            {{-- ─── PRICE ─── --}}
            <div class="form-group">
                <label for="price">Digital Price (ZAR)</label>
                <input type="number" name="price" id="price" placeholder="199.99" step="0.01" min="0" value="{{ old('price', $book->getRawOriginal('price') ?? 0) }}">
                @error('price')
                    <span class="form-error">{{ $message }}</span>
                @enderror
                <span class="form-help">Set to 0 for free resources</span>
            </div>

            {{-- ─── CURRENT COVER ─── --}}
            @if($book->cover_image)
                <div class="form-group">
                    <label>Current Cover</label>
                    <div class="books-form__current-cover">
                        <img src="{{ asset('storage/books/covers/' . $book->cover_image) }}" alt="{{ $book->title }}">
                        <span>Current cover image</span>
                        <label style="display: flex; align-items: center; gap: 6px; margin-top: 8px; text-transform: none; cursor: pointer;">
                            <input type="checkbox" name="remove_cover_image" value="1"> Remove current cover image
                        </label>
                    </div>
                </div>
            @endif

            {{-- ─── COVER IMAGE ─── --}}
            <div class="form-group">
                <label for="cover_image">Cover Image</label>
                <input type="file" name="cover_image" id="cover_image" accept="image/*" class="file-input">
                <span class="form-help">Upload a new cover image to replace the current one (JPG, PNG, WEBP). Max 2MB.</span>
                @error('cover_image')
                    <span class="form-error">{{ $message }}</span>
                @enderror
                <div class="file-preview" id="coverPreview" style="display: none;">
                    <img src="" alt="Cover preview">
                </div>
            </div>

            {{-- ─── COVER COLOR (FALLBACK) ─── --}}
            <div class="form-group">
                <label for="cover_color">Cover Color (Fallback) <span class="required">*</span></label>
                <input type="color" name="cover_color" id="cover_color" value="{{ old('cover_color', $book->cover_color ?? '#B8926A') }}">
                @error('cover_color')
                    <span class="form-error">{{ $message }}</span>
                @enderror
                <span class="form-help">Used if no cover image is uploaded</span>
            </div>

            {{-- ─── CURRENT BOOK FILE ─── --}}
            @if($book->book_file)
                <div class="form-group">
                    <label>Current Book File</label>
                    <div class="books-form__current-file">
                        <i class="fas fa-file-pdf"></i>
                        <div>
                            <strong>{{ $book->title }}.{{ $book->file_type }}</strong>
                            <span>{{ $book->file_size ?? 'File uploaded' }}</span>
                            <label style="display: flex; align-items: center; gap: 6px; margin-top: 6px; text-transform: none; cursor: pointer;">
                                <input type="checkbox" name="remove_book_file" value="1"> Remove soft copy file (convert to cover / hard-copy only)
                            </label>
                        </div>
                    </div>
                </div>
            @endif

            {{-- ─── BOOK FILE ─── --}}
            <div class="form-group">
                <label for="book_file">Soft Copy File (Optional)</label>
                <input type="file" name="book_file" id="book_file" accept=".pdf,.epub,.mobi,.docx" class="file-input">
                <span class="form-help">Optional (PDF, EPUB, MOBI, DOCX, max 50MB). File type is detected automatically from the uploaded file.</span>
                @error('book_file')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            {{-- ─── CHECKBOXES ─── --}}
            <div class="books-form__checkboxes">
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_free" value="1" id="bookIsFree" {{ old('is_free', $book->is_free) ? 'checked' : '' }}>
                        Free Resource
                    </label>
                    <span class="form-help">Check if this is a free resource</span>
                </div>

                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $book->is_featured) ? 'checked' : '' }}>
                        Featured Book
                    </label>
                    <span class="form-help">Check to highlight on the homepage</span>
                </div>
            </div>

            {{-- ─── HARD COPY OPTION ─── --}}
            @php $hardcopyVisible = old('offers_hardcopy', $book->offers_hardcopy); @endphp
            <div class="books-form__hardcopy" id="hardcopySection">
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="offers_hardcopy" value="1" id="offersHardcopy" {{ $hardcopyVisible ? 'checked' : '' }}>
                        Offer a hard copy of this book
                    </label>
                    <span class="form-help">Users can request or order a printed copy (free resources require collection registration only; paid books include shipping at checkout)</span>
                </div>

                <div class="form-group books-form__hardcopy-price {{ ($hardcopyVisible && !$book->is_free) ? 'books-form__hardcopy-price--visible' : '' }}" id="hardcopyPriceGroup">
                    <label for="hardcopy_price">Hard copy price (ZAR)</label>
                    <input type="number" name="hardcopy_price" id="hardcopy_price" placeholder="250.00" step="0.01" min="0" value="{{ old('hardcopy_price', $book->hardcopy_price) }}">
                    @error('hardcopy_price')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                    <span class="form-help">
                        Total cost of manufacturing and printing one copy — shipping is added on top at checkout.
                        Must be higher than the digital price.
                    </span>
                </div>
            </div>

            {{-- ─── CATEGORY ─── --}}
            @php
                $stdCats = \App\Models\Book::standardCategories();
                $rawCat = old('category', $book->category);
                $isCustomCat = $rawCat && !array_key_exists($rawCat, $stdCats);
                $selectedCat = $isCustomCat ? 'other' : $rawCat;
                $customCatVal = old('custom_category', $isCustomCat ? $book->category_label : '');
            @endphp
            <div class="form-group books-form__category-group books-form__category-group--visible" id="categoryGroup">
                <label for="category">Category</label>
                <select name="category" id="category">
                    <option value="">Select category...</option>
                    <option value="booklet" {{ $selectedCat === 'booklet' ? 'selected' : '' }}>Booklet</option>
                    <option value="pamphlet" {{ $selectedCat === 'pamphlet' ? 'selected' : '' }}>Pamphlet</option>
                    <option value="bible" {{ $selectedCat === 'bible' ? 'selected' : '' }}>Bible</option>
                    <option value="study_guide" {{ $selectedCat === 'study_guide' ? 'selected' : '' }}>Study Guide</option>
                    <option value="other" {{ $selectedCat === 'other' ? 'selected' : '' }}>Other (specify or general)</option>
                </select>
                @error('category')
                    <span class="form-error">{{ $message }}</span>
                @enderror
                <span class="form-help">Used to filter resources on the public library page</span>
            </div>

            <div class="form-group" id="customCategoryGroup" style="{{ $selectedCat === 'other' ? '' : 'display: none;' }}">
                <label for="custom_category">Custom Category Name (Optional)</label>
                <input type="text" name="custom_category" id="custom_category" placeholder="e.g. Devotional, Testimony" value="{{ $customCatVal }}" maxlength="60">
            </div>

            {{-- ─── SORT ORDER ─── --}}
            <div class="form-group" style="max-width: 140px;">
                <label for="sort_order">Sort Order</label>
                <input type="number" name="sort_order" id="sort_order" placeholder="1" value="{{ old('sort_order', $book->sort_order) }}" min="1">
                @error('sort_order')
                    <span class="form-error">{{ $message }}</span>
                @enderror
                <span class="form-help">Lower numbers appear first</span>
            </div>

            {{-- ─── SUBMIT ─── --}}
            <div class="books-form__actions">
                <button type="submit" class="btn btn--primary btn--lg" id="submitBtn">
                    <i class="fas fa-save"></i> 
                    <span class="btn-text">Update Book</span>
                    <span class="btn-loader" style="display: none;">
                        <i class="fas fa-spinner fa-spin"></i> Updating...
                    </span>
                </button>
                <a href="{{ route('admin.books.index') }}" class="btn btn--secondary btn--lg">Cancel</a>
            </div>
        </form>
    </div>
</div>

@endsection

@push('styles')
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/books.css') }}">
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('bookEditForm');
        const submitBtn = document.getElementById('submitBtn');
        
        if (form && submitBtn) {
            form.addEventListener('submit', function() {
                const btnText = submitBtn.querySelector('.btn-text');
                const btnLoader = submitBtn.querySelector('.btn-loader');
                const icon = submitBtn.querySelector('i');
                
                submitBtn.disabled = true;
                if (btnText) btnText.style.display = 'none';
                if (btnLoader) btnLoader.style.display = 'inline';
                if (icon) icon.style.display = 'none';
            });
        }

        /* ─── COVER IMAGE PREVIEW ─── */
        const coverInput = document.getElementById('cover_image');
        const preview = document.getElementById('coverPreview');
        const previewImg = preview ? preview.querySelector('img') : null;

        if (coverInput && preview && previewImg) {
            coverInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImg.src = e.target.result;
                        preview.style.display = 'block';
                    };
                    reader.readAsDataURL(this.files[0]);
                } else {
                    preview.style.display = 'none';
                }
            });
        }

        /* ─── FREE / HARDCOPY PRICE SYNC ─── */
        const isFreeCheckbox = document.getElementById('bookIsFree');
        const offersHardcopy = document.getElementById('offersHardcopy');
        const hardcopyPriceGroup = document.getElementById('hardcopyPriceGroup');

        function syncHardcopyPrice() {
            if (!hardcopyPriceGroup) return;
            const show = offersHardcopy && offersHardcopy.checked && !(isFreeCheckbox && isFreeCheckbox.checked);
            hardcopyPriceGroup.classList.toggle('books-form__hardcopy-price--visible', show);
        }

        if (isFreeCheckbox) isFreeCheckbox.addEventListener('change', syncHardcopyPrice);
        if (offersHardcopy) offersHardcopy.addEventListener('change', syncHardcopyPrice);
        syncHardcopyPrice();

        /* ─── CUSTOM CATEGORY TOGGLE ─── */
        const categorySelect = document.getElementById('category');
        const customCategoryGroup = document.getElementById('customCategoryGroup');
        if (categorySelect && customCategoryGroup) {
            categorySelect.addEventListener('change', function () {
                customCategoryGroup.style.display = this.value === 'other' ? 'block' : 'none';
            });
        }
    });
</script>
@endpush