@php
    $appName = config('app.name', 'Laravel');
    $seo = config('app.seo');
    $pageTitle = $seo['title'];
    $pageDescription = $seo['description'];
    $canonicalUrl = route('home');
    $imageUrl = \Illuminate\Support\Str::startsWith((string) $seo['image'], ['http://', 'https://'])
        ? $seo['image']
        : asset($seo['image']);
    $currencySymbol = $seo['currency_symbol'];
    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                'name' => $appName,
                'url' => $canonicalUrl,
                'logo' => $imageUrl,
            ],
            [
                '@type' => 'ItemList',
                'name' => 'Latest products',
                'itemListElement' => $latestProducts->values()->map(fn ($product, $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'item' => [
                        '@type' => 'Product',
                        'name' => $product->name,
                        'description' => \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 160),
                        'category' => $product->category?->name,
                        'offers' => [
                            '@type' => 'Offer',
                            'price' => number_format((float) $product->price, 2, '.', ''),
                            'priceCurrency' => $seo['currency'],
                            'availability' => $product->stock > 0
                                ? 'https://schema.org/InStock'
                                : 'https://schema.org/OutOfStock',
                        ],
                    ],
                ])->all(),
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />

        <title>{{ $pageTitle }}</title>
        <meta name="description" content="{{ $pageDescription }}" />
        <meta name="robots" content="index, follow" />
        <link rel="canonical" href="{{ $canonicalUrl }}" />

        <meta property="og:type" content="website" />
        <meta property="og:site_name" content="{{ $appName }}" />
        <meta property="og:title" content="{{ $pageTitle }}" />
        <meta property="og:description" content="{{ $pageDescription }}" />
        <meta property="og:url" content="{{ $canonicalUrl }}" />
        <meta property="og:image" content="{{ $imageUrl }}" />
        <meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}" />

        <meta name="twitter:card" content="summary" />
        <meta name="twitter:title" content="{{ $pageTitle }}" />
        <meta name="twitter:description" content="{{ $pageDescription }}" />
        <meta name="twitter:image" content="{{ $imageUrl }}" />
        @if ($seo['twitter_site'])
            <meta name="twitter:site" content="{{ $seo['twitter_site'] }}" />
        @endif

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @fluxAppearance
    </head>
    <body class="min-h-screen bg-white antialiased dark:bg-zinc-800">
        <header class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="mx-auto flex h-14 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <x-app-logo :href="route('home')" />

                <nav aria-label="{{ __('Account') }}" class="flex items-center gap-2">
                    @auth
                        <flux:button :href="route('dashboard')" variant="primary" size="sm">{{ __('Dashboard') }}</flux:button>
                    @else
                        @if (Route::has('login'))
                            <flux:button :href="route('login')" variant="ghost" size="sm">{{ __('Log in') }}</flux:button>
                        @endif
                        @if (Route::has('register'))
                            <flux:button :href="route('register')" variant="primary" size="sm">{{ __('Register') }}</flux:button>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        <main>
            <section class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="mx-auto flex max-w-7xl flex-col items-center gap-6 px-4 py-16 text-center sm:px-6 lg:px-8 lg:py-24">
                    <flux:badge color="zinc" size="lg">{{ __('New arrivals every week') }}</flux:badge>
                    <flux:heading level="1" size="xl" class="max-w-3xl text-3xl! sm:text-4xl! lg:text-5xl!">
                        {{ __('Quality products, delivered to your door') }}
                    </flux:heading>
                    <flux:text size="lg" class="max-w-2xl">
                        {{ __('Browse our newest products at fair prices. Create a free account to track your orders and check out in seconds.') }}
                    </flux:text>
                    <div class="flex flex-wrap justify-center gap-3">
                        @guest
                            @if (Route::has('register'))
                                <flux:button :href="route('register')" variant="primary" icon="user-plus">{{ __('Create free account') }}</flux:button>
                            @endif
                            @if (Route::has('login'))
                                <flux:button :href="route('login')" icon="arrow-right-end-on-rectangle">{{ __('Log in') }}</flux:button>
                            @endif
                        @else
                            <flux:button :href="route('dashboard')" variant="primary" icon="shopping-bag">{{ __('Browse products') }}</flux:button>
                        @endguest
                    </div>
                </div>
            </section>

            <section aria-labelledby="latest-products">
                <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
                    <div class="mb-8 flex flex-col gap-1 lg:mb-12">
                        <flux:heading level="2" size="xl" id="latest-products">{{ __('Latest products') }}</flux:heading>
                        <flux:text>{{ __('Fresh in our store – grab them while they last.') }}</flux:text>
                    </div>

                    @if ($latestProducts->isEmpty())
                        <flux:callout icon="information-circle">
                            <flux:callout.heading>{{ __('No products yet') }}</flux:callout.heading>
                            <flux:callout.text>{{ __('Check back soon for new arrivals.') }}</flux:callout.text>
                        </flux:callout>
                    @else
                        <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                            @foreach ($latestProducts as $product)
                                <li>
                                    <article class="flex h-full flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-700 dark:bg-zinc-900">
                                        <div class="flex aspect-square items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800" aria-hidden="true">
                                            <flux:icon.shopping-bag class="size-10 text-zinc-400" />
                                        </div>

                                        @if ($product->category)
                                            <div><flux:badge size="sm">{{ $product->category->name }}</flux:badge></div>
                                        @endif

                                        <flux:heading level="3" size="lg">{{ $product->name }}</flux:heading>

                                        @if ($product->description)
                                            <flux:text class="line-clamp-2">{{ $product->description }}</flux:text>
                                        @endif

                                        <div class="mt-auto flex items-center justify-between pt-2">
                                            <span class="text-lg font-semibold text-zinc-900 dark:text-white">{{ $currencySymbol }}{{ number_format($product->price, 2) }}</span>
                                            @if ($product->stock > 0)
                                                <flux:badge color="green" size="sm">{{ __('In stock') }}</flux:badge>
                                            @else
                                                <flux:badge color="red" size="sm">{{ __('Sold out') }}</flux:badge>
                                            @endif
                                        </div>
                                    </article>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
        </main>

        <footer class="border-t border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 py-12 sm:px-6 md:flex-row md:justify-between lg:px-8">
                <div class="flex max-w-sm flex-col gap-3">
                    <x-app-logo :href="route('home')" />
                    <flux:text size="sm">{{ __('Your friendly online shop for quality products at fair prices, with fast checkout and easy order tracking.') }}</flux:text>
                </div>

                <nav aria-label="{{ __('Footer') }}">
                    <flux:heading level="2" size="sm" class="mb-3">{{ __('Quick links') }}</flux:heading>
                    <ul class="flex flex-col gap-2">
                        <li><flux:link :href="route('home')" variant="subtle" class="text-sm">{{ __('Home') }}</flux:link></li>
                        @guest
                            @if (Route::has('login'))
                                <li><flux:link :href="route('login')" variant="subtle" class="text-sm">{{ __('Log in') }}</flux:link></li>
                            @endif
                            @if (Route::has('register'))
                                <li><flux:link :href="route('register')" variant="subtle" class="text-sm">{{ __('Register') }}</flux:link></li>
                            @endif
                        @else
                            <li><flux:link :href="route('dashboard')" variant="subtle" class="text-sm">{{ __('Dashboard') }}</flux:link></li>
                        @endguest
                    </ul>
                </nav>
            </div>

            <div class="border-t border-zinc-200 dark:border-zinc-700">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <flux:text size="sm">&copy; {{ now()->year }} {{ $appName }}. {{ __('All rights reserved.') }}</flux:text>
                </div>
            </div>
        </footer>

        @fluxScripts
    </body>
</html>

