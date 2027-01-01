<?php

declare(strict_types=1);

use Awcodes\Mason\Bricks\Section;
use Awcodes\Mason\Tests\Fixtures\LivewireForm;
use Livewire\Livewire;

it('removes scripts from the section text and keeps its formatting', function () {
    $html = Section::toHtml([
        'text' => '<h2 style="text-align: center">Title</h2><script>alert(1)</script><img src="/a.jpg" onerror="alert(2)"><a href="javascript:alert(3)">Link</a>',
    ], []);

    expect($html)
        ->toContain('<h2 style="text-align: center">Title</h2>')
        ->toContain('src="/a.jpg"')
        ->toContain('Link')
        ->not->toContain('alert(');
});

it('does not put scripts from saved section text in the editor preview', function () {
    $form = Livewire::test(LivewireForm::class)->instance()->form;

    $form->fill(['content' => [
        'type' => 'doc',
        'content' => [
            ['type' => 'masonBrick', 'attrs' => ['id' => 'section', 'config' => ['text' => '<p>Safe</p><img src="x" onerror="alert(1)">']]],
        ],
    ]]);

    $state = json_decode(json_encode($form->getRawState()), associative: true);
    $preview = base64_decode((string) data_get($state, 'content.content.0.attrs.preview'));

    expect($preview)
        ->toContain('<p>Safe</p>')
        ->not->toContain('onerror');
});

it('ignores section text that is not a string', function () {
    expect(Section::toHtml(['text' => ['<script>alert(1)</script>']], []))
        ->toBeString()
        ->not->toContain('alert(');
});
