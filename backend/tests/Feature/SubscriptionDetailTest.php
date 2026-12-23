<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SubscriptionDetailTest extends TestCase
{
    use RefreshDatabase;

    private string $storageRoot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
        $this->storageRoot = sys_get_temp_dir().'/space-asset-testing-'.uniqid();
        config(['filesystems.asset_storage' => $this->storageRoot]);
        File::ensureDirectoryExists($this->storageRoot);

        Http::preventStrayRequests();
        Http::fake([
            'open.er-api.com/*' => Http::response([
                'result' => 'success',
                'rates' => ['IDR' => 16000],
            ]),
        ]);
    }

    protected function tearDown(): void
    {
        if (isset($this->storageRoot) && File::isDirectory($this->storageRoot)) {
            File::deleteDirectory($this->storageRoot);
        }

        parent::tearDown();
    }

    public function test_subscription_detail_can_be_opened_by_slug_identifier(): void
    {
        $subscription = Subscription::factory()->create([
            'name' => 'Shopify Basic Plan',
            'vendor' => 'Shopify',
        ]);
        $subscription->payments()->create([
            'paid_on' => '2026-11-20',
            'amount' => 26,
            'currency' => 'USD',
            'payment_method' => 'cc',
            'period_start' => '2026-11-20',
        ]);

        $this->getJson('/api/subscriptions/Shopify-Basic-Plan+'.$subscription->id)
            ->assertOk()
            ->assertJsonPath('id', $subscription->id)
            ->assertJsonPath('name', 'Shopify Basic Plan')
            ->assertJsonPath('payments.0.paid_on', '2026-11-20')
            ->assertJsonPath('payments.0.has_invoice', false);
    }

    public function test_invoice_is_stored_in_the_subscription_period_folder(): void
    {
        $subscription = Subscription::factory()->create([
            'name' => 'Supabase',
            'billing_cycle' => 'monthly',
        ]);
        $payment = $subscription->payments()->create([
            'paid_on' => '2026-12-08',
            'amount' => 218.77,
            'currency' => 'USD',
            'payment_method' => 'cc',
            'period_start' => '2026-12-08',
        ]);

        $this->post('/api/subscriptions/'.$subscription->id.'/payments/'.$payment->id.'/invoice', [
            'invoice' => UploadedFile::fake()->create('supabase-dec.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('has_invoice', true)
            ->assertJsonPath('invoice_original_name', 'supabase-dec.pdf');

        $payment->refresh();
        $this->assertNotNull($payment->invoice_path);
        $this->assertStringStartsWith('subscriptions/'.$subscription->id.'/2026-12/', $payment->invoice_path);
        $this->assertFileExists($this->storageRoot.'/'.$payment->invoice_path);

        $this->get('/api/subscriptions/'.$subscription->id.'/payments/'.$payment->id.'/invoice')
            ->assertOk();
    }

    public function test_yearly_invoice_uses_year_folder(): void
    {
        $subscription = Subscription::factory()->create([
            'billing_cycle' => 'yearly',
        ]);
        $payment = $subscription->payments()->create([
            'paid_on' => '2026-03-01',
            'amount' => 1500000,
            'currency' => 'IDR',
            'payment_method' => 'va',
            'period_start' => '2026-03-01',
        ]);

        $this->post('/api/subscriptions/'.$subscription->id.'/payments/'.$payment->id.'/invoice', [
            'invoice' => UploadedFile::fake()->create('annual.pdf', 80, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertOk();

        $payment->refresh();
        $this->assertStringStartsWith('subscriptions/'.$subscription->id.'/2026/', $payment->invoice_path);
        $this->assertFileExists($this->storageRoot.'/'.$payment->invoice_path);
    }

    public function test_invoice_upload_rejects_unsupported_file_type(): void
    {
        $subscription = Subscription::factory()->create();
        $payment = SubscriptionPayment::factory()->create([
            'subscription_id' => $subscription->id,
        ]);

        $this->post('/api/subscriptions/'.$subscription->id.'/payments/'.$payment->id.'/invoice', [
            'invoice' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['invoice'])
            ->assertJsonPath('errors.invoice.0', 'Invoice harus berupa PDF atau gambar.');
    }

    public function test_invoice_cannot_be_attached_to_another_subscription_payment(): void
    {
        $subscription = Subscription::factory()->create();
        $other = Subscription::factory()->create();
        $payment = SubscriptionPayment::factory()->create([
            'subscription_id' => $other->id,
        ]);

        $this->post('/api/subscriptions/'.$subscription->id.'/payments/'.$payment->id.'/invoice', [
            'invoice' => UploadedFile::fake()->create('invoice.pdf', 40, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertNotFound();
    }
}
