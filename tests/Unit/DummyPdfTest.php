<?php

use Tests\Support\DummyPdf;

it('creates a PDF that Ghostscript can read with the requested pages and size', function () {
    $path = tempnam(sys_get_temp_dir(), 'dummy').'.pdf';
    file_put_contents($path, DummyPdf::make('Test (dress)', 3, [2384, 3370]));

    $output = shell_exec(sprintf(
        'gs -q -dNODISPLAY -dNOSAFER -c "(%s) (r) file runpdfbegin pdfpagecount = 1 pdfgetpage /MediaBox pget pop == quit" 2>&1',
        $path,
    ));
    unlink($path);

    expect($output)->toContain('3')->toContain('[0 0 2384 3370]');
})->skip(fn () => ! shell_exec('command -v gs'), 'Ghostscript not installed');

it('embeds images that Ghostscript can render', function (string $encoding) {
    $path = tempnam(sys_get_temp_dir(), 'dummy').'.pdf';
    file_put_contents($path, DummyPdf::make('Photo', 1, DummyPdf::A4, [
        ['width' => 600, 'height' => 800, 'encoding' => $encoding, 'color' => '#ff0000'],
    ]));

    exec(sprintf('gs -q -dNOPAUSE -dBATCH -sDEVICE=ppmraw -r10 -sOutputFile=- %s 2>&1', escapeshellarg($path)), $output, $exit);
    unlink($path);

    expect($exit)->toBe(0);
})->with(['jpeg', 'flate'])->skip(fn () => ! shell_exec('command -v gs'), 'Ghostscript not installed');
