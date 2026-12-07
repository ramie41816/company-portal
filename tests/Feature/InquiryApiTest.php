<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The public website posts inquiries from its own server, forwarding each visitor's IP
 * in X-Client-IP. Limits must apply per visitor, not to the website's server IP.
 */
class InquiryApiTest extends TestCase
{
    private const KEY = 'test-portal-key';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.portal.api_key' => self::KEY]);
        Mail::fake();
    }

    private function submit(string $visitorIp, array $overrides = [], string $key = self::KEY)
    {
        return $this->withHeaders(['X-API-KEY' => $key, 'X-Client-IP' => $visitorIp])
            ->postJson('/api/v1/inquiries', $overrides + [
                'name' => 'Juan Dela Cruz',
                'phone' => '0917' . random_int(1000000, 9999999),
                'service_type' => 'Plumbing Services',
                'address' => '12 Rizal Ave., Pasig City',
            ]);
    }

    public function test_different_visitors_can_each_submit_on_the_same_day(): void
    {
        $this->submit('203.0.113.10')->assertCreated();
        $this->submit('203.0.113.20')->assertCreated();
        $this->submit('203.0.113.30')->assertCreated();

        $this->assertSame(
            ['203.0.113.10', '203.0.113.20', '203.0.113.30'],
            Inquiry::orderBy('id')->pluck('ip_address')->all()
        );
    }

    public function test_the_same_visitor_is_limited_to_one_inquiry_a_day(): void
    {
        $this->submit('203.0.113.10')->assertCreated();

        $this->submit('203.0.113.10')
            ->assertStatus(429)
            ->assertJsonPath('message', 'You have already submitted an inquiry today. Please try again tomorrow.');
    }

    public function test_an_invalid_forwarded_ip_falls_back_to_the_connection_ip(): void
    {
        $this->submit('not-an-ip')->assertCreated();

        $this->assertSame('127.0.0.1', Inquiry::first()->ip_address);
    }

    public function test_the_rate_limit_counts_each_visitor_separately(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->submit('203.0.113.10');
        }

        // Sixth call in a minute from the same visitor hits the limiter itself
        $this->submit('203.0.113.10')->assertStatus(429)->assertHeader('Retry-After');

        // Another visitor is unaffected
        $this->submit('203.0.113.99')->assertCreated();
    }

    public function test_a_wrong_api_key_is_rejected_and_nothing_is_saved(): void
    {
        $this->submit('203.0.113.10', key: 'wrong-key')->assertUnauthorized();

        $this->assertSame(0, Inquiry::count());
    }

    public function test_the_response_does_not_expose_the_stored_ip(): void
    {
        $this->submit('203.0.113.10')
            ->assertCreated()
            ->assertJsonStructure(['data' => ['reference_id', 'status', 'created_at']])
            ->assertJsonMissingPath('data.ip_address');
    }
}
