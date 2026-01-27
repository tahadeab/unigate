// student.js - dark mode, quick search, notifications

document.addEventListener('DOMContentLoaded', function () {
  const body = document.body;
  const darkToggle = document.getElementById('darkToggle');
  const lectureSearch = document.getElementById('lectureSearch');
  const lectureCards = document.querySelectorAll('.lecture-card');
  const notifBtn = document.getElementById('notifBtn');
  const notifBadge = document.getElementById('notifBadge');
  const notifDropdown = document.getElementById('notifDropdown');
  const notifList = document.getElementById('notifList');

  // Dark mode
  const savedTheme = localStorage.getItem('student-theme');
  if (savedTheme === 'dark') {
    body.classList.add('dark-mode');
  }

  if (darkToggle) {
    darkToggle.addEventListener('click', () => {
      body.classList.toggle('dark-mode');
      localStorage.setItem('student-theme', body.classList.contains('dark-mode') ? 'dark' : 'light');
    });
  }

  // Quick search filter
  if (lectureSearch) {
    lectureSearch.addEventListener('input', () => {
      const q = lectureSearch.value.trim().toLowerCase();
      lectureCards.forEach(card => {
        const title = card.getAttribute('data-title') || '';
        const subj = card.getAttribute('data-subject') || '';
        const match = title.includes(q) || subj.includes(q);
        card.style.display = match ? '' : 'none';
      });
    });
  }

  // Notifications (new lectures since last login)
  function fetchNewLectures() {
    fetch('api/new-lectures.php')
      .then(r => r.json())
      .then(data => {
        if (!data || !Array.isArray(data.items)) return;
        const count = data.items.length;
        if (count > 0) {
          notifBadge.textContent = String(count);
          notifBadge.classList.remove('d-none');
        } else {
          notifBadge.classList.add('d-none');
        }

        // Populate dropdown
        notifList.innerHTML = '';
        if (count === 0) {
          const div = document.createElement('div');
          div.className = 'small text-muted';
          div.textContent = data.message || 'No new lectures';
          notifList.appendChild(div);
        } else {
          data.items.forEach(item => {
            const a = document.createElement('a');
            a.href = item.file_url;
            a.target = '_blank';
            a.className = 'dropdown-item small';
            a.textContent = item.title + ' - ' + (item.subject_name || '');
            notifList.appendChild(a);
          });
        }
      })
      .catch(() => {
        // ignore errors in UI
      });
  }

  if (notifBtn) {
    notifBtn.addEventListener('click', () => {
      notifDropdown.classList.toggle('d-none');
    });
    // Initial fetch
    fetchNewLectures();
  }
});
