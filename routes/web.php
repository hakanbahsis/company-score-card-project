<?php

use App\Modules\Access\Actions\LogOut;
use App\Modules\Access\Livewire\Login;
use App\Modules\Access\Livewire\Register;
use App\Modules\Quotes\Livewire\AddRevision;
use App\Modules\Quotes\Livewire\CreateQuote;
use App\Modules\Quotes\Livewire\QuoteDetail;
use App\Modules\Quotes\Livewire\QuoteList;
use App\Modules\Scorecard\Livewire\ScorecardPage;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/karne');

Route::middleware('guest')->group(function (): void {
    Route::get('/kayit', Register::class)->name('register');
    Route::get('/giris', Login::class)->name('login');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/karne', ScorecardPage::class)->name('scorecard');
    Route::get('/teklifler', QuoteList::class)->name('quotes.index');
    Route::get('/teklifler/yeni', CreateQuote::class)->name('quotes.create');
    // A quote number, never a bound model: the lookup runs through the organization scope (plan 0003 R3).
    Route::get('/teklifler/{number}', QuoteDetail::class)->where('number', 'TKF-[0-9]{4}-[0-9]+')->name('quotes.show');
    Route::get('/teklifler/{number}/yeni-surum', AddRevision::class)->where('number', 'TKF-[0-9]{4}-[0-9]+')->name('quotes.revise');

    Route::post('/cikis', function (LogOut $logOut) {
        $logOut->handle();

        return redirect()->route('login');
    })->name('logout');
});
