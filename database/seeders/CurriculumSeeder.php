<?php

namespace Database\Seeders;

use App\Learning\LearningRewards;
use App\Models\Assessment;
use App\Models\LearningPath;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CurriculumSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->laravel();
            $this->python();
            $this->projects();
        });

        User::query()->whereDoesntHave('rewards')
            ->where(fn ($query) => $query->has('progress')->orWhereHas('attempts', fn ($attempts) => $attempts->whereNull('questions')))
            ->eachById(fn (User $learner) => app(LearningRewards::class)->restore($learner));
    }

    private function laravel(): void
    {
        $path = LearningPath::updateOrCreate(['slug' => 'laravel'], [
            'title' => 'Laravel Web Development',
            'summary' => 'Build a product page with routes, parameters and Blade.',
        ]);

        $this->lesson($path, 1, 'first-route', 'Your first Laravel route', 10, <<<'MD'
        ## What happens when you open a URL?

        A browser asks for a page using an HTTP **GET** request. Laravel looks for a matching method and path, runs the associated function, then turns its return value into a response.

        ## Build a storefront

        In a separate Laravel practice project, open `routes/web.php`. Keep the existing `use Illuminate\Support\Facades\Route;` import and add:

        ```php
        Route::get('/shop', function () {
            return 'Welcome to Paper & Ink';
        });
        ```

        From the project directory run `php artisan serve`. Open the address it prints with `/shop` appended. You should see **Welcome to Paper & Ink**. No database query or template is needed for this response.

        ## Try it yourself

        Add a second GET route for `/hours` that returns `Open 9 to 5`. Run `php artisan route:list --path=hours`. Look for a GET entry, then visit the URL. If you see a 404, check the spelling of the path and confirm you started the right project.
        MD);

        $this->lesson($path, 2, 'product-parameter', 'Read a product from the URL', 8, <<<'MD'
        ## One route, many products

        A route parameter is a named gap in a URL. Add this route alongside your shop route in `routes/web.php`:

        ```php
        Route::get('/shop/{product}', function (string $product) {
            return response()->json(['product' => $product]);
        })->whereAlphaNumeric('product');
        ```

        Visit `/shop/pen`. The text **pen** fills the parameter and the response is `{"product":"pen"}`. Change the URL to `/shop/planner` without editing the code. What changes?

        ## Test the boundary

        Try `/shop/gel-pen`. The constraint accepts letters and digits, not hyphens, so this route will not match. Replace the constraint with `->where('product', '[a-z-]+')` to allow lowercase slugs with hyphens. Check that `/shop/gel-pen` now works and `/shop/42` no longer matches.
        MD);

        $lesson = $this->lesson($path, 3, 'blade-product', 'Render a Blade product page', 12, <<<'MD'
        ## Separate the data from the page

        Replace the JSON return statement in the previous route with:

        ```php
        return view('product', ['name' => $product]);
        ```

        Laravel looks in `resources/views` for a template called `product.blade.php`. The array key **name** becomes a variable called `$name` inside the template.

        ## Create the template

        Create `resources/views/product.blade.php` and add:

        ```html
        <h1>{{ ucfirst($name) }}</h1>
        <a href="/shop">Back to shop</a>
        ```

        Visit `/shop/pen`. You should see **Pen** above a link to the storefront. Blade's double braces escape HTML, so the value is treated as text rather than page markup.

        ## Extend the page

        Add `'stock' => 12` to the view data and display `<p>{{ $stock }} in stock</p>`. Reload to confirm the heading, stock count and back link all work.
        MD);

        Assessment::updateOrCreate(['slug' => 'laravel-basics'], [
            'lesson_id' => $lesson->id,
            'type' => 'quiz',
            'title' => 'Laravel fundamentals',
            'instructions' => 'Choose one answer per question. Check your reasoning against the explanations after submitting.',
            'questions' => [
                [
                    'prompt' => 'Which route handles a browser visit to /shop?',
                    'topic' => 'HTTP routing',
                    'lesson' => 'first-route',
                    'choices' => ["Route::post('/shop', ...)", "Route::get('/shop', ...)", "Route::get('/hours', ...)"],
                    'answer' => "Route::get('/shop', ...)",
                    'explanation' => 'Opening the address sends GET. Both the method and the path must match.',
                ],
                [
                    'prompt' => 'For /shop/{product}, which value does /shop/pen pass to the function?',
                    'topic' => 'Route parameters',
                    'lesson' => 'product-parameter',
                    'choices' => ['pen', 'product', 'shop/pen'],
                    'answer' => 'pen',
                    'explanation' => 'Only the segment in the position of {product} is captured.',
                ],
                [
                    'prompt' => "Which template does view('product') load by default?",
                    'topic' => 'Blade templates',
                    'lesson' => 'blade-product',
                    'choices' => ['routes/product.php', 'resources/product.html', 'resources/views/product.blade.php'],
                    'answer' => 'resources/views/product.blade.php',
                    'explanation' => 'Laravel resolves the view name inside resources/views and recognizes the Blade extension.',
                ],
            ],
        ]);
    }

    private function python(): void
    {
        $path = LearningPath::updateOrCreate(['slug' => 'python'], [
            'title' => 'Python for Business Analytics',
            'summary' => 'Turn sales records into revenue and regional insights.',
        ]);

        $this->lesson($path, 1, 'revenue', 'Calculate revenue with Python', 8, <<<'MD'
        ## How much did we sell?

        Paper & Ink sold four notebooks at $12 each. **Revenue** measures sales before costs. It is not profit. Calculate revenue for one order by multiplying the quantity by the unit price.

        ## Run the calculation

        Save this as `sales.py` and run `py sales.py` in PowerShell with Python 3 installed. You can also paste it into a Python 3 notebook.

        ```python
        units = 4
        unit_price = 12
        revenue = units * unit_price
        print(f"Revenue: ${revenue:,.2f}")
        ```

        The first two lines assign numbers to meaningful names. The third multiplies them. The f-string formats the result as **Revenue: $48.00** without changing the stored number.

        ## Try a pricing decision

        A promotion reduces the price to $10. How many whole notebooks must you sell to beat the original revenue? Change both inputs and rerun. Four yield $40; five yield $50. Selling more units is only useful here if the total exceeds $48.
        MD);

        $this->lesson($path, 2, 'order-totals', 'Summarize a list of orders', 10, <<<'MD'
        ## Measure the typical purchase

        Average order value divides total sales by the number of orders, not by the number of units. In a new Python file, represent each order as a pair of numbers:

        ```python
        orders = [(4, 12), (10, 3), (6, 3)]
        total = 0
        for units, price in orders:
            total += units * price

        print(total)
        print(total / len(orders))
        ```

        Python unpacks each pair into two variables. The indented line adds one order's sales to a running total. The loop produces **96** in revenue across three orders, so the average is **32**.

        ## Check your understanding

        Append `(5, 12)` to the list. Predict the result before running it. The new total is 156 and the average rises to 39. An empty list would cause division by zero: use `if orders:` before calculating an average.
        MD);

        $lesson = $this->lesson($path, 3, 'csv-sales', 'Analyze sales from a CSV file', 15, <<<'MD'
        ## Replace manual entry with a file

        Download **store-sales.csv** from the practice activity linked below. Save it beside a new Python script. Each row represents a separate order and the first line names the columns. All prices are whole US dollars.

        ```python
        import csv

        with open("store-sales.csv", newline="", encoding="utf-8") as source:
            rows = list(csv.DictReader(source))

        print(len(rows), rows[0]["region"])
        ```

        Run the script from that directory. Expect **8 North**. The header is not counted as an order. Values from the CSV are strings, so convert them before doing arithmetic.

        ## Compare regions

        Add the following to the same script. A dictionary holds a subtotal for each region. The first time a region appears, `get` supplies zero.

        ```python
        sales = {}
        for row in rows:
            region = row["region"]
            amount = int(row["units"]) * int(row["unit_price"])
            sales[region] = sales.get(region, 0) + amount

        print(sales)
        print(sum(sales.values()))
        ```

        Use the output in the practice lab. Divide the grand total by the order count for average order value. A larger regional total describes this sample only; it does not tell you which region was more profitable.
        MD);

        Assessment::updateOrCreate(['slug' => 'store-sales'], [
            'lesson_id' => $lesson->id,
            'type' => 'practice',
            'title' => 'Regional sales analysis',
            'instructions' => 'Paper & Ink needs a weekly sales report. Download the eight orders, then use Python or a spreadsheet to calculate revenue per row (units × unit_price). Enter amounts in USD without currency symbols.',
            'questions' => [
                [
                    'prompt' => 'What is total revenue across both regions?',
                    'topic' => 'Revenue',
                    'lesson' => 'revenue',
                    'answer' => '284',
                    'explanation' => 'The eight order values are 48, 30, 18, 60, 60, 20, 24 and 24. Their sum is $284.',
                ],
                [
                    'prompt' => 'How much revenue came from the North region?',
                    'topic' => 'CSV grouping',
                    'lesson' => 'csv-sales',
                    'answer' => '150',
                    'explanation' => 'Orders 101, 103, 105 and 107 contribute $48 + $18 + $60 + $24. North leads South by $16.',
                ],
                [
                    'prompt' => 'What is the average order value?',
                    'topic' => 'Order averages',
                    'lesson' => 'order-totals',
                    'answer' => '35.50',
                    'explanation' => 'Divide $284 by eight distinct orders, not by the number of units sold.',
                ],
            ],
        ]);
    }

    private function lesson(LearningPath $path, int $position, string $slug, string $title, int $minutes, string $body): Lesson
    {
        $module = $path->modules()->firstOrCreate(['slug' => $path->slug.'-foundations'], [
            'title' => $path->slug === 'laravel' ? 'Storefront foundations' : 'Sales reporting foundations',
        ]);
        [$topic, $keywords] = match ($slug) {
            'first-route' => ['HTTP routing', 'request response closure web server GET URL URI artisan'],
            'product-parameter' => ['Route parameters', 'dynamic routes JSON constraints validation regex slug'],
            'blade-product' => ['Blade templates', 'MVC view escaping HTML XSS variables'],
            'revenue' => ['Revenue', 'multiplication variable numeric types f-string formatting'],
            'order-totals' => ['Order averages', 'iteration tuple loop mean sum aggregation data cleaning'],
            'csv-sales' => ['CSV grouping', 'dictionary file input grouping aggregation segmentation'],
            default => throw new \InvalidArgumentException('Missing topic metadata for '.$slug),
        };
        $difficulty = $position === 3 ? 'Intermediate' : 'Beginner';

        return $path->lessons()->updateOrCreate(['slug' => $slug], [
            ...compact('position', 'title', 'minutes', 'body', 'topic', 'keywords', 'difficulty'),
            'module_id' => $module->id,
        ]);
    }

    private function projects(): void
    {
        Assessment::updateOrCreate(['slug' => 'clean-orders'], [
            'lesson_id' => Lesson::whereSlug('order-totals')->firstOrFail()->id,
            'title' => 'Clean a sales export',
            'type' => 'activity',
            'instructions' => 'The export contains (order, units, price): (A, 3, 12), (A, 3, 12), (B, 2, 5), (C, 1, missing). Keep one copy per order and quarantine incomplete rows. Do not replace a missing price with zero.',
            'questions' => [
                [
                    'prompt' => 'Which Python structure can track order IDs you have already processed without duplicates?',
                    'choices' => ['set', 'float', 'str'],
                    'answer' => 'set',
                    'explanation' => 'Before adding an order to the total, check whether its ID is in a set of seen IDs. An ID belongs in the set only once.',
                    'topic' => 'Data cleaning',
                ],
                [
                    'prompt' => 'What is revenue in USD after cleaning?',
                    'answer' => '46',
                    'explanation' => 'Count A once for $36 and B once for $10. Flag C for follow-up instead of guessing the price.',
                    'topic' => 'Data cleaning',
                ],
            ],
        ]);

        Assessment::updateOrCreate(['slug' => 'storefront-project'], [
            'lesson_id' => Lesson::whereSlug('product-parameter')->firstOrFail()->id,
            'title' => 'Storefront capstone',
            'type' => 'capstone',
            'instructions' => 'After the Blade lesson, build a local product detail page. Implement GET /items/{sku}, restrict the SKU to letters and digits, and pass it to the item view under the key code. Submit the two requested snippets and check your local page. SkillPath compares the specified syntax and expected outputs; it never executes your code.',
            'questions' => [
                [
                    'prompt' => 'Inside the route closure, write the complete return statement using view(), the template name item and a short array mapping code to $sku. Include the semicolon.',
                    'format' => 'code',
                    'answer' => "return view('item', ['code' => \$sku]);",
                    'explanation' => 'The first argument resolves resources/views/item.blade.php. The second provides the route value as $code to the template.',
                    'topic' => 'Route parameters',
                ],
                [
                    'prompt' => 'Write the complete h1 element in item.blade.php. Use escaped Blade braces around strtolower($code) with no other text.',
                    'format' => 'code',
                    'answer' => '<h1>{{ strtolower($code) }}</h1>',
                    'explanation' => 'Double braces escape the result. The HTML heading contains only the lowercase SKU.',
                    'topic' => 'Blade templates',
                    'lesson' => 'blade-product',
                ],
                [
                    'prompt' => 'Visit /items/ABC7. What heading does the page render?',
                    'choices' => ['ABC7', 'abc7', 'sku'],
                    'answer' => 'abc7',
                    'explanation' => 'The route captures ABC7. The item view receives it as $code. strtolower converts just its letters before Blade prints the value.',
                    'topic' => 'Blade templates',
                    'lesson' => 'blade-product',
                ],
                [
                    'prompt' => 'With no fallback routes, what HTTP status is returned by GET /items/AB-7?',
                    'choices' => ['200', '404', '500'],
                    'answer' => '404',
                    'explanation' => 'whereAlphaNumeric rejects the hyphen before the handler runs. There is no matching route, so Laravel returns 404.',
                    'topic' => 'Route parameters',
                ],
                [
                    'prompt' => 'Use a client to send POST /items/ABC7 without defining a POST route. What response status do you observe?',
                    'choices' => ['405', '404', '200'],
                    'answer' => '405',
                    'explanation' => 'The URI exists but the method is not allowed. A read-only product page should not accept a POST.',
                    'topic' => 'HTTP routing',
                    'lesson' => 'first-route',
                ],
            ],
        ]);
    }
}
