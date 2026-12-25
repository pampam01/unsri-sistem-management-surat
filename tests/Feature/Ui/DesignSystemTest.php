<?php

namespace Tests\Feature\Ui;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class DesignSystemTest extends TestCase
{
    public function test_login_page_renders_accessible_indonesian_shell_and_json_stays_401(): void
    {
        $this->getJson('/login')->assertUnauthorized();

        $this->withoutVite()
            ->get('/login')
            ->assertOk()
            ->assertSee('<html lang="id">', false)
            ->assertSee('Lewati ke konten utama')
            ->assertSee('<main id="main-content"', false)
            ->assertSee('for="username"', false)
            ->assertSee('for="password"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('images/logo-unsri.png', false)
            ->assertSee('rel="icon"', false)
            ->assertSee('alt="Logo Universitas Sriwijaya"', false)
            ->assertSee('width="48"', false)
            ->assertSee('height="48"', false)
            ->assertDontSee('user-scalable=no', false)
            ->assertDontSee('maximum-scale=1', false);

        $this->assertFileExists(public_path('images/logo-unsri.png'));
    }

    public function test_status_badges_render_explicit_indonesian_labels_and_distinct_border_styles(): void
    {
        $cases = [
            'in_progress' => ['Dalam Proses', 'border-solid'],
            'forwarded' => ['Diteruskan', 'border-dashed'],
            'archived' => ['Diarsipkan', 'border-dotted'],
            'completed' => ['Selesai', 'border-double'],
            'returned' => ['Dikembalikan', 'border-2'],
        ];

        foreach ($cases as $status => [$label, $style]) {
            $html = Blade::render('<x-status-badge :status="$status" />', ['status' => $status]);
            $this->assertStringContainsString($label, $html);
            $this->assertStringContainsString($style, $html);
        }
    }

    public function test_css_defines_unsri_palette_focus_ring_pointer_cursor_and_reduced_motion(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertIsString($css);

        foreach ([
            '#D8B447',
            '#C6A039',
            '#FFF5D6',
            '#F7F8FA',
            '#FFFFFF',
            '#20252D',
            '#515B68',
            '#735500',
            'cursor: pointer',
            'cursor: not-allowed',
            ':focus-visible',
            'prefers-reduced-motion: reduce',
        ] as $needle) {
            $this->assertStringContainsString($needle, $css, "Missing required design token or a11y rule: {$needle}");
        }
    }
}
