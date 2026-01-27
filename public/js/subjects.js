// subjects.js - AJAX actions for subjects (delete + inline level edit)

document.addEventListener('DOMContentLoaded', function () {
  // SweetAlert delete buttons
  document.querySelectorAll('[data-action="delete-subject"]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      const id = this.getAttribute('data-id');
      if (!id) return;

      if (typeof Swal === 'undefined') {
        if (confirm('Delete this subject? / حذف هذه المادة؟')) {
          ajaxDelete(id);
        }
        return;
      }

      Swal.fire({
        title: 'هل أنت متأكد؟',
        text: 'سيتم حذف المادة (حذف منطقي) / This will soft delete the subject.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'نعم / Yes',
        cancelButtonText: 'إلغاء / Cancel'
      }).then((result) => {
        if (result.isConfirmed) {
          ajaxDelete(id);
        }
      });
    });
  });

  function ajaxDelete(id) {
    fetch('subjects.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ ajax: '1', action: 'delete', id: id })
    })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          const row = document.querySelector('tr[data-id="' + id + '"]');
          if (row) row.remove();
        } else {
          alert(data.error || 'Error');
        }
      })
      .catch(() => alert('Request failed'));
  }

  // Inline level edit
  document.querySelectorAll('[data-action="edit-level"]').forEach(function (input) {
    input.addEventListener('change', function () {
      const id = this.getAttribute('data-id');
      const level = this.value;

      fetch('subjects.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ ajax: '1', action: 'update_level', id: id, level: level })
      })
        .then(r => r.json())
        .then(data => {
          if (!data.success) {
            alert(data.error || 'Error');
          }
        })
        .catch(() => alert('Request failed'));
    });
  });
});
