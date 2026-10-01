<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'finder')->name('finder');
Route::view('/owner', 'owner')->name('owner');
