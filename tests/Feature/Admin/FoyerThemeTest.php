<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use App\Services\SiteSettings;
use App\Services\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Foyer: the theme new sites start on, and older sites keep theirs. */
class FoyerThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_site_starts_on_foyer_with_tables_and_its_tokens(): void
    {
        $this->assertSame('foyer', Theme::current());
        $this->assertSame('#e8b44c', Theme::accentHex());
        $this->assertFalse(Theme::cards());
        $this->assertSame('Bricolage Grotesque', Theme::displayFont());

        $html = $this->followingRedirects()->get('/login')->assertOk()->getContent();
        $this->assertStringContainsString('css/themes/foyer.css', (string) $html);
        $this->assertStringContainsString('--cb-accent-hex:#e8b44c', (string) $html);
        $this->assertStringContainsString('--cb-on-accent:#1a1c22', (string) $html);
        $this->assertStringContainsString('bricolage-grotesque', (string) $html);
    }

    public function test_the_admins_own_font_is_used_for_headings_too(): void
    {
        app(SiteSettings::class)->set(['font' => 'Poppins']);

        $this->assertNull(Theme::displayFont());
        $this->assertStringNotContainsString('bricolage-grotesque', (string) $this->followingRedirects()->get('/login')->getContent());
    }

    public function test_text_on_the_accent_is_dark_or_white_whichever_reads_better(): void
    {
        app(SiteSettings::class)->set(['brand_color' => '#e8b44c']);
        $this->assertSame('#1a1c22', Theme::onAccentHex());
        app(SiteSettings::class)->set(['brand_color' => '#1d4ed8']);
        $this->assertSame('#ffffff', Theme::onAccentHex());
    }

    public function test_an_existing_site_that_never_chose_a_theme_stays_on_streaming(): void
    {
        $migration = require database_path('migrations/2026_12_10_000100_keep_the_theme_of_existing_sites.php');

        // A new site (nobody there yet): Foyer.
        $migration->up();
        $this->assertSame('foyer', Theme::current());

        // A site with people that never chose: Streaming, as before the update.
        User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'Admin-pass-1234']);
        $migration->up();
        $this->assertSame('streaming', Theme::current());

        // A site that chose a theme keeps it.
        app(SiteSettings::class)->set(['theme' => 'classic']);
        $migration->up();
        $this->assertSame('classic', Theme::current());
        $this->assertSame('classic', Setting::where('key', 'theme')->value('value'));
    }
}
