<?php

use App\Models\SupportConversation;
use App\Models\SupportMessage;
use App\Models\User;

test('driver can open a conversation and exchange messages with an operator', function () {
    $driver = User::factory()->create();
    $operator = User::factory()->create(['peran' => 'operator']);

    $this->actingAs($driver)
        ->post(route('pengemudi.support.store'), [
            'topic' => 'Pembayaran',
            'body' => 'Pembayaran saya belum tercatat.',
        ])
        ->assertRedirect();

    $conversation = SupportConversation::query()->firstOrFail();

    expect($conversation->id_user)->toBe($driver->id_user)
        ->and($conversation->status)->toBe('open');

    $this->get(route('pengemudi.support.show', $conversation))
        ->assertOk()
        ->assertSee('Pembayaran saya belum tercatat.');

    $this->post(route('pengemudi.support.reply', $conversation), [
        'body' => 'Transaksi tercatat pukul 10 pagi.',
    ])->assertRedirect(route('pengemudi.support.show', $conversation));

    $this->actingAs($operator)
        ->get(route('operator.support.show', $conversation))
        ->assertOk()
        ->assertSee($driver->nama)
        ->assertSee('Transaksi tercatat pukul 10 pagi.');

    $this->post(route('operator.support.reply', $conversation), [
        'body' => 'Kami sedang memeriksa transaksi Anda.',
    ])->assertRedirect(route('operator.support.show', $conversation));

    expect($conversation->fresh()->status)->toBe('in_progress');

    $this->actingAs($driver)
        ->get(route('pengemudi.support.show', $conversation))
        ->assertOk()
        ->assertSee('Kami sedang memeriksa transaksi Anda.');
});

test('driver cannot view another drivers conversation and other roles cannot use driver chat', function () {
    $owner = User::factory()->create();
    $otherDriver = User::factory()->create();
    $admin = User::factory()->create(['peran' => 'admin']);
    $conversation = SupportConversation::create([
        'id_user' => $owner->id_user,
        'topic' => 'Lainnya',
        'status' => 'open',
    ]);

    $this->actingAs($otherDriver)
        ->get(route('pengemudi.support.show', $conversation))
        ->assertNotFound();

    $this->post(route('pengemudi.support.reply', $conversation), [
        'body' => 'Saya bukan pemilik percakapan ini.',
    ])->assertNotFound();

    $this->actingAs($admin)
        ->get(route('pengemudi.support.index'))
        ->assertForbidden();
});

test('closed conversations reject replies from both driver and operator', function () {
    $driver = User::factory()->create();
    $operator = User::factory()->create(['peran' => 'operator']);
    $conversation = SupportConversation::create([
        'id_user' => $driver->id_user,
        'topic' => 'Sesi pengisian',
        'status' => 'closed',
    ]);
    $message = $conversation->messages()->create([
        'sender_id' => $driver->id_user,
        'body' => 'Mohon bantu cek sesi saya.',
    ]);

    $this->actingAs($driver)
        ->post(route('pengemudi.support.reply', $conversation), ['body' => 'Saya ingin menambahkan informasi.'])
        ->assertStatus(409);

    $this->actingAs($operator)
        ->post(route('operator.support.reply', $conversation), ['body' => 'Kami akan menindaklanjuti.'])
        ->assertStatus(409);

    expect(SupportMessage::query()->count())->toBe(1)
        ->and($message->fresh()->body)->toBe('Mohon bantu cek sesi saya.');
});
