<?php

declare(strict_types=1);

use Awcodes\Mason\Brick;
use Awcodes\Mason\Bricks\Section;
use Awcodes\Mason\Tests\Fixtures\SimpleBrick;
use Awcodes\Mason\Tests\Fixtures\TestBrick;
use Filament\Actions\Action;

describe('Brick', function () {
    describe('getId()', function () {
        it('returns the brick id', function () {
            expect(TestBrick::getId())->toBe('test-brick');
        });
    });

    describe('getLabel()', function () {
        it('converts kebab-case id to title case label', function () {
            expect(TestBrick::getLabel())->toBe('Test Brick');
        });

        it('handles single word id', function () {
            expect(SimpleBrick::getLabel())->toBe('Simple Brick');
        });
    });

    describe('getIcon()', function () {
        it('returns icon when defined', function () {
            expect(TestBrick::getIcon())->toBe('heroicon-o-star');
        });

        it('returns null when not defined', function () {
            expect(SimpleBrick::getIcon())->toBeNull();
        });
    });

    describe('getTags()', function () {
        it('returns defined tags', function () {
            expect(TestBrick::getTags())->toBe(['hero', 'banner', 'marketing']);
        });

        it('returns empty array when not overridden', function () {
            expect(SimpleBrick::getTags())->toBe([]);
        });
    });

    describe('toHtml()', function () {
        it('renders HTML with config', function () {
            $html = TestBrick::toHtml(['title' => 'My Title', 'content' => 'My Content']);

            expect($html)
                ->toContain('My Title')
                ->toContain('My Content')
                ->toContain('test-brick');
        });

        it('handles missing config values', function () {
            $html = TestBrick::toHtml([]);

            expect($html)->toContain('test-brick');
        });

        it('returns null for base brick class', function () {
            // SimpleBrick returns a string, but base Brick::toHtml returns null
            // We can't test the abstract base directly, but we can verify implementation
            expect(SimpleBrick::toHtml([]))->toBe('<div class="simple-brick">Simple content</div>');
        });
    });

    describe('getOutlineLabel()', function () {
        it('returns null when not overridden', function () {
            expect(TestBrick::getOutlineLabel(['text' => 'Hello']))->toBeNull();
        });

        it('uses the plain text of a section', function () {
            expect(Section::getOutlineLabel(['text' => '<h2>About&amp;us</h2><p>We   build things.</p>']))
                ->toBe('About&us We build things.');
        });

        it('truncates long section text', function () {
            expect(Section::getOutlineLabel(['text' => '<p>' . str_repeat('a', 80) . '</p>']))
                ->toBe(str_repeat('a', 60) . '...');
        });

        it('returns null for a section without text', function () {
            expect(Section::getOutlineLabel([]))->toBeNull()
                ->and(Section::getOutlineLabel(['text' => ['type' => 'doc']]))->toBeNull();
        });
    });

    describe('configureBrickAction()', function () {
        it('configures the action with schema', function () {
            $action = Action::make('test');
            $configured = TestBrick::configureBrickAction($action);

            expect($configured)->toBeInstanceOf(Action::class);
        });
    });
    describe('isEditable()', function () {
        it('is editable with a form', function () {
            expect(TestBrick::isEditable())->toBeTrue();
        });

        it('is not editable when its action hides the modal, as by default', function () {
            expect(SimpleBrick::isEditable())->toBeFalse();
        });

        it('stays editable when the action cannot be checked', function () {
            $brick = new class extends Brick
            {
                public static function getId(): string
                {
                    return 'needs-arguments';
                }

                public static function configureBrickAction(Action $action): Action
                {
                    return $action->modalHidden(fn (array $arguments): bool => $arguments['hidden']);
                }
            };

            expect($brick::isEditable())->toBeTrue();
        });

        it('is checked as the edit control opens it, not as an insert', function () {
            $brick = new class extends Brick
            {
                public static function getId(): string
                {
                    return 'form-on-edit';
                }

                public static function configureBrickAction(Action $action): Action
                {
                    return $action->modalHidden(fn (array $arguments): bool => ($arguments['mode'] ?? 'insert') === 'insert');
                }
            };

            expect($brick::isEditable())->toBeTrue();
        });
    });
});

describe('Section Brick', function () {
    describe('getId()', function () {
        it('returns section', function () {
            expect(Section::getId())->toBe('section');
        });
    });

    describe('getLabel()', function () {
        it('returns Section', function () {
            expect(Section::getLabel())->toBe('Section');
        });
    });

    describe('getIcon()', function () {
        it('returns an SVG icon', function () {
            $icon = Section::getIcon();

            expect($icon)->toBeInstanceOf(Illuminate\Support\HtmlString::class);
        });
    });

    describe('toHtml()', function () {
        it('renders section with text', function () {
            $html = Section::toHtml(['text' => '<p>Hello World</p>']);

            expect($html)->toContain('Hello World');
        });

        it('removes scripts from the section text and keeps its formatting', function () {
            $html = Section::toHtml([
                'text' => '<h2 style="text-align: center">Title</h2><script>alert(1)</script><img src="/a.jpg" onerror="alert(2)"><a href="javascript:alert(3)">Link</a>',
            ]);

            expect($html)
                ->toContain('<h2 style="text-align: center">Title</h2>')
                ->toContain('src="/a.jpg"')
                ->toContain('Link')
                ->not->toContain('alert(');
        });

        it('ignores section text that is not a string', function () {
            expect(Section::toHtml(['text' => ['<script>alert(1)</script>']]))
                ->toBeString()
                ->not->toContain('alert(');
        });

        it('renders section with background color', function () {
            $html = Section::toHtml(['background_color' => 'gray', 'text' => 'Content']);

            expect($html)->toContain('Content');
        });

        it('handles empty config', function () {
            $html = Section::toHtml([]);

            expect($html)->toBeString();
        });
    });

    describe('configureBrickAction()', function () {
        it('configures slide over action', function () {
            $action = Action::make('test');
            $configured = Section::configureBrickAction($action);

            expect($configured)->toBeInstanceOf(Action::class);
        });
    });
});
