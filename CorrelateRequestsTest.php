<?php

declare(strict_types=1);

use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Log\Context\Repository;
use Illuminate\Support\Str;
use LaravelExamples\RequestCorrelation\CorrelateRequests;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

final class CorrelateRequestsTest extends TestCase
{
    public function test_the_id_is_shared_by_the_request_context_and_response(): void
    {
        $context = new Repository(new Dispatcher());
        $request = Request::create('/', server: ['HTTP_X_REQUEST_ID' => 'untrusted-input']);

        $response = (new CorrelateRequests($context))->handle($request, function (Request $current) use ($context): Response {
            $id = $current->attributes->get('request_id');
            self::assertTrue(Str::isUuid($id));
            self::assertSame($id, $context->get('request_id'));

            return new Response('ok');
        });

        self::assertSame($request->attributes->get('request_id'), $response->headers->get('X-Request-ID'));
        self::assertFalse($context->has('request_id'));
    }

    public function test_context_is_restored_if_downstream_throws(): void
    {
        $context = new Repository(new Dispatcher());
        $context->add('request_id', 'outer-context');

        try {
            (new CorrelateRequests($context))->handle(Request::create('/'), static function (): never {
                throw new LogicException('Example downstream failure.');
            });
            self::fail('The exception should propagate.');
        } catch (LogicException $exception) {
            self::assertSame('Example downstream failure.', $exception->getMessage());
            self::assertSame('outer-context', $context->get('request_id'));
        }
    }
}
