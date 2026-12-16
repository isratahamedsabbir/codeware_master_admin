<?php

// The home page's sections, in their default order. Each `view` is the file inside
// views/ that draws it; the owner reorders / hides them in Page Settings → Home.
// See App\Support\HomeSections.
return [
    'hero' => ['label' => 'Hero slider', 'view' => 'partials._home-hero', 'description' => 'The sliding banner at the top.'],
    'promos' => ['label' => 'Promo tiles', 'view' => 'partials._home-promos', 'description' => 'Image tiles linking to the shop.'],
    'categories' => ['label' => 'Featured categories', 'view' => 'partials._home-categories', 'description' => 'Category tiles with their products.'],
    'product-rows' => ['label' => 'Product rows', 'view' => 'partials._home-product-rows', 'description' => 'New arrivals and best sellers.'],
    'trust' => ['label' => 'Trust badges', 'view' => 'partials._home-trust', 'description' => 'Delivery, returns and support highlights.'],
    'cms-sections' => ['label' => 'Custom sections', 'view' => 'partials._home-cms-sections', 'description' => 'Sections built in Pages / CMS.'],
];
