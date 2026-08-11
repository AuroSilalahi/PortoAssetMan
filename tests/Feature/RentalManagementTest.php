<?php

use App\Models\User;

it('shows the rental list page for authenticated users', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_ADMIN,
    ]);

    $this->actingAs($user)
        ->get('/rental')
        ->assertOk()
        ->assertSee('Rental Contracts');
});
