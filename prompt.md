# Metatinta Technical Specification: Module 2 & 3

## 1. Database Migration (`create_books_table.php`)

**Requirement:** Ensure `total_pages` is present and defaults to 0 to trigger manual entry if API data is missing.

```php
Schema::create('books', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->onDelete('cascade');
    $table->string('ol_key'); // Open Library Work ID (e.g., /works/OL123W)
    $table->string('title');
    $table->string('author')->nullable();
    $table->string('cover_id')->nullable();
    $table->integer('total_pages')->default(0); 
    $table->integer('current_page')->default(0);
    $table->enum('status', ['want', 'reading', 'finished'])->default('want');
    $table->integer('rating')->nullable(); // 1-5 scale
    $table->text('notes')->nullable();
    $table->timestamps();
});

```

---

## 2. Backend Logic (`BookController.php`)

**Requirement:** Implement the "Instant Completion" logic. If a user adds a book as 'finished', the `current_page` must match `total_pages`.

```php
public function store(Request $request)
{
    $validated = $request->validate([
        'ol_key' => 'required|string',
        'title' => 'required|string',
        'author' => 'nullable|string',
        'cover_id' => 'nullable|string',
        'total_pages' => 'required|integer|min:1',
        'status' => 'required|in:want,reading,finished',
    ]);

    // Logic: If finished, set current_page to total_pages
    $currentPage = ($validated['status'] === 'finished') ? $validated['total_pages'] : 0;

    $book = $request->user()->books()->create(array_merge($validated, [
        'current_page' => $currentPage
    ]));

    return redirect()->back();
}

```

---

## 3. Open Library API Integration (Frontend)

**Requirement:** Use the `fields` parameter to ensure `number_of_pages_median` is returned.

* **Endpoint:** `https://openlibrary.org/search.json`
* **Params:** `q={query}`, `limit=10`, `fields=key,title,author_name,cover_i,number_of_pages_median`

### Search Logic (`BookSearch.vue`)

```javascript
const searchBooks = async (query) => {
    loading.value = true;
    try {
        const response = await axios.get(`https://openlibrary.org/search.json`, {
            params: {
                q: query,
                limit: 8,
                fields: 'key,title,author_name,cover_i,number_of_pages_median'
            }
        });
        
        results.value = response.data.docs.map(book => ({
            ol_key: book.key,
            title: book.title,
            author: book.author_name?.[0] || 'Unknown Author',
            cover_id: book.cover_i,
            total_pages: book.number_of_pages_median || 0 // Default to 0 for manual entry
        }));
    } finally {
        loading.value = false;
    }
};

```

---

## 4. UI Logic: "Add Book" Dialog (PrimeVue)

**Requirement:** Provide a manual override for page counts and a status selector.

* **Component:** `Dialog`
* **Status Selector:** `SelectButton` or `Dropdown` with options: `want`, `reading`, `finished`.
* **Page Input:** `InputNumber` (only editable if `total_pages` is 0 or user wants to correct it).

### Agent Logic Rule:

1. **Check Page Count:** If the selected book from search has `total_pages === 0`, the `InputNumber` field MUST be autofocus and required.
2. **Percent Calculation:** Display progress using the formula: `(current_page / total_pages) * 100`. Prevent division by zero errors by checking if `total_pages > 0`.

---

## 5. Dashboard View (`Index.vue`)

**Requirement:** Organize books by status using PrimeVue `Tabs`.

* **Tab 1 (Reading):** Show books with a `ProgressBar` and a "Quick Update" button for `current_page`.
* **Tab 2 (Queue):** Show books with "Want to Read" status.
* **Tab 3 (History):** Show books with "Finished" status and their 5-star `Rating`.

---

**AI Agent Prompt Extension:**

> "Execute the creation of the `Book` model and `BookController`. Then, build the Vue components using PrimeVue's `Dialog`, `InputNumber`, and `SelectButton` to handle the book importing process as described above."
