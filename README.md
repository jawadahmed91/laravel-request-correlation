# Laravel Request Correlation

This middleware gives each request a server-generated UUID. While downstream code is running, Laravel Context makes the ID available to logs and jobs dispatched from that request. The response carries the ID in `X-Request-ID`.

## Run the example tests

~~~sh
composer install
composer test
~~~

## Add this to an existing Laravel project

1. Use Laravel 13 on PHP 8.3 or newer. Laravel Context is built into the framework and requires no additional package or migration.
2. Copy `CorrelateRequests.php` to `app/Http/Middleware/CorrelateRequests.php` and change its namespace to `App\Http\Middleware`. Laravel already binds the Context repository as a scoped dependency.
3. In `bootstrap/app.php`, import `App\Http\Middleware\CorrelateRequests` and `Illuminate\Foundation\Configuration\Middleware`. For request-wide correlation, add the middleware inside your existing `withMiddleware` callback.

   ~~~php
   ->withMiddleware(function (Middleware $middleware): void {
       $middleware->prepend(CorrelateRequests::class);
   })
   ~~~

4. In a route or controller, log the operation through Laravel's `Log` facade. A controller can also read the same ID through `$request->attributes->get('request_id')`. To check it locally, add this route in `routes/web.php` and import `Illuminate\Support\Facades\Log`.

   ~~~php
   Route::get('/request-check', function () {
       Log::info('Request correlation check');

       return response()->json(['ok' => true]);
   });
   ~~~

5. Run `php artisan serve` and `curl -i http://127.0.0.1:8000/request-check`. Compare the `X-Request-ID` response header with the `request_id` field in the entry written to your configured log channel. Send the request again and expect a new ID.
6. Copy `CorrelateRequestsTest.php` to `tests/Unit/CorrelateRequestsTest.php`, update the middleware import, and run `php artisan test --filter=CorrelateRequestsTest`. If you also need the ID on errors rendered outside the middleware pipeline, read the request attribute from your exception response handler and set the header there.

[Laravel Context documentation](https://laravel.com/docs/13.x/context)
