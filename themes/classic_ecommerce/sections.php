<?php

// The home page's sections, in their default order. Each `view` is the file inside
// views/ that draws it; `feature` hides it while that Settings → Features switch is
// off. The owner reorders / hides them in Page Settings → Home. See App\Support\HomeSections.
return [
    'hero' => ['label' => 'Hero slider', 'view' => 'partials._home-hero', 'description' => 'The banner slider at the top.'],
    'top-categories' => ['label' => 'Top categories', 'view' => 'partials._home-top-categories', 'feature' => 'products', 'description' => 'Categories marked Top category.'],
    'product-sections' => ['label' => 'Product sections', 'view' => 'partials._home-product-sections', 'feature' => 'products', 'description' => 'Featured, new arrivals and best sellers.'],
    'advertisement' => ['label' => 'Advertisement', 'view' => 'partials._home-advertisement', 'feature' => 'products', 'description' => 'Banner row after New arrivals.'],
    'category-sections' => ['label' => 'Category sections', 'view' => 'partials._home-category-sections', 'feature' => 'products', 'description' => 'A product row for every Featured category.'],
    'brands' => ['label' => 'Brands', 'view' => 'partials._home-brands', 'feature' => 'products', 'description' => 'Brand logos.'],
    'cms-sections' => ['label' => 'Custom sections', 'view' => 'partials._home-cms-sections', 'description' => 'Sections built in Pages / CMS.'],
];
