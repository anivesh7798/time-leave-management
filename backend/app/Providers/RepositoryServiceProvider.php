<?php

namespace App\Providers;

use App\Repositories\Contracts\LeaveRepositoryInterface;
use App\Repositories\Contracts\ProjectRepositoryInterface;
use App\Repositories\Contracts\TimeLogRepositoryInterface;
use App\Repositories\Eloquent\LeaveRepository;
use App\Repositories\Eloquent\ProjectRepository;
use App\Repositories\Eloquent\TimeLogRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public array $bindings = [
        TimeLogRepositoryInterface::class => TimeLogRepository::class,
        LeaveRepositoryInterface::class => LeaveRepository::class,
        ProjectRepositoryInterface::class => ProjectRepository::class,
    ];
}
