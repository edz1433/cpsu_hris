<?php

namespace Tests\Unit;

use App\Http\Middleware\MarkPrefetchRequests;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

class MarkPrefetchRequestsTest extends TestCase
{
    private function seenAsPrefetch(Request $request): bool
    {
        return (new MarkPrefetchRequests())->handle($request, fn (Request $r) => $r->prefetch());
    }

    public function test_a_browser_preload_is_recognised_as_a_prefetch(): void
    {
        $request = Request::create('/leave');
        $request->headers->set('Sec-Purpose', 'prefetch');

        $this->assertTrue($this->seenAsPrefetch($request));
    }

    public function test_a_prerender_preload_is_recognised_too(): void
    {
        $request = Request::create('/leave');
        $request->headers->set('Sec-Purpose', 'prefetch;prerender');

        $this->assertTrue($this->seenAsPrefetch($request));
    }

    public function test_a_normal_visit_is_not_a_prefetch(): void
    {
        $this->assertFalse($this->seenAsPrefetch(Request::create('/leave')));
    }
}
