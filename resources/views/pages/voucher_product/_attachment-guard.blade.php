{{-- Attachment checks shared by the VPL pages; limits follow this server's PHP settings. --}}
@php
    $postMax = trim((string) ini_get('post_max_size'));
    $postMaxUnit = ['K' => 1024, 'M' => 1048576, 'G' => 1073741824][strtoupper(substr($postMax, -1))] ?? 1;
    $postMaxBytes = (int) $postMax * $postMaxUnit;
@endphp
<script>
    window.VplUploadLimits = {
        maxFile:  {{ (int) \Illuminate\Http\UploadedFile::getMaxFilesize() }},
        maxTotal: {{ $postMaxBytes }},
    };
</script>
<script src="{{ asset('assets/js/vpl-attachment-guard.js') }}?v={{ filemtime(public_path('assets/js/vpl-attachment-guard.js')) }}"></script>
