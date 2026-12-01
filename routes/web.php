<?php

use App\Http\Controllers\DemoController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
 * Lab-only shortcut: the skeleton has no login page, and /autobuilder needs an
 * authenticated user. Registered only in the local and testing environments,
 * together with the /demo pages used for the live AutoBuilder demo.
 */
if (app()->environment(['local', 'testing'])) {
    Route::get('/dev-login', function (Request $request) {
        $user = User::firstOrCreate(
            ['email' => 'lab@example.test'],
            ['name' => 'Lab User', 'password' => bcrypt('password')],
        );

        Auth::login($user);

        $target = (string) $request->query('to', '/autobuilder');
        $isLocalPath = str_starts_with($target, '/') && ! str_starts_with($target, '//');

        return redirect($isLocalPath ? $target : '/autobuilder');
    })->name('dev-login');

    Route::controller(DemoController::class)->prefix('demo')->name('demo.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/orders', 'storeOrder')->name('orders.store');
        Route::get('/feed', 'feed')->name('feed');
        Route::post('/reset', 'reset')->name('reset');
    });
}
