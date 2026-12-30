<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\CalendarBadge;
use App\Models\CalendarEvent;
use App\Models\ChatMessage;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\DealerDocument;
use App\Models\Faq;
use App\Models\Group;
use App\Models\JobApplication;
use App\Models\JobPost;
use App\Models\MediaLibrary;
use App\Models\MobileApp;
use App\Models\PortfolioItem;
use App\Models\Post;
use App\Models\PostLike;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductDealer;
use App\Models\Review;
use App\Models\Service;
use App\Models\Subscriber;
use App\Models\Type;
use App\Models\User;
use App\Models\UserDocument;
use App\Models\Wishlist;
use App\Support\Outbound;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo data for every screen the other seeders leave empty: FAQs, contacts,
 * subscribers, chat, reviews, wishlists, post likes, related products and product
 * gallery, coupon↔product links, job applications, app links, calendar, bookings,
 * media groups, documents — and the product rows under every Featured / Top category.
 *
 * Safe to run again: each block only fills a table that has no rows yet (and the
 * category block only tops up categories that are short of products), so a second
 * `php artisan db:seed --class=DemoExtrasSeeder` adds nothing. Fake content — not
 * for a real deploy's first seed (see DatabaseSeeder).
 */
class DemoExtrasSeeder extends Seeder
{
    public function run(): void
    {
        $this->categoryProducts();
        $this->faqs();
        $this->contacts();
        $this->subscribers();
        $this->mediaAndProductGallery();
        $this->relatedProducts();
        $this->couponProducts();
        $this->reviews();
        $this->wishlists();
        $this->postLikes();
        $this->chat();
        $this->jobApplications();
        $this->bookings();
        $this->mobileApps();
        $this->calendar();
        $this->groups();
        $this->documents();
        $this->portfolio();
    }

    /** Only seed a table that is still empty. */
    private function empty(string $table): bool
    {
        return DB::table($table)->count() === 0;
    }

    private function customers()
    {
        $customers = User::role('customer')->get();

        return $customers->isNotEmpty() ? $customers : User::factory()->count(5)->create();
    }

    private function admin(): User
    {
        return User::role('admin')->first() ?? User::first();
    }

    /**
     * Every Featured or Top category gets at least four active products, so the
     * home page's Top categories and per-category product rows are never blank.
     */
    private function categoryProducts(): void
    {
        $products = Product::query()->active()->get();

        if ($products->count() < 8) {
            $products = $products->merge(Product::factory()->published()->count(8 - $products->count())->create());
        }

        ProductCategory::query()->active()
            ->where(fn ($q) => $q->where('featured', true)->orWhere('top_category', true))
            ->get()
            ->each(function (ProductCategory $category) use ($products): void {
                $have = $category->products()->count();

                if ($have < 4) {
                    $category->products()->syncWithoutDetaching(
                        $products->shuffle()->take(4 - $have)->pluck('id')->all(),
                    );
                }
            });
    }

    private function faqs(): void
    {
        if (! $this->empty('faqs')) {
            return;
        }

        $questions = [
            ['How long does delivery take?', 'Inside Dhaka 1–2 working days, the rest of the country 3–5 working days.'],
            ['Can I return or exchange a product?', 'Yes — within 7 days of delivery, unopened and in its original packaging.'],
            ['Which payment methods do you accept?', 'Cash on delivery, bKash, card (Stripe) and PayPal.'],
            ['Is the product genuine?', 'Every product is sourced directly from the manufacturer or an authorised dealer.'],
        ];

        Product::query()->active()->take(6)->get()->each(function (Product $product) use ($questions): void {
            foreach ($questions as $i => [$question, $answer]) {
                Faq::create([
                    'faqable_type' => $product->getMorphClass(),
                    'faqable_id' => $product->id,
                    'question' => $question,
                    'answer' => $answer,
                    'is_active' => true,
                    'sort_order' => $i,
                ]);
            }
        });
    }

    private function contacts(): void
    {
        if ($this->empty('contacts')) {
            Contact::factory()->count(6)->create();
            Contact::factory()->read()->count(4)->create();
        }
    }

    private function subscribers(): void
    {
        if ($this->empty('subscribers')) {
            Subscriber::factory()->count(10)->create();
            Subscriber::factory()->unsubscribed()->count(2)->create();
        }
    }

