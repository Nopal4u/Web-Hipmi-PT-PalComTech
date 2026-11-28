<?php

use App\Livewire\Home;
use Livewire\Livewire;

test('beranda tidak menampilkan metrik angka dummy', function () {
    $html = Livewire::test(Home::class)->html();

    expect($html)->not->toContain('data-n="30"')
        ->and($html)->not->toContain('Anggota aktif &amp; founder mahasiswa')
        ->and($html)->not->toContain('data-n="6"')
        ->and($html)->not->toContain('Divisi strategis')
        ->and($html)->not->toContain('data-n="24"')
        ->and($html)->not->toContain('Program kerja &amp; workshop per tahun')
        ->and($html)->not->toContain('data-n="100"')
        ->and($html)->not->toContain('Praktik bisnis nyata, bukan sekadar teori');
});
