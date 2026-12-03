    </main>
  </div>
</div>
<script src="assets/js/app.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    const u = getUser();
    if (u) {
      const nameEl = document.getElementById('sidebar-user-name');
      const emailEl = document.getElementById('sidebar-user-email');
      if (nameEl) nameEl.textContent = u.full_name || 'Người dùng';
      if (emailEl) emailEl.textContent = u.email || '';
    }
  });
</script>
</body>
</html>
