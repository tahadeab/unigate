// lectures.js - delete lecture with SweetAlert

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-action="delete-lecture"]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const id = this.getAttribute('data-id');
      if (!id) return;

      if (typeof Swal === 'undefined') {
        if (confirm('Delete this lecture? / حذف هذه المحاضرة؟')) {
          ajaxDelete(id);
        }
        return;
      }

      Swal.fire({
        title: 'هل أنت متأكد؟',
        text: 'سيتم حذف هذه المحاضرة نهائياً / This lecture will be deleted.',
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
    fetch('lecture-delete.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ id: id })
    })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          const card = document.querySelector('[data-id="' + id + '"]');
          if (card) card.remove();
        } else {
          alert(data.error || 'Error');
        }
      })
      .catch(() => alert('Request failed'));
  }
});
