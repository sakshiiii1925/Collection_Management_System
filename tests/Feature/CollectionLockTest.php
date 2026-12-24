<?php

namespace Tests\Feature;

use App\Http\Middleware\LockCollections;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CollectionLockTest extends TestCase
{
    private function send(): mixed
    {
        $request = Request::create('/collections', 'POST');
        $request->setRouteResolver(fn () => (new Route('POST', 'collections', []))->bind($request));
        $request->setLaravelSession(app('session.store'));

        return (new LockCollections)->handle($request, fn () => 'saved', 0);
    }

    public function test_second_save_waits_while_one_is_running(): void
    {
        $lock = Cache::lock(LockCollections::KEY, 60);
        $this->assertTrue($lock->get());
        $this->assertNotSame('saved', $this->send());

        $lock->release();
        $this->assertSame('saved', $this->send());
        $this->assertSame('saved', $this->send()); // the lock is released after each request
    }
}
