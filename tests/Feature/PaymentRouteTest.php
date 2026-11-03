<?php

use App\Models\User;

it('registers a payment detail route', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('payment.show', 999999))
        ->assertNotFound();
});
