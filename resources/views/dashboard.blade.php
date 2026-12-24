<x-admin.layout title="Dashboard">
    <header class="page-banner">
        <div>
            <h1>Dashboard</h1>
            <p>Ringkasan pembukuan dan pemeriksaan keuangan masjid.</p>
        </div>
    </header>

    <section class="page-section" aria-labelledby="saldo-heading">
        <h2 id="saldo-heading">Ringkasan saldo</h2>
        <div class="balance-grid">
            <article class="balance-card">
                <div class="card-label"><span class="icon-tile"><x-ui.icon name="book" /></span><h3>Saldo pembukuan</h3></div>
                <p class="balance-status">Belum tersedia</p>
                <p>Saldo dari pencatatan pemasukan dan pengeluaran.</p>
            </article>
            <article class="balance-card">
                <div class="card-label"><span class="icon-tile sand"><x-ui.icon name="wallet" /></span><h3>Saldo aktual terakhir</h3></div>
                <p class="balance-status">Belum tersedia</p>
                <p>Saldo tunai dan rekening pada pemeriksaan terakhir.</p>
            </article>
        </div>
    </section>

    <section class="page-section ledger-panel" aria-labelledby="transaksi-heading">
        <h2 id="transaksi-heading">Transaksi terbaru</h2>
        <x-ui.table caption="Transaksi terbaru" :columns="['Tanggal', 'Keterangan', 'Jenis', 'Nominal']">
            <tr><td colspan="4">
                <x-ui.empty-state title="Riwayat belum tersedia" icon="receipt">
                    Pemasukan dan pengeluaran akan tampil di sini setelah modul transaksi tersedia.
                </x-ui.empty-state>
            </td></tr>
        </x-ui.table>
    </section>
</x-admin.layout>
