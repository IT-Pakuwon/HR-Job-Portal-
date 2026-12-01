{{-- KPI cards of Dashboard Tenant Relation; each one opens its tab. Placed by Dashboard Setup (block "kpis"); dashboard-top includes it.
     "waiting" is filled by the approval panel (Dashboard-Panel/approval.js, data-kpi-count), the other three by dashtenantrelation.js. --}}
<div class="dsh-kpis">
    <button type="button" class="dsh-kpi dsh-kpi-hot" data-open-approval-tab="waiting">
        <span class="dsh-kpi-l">Waiting for your approval</span>
        <span class="dsh-kpi-n" data-kpi-count="waiting">0</span>
    </button>
    @foreach ([
        ['key' => 'complaints', 'tab' => 'complaint', 'label' => 'Complaints still open',  'hot' => true],
        ['key' => 'events',     'tab' => 'event',     'label' => 'Upcoming events',        'hot' => false],
        ['key' => 'requests',   'tab' => 'request',   'label' => 'Requests on progress',   'hot' => false],
    ] as $k)
        <button type="button" class="dsh-kpi {{ $k['hot'] ? 'dsh-kpi-hot' : '' }}" data-open-tr-tab="{{ $k['tab'] }}">
            <span class="dsh-kpi-l">{{ $k['label'] }}</span>
            <span class="dsh-kpi-n" data-tr-count="{{ $k['key'] }}">0</span>
        </button>
    @endforeach
</div>
