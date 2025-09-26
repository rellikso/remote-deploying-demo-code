<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/getlogs', 'ApiController@getLogs')
    ->name('getlogs');

Route::post('/getsites', 'ApiController@getSites')
    ->name('getsites');

Route::post('/getdiskspace', 'ApiController@getDiskSpaceInfo')
    ->name('getdiskspace');

Route::post('/addmailrecords', 'ApiController@addMailRecords')
    ->name('addmailrecords');

Route::post('/addsite', 'ApiController@addSite')
    ->name('addsite');

Route::post('/deletesite', 'ApiController@deleteSite')
    ->name('deletesite');

Route::post('/addcron', 'ApiController@addCron')
    ->name('addcron');
