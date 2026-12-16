<?php

// The home page's sections, in their default order. Each `view` is the file inside
// views/ that draws it. The owner reorders / hides them in Page Settings → Home.
// See App\Support\HomeSections.
return [
    'hero' => ['label' => 'Hero', 'view' => 'partials._home-hero', 'description' => 'Name, photo and introduction.'],
    'services' => ['label' => 'Services', 'view' => 'partials._home-services'],
    'projects' => ['label' => 'Projects', 'view' => 'partials._home-projects'],
    'experience' => ['label' => 'Experience', 'view' => 'partials._home-experience'],
    'technology' => ['label' => 'Technology', 'view' => 'partials._home-technology'],
    'testimonials' => ['label' => 'Testimonials', 'view' => 'partials._home-testimonials'],
    'cms-sections' => ['label' => 'Custom sections', 'view' => 'partials._home-cms-sections', 'description' => 'Sections built in Pages / CMS.'],
    'contact' => ['label' => 'Contact', 'view' => 'partials._home-contact'],
    'writing' => ['label' => 'Writing', 'view' => 'partials._home-writing', 'description' => 'Latest blog posts.'],
];
