<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Component;

class QueueStatus extends Component
{
    use AuthorizesAdmin;

    public function render(): View
    {
        $queues = [];
        foreach (['default', 'high', 'low'] as $queue) {
            $queues[$queue] = (int) Queue::size($queue);
        }

        return view('livewire.admin.queue-status', [
            'queues' => $queues,
            'failedJobs' => DB::table('failed_jobs')->count(),
        ]);
    }
}
