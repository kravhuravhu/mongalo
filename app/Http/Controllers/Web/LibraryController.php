<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    protected array $categories = ['booklet', 'pamphlet', 'bible', 'study_guide', 'other'];
    
    public function books(Request $request)
    {
        return $this->render($request, 'books');
    }

    public function resources(Request $request)
    {
        return $this->render($request, 'resources');
    }

    protected function render(Request $request, string $tab)
    {
        // ─── GET CATEGORY FROM QUERY ───
        $category = $request->get('cat', 'all');

        // ─── PAID BOOKS ───
        $paidBooks = Book::getCachedPaidBooks();

        // ─── FREE RESOURCES ───
        $resources = Book::where('is_free', true)
            ->orderBy('sort_order')
            ->orderBy('created_at', 'desc')
            ->get();

        // ─── INCLUDE STANDARD + ANY CUSTOM CATEGORIES PRESENT ON RESOURCES ───
        $customCategories = $resources->pluck('category')
            ->filter(fn ($cat) => $cat && !in_array($cat, $this->categories, true))
            ->unique()
            ->values()
            ->all();

        $allCategories = array_merge($this->categories, $customCategories);

        if ($category !== 'all' && !in_array($category, $allCategories, true)) {
            $category = 'all';
        }

        // ─── CATEGORY COUNTS ───
        $counts = ['all' => $resources->count()];
        
        foreach ($allCategories as $key) {
            $counts[$key] = $resources->where('category', $key)->count();
        }

        $chips = [
            'all'         => 'All Resources',
            'pamphlet'    => 'Pamphlets',
            'booklet'     => 'Booklets',
            'study_guide' => 'Study Guides',
            'bible'       => 'Bibles',
            'other'       => 'Others',
        ];
        foreach ($customCategories as $custom) {
            $chips[$custom] = \Illuminate\Support\Str::title(str_replace(['_', '-'], ' ', $custom));
        }

        $paymentGateways = app(PaymentService::class)->customerCheckoutGateways();
        return view('public.library.v160.index', compact(
            'tab', 'paidBooks', 'resources', 'counts', 'category', 'chips', 'paymentGateways'
        ));
    }
}
