<?php

namespace Tests\Feature\Shop;

use App\Core\Mail\TemplateMail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Invoices\InvoiceType;
use Modules\Invoices\IssueInvoice;
use Modules\Invoices\Models\Invoice;
use Modules\Orders\Models\Order;
use Modules\Returns\Filament\Resources\ReturnRequests\Pages\ListReturnRequests;
use Modules\Returns\Filament\Resources\ReturnRequests\Pages\ViewReturnRequest;
use Modules\Returns\Models\ReturnRequest;
use Modules\Returns\ReturnDeadlines;
use Modules\Returns\ReturnProtocol;
use Modules\Returns\ReturnStatus;

class ReturnsTest extends ShopTestCase
{
    private function order(): Order
    {
        $this->post(route('cart.add'), ['product_id' => $this->product('Etiópia', '12.90')->id, 'quantity' => 2]);
        $this->post(route('checkout.store'), $this->checkoutData());

        return Order::query()->latest('id')->firstOrFail();
    }

    private function complaint(Order $order): ReturnRequest
    {
        $this->post(route('returns.store', $order->token), ['type' => 'complaint', 'quantities' => [$order->items->first()->id => 1], 'reason' => 'Nefunguje.', 'preferred_resolution' => 'refund']);

        return ReturnRequest::query()->latest('id')->firstOrFail();
    }

    public function test_guest_finds_order_by_number_and_email(): void
    {
        $order = $this->order();

        $this->get(route('returns.lookup'))->assertOk()->assertSee(__('returns::returns.adr'));
        $this->post(route('returns.find'), ['number' => $order->number, 'email' => 'iny@example.com'])->assertSessionHasErrors('number');
        $this->post(route('returns.find'), ['number' => $order->number, 'email' => 'JANA@example.com'])->assertRedirect(route('returns.create', $order->token));
        $this->get(route('returns.create', $order->token))->assertSee(__('returns::returns.adr'));
    }

    public function test_outcome_protocol_credit_note_and_export(): void
    {
        $order = $this->order();
        $invoice = app(IssueInvoice::class)->forOrder($order, InvoiceType::Invoice);
        $request = $this->complaint($order);
        $this->actingAs($this->superAdmin());

        Livewire::test(ViewReturnRequest::class, ['record' => $request->id])
            ->callAction('changeStatus', ['status' => ReturnStatus::Completed->value, 'outcome' => 'refunded', 'refund_amount' => '12,90', 'resolution' => 'Peniaze vrátené.', 'notify' => false])
            ->assertHasNoActionErrors()
            ->callAction('creditNote')
            ->assertHasNoActionErrors();

        $request->refresh();
        $this->assertSame('refunded', $request->outcome);
        $this->assertSame(1290, $request->refund_amount);
        $creditNote = Invoice::query()->where('type', InvoiceType::CreditNote)->sole();
        $this->assertSame($creditNote->id, $request->credit_note_id);
        $this->assertSame($invoice->id, $creditNote->related_invoice_id);

        $pdf = ReturnProtocol::pdf($request);
        $this->assertStringStartsWith('%PDF', $pdf);
        Livewire::test(ViewReturnRequest::class, ['record' => $request->id])->callAction('protocol')->assertFileDownloaded('protokol-'.$request->number.'.pdf');

        Livewire::test(ListReturnRequests::class)->callAction('export')->assertFileDownloaded('reklamacie-'.now()->format('Y-m-d').'.csv');
    }

