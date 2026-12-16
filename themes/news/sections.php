<?php

// The home page's sections once there is a lead story, in their default order. Each
// `view` is the file inside views/ that draws it. See App\Support\HomeSections.
return [
    'lead' => ['label' => 'Lead story', 'view' => 'partials._home-lead'],
    'latest' => ['label' => 'Latest news', 'view' => 'partials._home-latest'],
    'category-sections' => ['label' => 'Category sections', 'view' => 'partials._home-category-sections'],
];