    /** A small media library (remote placeholders) and a gallery for each product. */
    private function mediaAndProductGallery(): void
    {
        if ($this->empty('media_library')) {
            $admin = $this->admin();

            foreach (range(1, 12) as $i) {
                $url = "https://picsum.photos/seed/codeware-media-{$i}/800/600";

                MediaLibrary::factory()->create([
                    'filename' => "demo-{$i}.jpg",
                    'original_filename' => "demo-{$i}.jpg",
                    'path' => "media/demo-{$i}.jpg",
                    'url' => $url,
                    'title' => "Demo image {$i}",
                    'uploaded_by' => $admin->id,
                ]);
            }
        }

        if ($this->empty('product_media')) {
            $mediaIds = MediaLibrary::query()->pluck('id');

            Product::query()->active()->take(10)->get()->each(function (Product $product) use ($mediaIds): void {
                $mediaIds->shuffle()->take(3)->values()->each(fn ($id, $order) => DB::table('product_media')->insert([
                    'product_id' => $product->id,
                    'media_library_id' => $id,
                    'sort_order' => $order,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            });
        }
    }

    private function relatedProducts(): void
    {
        if (! $this->empty('product_related_product')) {
            return;
        }

        $products = Product::query()->active()->get();

        $products->each(function (Product $product) use ($products): void {
            $product->relatedProducts()->syncWithoutDetaching(
                $products->where('id', '!=', $product->id)->shuffle()->take(3)->pluck('id')->all(),
            );
        });
    }

    private function couponProducts(): void
    {
        if (! $this->empty('coupon_product')) {
            return;
        }

        $productIds = Product::query()->active()->pluck('id');

        DB::table('coupons')->orderBy('id')->take(3)->pluck('id')->each(function ($couponId) use ($productIds): void {
            $productIds->shuffle()->take(3)->each(fn ($productId) => DB::table('coupon_product')->insert([
                'coupon_id' => $couponId,
                'product_id' => $productId,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        });
    }

    private function reviews(): void
    {
        if (! $this->empty('reviews')) {
            return;
        }

        $customers = $this->customers();
        $statuses = ['approved', 'approved', 'approved', 'pending', 'rejected'];

        Product::query()->active()->take(8)->get()->each(function (Product $product) use ($customers, $statuses): void {
            foreach (range(1, 3) as $i) {
                Review::factory()->create([
                    'reviewable_type' => $product->getMorphClass(),
                    'reviewable_id' => $product->id,
                    'user_id' => $customers->random()->id,
                    'rating' => fake()->numberBetween(3, 5),
                    'status' => $statuses[($product->id + $i) % count($statuses)],
                ]);
            }
        });

        Post::query()->take(3)->get()->each(fn (Post $post) => Review::factory()->create([
            'reviewable_type' => $post->getMorphClass(),
            'reviewable_id' => $post->id,
            'user_id' => $customers->random()->id,
            'status' => 'approved',
        ]));
    }

    private function wishlists(): void
    {
        if (! $this->empty('wishlists')) {
            return;
        }

        $products = Product::query()->active()->get();

        $this->customers()->take(6)->each(function (User $user) use ($products): void {
            $products->shuffle()->take(3)->each(fn (Product $product) => Wishlist::firstOrCreate([
                'user_id' => $user->id,
                'product_id' => $product->id,
            ]));
        });
    }

    private function postLikes(): void
    {
        if (! $this->empty('post_likes')) {
            return;
        }

        $users = User::query()->take(8)->get();

        Post::query()->take(8)->get()->each(function (Post $post) use ($users): void {
            $users->shuffle()->take(rand(2, 5))->each(fn (User $user) => PostLike::firstOrCreate([
                'post_id' => $post->id,
                'user_id' => $user->id,
            ]));
        });
    }

    private function chat(): void
    {
        if (! $this->empty('conversations')) {
            return;
        }

        $admin = $this->admin();
        $lines = [
            'Hello! I would like to know more about your products.',
            'Sure — which product are you interested in?',
            'The fertilizer pack. Is it in stock?',
            'Yes, it is. We can deliver tomorrow.',
        ];

        $this->customers()->take(3)->each(function (User $customer) use ($admin, $lines): void {
            $conversation = Conversation::create(['user_one_id' => $customer->id, 'user_two_id' => $admin->id]);

            foreach ($lines as $i => $body) {
                ChatMessage::create([
                    'conversation_id' => $conversation->id,
                    'sender_id' => $i % 2 === 0 ? $customer->id : $admin->id,
                    'body' => $body,
                    'read_at' => $i < 3 ? now() : null,
                ]);
            }

            $conversation->update(['last_message_at' => now()]);
        });
    }

    private function jobApplications(): void
    {
        if (! $this->empty('job_applications')) {
            return;
        }

        JobPost::query()->take(4)->get()->each(function (JobPost $job, int $i): void {
            foreach (range(1, 2) as $n) {
                JobApplication::create([
                    'job_post_id' => $job->id,
                    'name' => fake()->name(),
                    'email' => fake()->safeEmail(),
                    'phone' => '+880'.fake()->numerify('17########'),
                    'cover_letter' => fake()->paragraph(),
                    'resume_path' => 'resumes/demo-resume.pdf',
                    'resume_original_name' => 'resume.pdf',
                    'status' => JobApplication::STATUSES[($i + $n) % count(JobApplication::STATUSES)],
                ]);
            }
        });
    }

    private function bookings(): void
    {
        if (! $this->empty('bookings')) {
            return;
        }

        Service::query()->take(5)->get()->each(function (Service $service, int $i): void {
            Outbound::silently(fn () => Booking::create([
                'service_id' => $service->id,
                'full_name' => fake()->name(),
                'email' => fake()->safeEmail(),
                'phone_number' => '+880'.fake()->numerify('17########'),
                'message' => fake()->sentence(10),
                'status' => $i % 2 === 0 ? Booking::STATUS_NEW : Booking::STATUS_COMPLETED,
            ]));
        });
    }

    private function mobileApps(): void
    {
        if ($this->empty('mobile_apps')) {
            MobileApp::create(['platform' => 'google_play', 'url' => 'https://play.google.com/store/apps/details?id=com.codeware.demo']);
            MobileApp::create(['platform' => 'app_store', 'url' => 'https://apps.apple.com/app/codeware-demo/id0000000000']);
        }
    }

    private function calendar(): void
    {
        $admin = $this->admin();

        if ($this->empty('calendar_events')) {
            foreach ([
                [0, 'Team stand-up', '10:00', 'emerald'],
                [1, 'Supplier call', '14:30', 'blue'],
                [3, 'Review new orders', '11:00', 'amber'],
                [7, 'Monthly report due', null, 'rose'],
            ] as [$days, $title, $time, $color]) {
                CalendarEvent::create([
                    'user_id' => $admin->id, 'title' => $title, 'notes' => 'Demo event',
                    'date' => now()->addDays($days)->toDateString(), 'time' => $time,
                    'color' => $color, 'lead' => 15, 'done' => false, 'notified' => false,
                ]);
            }
        }

        if ($this->empty('calendar_badges')) {
            foreach ([[2, 'Sale day', '🛍️', 'amber'], [5, 'Holiday', '🎉', 'rose'], [9, 'Launch', '🚀', 'violet']] as [$days, $label, $emoji, $color]) {
                CalendarBadge::create([
                    'user_id' => $admin->id, 'date' => now()->addDays($days)->toDateString(),
                    'label' => $label, 'emoji' => $emoji, 'color' => $color,
                ]);
            }
        }
    }

    /** Media-library groups (the gallery type), so the group picker has choices. */
    private function groups(): void
    {
        if (! $this->empty('groups')) {
            return;
        }

        $typeId = Type::idFor(Type::GALLERY);

        foreach (['Events', 'Products', 'Team', 'Banners'] as $i => $name) {
            Group::create(['name' => ['en' => $name, 'bn' => ''], 'type_id' => $typeId, 'status' => 'active', 'sort_order' => $i]);
        }
    }

    private function documents(): void
    {
        if ($this->empty('user_documents')) {
            User::query()->take(4)->get()->each(fn (User $user) => UserDocument::create([
                'user_id' => $user->id, 'name' => 'National ID', 'file' => 'documents/demo-nid.pdf',
            ]));
        }

        if ($this->empty('dealer_documents')) {
            ProductDealer::query()->take(3)->get()->each(function (ProductDealer $dealer): void {
                foreach (['Trade licence', 'TIN certificate'] as $name) {
                    DealerDocument::create(['dealer_id' => $dealer->id, 'name' => $name, 'file' => 'documents/demo-'.str($name)->slug().'.pdf']);
                }
            });
        }
    }

    /** Projects and case studies for the Portfolio screens and the portfolio themes. */
    private function portfolio(): void
    {
        if (! $this->empty('portfolio_items')) {
            return;
        }

        $projects = [
            ['Order & Inventory Platform', 'Stock control for a three-branch retailer, replacing a shared spreadsheet.', 'Retail', 'Dhaka Mart', '2025-09-01', true],
            ['Clinic Booking & Records', 'Appointment scheduling, patient history and printable prescriptions for a two-doctor practice.', 'Healthcare', 'CareFirst Clinic', '2025-06-15', true],
            ['Hotel Booking System', 'Multi-property booking with real-time availability and online payment.', 'Hospitality', 'Sea View Group', '2025-03-20', false],
            ['School Management Portal', 'Admissions, attendance, results and fee collection for a 1,200-student school.', 'Education', 'Bright Future School', '2024-11-10', false],
            ['Fleet Tracking Dashboard', 'Live vehicle positions, trip history and maintenance reminders for a logistics company.', 'Logistics', 'FastMove Ltd', '2024-08-05', false],
            ['Restaurant Ordering App', 'QR table ordering with a kitchen display and daily sales reports.', 'Food & Beverage', 'Spice Garden', '2024-04-18', false],
        ];

        $studies = [
            ['Cutting stock-outs by 70% for a retail chain', 'How a transaction-safe inventory system replaced a weekly spreadsheet.', 'Retail', 'Dhaka Mart',
                'Three branches tracked stock in a shared spreadsheet, so shelves ran empty while the warehouse was full.',
                'A central inventory with per-branch stock, low-stock thresholds that drive reordering, and barcode scanning at the till.',
                'Stock-outs fell by 70% in the first quarter and reordering time dropped from days to minutes.'],
            ['Halving booking no-shows at a medical clinic', 'Reminders and a clear daily schedule changed how the clinic runs.', 'Healthcare', 'CareFirst Clinic',
                'Double-bookings and forgotten appointments left doctors idle for hours each week.',
                'A scheduling screen built around "who is free in this half-hour", with SMS reminders the day before.',
                'No-shows fell by half and doctors regained about six working hours a week.'],
            ['Taking a hotel group from phone bookings to 60% online', 'A booking engine that keeps availability correct across properties.', 'Hospitality', 'Sea View Group',
                'Reservations were taken by phone and written on paper, which led to overbooking in peak season.',
                'One availability calendar for every property with instant confirmation and card or bKash payment.',
                'Sixty percent of bookings now arrive online and overbooking stopped completely.'],
        ];

        $order = 0;

        foreach ($projects as [$title, $summary, $category, $client, $done, $featured]) {
            PortfolioItem::create([
                'type' => 'project', 'title' => ['en' => $title, 'bn' => ''], 'summary' => ['en' => $summary, 'bn' => ''],
                'description' => ['en' => $summary.' Built with Laravel, Livewire and MySQL, with a focus on a fast, simple interface for daily users.', 'bn' => ''],
                'category' => $category, 'client' => $client, 'completed_on' => $done,
                'project_url' => 'https://example.com', 'status' => 'active', 'is_featured' => $featured, 'sort_order' => $order++,
            ]);
        }

        foreach ($studies as [$title, $summary, $category, $client, $challenge, $solution, $result]) {
            PortfolioItem::create([
                'type' => 'case_study', 'title' => ['en' => $title, 'bn' => ''], 'summary' => ['en' => $summary, 'bn' => ''],
                'challenge' => ['en' => $challenge, 'bn' => ''], 'solution' => ['en' => $solution, 'bn' => ''], 'result' => ['en' => $result, 'bn' => ''],
                'category' => $category, 'client' => $client, 'completed_on' => '2025-01-15',
                'status' => 'active', 'is_featured' => $order === 6, 'sort_order' => $order++,
            ]);
        }
    }
}
