{{-- KPI cards of the Fit Out Dashboard; each one opens its tab. Placed by Dashboard Setup (block "kpis"); dashboard-top includes it.
     "waiting" is filled by the approval panel (data-kpi-count), the others by dashfitout.js. --}}
<div class="dsh-kpis">
    <button type="button" class="dsh-kpi dsh-kpi-hot" data-open-approval-tab="waiting">
        <span class="dsh-kpi-l">Waiting for your approval</span>
        <span class="dsh-kpi-n" data-kpi-count="waiting">0</span>
    </button>
    @foreach ([
        ['key' => 'late',    'label' => 'Units without a report', 'hot' => true],
        ['key' => 'overdue', 'label' => 'Past project end',       'hot' => true],
        ['key' => 'units',   'label' => 'Units in Fit Out',       'hot' => false],
    ] as $k)
        <button type="button" class="dsh-kpi {{ $k['hot'] ? 'dsh-kpi-hot' : '' }}" data-open-fo-tab="reminder">
            <span class="dsh-kpi-l">{{ $k['label'] }}</span>
            <span class="dsh-kpi-n" data-fo-count="{{ $k['key'] }}">0</span>
        </button>
    @endforeach
</div>
