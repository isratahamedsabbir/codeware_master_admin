<?php

namespace App\Livewire\Admin\Portfolio;

use App\Models\PortfolioItem;

class CaseStudiesIndex extends Index
{
    protected function type(): string
    {
        return PortfolioItem::TYPE_CASE_STUDY;
    }

    protected function labels(): array
    {
        return ['one' => 'Case study', 'many' => 'Case Studies'];
    }

    protected function routes(): array
    {
        return ['list' => 'admin.portfolio.case-studies', 'create' => 'admin.portfolio.case-studies.create', 'edit' => 'admin.portfolio.case-studies.edit'];
    }
}
