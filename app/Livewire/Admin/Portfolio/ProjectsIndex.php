<?php

namespace App\Livewire\Admin\Portfolio;

use App\Models\PortfolioItem;

class ProjectsIndex extends Index
{
    protected function type(): string
    {
        return PortfolioItem::TYPE_PROJECT;
    }

    protected function labels(): array
    {
        return ['one' => 'Project', 'many' => 'Projects'];
    }

    protected function routes(): array
    {
        return ['list' => 'admin.portfolio.projects', 'create' => 'admin.portfolio.projects.create', 'edit' => 'admin.portfolio.projects.edit'];
    }
}
