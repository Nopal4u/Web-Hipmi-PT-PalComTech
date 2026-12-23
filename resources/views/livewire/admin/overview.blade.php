<div class="adm-page">
<x-admin-page-header
  title="Ringkasan"
  desc="Pantau antrean tindak lanjut dan aktivitas terbaru di panel admin."
  :link="route('home')"
/>

<x-admin-metrics />

@php
  $statusKeys = array_keys($chartData['statuses']);
  $firstStatus = $chartData['statuses'][$statusKeys[0]];
  $firstStatusTotal = array_sum($firstStatus['values']);
  $chartJson = json_encode($chartData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
  $queueTotal = ($canSubmissions ? $pendingSubmissionsCount : 0) + ($canRegistrations ? $newRegistrationsCount : 0);
@endphp

<div class="ov-charts" wire:ignore>
  <div class="adm-card ov-chart-card">
    <div class="adm-card-h">
      <h3>Statistik Data Portal HIPMI</h3>
    </div>
    <div class="ov-chart-wrap">
      <canvas id="ov-chart-overview" role="img" aria-label="Grafik jumlah total data per modul"></canvas>
    </div>
  </div>

  <div class="adm-card ov-chart-card">
    <div class="adm-card-h">
      <h3>Distribusi Status</h3>
    </div>
    <div class="ov-tabs" role="tablist" aria-label="Pilih distribusi status">
      @foreach ($chartData['statuses'] as $key => $status)
        <button type="button" class="ov-tab{{ $loop->first ? ' on' : '' }}" role="tab"
                aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                data-ov-tab="{{ $key }}">{{ $status['title'] }}</button>
      @endforeach
    </div>
    <div class="ov-chart-wrap ov-chart-wrap-sm">
      <canvas id="ov-chart-status" role="img" aria-label="Grafik distribusi status"></canvas>
      <div class="ov-chart-empty" data-ov-empty @if ($firstStatusTotal > 0) hidden @endif>Belum ada data</div>
    </div>
    <ul class="ov-legend" data-ov-legend>
      @foreach ($firstStatus['labels'] as $i => $label)
        @php
          $value = $firstStatus['values'][$i] ?? 0;
          $pct = $firstStatusTotal > 0 ? (int) round($value / $firstStatusTotal * 100) : 0;
        @endphp
        <li>
          <span class="dot" style="background:{{ $firstStatus['colors'][$i] ?? '#64748B' }}"></span>
          <span class="lbl">{{ $label }}</span>
          <b>{{ $value }}</b>
          <small>{{ $pct }}%</small>
        </li>
      @endforeach
    </ul>
  </div>
</div>

<script type="application/json" id="ov-chart-data" wire:ignore>{!! $chartJson !!}</script>

@push('scripts')
<script>
(() => {
  const CHART_SRC = 'https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js';
  const charts = window.__hipmiCharts = window.__hipmiCharts || {};

  const loadChartJs = () => {
    if (window.Chart) return Promise.resolve(window.Chart);
    if (window.__hipmiChartLoader) return window.__hipmiChartLoader;

    window.__hipmiChartLoader = new Promise((resolve, reject) => {
      const existing = document.querySelector('script[data-hipmi-chartjs]');

      if (existing) {
        existing.addEventListener('load', () => resolve(window.Chart), { once: true });
        existing.addEventListener('error', () => reject(new Error('Chart.js gagal dimuat')), { once: true });
        return;
      }

      const script = document.createElement('script');
      script.src = CHART_SRC;
      script.async = true;
      script.dataset.hipmiChartjs = '1';
      script.addEventListener('load', () => resolve(window.Chart), { once: true });
      script.addEventListener('error', () => {
        window.__hipmiChartLoader = null;
        reject(new Error('Chart.js gagal dimuat'));
      }, { once: true });
      document.head.appendChild(script);
    });

    return window.__hipmiChartLoader;
  };

  const destroyStaleCharts = () => {
    Object.keys(charts).forEach((key) => {
      const chart = charts[key];
      if (chart && chart.canvas && document.body.contains(chart.canvas)) return;

      try { chart && chart.destroy(); } catch (error) {}
      delete charts[key];
    });
  };

  const legendNode = (label, value, pct, color) => {
    const li = document.createElement('li');
    const dot = document.createElement('span');
    const lbl = document.createElement('span');
    const num = document.createElement('b');
    const share = document.createElement('small');

    dot.className = 'dot';
    dot.style.background = color;
    lbl.className = 'lbl';
    lbl.textContent = label;
    num.textContent = String(value);
    share.textContent = pct + '%';

    li.append(dot, lbl, num, share);
    return li;
  };

  const renderLegend = (el, series) => {
    if (!el) return;

    const values = (series.values || []).map((value) => Number(value || 0));
    const total = values.reduce((sum, value) => sum + value, 0);

    el.replaceChildren(...(series.labels || []).map((label, index) => {
      const value = values[index] || 0;
      const pct = total > 0 ? Math.round((value / total) * 100) : 0;
      const color = (series.colors || [])[index] || '#64748B';
      return legendNode(label, value, pct, color);
    }));
  };

  const initCharts = () => {
    destroyStaleCharts();

    const dataEl = document.getElementById('ov-chart-data');
    const overviewCanvas = document.getElementById('ov-chart-overview');
    const statusCanvas = document.getElementById('ov-chart-status');

    if (!dataEl || !overviewCanvas || !statusCanvas) return;
    if (charts.overview || charts.status) return;

    let data;
    try {
      data = JSON.parse(dataEl.textContent || '{}');
    } catch (error) {
      return;
    }

    const overview = Array.isArray(data.overview) ? data.overview : [];
    const statuses = data.statuses || {};
    const tabs = Array.from(document.querySelectorAll('[data-ov-tab]'));
    const legendEl = document.querySelector('[data-ov-legend]');
    const emptyEl = document.querySelector('[data-ov-empty]');

    loadChartJs().then((Chart) => {
      if (!Chart || !document.body.contains(overviewCanvas) || !document.body.contains(statusCanvas)) return;
      if (charts.overview || charts.status) return;

      const overviewColors = ['#10B981', '#F59E0B', '#2563EB', '#8B5CF6', '#0EA5E9', '#F97316'];
      const font = { family: "'Plus Jakarta Sans', sans-serif", size: 11 };

      charts.overview = new Chart(overviewCanvas.getContext('2d'), {
        type: 'bar',
        data: {
          labels: overview.map((item) => item.label),
          datasets: [{
            label: 'Total data',
            data: overview.map((item) => Number(item.total || 0)),
            backgroundColor: overview.map((item, index) => overviewColors[index % overviewColors.length]),
            borderRadius: 8,
            maxBarThickness: 40,
          }],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            tooltip: {
              callbacks: {
                label: (ctx) => {
                  const item = overview[ctx.dataIndex] || {};
                  return ctx.parsed.y + ' data - ' + (item.note || '');
                },
              },
            },
          },
          scales: {
            y: {
              beginAtZero: true,
              ticks: { precision: 0, color: '#64748B', font },
              grid: { color: '#EEF2F7' },
            },
            x: {
              grid: { display: false },
              ticks: { color: '#64748B', font },
            },
          },
        },
      });

      charts.status = new Chart(statusCanvas.getContext('2d'), {
        type: 'doughnut',
        data: {
          labels: [],
          datasets: [{ data: [], backgroundColor: [], borderColor: '#fff', borderWidth: 2 }],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '64%',
          plugins: {
            legend: { display: false },
            tooltip: {
              callbacks: {
                label: (ctx) => {
                  const total = (ctx.dataset.data || []).reduce((sum, value) => sum + Number(value || 0), 0);
                  const value = Number(ctx.parsed || 0);
                  const pct = total > 0 ? Math.round((value / total) * 100) : 0;
                  return ctx.label + ': ' + value + ' (' + pct + '%)';
                },
              },
            },
          },
        },
      });

      const setActive = (key) => {
        const series = statuses[key];
        if (!series) return;

        const values = (series.values || []).map((value) => Number(value || 0));
        const total = values.reduce((sum, value) => sum + value, 0);

        tabs.forEach((tab) => {
          const active = tab.dataset.ovTab === key;
          tab.classList.toggle('on', active);
          tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });

        if (total === 0) {
          charts.status.data.labels = ['Belum ada data'];
          charts.status.data.datasets[0].data = [1];
          charts.status.data.datasets[0].backgroundColor = ['#E2E8F0'];
        } else {
          charts.status.data.labels = series.labels || [];
          charts.status.data.datasets[0].data = values;
          charts.status.data.datasets[0].backgroundColor = series.colors || [];
        }

        charts.status.options.plugins.tooltip.enabled = total > 0;
        charts.status.update();

        if (emptyEl) emptyEl.hidden = total > 0;
        renderLegend(legendEl, series);
      };

      tabs.forEach((tab) => {
        tab.addEventListener('click', () => setActive(tab.dataset.ovTab));
      });

      setActive(Object.keys(statuses)[0] || '');
    }).catch(() => {});
  };

  if (!window.__hipmiChartBooted) {
    window.__hipmiChartBooted = true;
    document.addEventListener('livewire:navigated', initCharts);

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', initCharts, { once: true });
    } else {
      initCharts();
    }
  } else {
    initCharts();
  }
})();
</script>
@endpush

