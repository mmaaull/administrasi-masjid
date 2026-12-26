<?php

namespace Tests\Feature;

use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class AdminShellTest extends TestCase
{
    public function test_authenticated_dashboard_has_only_working_links(): void
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });
        $this->withoutVite();
        $this->actingAs(new User(['name' => 'Admin test']));
        auth()->user()->is_active = true;

        $response = $this->get(route('dashboard'));
        $response->assertOk()->assertSee('Saldo pembukuan')->assertSee('Saldo aktual terakhir')
            ->assertSee('Riwayat belum tersedia')->assertDontSee('Rp');

        $this->assertSame([], $queries);

        $html = new DOMDocument;
        $html->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($html);

        $this->assertSame('id', $html->documentElement->getAttribute('lang'));
        $this->assertSame('Dashboard', $xpath->evaluate('string(//h1)'));
        $this->assertSame(1, $xpath->query('//*[@id="konten"]')->length);
        $this->assertGreaterThan(0, $xpath->query('//nav//*[@aria-current="page"]')->length);
        foreach ($xpath->query('//a/@href') as $href) {
            $this->assertContains($href->nodeValue, [
                route('dashboard'), route('profile.edit'), route('settings.index'), route('income.index'), route('expense.index'), route('transactions.history'), route('audit.history'), route('friday.drafts'), route('difference.history'), route('reports.index', 'mingguan'), route('reports.index', 'bulanan'), route('reports.index', 'tahunan'), '#konten',
                ...array_map(fn ($kind) => route('master.index', $kind), ['kategori', 'akun', 'metode', 'pecahan']),
            ]);
        }
        $this->assertSame(0, $xpath->query('//a[@aria-disabled="true"]')->length);
        $this->post('/')->assertMethodNotAllowed();
    }

    public function test_validation_flash_and_loading_are_accessible_and_escaped(): void
    {
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['judul' => ['Judul wajib diisi.']]));
        view()->share('errors', $errors);
        $view = $this->blade(<<<'BLADE'
            <x-ui.input name="judul" label="Judul" aria-describedby="petunjuk" />
            <x-ui.button type="submit">Simpan</x-ui.button>
            <x-ui.flash type="error" :message="$message" />
            <x-ui.loading />
            BLADE, ['message' => '<b>Gagal menyimpan</b>']);

        $view->assertSee('for="judul"', false)->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="petunjuk judul-error"', false)
            ->assertSee('id="judul-error"', false)->assertSee('Judul wajib diisi.')
            ->assertSee('type="submit"', false)->assertSee('role="alert"', false)
            ->assertSee('<b>Gagal menyimpan</b>')->assertDontSee('<b>Gagal menyimpan</b>', false)
            ->assertSee('role="status"', false)->assertSee('Memuat');
    }

    public function test_pagination_uses_available_pages_and_preserves_filters(): void
    {
        $pages = (new LengthAwarePaginator([], 21, 10, 1, ['path' => '/riwayat']))->appends(['jenis' => 'masuk']);
        $view = $this->blade('<x-ui.pagination :paginator="$pages" />', compact('pages'));

        $view->assertSee('Halaman 1')->assertDontSee('rel="prev"', false)
            ->assertSee('rel="next"', false)->assertSee('/riwayat?jenis=masuk&page=2');
    }
}
