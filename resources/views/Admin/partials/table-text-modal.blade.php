<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}-title"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="{{ $modalId }}-title">{{ $title }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-break" data-table-text-body></div>
        </div>
    </div>
</div>
<script>
    document.getElementById(@json($modalId)).addEventListener('show.bs.modal', function (event) {
        this.querySelector('[data-table-text-body]').textContent = event.relatedTarget?.dataset.fullTableText ?? '';
    });
</script>
