<div class="adm-page">
<x-admin-page-header
  title="Ringkasan"
  desc="Ikhtisar konten yang tampil di web HIPMI. Pilih modul untuk mulai mengelola."
  :link="route('home')"
/>

<x-admin-metrics />

@php
  $statusKeys = array_keys($chartData['statuses']);
  $firstStatus = $chartData['statuses'][$statusKeys[0]];
  $firstStatusTotal = array_sum($firstStatus['values']);
  $chartJson = json_encode($chartData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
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

@php
  $ovMeta = [
      'businesses'    => ['color' => '#10B981', 'icon' => '<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>'],
      'submissions'   => ['color' => '#F59E0B', 'icon' => '<path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M5 21h14"/>'],
      'gallery'       => ['color' => '#2563EB', 'icon' => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>'],
      'programs'      => ['color' => '#8B5CF6', 'icon' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>'],
      'info'          => ['color' => '#2563EB', 'icon' => '<path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 5.5a9 9 0 0 1 0 13"/>'],
      'team'          => ['color' => '#8B5CF6', 'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
      'registrations' => ['color' => '#F59E0B', 'icon' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>'],
      'settings'      => ['color' => '#64748B', 'icon' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>'],
  ];
@endphp

<div class="adm-card">
  <div class="adm-card-h">
    <h3>Kelola modul</h3>
  </div>
  <div class="ov-list">
    @foreach ($modules as $module)
      @php
        $allowed = auth()->user()?->canAccess($module['module']);
        $owner = \App\Livewire\Admin\Overview::MODULE_OWNER[$module['module']] ?? 'Super Admin';
        $meta = $ovMeta[$module['module']] ?? ['color' => '#2563EB', 'icon' => ''];
      @endphp

      @if ($allowed)
        <a class="ov-row" href="{{ route($module['route']) }}" wire:navigate style="--c:{{ $meta['color'] }}">
          <span class="ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $meta['icon'] !!}</svg>
          </span>
          <span>
            <b>{{ $module['label'] }}</b>
            <small>{{ $module['desc'] }}</small>
          </span>
          <span class="ft">
            <span class="n">{{ $module['count'] ?? '—' }}</span>
            <span class="go">Buka
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
            </span>
          </span>
        </a>
      @else
        <button class="ov-row lock" type="button" data-admin-lock data-wew="{{ $owner }}"
                title="{{ $module['label'] }} · Akses terbatas — {{ $owner }}" style="--c:{{ $meta['color'] }}">
          <span class="ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $meta['icon'] !!}</svg>
          </span>
          <span>
            <b>{{ $module['label'] }}</b>
            <small>{{ $module['desc'] }}</small>
          </span>
          <span class="ft">
            <span class="n">{{ $module['count'] ?? '—' }}</span>
            <span class="go">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              Terkunci
            </span>
          </span>
        </button>
      @endif
    @endforeach
  </div>
</div>
</div>