    public function test_admin_detail_decides_request_from_header(): void
    {
        Mail::fake();
        $order = $this->order();
        $request = $this->complaint($order);
        $this->actingAs($this->superAdmin());

        // Detail ukazuje priebeh, tovar, lehotu a zákazníka.
        $this->get('/admin/returns/'.$request->id)->assertOk()
            ->assertSee(__('returns::admin.flow.decision'))
            ->assertSee('Etiópia')
            ->assertSee(__('returns::admin.resolve_by', ['date' => $request->deadline_at->format('j. n. Y')]))
            ->assertSee($order->billing_name);

        // Prevzatie do riešenia, interná poznámka a uznanie s predvyplneným výsledkom podľa želania zákazníka.
        Livewire::test(ViewReturnRequest::class, ['record' => $request->id])
            ->callAction('startProgress', ['notify' => false])
            ->assertHasNoActionErrors()
            ->set('noteDraft', '  Poslať kuriéra.  ')
            ->call('addNote')
            ->assertHasNoErrors()
            ->assertSet('noteDraft', '')
            // Riešenie a odpoveď vybrané v karte sa prenesú do okna „Uznať reklamáciu“.
            ->assertSet('decision.outcome', 'refunded')
            ->set('decision.outcome', 'repaired')
            ->set('decision.resolution', 'Opravíme.')
            ->mountAction('accept')
            ->assertActionDataSet(['outcome' => 'repaired', 'resolution' => 'Opravíme.'])
            ->setActionData(['outcome' => 'refunded'])
            ->setActionData(['refund_amount' => '12,90', 'resolution' => 'Vrátime peniaze.', 'notify' => true])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $request->refresh();
        $this->assertSame(ReturnStatus::Accepted, $request->status);
        $this->assertSame('refunded', $request->outcome);
        $this->assertSame(1290, $request->refund_amount);
        $this->assertSame('Vrátime peniaze.', $request->resolution);
        $this->assertSame(['Poslať kuriéra.'], $request->notes()->pluck('body')->all());
        Mail::assertSent(TemplateMail::class);

        // Uznanú žiadosť už nemožno zamietnuť, iba označiť ako vybavenú.
        Livewire::test(ViewReturnRequest::class, ['record' => $request->id])
            ->assertActionHidden('reject')
            ->assertActionHidden('accept')
            ->callAction('complete', ['notify' => false])
            ->assertHasNoActionErrors();
        $this->assertSame(ReturnStatus::Completed, $request->fresh()->status);
        $this->assertNotNull($request->fresh()->resolved_at);
    }

    public function test_complaint_photos_are_stored_privately_and_shown_to_admin(): void
    {
        Storage::fake('local');
        $order = $this->order();

        $this->post(route('returns.store', $order->token), [
            'type' => 'complaint', 'quantities' => [$order->items->first()->id => 1], 'reason' => 'Prasknutá.', 'preferred_resolution' => 'replacement',
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->create('b.exe', 10)],
        ])->assertSessionHasErrors('photos.1');

        $this->post(route('returns.store', $order->token), [
            'type' => 'complaint', 'quantities' => [$order->items->first()->id => 1], 'reason' => 'Prasknutá.', 'preferred_resolution' => 'replacement',
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
        ])->assertRedirect();

        $request = ReturnRequest::query()->latest('id')->firstOrFail();
        $this->assertCount(2, $request->photos);
        Storage::disk('local')->assertExists($request->photos[0]);

        // Fotku vidí iba administrátor.
        $this->get($request->photoUrl(0))->assertForbidden();
        $this->actingAs($this->superAdmin());
        $this->get($request->photoUrl(0))->assertOk();
        $this->get($request->photoUrl(5))->assertNotFound();
        $this->get('/admin/returns/'.$request->id)->assertOk()->assertSee($request->photoUrl(1), false);
    }

    public function test_admin_rejects_request_with_reply(): void
    {
        $request = $this->complaint($this->order());
        $this->actingAs($this->superAdmin());

        Livewire::test(ViewReturnRequest::class, ['record' => $request->id])
            ->callAction('reject', ['resolution' => '', 'notify' => false])
            ->assertHasActionErrors(['resolution' => 'required']);
        Livewire::test(ViewReturnRequest::class, ['record' => $request->id])
            ->callAction('reject', ['resolution' => 'Vada vznikla nesprávnym používaním.', 'notify' => false])
            ->assertHasNoActionErrors();

        $request->refresh();
        $this->assertSame(ReturnStatus::Rejected, $request->status);
        $this->assertSame('rejected', $request->outcome);
        $this->assertNull($request->refund_amount);
        $this->get('/admin/returns/'.$request->id)->assertOk()->assertSee('Vada vznikla nesprávnym používaním.');
    }

    public function test_shop_is_warned_before_deadline_once(): void
    {
        $order = $this->order();
        $request = $this->complaint($order);
        Mail::fake();

        $this->assertSame(0, app(ReturnDeadlines::class)->warn());

        $this->travelTo($request->deadline_at->copy()->subDays(2));
        $this->assertSame(1, app(ReturnDeadlines::class)->warn());
        $this->assertSame(0, app(ReturnDeadlines::class)->warn());
        Mail::assertSent(TemplateMail::class, fn (TemplateMail $mail) => $mail->templateKey === 'returns.deadline_warning' && str_contains($mail->variables['requests'], $request->number));
    }
}
