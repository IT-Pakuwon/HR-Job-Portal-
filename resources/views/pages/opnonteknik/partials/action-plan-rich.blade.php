{{-- Rich text box (Quill) for the Description of the Action Plan update / done forms. Writes the html into f.remark; mountQuill() is in opntAp(). --}}
<div class="ap-rich" x-init="mountQuill($el.querySelector('.ap-q'), @js($placeholder ?? ''))">
    <div class="ap-q" x-ignore></div>
</div>
