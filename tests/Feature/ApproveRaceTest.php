<?php

use App\Livewire\Admin\Submissions;
use App\Models\Business;
use App\Models\BusinessSubmission;
use App\Models\User;

function pendingSubmission(): BusinessSubmission
{
    return BusinessSubmission::create([
        'brand'         => 'Brand',
        'category'      => 'F&B',
        'description'   => 'Deskripsi',
        'founder'       => 'Pendiri',
        'study_program' => 'TI',
        'year'          => '2026',
        'nim'           => '123',
        'whatsapp'      => '08123456789',
        'status'        => 'menunggu',
        'photos'        => [],
    ]);
}

test('approve dengan state basi tidak membuat usaha duplikat', function () {
    User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);

    $submission = pendingSubmission();
    $stale = $submission->fresh();

    $publish = new ReflectionMethod(Submissions::class, 'publishSubmission');
    $publish->setAccessible(true);
    $component = new Submissions;

    $publish->invoke($component, $submission);
    $publish->invoke($component, $stale);

    expect(Business::count())->toBe(1)
        ->and(BusinessSubmission::count())->toBe(1)
        ->and($submission->fresh()->business_id)->not->toBeNull();
});
