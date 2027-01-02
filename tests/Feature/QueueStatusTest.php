<?php

use App\Livewire\Admin\QueueStatus;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

test('only administrators can view queue status', function () {
    $customer = User::factory()->create();
    $admin = User::factory()->create();
    $admin->forceFill(['admin' => true])->save();
    Queue::fake();
    Queue::push(new class {}, '', 'high');

    $this->actingAs($customer)->get(route('admin.queue'))->assertNotFound();
    $this->actingAs($admin)->get(route('admin.queue'))
        ->assertOk()
        ->assertSee(__('admin.failed_jobs'));
    Livewire::test(QueueStatus::class)
        ->assertViewHas('queues', ['default' => 0, 'high' => 1, 'low' => 0])
        ->assertViewHas('failedJobs', 0);
});
