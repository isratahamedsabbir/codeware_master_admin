{{--
    Developer Guide, "Start here": sections 1-4, written for someone who has never
    seen the project. Plain words, no class names - the detail is in the sections
    after these. $menuPaths (route name => [path, url]) comes from the live sidebar,
    so a renamed or moved menu row is described the way this admin sees it.
--}}
@php
    $siteUrl = rtrim((string) config('app.url'), '/');
    $table = 'overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700';
    $rows = 'divide-y divide-zinc-100 text-zinc-600 dark:divide-zinc-800 dark:text-zinc-300';
    $strong = 'font-semibold text-zinc-800 dark:text-zinc-100';
    $stepNumber = 'flex size-7 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-semibold text-white';
@endphp

{{-- 1. How it works --}}
<x-admin-doc-section id="how-it-works" icon="light-bulb" title="1. How it works">
    <p>
        This project is one Laravel application that serves both your public website and the admin panel.
        You change something in the admin panel, it is saved in the database, and the website shows it.
    </p>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['pencil-square', 'You add content', 'Products, posts, pages and settings are added in the admin panel.'],
            ['circle-stack', 'It is saved', 'Content goes to the MySQL database. Uploaded files go to the storage folder.'],
            ['swatch', 'The theme shows it', 'The active theme decides how the website looks and which pages it has.'],
            ['shopping-bag', 'Visitors use it', 'Orders and messages from the website come back to the admin panel.'],
        ] as [$icon, $name, $text])
            <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex items-center gap-2.5">
                    <span class="{{ $stepNumber }}">{{ $loop->iteration }}</span>
                    <x-dynamic-component :component="'flux::icon.'.$icon" class="size-4 text-primary" />
                </div>
                <p class="mt-3 {{ $strong }}">{{ $name }}</p>
                <p class="mt-1 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">{{ $text }}</p>
            </div>
        @endforeach
    </div>

    <div>
        <p class="mb-2 {{ $strong }}">The addresses of this site</p>
        <div class="{{ $table }}">
            <table class="w-full text-left text-xs">
                <tbody class="{{ $rows }}">
                    @foreach ([
                        ['Website', $siteUrl, 'What visitors and customers see.'],
                        ['Admin panel', config('app.admin_url'), 'Where you and your staff manage everything.'],
                        ['Dealer portal', config('app.dealer_url'), 'Where dealers log in.'],
                        ['Delivery portal', config('app.delivery_url'), 'Where delivery staff log in.'],
                        ['API', config('app.api_url'), 'For a mobile app or another program. People do not open it.'],
                    ] as [$name, $address, $text])
                        <tr>
                            <td class="whitespace-nowrap px-3 py-2 {{ $strong }}">{{ $name }}</td>
                            <td class="px-3 py-2 font-mono text-[11px]">{{ $address }}</td>
                            <td class="px-3 py-2">{{ $text }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <p class="mb-2 {{ $strong }}">Words used in this guide</p>
        <div class="{{ $table }}">
            <table class="w-full text-left text-xs">
                <tbody class="{{ $rows }}">
                    @foreach ([
                        ['Theme', 'The design of the website. Only one theme is active at a time.'],
                        ['Plugin', 'A small extra tool for the admin panel, such as a calendar.'],
                        ['Feature', 'An on/off switch for a whole part of the project, such as Blog or Products.'],
                        ['Role', 'What a user is allowed to do: admin, staff, dealer, delivery or customer.'],
                        ['Queue worker', 'A program that runs in the background and sends emails and handles CSV files.'],
                        ['Scheduler', 'A timer on the server that runs small jobs, such as deleting old files.'],
                    ] as [$name, $text])
                        <tr>
                            <td class="whitespace-nowrap px-3 py-2 {{ $strong }}">{{ $name }}</td>
                            <td class="px-3 py-2">{{ $text }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <p class="mb-2 {{ $strong }}">What happens when a customer orders</p>
        <ol class="list-decimal space-y-1 pl-5">
            <li>The customer adds products to the cart and places the order on the website.</li>
            <li>The order is saved as <strong>pending</strong>, and the ordered quantity is taken from stock.</li>
            <li>The queue worker emails the customer and alerts the admins.</li>
            <li>You open the order and move it from <strong>processing</strong> to <strong>shipped</strong> to <strong>delivered</strong>.</li>
        </ol>
    </div>
</x-admin-doc-section>

{{-- 2. Install --}}
<x-admin-doc-section id="install" icon="arrow-down-tray" title="2. Install the project">
    <p>
        Follow the steps in order. The setup screen in the browser creates the tables and the admin account
        for you.
    </p>

    <div>
        <p class="mb-2 {{ $strong }}">What you need first</p>
        <ul class="list-disc space-y-1 pl-5">
            <li><strong>PHP 8.5</strong> or newer, and <strong>Composer</strong></li>
            <li><strong>MySQL</strong></li>
            <li><strong>Node.js 22.12</strong> or newer (or 20.19 and later in version 20), which includes npm</li>
            <li>On Windows, <strong>Laragon</strong> or <strong>Herd</strong> is the easiest way to run PHP</li>
        </ul>
    </div>

    <div class="space-y-3">
        <p class="flex items-center gap-2.5 {{ $strong }}"><span class="{{ $stepNumber }}">1</span> Install the packages</p>
        <p>Open a terminal in the project folder and run these commands one by one.</p>
        <x-admin-doc-code label="Terminal" lang="text">
composer install
npm install
npm run build
        </x-admin-doc-code>
    </div>

    <div class="space-y-3">
        <p class="flex items-center gap-2.5 {{ $strong }}"><span class="{{ $stepNumber }}">2</span> Create the settings file</p>
        <p>
            This copies the example settings to a new file named <span class="font-mono text-xs">.env</span>
            and gives the site its own secret key. If you already have a
            <span class="font-mono text-xs">.env</span> file, skip this step.
        </p>
        <x-admin-doc-code label="Terminal" lang="text">
php -r "copy('.env.example', '.env');"
php artisan key:generate
        </x-admin-doc-code>
    </div>

    <div class="space-y-3">
        <p class="flex items-center gap-2.5 {{ $strong }}"><span class="{{ $stepNumber }}">3</span> Create an empty database</p>
        <p>
            Use phpMyAdmin, HeidiSQL or your hosting panel. Only create the database, for example
            <span class="font-mono text-xs">codeware</span>. Do not add tables or import anything: the setup
            screen refuses a database that is not empty.
        </p>
    </div>

    <div class="space-y-3">
        <p class="flex items-center gap-2.5 {{ $strong }}"><span class="{{ $stepNumber }}">4</span> Prepare two addresses</p>
        <p>
            You need one address for the website and a different one for the admin panel. Both must open the
            project's <span class="font-mono text-xs">public</span> folder.
        </p>
        <ul class="list-disc space-y-1 pl-5">
            <li><strong>Live server:</strong> create the domain and an <span class="font-mono text-xs">admin</span> subdomain, and turn on SSL for both.</li>
            <li><strong>Your own computer:</strong> add both names to the hosts file, and make sure your web server answers to both.</li>
        </ul>
        <x-admin-doc-code label="Example for your own computer" file="C:\Windows\System32\drivers\etc\hosts" lang="text">
127.0.0.1  codeware.test
127.0.0.1  admin.codeware.test
        </x-admin-doc-code>
    </div>

    <div class="space-y-3">
        <p class="flex items-center gap-2.5 {{ $strong }}"><span class="{{ $stepNumber }}">5</span> Finish in the browser</p>
        <p>Open the website address. The setup screen appears by itself.</p>
        <ol class="list-[lower-alpha] space-y-1 pl-5">
            <li>Open the file <span class="font-mono text-xs">storage/app/setup-code.txt</span> in the project and copy the code. It proves the site is yours.</li>
            <li>Enter the code with your database name, username and password, then click <strong>Check and migrate</strong>.</li>
            <li>Enter the admin address and choose an admin password of at least 12 characters, then click <strong>Finish and open login</strong>.</li>
            <li>Log in as <span class="font-mono text-xs">admin@admin.com</span> with that password.</li>
            <li>If you are asked to set up two-step login, follow the screen and keep the recovery codes somewhere safe.</li>
        </ol>
    </div>

    <div class="space-y-3">
        <p class="flex items-center gap-2.5 {{ $strong }}"><span class="{{ $stepNumber }}">6</span> Start the background programs</p>
        <p>
            Without these the site opens, but emails are not sent and CSV imports and exports stay waiting.
            On your own computer, keep both commands running in two terminals.
        </p>
        <x-admin-doc-code label="Your own computer" lang="text">
php artisan queue:work --queue=high,default
php artisan schedule:work
        </x-admin-doc-code>
        <p>
            On a live server, let a process manager such as Supervisor keep the first command running, and add
            this one cron line for the scheduler. Replace the path with your own.
        </p>
        <x-admin-doc-code label="Live server: cron" lang="text">
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
        </x-admin-doc-code>
    </div>

    <x-admin-doc-note tone="warning" title="Before a live site opens to visitors">
        <ul class="list-disc space-y-1 pl-4">
            <li>In <span class="font-mono">.env</span>, set <span class="font-mono">APP_ENV=production</span> and <span class="font-mono">APP_DEBUG=false</span>, then run <span class="font-mono">php artisan config:clear</span>.</li>
            <li>Fill in the <span class="font-mono">MAIL_</span> lines in <span class="font-mono">.env</span>. Until then, emails are only written to the log file.</li>
            <li>Make sure the web server can write to the <span class="font-mono">storage</span> and <span class="font-mono">bootstrap/cache</span> folders.</li>
        </ul>
    </x-admin-doc-note>

    <div class="space-y-3">
        <p class="{{ $strong }}">Want to try it with example data?</p>
        <p>
            This fills every screen with fake products, orders and posts. Use it only on your own computer.
            Afterwards the login is <span class="font-mono text-xs">admin@admin.com</span> with the password
            <span class="font-mono text-xs">12345678</span>.
        </p>
        <x-admin-doc-code label="Terminal" lang="text">
php artisan migrate:fresh --seed
        </x-admin-doc-code>
        <x-admin-doc-note tone="danger" title="This command deletes everything in the database">
            Never run it on a live site.
        </x-admin-doc-note>
    </div>

    <div class="space-y-3">
        <p class="{{ $strong }}">Updating a live site</p>
        <p>Take a backup first. Then upload the new code and run:</p>
        <x-admin-doc-code label="Terminal" lang="text">
composer install --no-dev
npm install
npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
php artisan queue:restart
        </x-admin-doc-code>
        <x-admin-doc-note tone="warning" title="New columns are not added to existing tables">
            This project keeps one migration file per table and edits that file when a table changes.
            <span class="font-mono">migrate</span> creates new tables, but it does not run an edited file again,
            so a developer must add new columns to a live database by hand.
        </x-admin-doc-note>
    </div>
</x-admin-doc-section>

{{-- 3. Everyday tasks --}}
<x-admin-doc-section id="everyday-tasks" icon="clipboard-document-check" title="3. Everyday tasks">
    <p>Find what you want to do, then click the menu name to open that screen.</p>

    @foreach ([
        'Set up a new site' => [
            ['Change the site name, logo and general settings', 'admin.settings'],
            ['Choose a theme and change its colours and home page', 'admin.theme-settings'],
            ['Edit the links in the header and footer', 'admin.menu'],
            ['Turn on the ways customers can pay', 'admin.payment-gateways'],
            ['Set delivery methods and charges', 'admin.shipping-methods'],
        ],
        'Sell products' => [
            ['Create categories (do this before adding products)', 'admin.categories'],
            ['Add or edit a product', 'admin.products'],
            ['Check or change stock', 'admin.inventory'],
            ['See and update orders', 'admin.orders'],
            ['Create a coupon code', 'admin.coupons'],
        ],
        'Content and messages' => [
            ['Write a blog post', 'admin.posts'],
            ['Add or edit a page, such as About or Terms', 'admin.pages'],
            ['Upload images and files', 'admin.media-library'],
            ['Read messages from the contact form', 'admin.contacts'],
            ['Change the text of emails the site sends', 'admin.email-templates'],
        ],
        'People and safety' => [
            ['Add a staff account', 'admin.users'],
            ['Choose what each role can do', 'admin.roles'],
            ['Download a backup', 'admin.advance.backup'],
            ['Look at errors', 'admin.logs'],
        ],
    ] as $groupName => $tasks)
        <div>
            <p class="mb-2 {{ $strong }}">{{ $groupName }}</p>
            <div class="{{ $table }}">
                <table class="w-full text-left text-xs">
                    <tbody class="{{ $rows }}">
                        @foreach ($tasks as [$task, $route])
                            <tr>
                                <td class="w-1/2 px-3 py-2">{{ $task }}</td>
                                <td class="px-3 py-2">
                                    @isset($menuPaths[$route])
                                        <a href="{{ $menuPaths[$route]['url'] }}" class="font-medium text-primary hover:underline">{{ $menuPaths[$route]['path'] }}</a>
                                    @else
                                        <span class="text-zinc-400">Not in your menu</span>
                                    @endisset
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach

    <x-admin-doc-note title="Why does a row say “Not in your menu”?">
        That part is switched off in Features, hidden from the menu, or your role has no permission for it.
        Ask an admin to turn it on.
    </x-admin-doc-note>
</x-admin-doc-section>

{{-- 4. Fix common problems --}}
<x-admin-doc-section id="common-problems" icon="wrench-screwdriver" title="4. Fix common problems">
    <div class="{{ $table }}">
        <table class="w-full text-left text-xs">
            <thead class="bg-zinc-50 text-zinc-500 dark:bg-zinc-900/40">
                <tr>
                    <th class="px-3 py-2 font-medium">Problem</th>
                    <th class="px-3 py-2 font-medium">What to do</th>
                </tr>
            </thead>
            <tbody class="{{ $rows }}">
                @foreach ([
                    ['The page has no design, or shows a “Vite manifest” error', 'The CSS files are not built.', 'npm run build'],
                    ['A change does not appear on the site', 'Clear the saved cache, then refresh the browser with Ctrl+F5.', 'php artisan optimize:clear'],
                    ['Emails are not sent, or a CSV file stays waiting', 'Start the queue worker. For emails, also check the MAIL_ lines in .env.', 'php artisan queue:work --queue=high,default'],
                    ['Uploaded images do not show', 'Create the link from the public folder to the storage folder.', 'php artisan storage:link'],
                    ['The admin address does not open after changing a domain', 'Go back to the default addresses. The admin panel is then at “admin.” plus your website address.', 'php artisan domains:reset'],
                    ['Login keeps returning to the login page', 'If the site runs on http and not https, set SESSION_SECURE_COOKIE=false in .env, then clear the settings cache.', 'php artisan config:clear'],
                    ['The setup screen says the database is not empty', 'Create a new, empty database and enter its name.', null],
                    ['A page shows 404, but it exists in the admin panel', 'The active theme may not have that kind of page, or the page is not published.', null],
                    ['A menu item is missing in the admin panel', 'Its feature is switched off, or your role has no permission for it.', null],
                    ['Something else shows an error', 'Read the newest file in the storage/logs folder. The last error is at the bottom.', null],
                ] as [$problem, $fix, $command])
                    <tr class="align-top">
                        <td class="w-2/5 px-3 py-2.5 {{ $strong }}">{{ $problem }}</td>
                        <td class="px-3 py-2.5">
                            {{ $fix }}
                            @if ($command)
                                <code class="mt-1.5 block w-fit rounded bg-zinc-100 px-2 py-1 font-mono text-[11px] text-zinc-700 dark:bg-zinc-900/60 dark:text-zinc-200">{{ $command }}</code>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-admin-doc-section>