<div class="ov-action-grid">
  <section class="adm-card ov-action-card">
    <div class="adm-card-h">
      <div>
        <h3>Perlu Tindakan Segera</h3>
        <p class="ov-action-sub">Antrean pengajuan &amp; pendaftaran yang menunggu tindak lanjut</p>
      </div>
      <span class="tag mono">{{ $queueTotal }}</span>
    </div>

    @if ($canSubmissions)
      <div class="ov-action-sec">
        <div class="ov-action-head">
          <h4>Pengajuan UMKM</h4>
          <a href="{{ route('admin.submissions') }}" wire:navigate>Lihat semua →</a>
        </div>

        @forelse ($pendingSubmissionQueue as $item)
          <div class="ov-inbox-row" wire:key="ov-sub-{{ $item->id }}">
            <div class="ov-inbox-main">
              <b>{{ $item->brand }}</b>
              <small>{{ $item->category }} · {{ $item->founder }}</small>
            </div>
            <span class="ov-time">{{ $item->created_at?->diffForHumans() ?? '-' }}</span>
            <a class="ov-action-btn" href="{{ route('admin.submissions') }}" wire:navigate>Tinjau →</a>
          </div>
        @empty
          <p class="ov-action-empty">Tidak ada pengajuan usaha yang menunggu review.</p>
        @endforelse
      </div>
    @endif

    @if ($canRegistrations)
      <div class="ov-action-sec">
        <div class="ov-action-head">
          <h4>Pendaftar Baru</h4>
          <a href="{{ route('admin.registrations') }}" wire:navigate>Lihat semua →</a>
        </div>

        @forelse ($newRegistrationQueue as $reg)
          @php $wa = $reg->waNumber(); @endphp
          <div class="ov-inbox-row" wire:key="ov-reg-{{ $reg->id }}">
            <div class="ov-inbox-main">
              <b>{{ $reg->name }}</b>
              <small>{{ $reg->study_program ?: '—' }}</small>
            </div>
            <span class="ov-time">{{ $reg->created_at?->diffForHumans() ?? '-' }}</span>
            <span class="ov-inbox-acts">
              @if ($wa !== '')
                <a class="ov-action-btn wa" href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">WA</a>
              @endif
              <a class="ov-action-btn" href="{{ route('admin.registrations') }}" wire:navigate>Proses →</a>
            </span>
          </div>
        @empty
          <p class="ov-action-empty">Tidak ada pendaftar baru yang menunggu.</p>
        @endforelse
      </div>
    @endif

    @if (! $canSubmissions && ! $canRegistrations)
      <p class="ov-action-empty">Tidak ada antrean inbox untuk divisi Anda.</p>
    @endif
  </section>

  <section class="adm-card ov-action-card">
    @if ($canAudit)
      <div class="adm-card-h">
        <div>
          <h3>Aktivitas Terbaru</h3>
          <p class="ov-action-sub">Riwayat perubahan terakhir di panel admin</p>
        </div>
        <a class="ov-action-link" href="{{ route('admin.audit') }}" wire:navigate>Lihat semua →</a>
      </div>

      <div class="ov-feed-list">
        @forelse ($recentLogs as $log)
          @php
            $actionColor = match ($log->action) {
                'DELETE', 'REJECT' => '#EF4444',
                'CREATE', 'APPROVE' => '#10B981',
                default => '#2563EB',
            };
          @endphp
          <div class="ov-feed-item" wire:key="ov-log-{{ $log->id }}">
            <div class="ov-feed-top">
              <span class="adm-pill" style="--c:{{ $actionColor }}">{{ $log->action }}</span>
              <span class="ov-time">{{ $log->created_at?->copy()->timezone(config('app.display_timezone'))->format('d M H:i') ?? '-' }}</span>
            </div>
            <p class="ov-feed-desc">{{ $log->description }}</p>
            <small class="ov-feed-actor">{{ $log->actor }}</small>
          </div>
        @empty
          <p class="ov-action-empty">Belum ada aktivitas tercatat.</p>
        @endforelse
      </div>
    @elseif ($canPrograms)
      <div class="adm-card-h">
        <div>
          <h3>Proker Berjalan &amp; Mendatang</h3>
          <p class="ov-action-sub">Program kerja yang sedang dan akan dilaksanakan</p>
        </div>
        <a class="ov-action-link" href="{{ route('admin.programs') }}" wire:navigate>Lihat semua →</a>
      </div>

      <div class="ov-feed-list">
        @forelse ($activePrograms as $program)
          <div class="ov-feed-item" wire:key="ov-prog-{{ $program->id }}">
            <div class="ov-feed-top">
              <b>{{ $program->title }}</b>
              <span class="tag mono" style="--c:{{ $program->statusColor() }}">{{ $program->statusLabel() }}</span>
            </div>
            <small class="ov-feed-meta">{{ $program->division?->name ?? 'Tanpa divisi' }}{{ $program->schedule ? ' · '.$program->schedule : '' }}</small>
          </div>
        @empty
          <p class="ov-action-empty">Belum ada proker berjalan atau mendatang.</p>
        @endforelse
      </div>
    @else
      <div class="adm-card-h">
        <h3>Aktivitas Terbaru</h3>
      </div>
      <p class="ov-action-empty">Tidak ada aktivitas yang dapat ditampilkan untuk divisi Anda.</p>
    @endif
  </section>
</div>
</div>
