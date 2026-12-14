      </div>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var toggle = document.getElementById('adminSidebarToggle');
      var sidebar = document.getElementById('adminSidebar');
      if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
          sidebar.classList.toggle('open');
        });
      }
      var toast = document.getElementById('flashToast');
      if (toast) {
        setTimeout(function () {
          toast.style.opacity = '0';
          toast.style.transition = 'opacity 0.4s';
          setTimeout(function () { toast.remove(); }, 400);
        }, 4500);
      }
    });
  </script>
  <script src="<?= BASE_URL ?>/public/js/validator.js?v=<?= @filemtime(ROOT_PATH . '/public/js/validator.js') ?: time() ?>"></script>
</body>
</html>
