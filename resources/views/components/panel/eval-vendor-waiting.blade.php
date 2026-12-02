@props(['title' => 'Waiting Evaluation Vendor'])
<x-panel.shell type="eval-vendor-waiting" url="/evaluasivendor/waiting-json" :title="$title" :statuses="['ALL' => 'All', 'OVERDUE' => 'Overdue', 'DUE' => 'Not yet due']" />
