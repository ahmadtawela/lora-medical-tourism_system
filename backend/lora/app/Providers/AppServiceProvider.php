<?php

namespace App\Providers;

use App\Models\MedicalReport;
use App\Models\Invoice;
use App\Observers\MedicalReportObserver;
use App\Observers\InvoiceObserver;
use GuzzleHttp\Psr7\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        MedicalReport::observe(MedicalReportObserver::class);
        Invoice::observe(InvoiceObserver::class);
    }
   
    
}
