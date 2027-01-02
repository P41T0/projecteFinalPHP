<?php

use App\Models\User;

test('only administrators can view queue status', function () {
    $customer = User::factory()->create();
    $admin = User::factory()->create();
    $admin->forceFill(['admin' => true])->save();

    $this->actingAs($customer)->get(route('admin.queue'))->assertNotFound();
    $this->actingAs($admin)->get(route('admin.queue'))
        ->assertOk()
        ->assertJsonStructure(['queues', 'failed_jobs']);
});
