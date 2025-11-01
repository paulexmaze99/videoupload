<!-- footer.php -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Common delete button handler
    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', () => {
            if (!confirm('Delete this item permanently?')) return;
            fetch(btn.dataset.href)
                .then(res => res.json())
                .then(data => {
                    if(data.success) btn.closest('.card, tr').remove();
                    else alert('Error deleting.');
                });
        });
    });
});
</script>
