// VPL attachments (Receive / Transfer / Usage / Settlement): checks files as soon
// as they are picked, for the server's upload limits and for the same file twice.
// Limits come from window.VplUploadLimits (see _attachment-guard.blade.php).
(function () {
    const SELECTOR = 'input[type="file"][name="attachment[]"]';
    const FORM_OVERHEAD = 64 * 1024; // room for the other fields in the same request

    // Rounds up, so a file just over a limit never reads as equal to it.
    const toMb = (bytes) => `${(Math.ceil(bytes / 104857.6) / 10).toFixed(1)} MB`;
    const fileKey = (file) => `${file.name}|${file.size}`;

    function findProblem(input) {
        const { maxFile, maxTotal } = window.VplUploadLimits ?? {};
        const form = input.closest('form');
        const others = form
            ? Array.from(form.querySelectorAll(SELECTOR))
                .filter((el) => el !== input)
                .flatMap((el) => Array.from(el.files))
            : [];

        const attached = new Set(others.map(fileKey));
        let total = others.reduce((sum, file) => sum + file.size, 0);

        for (const file of input.files) {
            if (maxFile && file.size > maxFile) {
                return `"${file.name}" is ${toMb(file.size)}, larger than the ${toMb(maxFile)} upload limit.`;
            }
            if (attached.has(fileKey(file))) {
                return `"${file.name}" is already attached.`;
            }
            attached.add(fileKey(file));
            total += file.size;
        }

        if (maxTotal && total + FORM_OVERHEAD > maxTotal) {
            return `The attachments add up to ${toMb(total)}, over the ${toMb(maxTotal)} limit for one submission.`;
        }

        return null;
    }

    // Capture phase, so a rejected file never reaches the upload-on-select handlers.
    document.addEventListener('change', (e) => {
        if (!e.target.matches?.(SELECTOR)) return;

        const problem = findProblem(e.target);
        if (!problem) return;

        e.target.value = '';
        e.stopImmediatePropagation();

        if (window.toastr) {
            window.toastr.error(problem, '', { escapeHtml: true });
        } else {
            window.alert(problem);
        }
    }, true);
})();
