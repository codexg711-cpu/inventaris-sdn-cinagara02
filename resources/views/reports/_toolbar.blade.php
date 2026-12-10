<div class="report-toolbar no-print">
    <a class="button button-secondary" href="{{ route('reports.index') }}">Daftar laporan</a>
    <a class="button button-secondary" href="{{ route('reports.export', array_merge(['report' => $reportSlug], request()->query())) }}">Ekspor CSV</a>
    <a class="button button-secondary" href="{{ route('reports.print', array_merge(['report' => $reportSlug], request()->query())) }}" target="_blank" rel="noopener">Versi cetak</a>
    <button class="button button-primary" type="button" onclick="window.print()">Cetak</button>
</div>
