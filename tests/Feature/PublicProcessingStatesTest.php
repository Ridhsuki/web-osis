<?php

test('member filter navigation exposes an accessible processing state that always clears', function () {
    $page = file_get_contents(resource_path('js/pages/members.tsx'));

    expect($page)
        ->toContain('aria-busy={isProcessing}')
        ->toContain('role="status"')
        ->toContain('aria-live="polite"')
        ->toContain('Memperbarui daftar anggota.')
        ->toContain('Memperbarui hasil...')
        ->toContain('animate-spin')
        ->toContain('motion-reduce:animate-none')
        ->toContain('onFinish: () => finishProcessing(serializedQuery)')
        ->toContain('onHttpException: announceProcessingFailure')
        ->toContain('onNetworkError: announceProcessingFailure')
        ->toContain('pendingVisitsRef')
        ->toContain('pendingQueryRef')
        ->toContain('Gagal memperbarui daftar anggota. Silakan coba lagi.');
});

test('member search keeps the current value and existing filters during navigation', function () {
    $page = file_get_contents(resource_path('js/pages/members.tsx'));

    expect($page)
        ->toContain('value={searchTerm}')
        ->toContain('preserveState: true')
        ->toContain('division_id: division_id')
        ->toContain('gender: gender')
        ->toContain('q: q')
        ->toContain('submittedQueryRef');
});

test('global navbar search stays local and synchronous without fake loading feedback', function () {
    $navbar = file_get_contents(resource_path('js/components/public-navbar.tsx'));
    $search = file_get_contents(resource_path('js/lib/public-search.ts'));

    expect($navbar)
        ->toContain('filterPublicSearchIndex')
        ->not->toContain('animate-spin')
        ->not->toContain('isProcessing')
        ->not->toContain('fetch(');

    expect($search)->toContain('filterPublicSearchIndex');
});
