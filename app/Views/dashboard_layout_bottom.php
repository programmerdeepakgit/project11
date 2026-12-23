    </main>
  </div>
</div>

<div id="prxToastContainer" class="prx-toast-container"></div>

<script>
  window.PRX_POLL_URL = <?= json_encode(base_url('api/notifications.php')) ?>;
  window.PRX_POLL_SECONDS = <?= (int) get_setting('notification_poll_seconds', '20') ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= e(base_url('assets/js/dashboard.js')) ?>"></script>
</body>
</html>
